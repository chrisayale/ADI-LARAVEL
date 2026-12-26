package main

import (
	"context"
	"crypto/sha256"
	"database/sql"
	"encoding/json"
	"errors"
	"fmt"
	"log"
	"math/rand/v2"
	"os"
	"path/filepath"
	"strings"
	"sync"
	"time"

	"go.mau.fi/whatsmeow"
	"go.mau.fi/whatsmeow/proto/waE2E"
	"go.mau.fi/whatsmeow/store"
	"go.mau.fi/whatsmeow/store/sqlstore"
	"go.mau.fi/whatsmeow/types"
	"go.mau.fi/whatsmeow/types/events"
	waLog "go.mau.fi/whatsmeow/util/log"
	"google.golang.org/protobuf/proto"
	_ "modernc.org/sqlite"
)

// Status is what the super admin sees.
type Status struct {
	State string `json:"state"` // unlinked, qr, connecting, connected, banned
	QR    string `json:"qr,omitempty"`
	Phone string `json:"phone,omitempty"`
	Until string `json:"until,omitempty"` // end of a temporary ban
	trouble
}

// trouble is kept in a file: a deployment must not hide why the number was cut.
type trouble struct {
	Reason  string `json:"reason,omitempty"`  // why the number was last unlinked
	Since   string `json:"since,omitempty"`   // and when
	Limited string `json:"limited,omitempty"` // no new conversation until then
}

// line is one WhatsApp number.
type line struct {
	ctx       context.Context
	container *sqlstore.Container
	site      *site
	inbox     chan *events.Message

	mu        sync.Mutex // guards the fields below
	client    *whatsmeow.Client
	qr        string
	linking   context.CancelFunc
	bannedTil time.Time
	trouble   trouble
	notes     string // the file of the trouble

	pace  sync.Mutex // one message at a time, with a pause: bursts get numbers blocked
	known map[string]knownNumber
}

type knownNumber struct {
	jid   types.JID
	until time.Time
}

func newLine(ctx context.Context, path string, site *site) (*line, error) {
	store.SetOSInfo("ADI", [3]uint32{1, 0, 0})

	db, err := sql.Open("sqlite", "file:"+path+"?_pragma=foreign_keys(1)&_pragma=busy_timeout(10000)&_pragma=journal_mode(WAL)&_txlock=immediate")
	if err != nil {
		return nil, err
	}
	container := sqlstore.NewWithDB(db, "sqlite3", waLog.Stdout("DB", "WARN", false))
	if err := container.Upgrade(ctx); err != nil {
		return nil, fmt.Errorf("session store: %w", err)
	}
	device, err := container.GetFirstDevice(ctx)
	if err != nil {
		return nil, err
	}

	l := &line{ctx: ctx, container: container, site: site, inbox: make(chan *events.Message, 200), known: map[string]knownNumber{},
		notes: filepath.Join(filepath.Dir(path), "trouble.json")}
	if saved, err := os.ReadFile(l.notes); err == nil {
		_ = json.Unmarshal(saved, &l.trouble)
	}
	l.client = l.newClient(device)
	go l.answer()
	if device.ID != nil {
		go l.connect()
	}
	return l, nil
}

func (l *line) newClient(device *store.Device) *whatsmeow.Client {
	client := whatsmeow.NewClient(device, waLog.Stdout("WhatsApp", "WARN", false))
	client.EnableAutoReconnect = true
	client.AddEventHandler(func(event any) { l.handle(client, event) })
	return client
}

// connect retries the first connection; whatsmeow handles the later ones.
func (l *line) connect() {
	for wait := 5 * time.Second; l.ctx.Err() == nil; wait = min(wait*2, 5*time.Minute) {
		l.mu.Lock()
		client := l.client
		l.mu.Unlock()
		if client.Store.ID == nil || client.IsConnected() {
			return
		}
		err := client.Connect()
		if err == nil {
			return
		}
		log.Printf("connection failed: %v", err)
		select {
		case <-time.After(wait):
		case <-l.ctx.Done():
		}
	}
}

func (l *line) handle(client *whatsmeow.Client, event any) {
	switch e := event.(type) {
	case *events.Connected:
		log.Print("connected")
		l.mu.Lock()
		l.qr, l.bannedTil = "", time.Time{}
		l.mu.Unlock()
	case *events.LoggedOut:
		log.Printf("unlinked by the phone: %s", e.Reason)
		l.note(func(t *trouble) { t.Reason, t.Since = e.Reason.String(), time.Now().UTC().Format(time.RFC3339) })
		l.reset(client)
	case *events.NotifyAccountReachoutTimelock:
		log.Printf("new conversations limited: %t, %s, until %s", e.IsActive, e.EnforcementType, e.TimeEnforcementEnds)
		l.note(func(t *trouble) {
			t.Limited = ""
			if e.IsActive && !e.TimeEnforcementEnds.IsZero() {
				t.Limited = e.TimeEnforcementEnds.UTC().Format(time.RFC3339)
			}
		})
	case *events.TemporaryBan:
		log.Printf("temporary ban: %s", e)
		l.mu.Lock()
		l.bannedTil = time.Now().Add(e.Expire)
		l.mu.Unlock()
		// whatsmeow does not reconnect by itself after a ban
		time.AfterFunc(e.Expire+time.Minute, l.connect)
	case *events.Message:
		if !wanted(e, time.Now()) {
			return
		}
		select {
		case l.inbox <- e:
		default:
			log.Print("inbox full, message dropped")
		}
	}
}

func (l *line) note(change func(*trouble)) {
	l.mu.Lock()
	defer l.mu.Unlock()
	change(&l.trouble)
	data, err := json.Marshal(l.trouble)
	if err == nil {
		err = os.WriteFile(l.notes, data, 0o600)
	}
	if err != nil {
		log.Printf("trouble not saved: %v", err)
	}
}

// wanted keeps private messages just written by a person: no group, no status,
// no old message received after a long absence.
func wanted(e *events.Message, now time.Time) bool {
	private := e.Info.Chat.Server == types.DefaultUserServer || e.Info.Chat.Server == types.HiddenUserServer
	return private && !e.Info.IsFromMe && !e.Info.IsGroup && !e.IsEdit &&
		now.Sub(e.Info.Timestamp) < 5*time.Minute && readable(e.Message)
}

// readable is false for reactions, deletions and other technical messages.
func readable(m *waE2E.Message) bool {
	return textOf(m) != "" || m.GetAudioMessage() != nil || m.GetImageMessage() != nil || m.GetVideoMessage() != nil ||
		m.GetDocumentMessage() != nil || m.GetStickerMessage() != nil || m.GetLocationMessage() != nil || m.GetContactMessage() != nil
}

func textOf(m *waE2E.Message) string {
	if text := m.GetConversation(); text != "" {
		return text
	}
	return m.GetExtendedTextMessage().GetText()
}

// answer hands the messages to the site one by one, so that answers keep their order.
func (l *line) answer() {
	for {
		select {
		case <-l.ctx.Done():
			return
		case e := <-l.inbox:
			if err := l.answerOne(e); err != nil {
				log.Printf("message not answered: %v", err)
			}
		}
	}
}

func (l *line) answerOne(e *events.Message) error {
	l.mu.Lock()
	client := l.client
	l.mu.Unlock()

	from, err := phoneOf(l.ctx, client, e.Info.MessageSource)
	if err != nil {
		return err
	}
	text, err := l.site.ask(l.ctx, incoming{ID: e.Info.ID, From: from, Text: textOf(e.Message)})
	if err != nil || text == "" {
		return err
	}

	ctx, cancel := context.WithTimeout(l.ctx, 25*time.Second)
	defer cancel()
	_ = client.MarkRead(ctx, []types.MessageID{e.Info.ID}, time.Now(), e.Info.Chat, e.Info.Sender)
	return l.deliver(ctx, client, e.Info.Chat.ToNonAD(), text, "reply:"+e.Info.ID)
}

// phoneOf finds the phone number, also when WhatsApp only gives a hidden identity (LID).
func phoneOf(ctx context.Context, client *whatsmeow.Client, source types.MessageSource) (string, error) {
	for _, jid := range []types.JID{source.Sender, source.SenderAlt} {
		if jid.Server == types.DefaultUserServer {
			return "+" + jid.User, nil
		}
	}
	jid, err := client.Store.LIDs.GetPNForLID(ctx, source.Sender.ToNonAD())
	if err != nil {
		return "", err
	}
	if jid.IsEmpty() {
		return "", fmt.Errorf("sender without a phone number")
	}
	return "+" + jid.User, nil
}

func (l *line) Status() Status {
	l.mu.Lock()
	defer l.mu.Unlock()

	status := Status{State: "unlinked", trouble: l.trouble}
	switch {
	case l.client.Store.ID == nil && l.qr != "":
		status.State, status.QR = "qr", l.qr
	case l.client.Store.ID == nil && l.linking != nil:
		status.State = "connecting"
	case l.client.Store.ID != nil:
		status.State, status.Phone = "connecting", "+"+l.client.Store.ID.User
		if time.Now().Before(l.bannedTil) {
			status.State, status.Until = "banned", l.bannedTil.UTC().Format(time.RFC3339)
		} else if l.client.IsLoggedIn() {
			status.State = "connected"
		}
	}
	return status
}

// Link shows QR codes for about three minutes, until the phone scans one.
func (l *line) Link() error {
	l.mu.Lock()
	defer l.mu.Unlock()
	if l.client.Store.ID != nil {
		return errAlreadyLink
	}
	if l.linking != nil {
		return nil
	}

	ctx, cancel := context.WithCancel(l.ctx)
	client := l.client
	codes, err := client.GetQRChannel(ctx)
	if err == nil {
		err = client.Connect()
	}
	if err != nil {
		cancel()
		client.Disconnect()
		l.client = l.newClient(l.container.NewDevice())
		return err
	}
	l.linking = cancel

	go func() {
		defer cancel()
		linked := false
		for item := range codes {
			l.mu.Lock()
			if item.Event == whatsmeow.QRChannelEventCode {
				l.qr = item.Code
			} else {
				l.qr = ""
				linked = item.Event == whatsmeow.QRChannelSuccess.Event
				log.Printf("linking: %s", item.Event)
			}
			l.mu.Unlock()
		}
		l.mu.Lock()
		l.qr, l.linking = "", nil
		l.mu.Unlock()
		if !linked {
			client.Disconnect()
		}
	}()
	return nil
}

func (l *line) Unlink() error {
	l.mu.Lock()
	client, cancel := l.client, l.linking
	l.mu.Unlock()

	if client.Store.ID == nil {
		if cancel != nil {
			cancel()
		}
		return nil
	}
	ctx, end := context.WithTimeout(l.ctx, 20*time.Second)
	defer end()
	if err := client.Logout(ctx); err != nil {
		// Offline: forget the session here; the phone can remove the device too
		log.Printf("logout: %v", err)
		client.Disconnect()
		if err := client.Store.Delete(ctx); err != nil {
			return err
		}
	}
	l.reset(client)
	return nil
}

// reset prepares a new session once the old one is gone.
func (l *line) reset(old *whatsmeow.Client) {
	l.mu.Lock()
	defer l.mu.Unlock()
	if l.client == old {
		l.client = l.newClient(l.container.NewDevice())
		l.qr, l.bannedTil = "", time.Time{}
	}
}

func (l *line) Send(ctx context.Context, phone, text, id string) error {
	l.mu.Lock()
	client := l.client
	l.mu.Unlock()
	if !client.IsLoggedIn() {
		return errOffline
	}

	jid, err := l.find(ctx, client, phone)
	if err != nil {
		return err
	}
	return l.deliver(ctx, client, jid, text, id)
}

// find asks WhatsApp once a day at most whether a number exists.
func (l *line) find(ctx context.Context, client *whatsmeow.Client, phone string) (types.JID, error) {
	l.mu.Lock()
	entry, ok := l.known[phone]
	l.mu.Unlock()

	if !ok || time.Now().After(entry.until) {
		found, err := client.IsOnWhatsApp(ctx, []string{phone})
		if err != nil {
			return types.JID{}, err
		}
		entry = knownNumber{until: time.Now().Add(24 * time.Hour)}
		if len(found) > 0 && found[0].IsIn {
			entry.jid = found[0].JID
		}
		l.mu.Lock()
		l.known[phone] = entry
		l.mu.Unlock()
	}
	if entry.jid.IsEmpty() {
		return types.JID{}, errNoWhatsApp
	}
	return entry.jid, nil
}

func (l *line) deliver(ctx context.Context, client *whatsmeow.Client, to types.JID, text, id string) error {
	l.pace.Lock()
	defer l.pace.Unlock()
	if err := ctx.Err(); err != nil {
		return err // waited too long: the caller has already given up
	}

	// The same id gives the same WhatsApp message: a retry is not shown twice
	_, err := client.SendMessage(ctx, to, &waE2E.Message{Conversation: proto.String(text)}, whatsmeow.SendRequestExtra{ID: messageID(id)})
	time.Sleep(time.Second + rand.N(1500*time.Millisecond))
	return refusal(err)
}

// refusal recognizes error 463: WhatsApp refuses the conversations our number starts.
// whatsmeow only gives the code in the text.
func refusal(err error) error {
	if errors.Is(err, whatsmeow.ErrServerReturnedError) && strings.HasSuffix(err.Error(), " 463") {
		return fmt.Errorf("%w: %w", errRefused, err)
	}
	return err
}

func messageID(id string) types.MessageID {
	sum := sha256.Sum256([]byte(id))
	return types.MessageID(fmt.Sprintf("3EB0%X", sum[:9]))
}

func (l *line) close() {
	l.mu.Lock()
	defer l.mu.Unlock()
	l.client.Disconnect()
}
