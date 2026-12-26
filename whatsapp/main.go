// The only program that talks to WhatsApp (with whatsmeow). The site asks it to send
// messages; it hands the messages of the members to the site and sends the answers back.
package main

import (
	"context"
	"crypto/sha256"
	"crypto/subtle"
	"encoding/json"
	"errors"
	"log"
	"net/http"
	"os"
	"os/signal"
	"regexp"
	"syscall"
	"time"
)

type sender interface {
	Status() Status
	Link() error
	Unlink() error
	Send(ctx context.Context, phone, text, id string) error
}

var (
	errOffline     = errors.New("offline")
	errNoWhatsApp  = errors.New("not_on_whatsapp")
	errRefused     = errors.New("refused") // WhatsApp limits our number
	errAlreadyLink = errors.New("already_linked")

	phonePattern = regexp.MustCompile(`^\+[1-9][0-9]{7,14}$`)
)

func main() {
	token := os.Getenv("WHATSAPP_TOKEN")
	if len(token) < 32 {
		log.Fatal("WHATSAPP_TOKEN must have at least 32 characters")
	}

	ctx, stop := signal.NotifyContext(context.Background(), os.Interrupt, syscall.SIGTERM)
	defer stop()

	line, err := newLine(ctx, env("WHATSAPP_DB", "/data/whatsapp.db"), &site{url: env("WHATSAPP_WEBHOOK", ""), token: token})
	if err != nil {
		log.Fatal(err)
	}

	server := &http.Server{Addr: env("WHATSAPP_LISTEN", ":8090"), Handler: handler(line, token), ReadHeaderTimeout: 5 * time.Second}
	go func() {
		<-ctx.Done()
		end, cancel := context.WithTimeout(context.Background(), 5*time.Second)
		defer cancel()
		_ = server.Shutdown(end)
	}()

	log.Printf("listening on %s", server.Addr)
	if err := server.ListenAndServe(); !errors.Is(err, http.ErrServerClosed) {
		log.Fatal(err)
	}
	line.close()
}

func env(name, fallback string) string {
	if value := os.Getenv(name); value != "" {
		return value
	}
	return fallback
}

func handler(line sender, token string) http.Handler {
	api := http.NewServeMux()
	api.HandleFunc("GET /status", func(w http.ResponseWriter, _ *http.Request) { reply(w, http.StatusOK, line.Status()) })
	api.HandleFunc("POST /link", func(w http.ResponseWriter, _ *http.Request) { done(w, line.Link()) })
	api.HandleFunc("POST /unlink", func(w http.ResponseWriter, _ *http.Request) { done(w, line.Unlink()) })
	api.HandleFunc("POST /send", func(w http.ResponseWriter, r *http.Request) {
		var in struct{ To, Text, ID string }
		err := json.NewDecoder(http.MaxBytesReader(w, r.Body, 64<<10)).Decode(&in)
		if err != nil || !phonePattern.MatchString(in.To) || in.Text == "" || in.ID == "" {
			reply(w, http.StatusUnprocessableEntity, map[string]string{"error": "invalid"})
			return
		}
		ctx, cancel := context.WithTimeout(r.Context(), 25*time.Second)
		defer cancel()
		done(w, line.Send(ctx, in.To, in.Text, in.ID))
	})

	root := http.NewServeMux()
	// Alive, linked or not: a missing phone must not stop a deployment
	root.HandleFunc("GET /healthz", func(w http.ResponseWriter, _ *http.Request) { w.WriteHeader(http.StatusNoContent) })
	root.HandleFunc("/", func(w http.ResponseWriter, r *http.Request) {
		if !sameToken(r.Header.Get("Authorization"), "Bearer "+token) {
			reply(w, http.StatusUnauthorized, map[string]string{"error": "unauthorized"})
			return
		}
		api.ServeHTTP(w, r)
	})
	return root
}

func sameToken(given, wanted string) bool {
	a, b := sha256.Sum256([]byte(given)), sha256.Sum256([]byte(wanted))
	return subtle.ConstantTimeCompare(a[:], b[:]) == 1
}

func done(w http.ResponseWriter, err error) {
	switch {
	case err == nil:
		reply(w, http.StatusOK, map[string]bool{"ok": true})
	case errors.Is(err, errNoWhatsApp):
		reply(w, http.StatusNotFound, map[string]string{"error": err.Error()})
	case errors.Is(err, errRefused):
		log.Printf("message refused: %v", err)
		reply(w, http.StatusLocked, map[string]string{"error": errRefused.Error()})
	case errors.Is(err, errAlreadyLink):
		reply(w, http.StatusConflict, map[string]string{"error": err.Error()})
	case errors.Is(err, errOffline):
		reply(w, http.StatusServiceUnavailable, map[string]string{"error": err.Error()})
	default:
		log.Printf("request failed: %v", err)
		reply(w, http.StatusBadGateway, map[string]string{"error": "failed"})
	}
}

func reply(w http.ResponseWriter, code int, body any) {
	w.Header().Set("Content-Type", "application/json")
	w.WriteHeader(code)
	_ = json.NewEncoder(w).Encode(body)
}
