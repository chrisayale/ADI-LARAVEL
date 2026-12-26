package main

import (
	"context"
	"encoding/json"
	"errors"
	"fmt"
	"io"
	"net/http"
	"net/http/httptest"
	"path/filepath"
	"strings"
	"testing"
	"time"

	"go.mau.fi/whatsmeow"
	"go.mau.fi/whatsmeow/proto/waE2E"
	"go.mau.fi/whatsmeow/types"
	"go.mau.fi/whatsmeow/types/events"
	"google.golang.org/protobuf/proto"
)

const token = "0123456789abcdef0123456789abcdef"

type fakeLine struct {
	sent []string
	err  error
}

func (f *fakeLine) Status() Status { return Status{State: "connected", Phone: "+243970000001"} }
func (f *fakeLine) Link() error    { return f.err }
func (f *fakeLine) Unlink() error  { return f.err }
func (f *fakeLine) Send(_ context.Context, phone, text, id string) error {
	f.sent = append(f.sent, phone+"|"+text+"|"+id)
	return f.err
}

func call(h http.Handler, method, path, bearer, body string) *httptest.ResponseRecorder {
	r := httptest.NewRequest(method, path, strings.NewReader(body))
	if bearer != "" {
		r.Header.Set("Authorization", "Bearer "+bearer)
	}
	w := httptest.NewRecorder()
	h.ServeHTTP(w, r)
	return w
}

func TestEveryRouteNeedsTheToken(t *testing.T) {
	f := &fakeLine{}
	h := handler(f, token)
	for _, route := range []string{"GET /status", "POST /link", "POST /unlink", "POST /send"} {
		method, path, _ := strings.Cut(route, " ")
		for _, bearer := range []string{"", "wrong"} {
			if code := call(h, method, path, bearer, `{"to":"+243970000001","text":"x","id":"1"}`).Code; code != 401 {
				t.Errorf("%s with %q: %d", route, bearer, code)
			}
		}
	}
	if len(f.sent) != 0 {
		t.Error("a message left without the token")
	}
	if code := call(h, "GET", "/healthz", "", "").Code; code != 204 {
		t.Errorf("health: %d", code)
	}
}

func TestSend(t *testing.T) {
	f := &fakeLine{}
	h := handler(f, token)
	if w := call(h, "POST", "/send", token, `{"to":"+243970000001","text":"Bonjour","id":"m1"}`); w.Code != 200 || f.sent[0] != "+243970000001|Bonjour|m1" {
		t.Fatalf("%d %v", w.Code, f.sent)
	}
	for _, body := range []string{`{`, `{"to":"0970","text":"x","id":"1"}`, `{"to":"+243970000001","text":"","id":"1"}`, `{"to":"+243970000001","text":"x"}`} {
		if code := call(h, "POST", "/send", token, body).Code; code != 422 {
			t.Errorf("%s: %d", body, code)
		}
	}
	for err, code := range map[error]int{errOffline: 503, errNoWhatsApp: 404, errRefused: 423, io.ErrUnexpectedEOF: 502} {
		f.err = err
		if got := call(h, "POST", "/send", token, `{"to":"+243970000001","text":"x","id":"1"}`).Code; got != code {
			t.Errorf("%v: %d", err, got)
		}
	}
}

func message(change func(*events.Message)) *events.Message {
	jid := types.NewJID("243970000001", types.DefaultUserServer)
	e := &events.Message{Message: &waE2E.Message{Conversation: proto.String("1")}}
	e.Info.Chat, e.Info.Sender, e.Info.Timestamp = jid, jid, time.Now()
	change(e)
	return e
}

func TestOnlyFreshPrivateMessagesAreAnswered(t *testing.T) {
	yes := map[string]func(*events.Message){
		"text": func(*events.Message) {},
		"link": func(e *events.Message) {
			e.Message = &waE2E.Message{ExtendedTextMessage: &waE2E.ExtendedTextMessage{Text: proto.String("a")}}
		},
		"voice": func(e *events.Message) { e.Message = &waE2E.Message{AudioMessage: &waE2E.AudioMessage{}} },
		"lid":   func(e *events.Message) { e.Info.Chat.Server = types.HiddenUserServer },
	}
	no := map[string]func(*events.Message){
		"mine":     func(e *events.Message) { e.Info.IsFromMe = true },
		"group":    func(e *events.Message) { e.Info.Chat.Server, e.Info.IsGroup = types.GroupServer, true },
		"status":   func(e *events.Message) { e.Info.Chat = types.StatusBroadcastJID },
		"old":      func(e *events.Message) { e.Info.Timestamp = time.Now().Add(-time.Hour) },
		"reaction": func(e *events.Message) { e.Message = &waE2E.Message{ReactionMessage: &waE2E.ReactionMessage{}} },
		"edit":     func(e *events.Message) { e.IsEdit = true },
	}
	for name, change := range yes {
		if !wanted(message(change), time.Now()) {
			t.Errorf("%s should be answered", name)
		}
	}
	for name, change := range no {
		if wanted(message(change), time.Now()) {
			t.Errorf("%s should be ignored", name)
		}
	}
}

func TestSiteAnswer(t *testing.T) {
	server := httptest.NewServer(http.HandlerFunc(func(w http.ResponseWriter, r *http.Request) {
		var in incoming
		_ = json.NewDecoder(r.Body).Decode(&in)
		if r.Header.Get("Authorization") != "Bearer "+token {
			w.WriteHeader(401)
			return
		}
		_ = json.NewEncoder(w).Encode(map[string]string{"reply": in.From + ":" + in.Text})
	}))
	defer server.Close()

	got, err := (&site{url: server.URL, token: token}).ask(context.Background(), incoming{From: "+243", Text: "menu"})
	if err != nil || got != "+243:menu" {
		t.Fatalf("%q %v", got, err)
	}
	if _, err := (&site{url: server.URL, token: "bad"}).ask(context.Background(), incoming{}); err == nil {
		t.Error("a refusal must be an error")
	}
}

func TestANewLineIsUnlinked(t *testing.T) {
	ctx, cancel := context.WithCancel(context.Background())
	defer cancel()
	l, err := newLine(ctx, filepath.ToSlash(filepath.Join(t.TempDir(), "wa.db")), &site{})
	if err != nil {
		t.Fatal(err)
	}
	t.Cleanup(func() { l.close(); _ = l.container.Close() })

	if s := l.Status(); s.State != "unlinked" {
		t.Errorf("%+v", s)
	}
	if err := l.Send(ctx, "+243970000001", "x", "1"); err != errOffline {
		t.Errorf("%v", err)
	}
	if err := l.Unlink(); err != nil {
		t.Error(err)
	}
	if a, b := messageID("m1"), messageID("m1"); a != b || a == messageID("m2") {
		t.Error("message ids must be stable and distinct")
	}
}

func TestOnlyError463IsARefusal(t *testing.T) {
	if err := refusal(fmt.Errorf("%w %d", whatsmeow.ErrServerReturnedError, 463)); !errors.Is(err, errRefused) {
		t.Errorf("%v", err)
	}
	for _, err := range []error{nil, io.EOF, fmt.Errorf("%w %d", whatsmeow.ErrServerReturnedError, 479)} {
		if got := refusal(err); got != err {
			t.Errorf("%v became %v", err, got)
		}
	}
}

func TestTheReasonOfACutSurvivesARestart(t *testing.T) {
	path := filepath.ToSlash(filepath.Join(t.TempDir(), "wa.db"))
	ctx, cancel := context.WithCancel(context.Background())
	defer cancel()
	first, err := newLine(ctx, path, &site{})
	if err != nil {
		t.Fatal(err)
	}
	first.handle(first.client, &events.LoggedOut{Reason: events.ConnectFailureLoggedOut})
	limit := &events.NotifyAccountReachoutTimelock{IsActive: true}
	limit.TimeEnforcementEnds.Time = time.Now().Add(time.Hour)
	first.handle(first.client, limit)
	first.close()
	_ = first.container.Close()

	second, err := newLine(ctx, path, &site{})
	if err != nil {
		t.Fatal(err)
	}
	t.Cleanup(func() { second.close(); _ = second.container.Close() })
	data, _ := json.Marshal(second.Status())
	for _, part := range []string{`"state":"unlinked"`, `logged out from another device`, `"since":"`, `"limited":"`} {
		if !strings.Contains(string(data), part) {
			t.Errorf("%s is missing in %s", part, data)
		}
	}
}
