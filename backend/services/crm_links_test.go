package services

import (
	"testing"
	"time"

	"github.com/soheilsshh/unifinance-momtaz/models"
)

func TestRedirectURL(t *testing.T) {
	cases := []struct {
		link models.CrmLink
		want string
	}{
		{models.CrmLink{Code: "yalda", Target: "https://momtazisho.ir/moshavere/", Source: "instagram", Campaign: "yalda"},
			"https://momtazisho.ir/moshavere/?campaign=yalda&lk=yalda&src=instagram"},
		{models.CrmLink{Code: "sch1", Target: "https://momtazisho.ir/moshavere/?form=school"},
			"https://momtazisho.ir/moshavere/?form=school&lk=sch1"},
		{models.CrmLink{Code: "app", Target: "https://moshavere.momtazisho.ir/login", Source: "sms"},
			"https://moshavere.momtazisho.ir/login?lk=app&src=sms"},
		{models.CrmLink{Code: "ext", Target: "https://porsline.ir/s/abc", Source: "telegram", Campaign: "c1"},
			"https://porsline.ir/s/abc?utm_campaign=c1&utm_source=telegram"},
		{models.CrmLink{Code: "bad", Target: "::"}, "https://momtazisho.ir/moshavere/?lk=bad"},
	}
	for _, c := range cases {
		if got := RedirectURL(&c.link); got != c.want {
			t.Errorf("%s: got %s want %s", c.link.Code, got, c.want)
		}
	}
}

func TestBotUA(t *testing.T) {
	bots := []string{"TelegramBot (like TwitterBot)", "facebookexternalhit/1.1", "WhatsApp/2.23.20.0", "curl/8.4.0", "Mozilla/5.0 (compatible; Googlebot/2.1)"}
	people := []string{
		"Mozilla/5.0 (Linux; Android 13; SM-A536E) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0 Mobile Safari/537.36 Instagram 312.0",
		"Mozilla/5.0 (Linux; Android 12; CUBOT X30) AppleWebKit/537.36 Chrome/119.0 Mobile Safari/537.36",
		"Mozilla/5.0 (iPhone; CPU iPhone OS 17_1 like Mac OS X) AppleWebKit/605.1.15 Mobile/15E148 Telegram-iOS",
	}
	for _, ua := range bots {
		if !botUA.MatchString(ua) {
			t.Errorf("bot not caught: %s", ua)
		}
	}
	for _, ua := range people {
		if botUA.MatchString(ua) {
			t.Errorf("person counted as bot: %s", ua)
		}
	}
}

func TestNextMorning(t *testing.T) {
	// 23:30 Tehran on 1 Dec → 10:00 Tehran on 2 Dec.
	now := time.Date(2026, 12, 1, 20, 0, 0, 0, time.UTC)
	got := nextMorning(now).In(tehran)
	if got.Day() != 2 || got.Hour() != 10 || got.Minute() != 0 {
		t.Fatalf("got %v", got)
	}
}
