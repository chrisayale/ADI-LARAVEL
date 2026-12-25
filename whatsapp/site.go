package main

import (
	"bytes"
	"context"
	"encoding/json"
	"fmt"
	"io"
	"net/http"
	"time"
)

// site is the Laravel application: it decides what to answer.
type site struct{ url, token string }

type incoming struct {
	ID   string `json:"id"`
	From string `json:"from"`
	Text string `json:"text"`
}

func (s *site) ask(ctx context.Context, message incoming) (string, error) {
	if s.url == "" {
		return "", nil
	}
	ctx, cancel := context.WithTimeout(ctx, 20*time.Second)
	defer cancel()

	body, err := json.Marshal(message)
	if err != nil {
		return "", err
	}
	request, err := http.NewRequestWithContext(ctx, http.MethodPost, s.url, bytes.NewReader(body))
	if err != nil {
		return "", err
	}
	request.Header.Set("Authorization", "Bearer "+s.token)
	request.Header.Set("Content-Type", "application/json")
	request.Header.Set("Accept", "application/json")

	response, err := http.DefaultClient.Do(request)
	if err != nil {
		return "", err
	}
	defer response.Body.Close()
	if response.StatusCode != http.StatusOK {
		return "", fmt.Errorf("site answered %d", response.StatusCode)
	}
	var out struct{ Reply string }
	err = json.NewDecoder(io.LimitReader(response.Body, 64<<10)).Decode(&out)
	return out.Reply, err
}
