package services

import "testing"

func TestNormalizeSource(t *testing.T) {
	cases := map[string]string{
		"":                  "direct",
		"Instagram":         "instagram",
		"ig":                "instagram",
		"l.instagram.com":   "instagram",
		"اینستاگرام":        "instagram",
		"TG":                "telegram",
		"https://t.me/x":    "telegram",
		"www.google.com":    "google",
		"Referral":          "referral",
		"  campaign-yalda ": "campaign-yalda",
	}
	for in, want := range cases {
		if got := NormalizeSource(in); got != want {
			t.Errorf("NormalizeSource(%q) = %q, want %q", in, got, want)
		}
	}
	if SourceLabel("instagram") != "اینستاگرام" || SourceLabel("custom") != "custom" {
		t.Error("SourceLabel")
	}
}
