package services

import (
	"context"
	"crypto/rand"
	"crypto/subtle"
	"encoding/hex"
	"errors"
	"fmt"
	"log"
	"slices"
	"sort"
	"strconv"
	"strings"
	"sync"
	"time"

	"github.com/soheilsshh/unifinance-momtaz/models"
	"gorm.io/gorm"
	"gorm.io/gorm/clause"
)

var (
	ErrCrmNotFound      = errors.New("پرونده یافت نشد")
	ErrCrmDuplicate     = errors.New("این شماره قبلاً ثبت شده است")
	ErrCrmBadStage      = errors.New("مرحله نامعتبر است")
	ErrCrmStageInUse    = errors.New("این مرحله پرونده دارد؛ اول پرونده‌ها را به مرحله دیگری منتقل کنید")
	ErrCrmLastStage     = errors.New("قیف باید دست‌کم یک مرحله «در جریان»، یک «خرید» و یک «عدم خرید» داشته باشد")
	ErrCrmEmptyName     = errors.New("نام را وارد کنید")
	ErrCrmRateLimited   = errors.New("درخواست‌های زیادی ثبت شده است؛ کمی بعد دوباره تلاش کنید")
	ErrCrmBadKey        = errors.New("کلید اتصال نامعتبر است")
	ErrCrmEmptyNote     = errors.New("متن یادداشت خالی است")
	ErrCrmBadAssignee   = errors.New("کارشناس انتخاب‌شده یافت نشد")
	ErrCrmBadLostReason = errors.New("دلیل عدم خرید یافت نشد")
	ErrCrmBadWebinar    = errors.New("فرم وبینار نامعتبر است")
)

// CrmService keeps the sales funnel: contacts from the website and agents, their stage and history.
type CrmService struct {
	db  *gorm.DB
	sms *MelipayamakService

	mu     sync.Mutex
	recent map[string][]time.Time // visitor ip -> submissions in the last hour
	now    func() time.Time
}

func NewCrmService(db *gorm.DB, sms *MelipayamakService) *CrmService {
	return &CrmService{db: db, sms: sms, recent: map[string][]time.Time{}, now: time.Now}
}

// ---------------------------------------------------------------- settings

func (s *CrmService) setting(ctx context.Context, key string) string {
	var row models.AppSetting
	if err := s.db.WithContext(ctx).Where("`key` = ?", key).First(&row).Error; err != nil {
		return ""
	}
	return row.Value
}

func (s *CrmService) setSetting(ctx context.Context, key, value string) error {
	return s.db.WithContext(ctx).Clauses(clause.OnConflict{UpdateAll: true}).
		Create(&models.AppSetting{Key: key, Value: value, UpdatedAt: s.now()}).Error
}

func newKey() string {
	b := make([]byte, 24)
	_, _ = rand.Read(b)
	return hex.EncodeToString(b)
}

// APIKey returns the website connection key, creating one the first time.
func (s *CrmService) APIKey(ctx context.Context) (string, error) {
	if k := s.setting(ctx, models.AppSettingCrmAPIKey); k != "" {
		return k, nil
	}
	k := newKey()
	return k, s.setSetting(ctx, models.AppSettingCrmAPIKey, k)
}

// RotateAPIKey replaces the website connection key; the old one stops working at once.
func (s *CrmService) RotateAPIKey(ctx context.Context) (string, error) {
	k := newKey()
	return k, s.setSetting(ctx, models.AppSettingCrmAPIKey, k)
}

// CheckAPIKey reports whether key matches the stored website connection key.
func (s *CrmService) CheckAPIKey(ctx context.Context, key string) bool {
	stored := s.setting(ctx, models.AppSettingCrmAPIKey)
	return stored != "" && subtle.ConstantTimeCompare([]byte(stored), []byte(strings.TrimSpace(key))) == 1
}

type CrmSettings struct {
	AutoAssign     []uint `json:"auto_assign"`
	SmsBodyID      int    `json:"sms_body_id"`
	NoAnswerBodyID int    `json:"noanswer_body_id"`
	DigestBodyID   int    `json:"digest_body_id"`
	WebinarBodyID  int    `json:"webinar_body_id"`
	// AlertPhones get an SMS for every number left on the site; AlertBodyID is the optional pattern
	// (variables: name, phone, form). Without a pattern the free-text line is used when it is set up.
	AlertPhones []string `json:"alert_phones"`
	AlertBodyID int      `json:"alert_body_id"`
	AlertTextOK bool     `json:"alert_text_ok"` // read-only: free-text line available
}

func (s *CrmService) Settings(ctx context.Context) CrmSettings {
	out := CrmSettings{AutoAssign: []uint{}}
	for _, p := range strings.Split(s.setting(ctx, models.AppSettingCrmAutoAssign), ",") {
		if id, err := strconv.ParseUint(strings.TrimSpace(p), 10, 64); err == nil && id > 0 {
			out.AutoAssign = append(out.AutoAssign, uint(id))
		}
	}
	out.SmsBodyID, _ = strconv.Atoi(s.setting(ctx, models.AppSettingCrmSmsBodyID))
	out.NoAnswerBodyID, _ = strconv.Atoi(s.setting(ctx, models.AppSettingCrmNoAnswerBodyID))
	out.DigestBodyID, _ = strconv.Atoi(s.setting(ctx, models.AppSettingCrmDigestBodyID))
	out.WebinarBodyID, _ = strconv.Atoi(s.setting(ctx, models.AppSettingCrmWebinarBodyID))
	out.AlertBodyID, _ = strconv.Atoi(s.setting(ctx, models.AppSettingCrmAlertBodyID))
	out.AlertPhones = []string{}
	for _, p := range strings.Split(s.setting(ctx, models.AppSettingCrmAlertPhones), ",") {
		if p = strings.TrimSpace(p); p != "" {
			out.AlertPhones = append(out.AlertPhones, p)
		}
	}
	out.AlertTextOK = s.sms != nil && s.sms.CanSendText()
	return out
}

func (s *CrmService) SaveSettings(ctx context.Context, in CrmSettings) error {
	ids := make([]string, 0, len(in.AutoAssign))
	for _, id := range in.AutoAssign {
		var n int64
		s.db.WithContext(ctx).Model(&models.User{}).Where("id = ? AND is_active = ?", id, true).Count(&n)
		if n == 0 {
			return ErrCrmBadAssignee
		}
		ids = append(ids, strconv.FormatUint(uint64(id), 10))
	}
	if err := s.setSetting(ctx, models.AppSettingCrmAutoAssign, strings.Join(ids, ",")); err != nil {
		return err
	}
	phones := make([]string, 0, len(in.AlertPhones))
	for _, p := range in.AlertPhones {
		if strings.TrimSpace(p) == "" {
			continue
		}
		n := NormalizeIranMobile(p)
		if n == "" {
			return ErrLeadInvalidPhone
		}
		if !slices.Contains(phones, n) && len(phones) < 5 {
			phones = append(phones, n)
		}
	}
	if err := s.setSetting(ctx, models.AppSettingCrmAlertPhones, strings.Join(phones, ",")); err != nil {
		return err
	}
	for key, v := range map[string]int{
		models.AppSettingCrmSmsBodyID:      in.SmsBodyID,
		models.AppSettingCrmNoAnswerBodyID: in.NoAnswerBodyID,
		models.AppSettingCrmDigestBodyID:   in.DigestBodyID,
		models.AppSettingCrmWebinarBodyID:  in.WebinarBodyID,
		models.AppSettingCrmAlertBodyID:    in.AlertBodyID,
	} {
		if v < 0 {
			v = 0
		}
		if err := s.setSetting(ctx, key, strconv.Itoa(v)); err != nil {
			return err
		}
	}
	return nil
}

// nextAssignee hands new contacts to the configured agents in turn.
func (s *CrmService) nextAssignee(ctx context.Context, tx *gorm.DB) *uint {
	ids := s.Settings(ctx).AutoAssign
	if len(ids) == 0 {
		return nil
	}
	i, _ := strconv.Atoi(s.setting(ctx, models.AppSettingCrmAssignNext))
	if i < 0 || i >= len(ids) {
		i = 0
	}
	id := ids[i]
	_ = tx.Clauses(clause.OnConflict{UpdateAll: true}).
		Create(&models.AppSetting{Key: models.AppSettingCrmAssignNext, Value: strconv.Itoa((i + 1) % len(ids)), UpdatedAt: s.now()}).Error
	return &id
}

// ---------------------------------------------------------------- stages

func (s *CrmService) Stages(ctx context.Context) ([]models.CrmStage, error) {
	var out []models.CrmStage
	err := s.db.WithContext(ctx).Order("position, id").Find(&out).Error
	return out, err
}

func (s *CrmService) stage(tx *gorm.DB, id uint) (*models.CrmStage, error) {
	var st models.CrmStage
	if err := tx.First(&st, id).Error; err != nil {
		if errors.Is(err, gorm.ErrRecordNotFound) {
			return nil, ErrCrmBadStage
		}
		return nil, err
	}
	return &st, nil
}

// firstStage is where new contacts start: the first "in progress" column.
func (s *CrmService) firstStage(tx *gorm.DB, kind models.CrmStageKind) (*models.CrmStage, error) {
	var st models.CrmStage
	if err := tx.Where("kind = ?", kind).Order("position, id").First(&st).Error; err != nil {
		if errors.Is(err, gorm.ErrRecordNotFound) {
			return nil, ErrCrmBadStage
		}
		return nil, err
	}
	return &st, nil
}

func validKind(k models.CrmStageKind) bool {
	return k == models.CrmStageOpen || k == models.CrmStageWon || k == models.CrmStageLost
}

func (s *CrmService) CreateStage(ctx context.Context, name string, kind models.CrmStageKind, color string) (*models.CrmStage, error) {
	name = clip(name, 80)
	if name == "" {
		return nil, ErrCrmEmptyName
	}
	if !validKind(kind) {
		kind = models.CrmStageOpen
	}
	var maxPos int
	s.db.WithContext(ctx).Model(&models.CrmStage{}).Select("COALESCE(MAX(position),0)").Scan(&maxPos)
	st := models.CrmStage{Name: name, Kind: kind, Color: clip(color, 20), Position: maxPos + 1}
	return &st, s.db.WithContext(ctx).Create(&st).Error
}

func (s *CrmService) kindCount(tx *gorm.DB, kind models.CrmStageKind, except uint) int64 {
	var n int64
	tx.Model(&models.CrmStage{}).Where("kind = ? AND id <> ?", kind, except).Count(&n)
	return n
}

func (s *CrmService) UpdateStage(ctx context.Context, id uint, name string, kind models.CrmStageKind, color string) (*models.CrmStage, error) {
	db := s.db.WithContext(ctx)
	st, err := s.stage(db, id)
	if err != nil {
		return nil, err
	}
	if name = clip(name, 80); name == "" {
		return nil, ErrCrmEmptyName
	}
	if !validKind(kind) {
		kind = st.Kind
	}
	if kind != st.Kind && s.kindCount(db, st.Kind, st.ID) == 0 {
		return nil, ErrCrmLastStage
	}
	st.Name, st.Kind, st.Color = name, kind, clip(color, 20)
	return st, db.Save(st).Error
}

func (s *CrmService) DeleteStage(ctx context.Context, id uint) error {
	db := s.db.WithContext(ctx)
	st, err := s.stage(db, id)
	if err != nil {
		return err
	}
	var n int64
	db.Model(&models.CrmContact{}).Where("stage_id = ?", id).Count(&n)
	if n > 0 {
		return ErrCrmStageInUse
	}
	if s.kindCount(db, st.Kind, st.ID) == 0 {
		return ErrCrmLastStage
	}
	return db.Delete(&models.CrmStage{}, id).Error
}

// ReorderStages sets column order to the given ids (any id not listed keeps its place after them).
func (s *CrmService) ReorderStages(ctx context.Context, ids []uint) error {
	return s.db.WithContext(ctx).Transaction(func(tx *gorm.DB) error {
		for i, id := range ids {
			if err := tx.Model(&models.CrmStage{}).Where("id = ?", id).Update("position", i+1).Error; err != nil {
				return err
			}
		}
		return nil
	})
}

// ---------------------------------------------------------------- lost reasons

func (s *CrmService) LostReasons(ctx context.Context) ([]models.CrmLostReason, error) {
	var out []models.CrmLostReason
	err := s.db.WithContext(ctx).Order("position, id").Find(&out).Error
	return out, err
}

func (s *CrmService) SaveLostReason(ctx context.Context, id uint, name string, active bool) (*models.CrmLostReason, error) {
	db := s.db.WithContext(ctx)
	if name = clip(name, 120); name == "" {
		return nil, ErrCrmEmptyName
	}
	var r models.CrmLostReason
	if id > 0 {
		if err := db.First(&r, id).Error; err != nil {
			return nil, ErrCrmBadLostReason
		}
	} else {
		var maxPos int
		db.Model(&models.CrmLostReason{}).Select("COALESCE(MAX(position),0)").Scan(&maxPos)
		r.Position = maxPos + 1
	}
	r.Name, r.Active = name, active
	return &r, db.Save(&r).Error
}

// ---------------------------------------------------------------- intake

// Intake is one submission from the website (consultation form, popup, test, webinar, shop).
type Intake struct {
	Event      string `json:"event"` // "lead" (default) | "purchase"
	Phone      string `json:"phone"`
	Name       string `json:"name"`
	Audience   string `json:"audience"`
	Grade      string `json:"grade"`
	Field      string `json:"field"`
	Province   string `json:"province"`
	City       string `json:"city"`
	School     string `json:"school"`
	Source     string `json:"source"`
	Campaign   string `json:"campaign"`
	Form       string `json:"form"`
	LandingURL string `json:"landing_url"`
	Referrer   string `json:"referrer"`
	Consent    bool   `json:"consent"`
	Message    string `json:"message"`
	Plan       string `json:"plan"`
	AmountT    int64  `json:"amount_toman"`
	OrderID    string `json:"order_id"`
	Link       string `json:"link"` // smart link code (lk) the visitor arrived with
	VisitorIP  string `json:"visitor_ip"`
}

// allow keeps one visitor to 6 submissions an hour.
func (s *CrmService) allow(ip string) bool {
	if ip == "" {
		return true
	}
	s.mu.Lock()
	defer s.mu.Unlock()
	now := s.now()
	kept := s.recent[ip][:0]
	for _, t := range s.recent[ip] {
		if now.Sub(t) < time.Hour {
			kept = append(kept, t)
		}
	}
	if len(kept) >= 6 {
		s.recent[ip] = kept
		return false
	}
	s.recent[ip] = append(kept, now)
	return true
}

var crmSourceNames = map[string]string{
	"instagram": "اینستاگرام", "ig": "اینستاگرام", "telegram": "تلگرام", "tg": "تلگرام",
	"google": "گوگل", "site": "سایت", "website": "سایت", "ads": "تبلیغات", "referral": "معرفی دوستان",
	"app": "اپ ممتازی‌شو", "rubika": "روبیکا", "eitaa": "ایتا", "bale": "بله", "whatsapp": "واتساپ",
	"sms": "پیامک", "direct": "مستقیم",
}

// NormalizeSource maps utm/src values to a short lowercase key so reports group them.
func NormalizeSource(raw string) string {
	s := strings.ToLower(strings.TrimSpace(raw))
	switch {
	case s == "":
		return "direct"
	case strings.Contains(s, "instagram") || s == "ig" || strings.Contains(s, "اینستا"):
		return "instagram"
	case strings.Contains(s, "telegram") || s == "tg" || strings.Contains(s, "تلگرام") || strings.Contains(s, "t.me"):
		return "telegram"
	case strings.Contains(s, "google") || strings.Contains(s, "گوگل"):
		return "google"
	case strings.Contains(s, "rubika"):
		return "rubika"
	case strings.Contains(s, "eitaa"):
		return "eitaa"
	case strings.Contains(s, "whatsapp") || strings.Contains(s, "wa.me"):
		return "whatsapp"
	}
	return clip(s, 40)
}

// SourceLabel returns the Persian name of a source key.
func SourceLabel(key string) string {
	if v, ok := crmSourceNames[key]; ok {
		return v
	}
	return key
}

func fill(dst *string, v string, n int) {
	if v = clip(v, n); v != "" && *dst == "" {
		*dst = v
	}
}

// profileUpdate writes the education details an app user gave into an existing file, replacing older
// ones, without counting a new request. It reports false when the number has no file yet.
func (s *CrmService) profileUpdate(ctx context.Context, phone string, in Intake) (*models.CrmContact, bool, error) {
	var c models.CrmContact
	found := false
	err := s.db.WithContext(ctx).Transaction(func(tx *gorm.DB) error {
		err := tx.Clauses(clause.Locking{Strength: "UPDATE"}).Where("phone = ?", phone).First(&c).Error
		if errors.Is(err, gorm.ErrRecordNotFound) {
			return nil
		}
		if err != nil {
			return err
		}
		found = true
		parts := []string{}
		for _, f := range []struct {
			dst   *string
			v     string
			n     int
			label string
		}{{&c.Grade, in.Grade, 30, "پایه"}, {&c.Field, in.Field, 30, "رشته"}, {&c.Province, in.Province, 40, "استان"}, {&c.City, in.City, 60, "شهر"}, {&c.School, in.School, 120, "مدرسه"}} {
			if v := clip(f.v, f.n); v != "" && v != *f.dst {
				*f.dst = v
				parts = append(parts, f.label+": "+v)
			}
		}
		fill(&c.Name, in.Name, 150)
		if len(parts) == 0 {
			return nil
		}
		if err := tx.Save(&c).Error; err != nil {
			return err
		}
		return tx.Create(&models.CrmActivity{ContactID: c.ID, Kind: "EDIT", Text: "پروفایل اپ: " + strings.Join(parts, "، "), CreatedAt: s.now()}).Error
	})
	if err != nil || !found {
		return nil, false, err
	}
	return &c, true, nil
}

// Submit records a website submission: a new file for a new number, or a new line in the
// existing file of a known number. It returns the contact and whether it was new.
func (s *CrmService) Submit(ctx context.Context, in Intake) (*models.CrmContact, bool, error) {
	phone := NormalizeIranMobile(in.Phone)
	if phone == "" {
		return nil, false, ErrLeadInvalidPhone
	}
	if !s.allow(in.VisitorIP) {
		return nil, false, ErrCrmRateLimited
	}
	if in.Event == "profile" {
		// The app reports grade and field once the student fills in the profile, after sign-up.
		if c, ok, err := s.profileUpdate(ctx, phone, in); ok || err != nil {
			return c, false, err
		}
		in.Event = "" // no file yet: the sign-up never arrived, so this counts as one
	}
	purchase := in.Event == "purchase"
	src := NormalizeSource(in.Source)
	form := clip(in.Form, 80)
	if form == "" {
		form = "فرم سایت"
	}
	var c models.CrmContact
	created := false
	err := s.db.WithContext(ctx).Transaction(func(tx *gorm.DB) error {
		now := s.now()
		link := s.linkForIntake(tx, in.Link)
		err := tx.Clauses(clause.Locking{Strength: "UPDATE"}).Where("phone = ?", phone).First(&c).Error
		switch {
		case errors.Is(err, gorm.ErrRecordNotFound):
			first, err := s.firstStage(tx, models.CrmStageOpen)
			if err != nil {
				return err
			}
			c = models.CrmContact{Phone: phone, Source: src, Campaign: clip(in.Campaign, 120), Form: form,
				LandingURL: clip(in.LandingURL, 255), Referrer: clip(in.Referrer, 255),
				StageID: first.ID, ReachedPos: first.Position, StageChangedAt: now, Requests: 0, LastRequestAt: now,
				NextFollowUpAt: &now} // a new request waits for its first call
			if link != nil {
				if strings.TrimSpace(in.Source) == "" && link.Source != "" {
					c.Source = link.Source
				}
				if c.Campaign == "" {
					c.Campaign = link.Campaign
				}
				c.AssigneeID = link.AssigneeID
			}
			if c.AssigneeID == nil {
				c.AssigneeID = s.nextAssignee(ctx, tx)
			}
			created = true
		case err != nil:
			return err
		}
		if link != nil && c.LinkID == nil {
			c.LinkID = &link.ID
		}
		fill(&c.Name, in.Name, 150)
		if a := strings.ToUpper(strings.TrimSpace(in.Audience)); (a == "STUDENT" || a == "PARENT") && c.Audience == "" {
			c.Audience = a
		}
		fill(&c.Grade, in.Grade, 30)
		fill(&c.Field, in.Field, 30)
		fill(&c.Province, in.Province, 40)
		fill(&c.City, in.City, 60)
		fill(&c.School, in.School, 120)
		fill(&c.InterestedPlan, in.Plan, 150)
		if in.Consent {
			c.Consent = true
		}
		c.Requests++
		c.LastRequestAt = now
		text := fmt.Sprintf("ثبت از «%s»", form)
		if strings.TrimSpace(in.Source) != "" || created {
			shown := src
			if created {
				shown = c.Source
			}
			text += " — منبع: " + SourceLabel(shown)
		}
		if link != nil {
			text += " — لینک «" + link.Title + "»"
			if link.ReferrerPhone != "" && link.ReferrerPhone != phone {
				text += " — معرف: " + link.ReferrerPhone
			}
		}
		if !created {
			text = "درخواست دوباره: " + text
		}
		if m := clip(in.Message, 1000); m != "" {
			text += "\n" + m
		}
		if created {
			// Our own students also leave their number in the app; say so, so the file is not mixed up with a new buyer.
			if m, ok := s.StudentsByPhones(ctx, []string{phone})[phone]; ok {
				who := map[string]string{"student": "دانش‌آموز", "father": "پدرِ", "mother": "مادرِ"}[m.As]
				text += "\n(این شماره مال " + who + " ثبت‌شده «" + m.Name + "» است)"
			}
		}
		kind := "SUBMIT"
		if in.Event == "abandoned" {
			// Started paying in the app and stopped: hot, call today unless they already bought.
			text = "خرید ناتمام در اپ: " + clip(in.Plan, 150)
			if in.AmountT > 0 {
				text += fmt.Sprintf(" — %s تومان", groupThousands(in.AmountT))
				if c.DealToman == 0 {
					c.DealToman = in.AmountT
				}
			}
			if in.OrderID != "" {
				text += " — سفارش " + clip(in.OrderID, 40)
			}
			if st, err := s.stage(tx, c.StageID); err == nil && st.Kind != models.CrmStageWon {
				c.NextFollowUpAt = &now
			}
		}
		if purchase {
			kind = "PURCHASE"
			text = fmt.Sprintf("خرید از سایت: %s", clip(in.Plan, 150))
			if in.AmountT > 0 {
				text += fmt.Sprintf(" — %s تومان", groupThousands(in.AmountT))
				c.DealToman = in.AmountT
			}
			if in.OrderID != "" {
				text += " — سفارش " + clip(in.OrderID, 40)
			}
			won, err := s.firstStage(tx, models.CrmStageWon)
			if err != nil {
				return err
			}
			if c.StageID != won.ID {
				c.StageID, c.StageChangedAt, c.LostReasonID = won.ID, now, nil
				if won.Position > c.ReachedPos {
					c.ReachedPos = won.Position
				}
			}
		} else if !created {
			// Someone who had given up and asks again is hot: back to the first column.
			if st, err := s.stage(tx, c.StageID); err == nil && st.Kind == models.CrmStageLost {
				if first, err := s.firstStage(tx, models.CrmStageOpen); err == nil {
					c.StageID, c.StageChangedAt, c.LostReasonID = first.ID, now, nil
					c.NextFollowUpAt = &now
					text += "\n(از «" + st.Name + "» به «" + first.Name + "» برگشت)"
				}
			}
		}
		if err := tx.Save(&c).Error; err != nil {
			return err
		}
		return tx.Create(&models.CrmActivity{ContactID: c.ID, Kind: kind, Text: text, CreatedAt: now}).Error
	})
	if err != nil {
		return nil, false, err
	}
	if !purchase && in.Event != "abandoned" {
		s.alertManagers(ctx, &c, form, created)
	}
	if created && !purchase {
		if body := s.Settings(ctx).SmsBodyID; body > 0 && s.sms != nil {
			go func(to string) {
				if err := s.sms.SendPattern(to, body, nil); err != nil {
					log.Printf("crm: confirmation sms to %s: %v", to, err)
				}
			}(phone)
		}
	}
	return &c, created, nil
}

// alertManagers texts the configured managers about a number left on the site.
func (s *CrmService) alertManagers(ctx context.Context, c *models.CrmContact, form string, created bool) {
	set := s.Settings(ctx)
	if s.sms == nil || len(set.AlertPhones) == 0 || (set.AlertBodyID == 0 && !set.AlertTextOK) {
		return
	}
	name := strings.TrimSpace(c.Name)
	if name == "" {
		name = "بدون نام"
	}
	text := fmt.Sprintf("شماره جدید در سایت ممتازی‌شو\n%s — %s\nفرم: %s", name, c.Phone, form)
	if !created {
		text = fmt.Sprintf("درخواست دوباره در سایت ممتازی‌شو\n%s — %s\nفرم: %s", name, c.Phone, form)
	}
	for _, to := range set.AlertPhones {
		go func(to string) {
			var err error
			if set.AlertBodyID > 0 {
				err = s.sms.SendPattern(to, set.AlertBodyID, []string{clip(name, 30), c.Phone, clip(form, 40)})
			} else {
				err = s.sms.SendText(to, text)
			}
			if err != nil {
				log.Printf("crm: lead alert sms: %v", err)
			}
		}(to)
	}
}

func groupThousands(n int64) string {
	str := strconv.FormatInt(n, 10)
	var b strings.Builder
	for i, r := range str {
		if i > 0 && (len(str)-i)%3 == 0 {
			b.WriteByte(',')
		}
		b.WriteRune(r)
	}
	return b.String()
}

// ---------------------------------------------------------------- contacts

type CrmFilter struct {
	StageID    uint
	Source     string
	AssigneeID *uint
	Scope      *uint // non-admins: only their own and unassigned contacts
	Query      string
	Due        bool // follow-up time has come
	Limit      int
}

func (s *CrmService) scoped(q *gorm.DB, f CrmFilter) *gorm.DB {
	if f.Scope != nil {
		q = q.Where("(assignee_id = ? OR assignee_id IS NULL)", *f.Scope)
	}
	if f.StageID > 0 {
		q = q.Where("stage_id = ?", f.StageID)
	}
	if f.Source != "" {
		q = q.Where("source = ?", f.Source)
	}
	if f.AssigneeID != nil {
		if *f.AssigneeID == 0 {
			q = q.Where("assignee_id IS NULL")
		} else {
			q = q.Where("assignee_id = ?", *f.AssigneeID)
		}
	}
	if t := strings.TrimSpace(f.Query); t != "" {
		if d := mobileDigits(t); len(d) >= 4 {
			q = q.Where("phone LIKE ? OR parent_phone LIKE ?", "%"+d+"%", "%"+d+"%")
		} else {
			q = q.Where("name LIKE ? OR city LIKE ? OR school LIKE ?", "%"+t+"%", "%"+t+"%", "%"+t+"%")
		}
	}
	if f.Due {
		q = q.Where("next_follow_up_at IS NOT NULL AND next_follow_up_at <= ?", s.now())
	}
	return q
}

func (s *CrmService) List(ctx context.Context, f CrmFilter) ([]models.CrmContact, int64, error) {
	var total int64
	base := s.scoped(s.db.WithContext(ctx).Model(&models.CrmContact{}), f)
	if err := base.Count(&total).Error; err != nil {
		return nil, 0, err
	}
	if f.Limit <= 0 || f.Limit > 500 {
		f.Limit = 200
	}
	var out []models.CrmContact
	order := "last_request_at DESC, id DESC"
	if f.Due {
		order = "next_follow_up_at ASC"
	}
	err := s.scoped(s.db.WithContext(ctx), f).Order(order).Limit(f.Limit).Find(&out).Error
	return out, total, err
}

// StageCounts returns how many visible contacts each stage holds.
func (s *CrmService) StageCounts(ctx context.Context, f CrmFilter) (map[uint]int64, error) {
	f.StageID = 0
	var rows []struct {
		StageID uint
		N       int64
	}
	err := s.scoped(s.db.WithContext(ctx).Model(&models.CrmContact{}), f).
		Select("stage_id, COUNT(*) AS n").Group("stage_id").Scan(&rows).Error
	out := map[uint]int64{}
	for _, r := range rows {
		out[r.StageID] = r.N
	}
	return out, err
}

func (s *CrmService) Get(ctx context.Context, id uint, scope *uint) (*models.CrmContact, []models.CrmActivity, error) {
	var c models.CrmContact
	q := s.db.WithContext(ctx)
	if scope != nil {
		q = q.Where("(assignee_id = ? OR assignee_id IS NULL)", *scope)
	}
	if err := q.First(&c, id).Error; err != nil {
		if errors.Is(err, gorm.ErrRecordNotFound) {
			return nil, nil, ErrCrmNotFound
		}
		return nil, nil, err
	}
	var acts []models.CrmActivity
	err := s.db.WithContext(ctx).Where("contact_id = ?", id).Order("created_at DESC, id DESC").Limit(200).Find(&acts).Error
	return &c, acts, err
}

// StudentByPhone finds the accounting student with this number, if they are already enrolled.
func (s *CrmService) StudentByPhone(ctx context.Context, phone string) (uint, string) {
	if phone == "" {
		return 0, ""
	}
	var st models.Student
	err := s.db.WithContext(ctx).Where("phone = ? OR father_phone = ? OR mother_phone = ?", phone, phone, phone).
		Order("id DESC").First(&st).Error
	if err != nil {
		return 0, ""
	}
	return st.ID, strings.TrimSpace(st.FirstName + " " + st.LastName)
}

// ContactIDByPhone returns the CRM contact with this number, or 0.
func (s *CrmService) ContactIDByPhone(ctx context.Context, phone string) uint {
	var c models.CrmContact
	if s.db.WithContext(ctx).Select("id").Where("phone = ?", phone).First(&c).Error != nil {
		return 0
	}
	return c.ID
}

// StudentMatch is an enrolled student a CRM number belongs to (the student or a parent).
type StudentMatch struct {
	ID     uint   `json:"id"`
	Name   string `json:"name"`
	Status string `json:"status"`
	As     string `json:"as"` // student | father | mother
}

// StudentsByPhones finds, for each number, the enrolled student it belongs to, so the sales team
// sees "this is already our student" and does not sell to them again or mix up two files.
func (s *CrmService) StudentsByPhones(ctx context.Context, phones []string) map[string]StudentMatch {
	out := map[string]StudentMatch{}
	if len(phones) == 0 {
		return out
	}
	var rows []models.Student
	s.db.WithContext(ctx).Select("id, first_name, last_name, status, phone, father_phone, mother_phone").
		Where("phone IN ? OR father_phone IN ? OR mother_phone IN ?", phones, phones, phones).Order("id DESC").Find(&rows)
	for _, st := range rows {
		name := strings.TrimSpace(st.FirstName + " " + st.LastName)
		for as, p := range map[string]string{"student": st.Phone, "father": st.FatherPhone, "mother": st.MotherPhone} {
			if p == "" {
				continue
			}
			if old, ok := out[p]; ok && (old.Status == string(models.StudentStatusActive) || st.Status != models.StudentStatusActive) {
				continue // keep an active student over an old file
			}
			out[p] = StudentMatch{ID: st.ID, Name: name, Status: string(st.Status), As: as}
		}
	}
	return out
}

// ContactInput is a manual add or an edit; nil fields are left unchanged on edit.
type ContactInput struct {
	Name           *string    `json:"name"`
	Phone          *string    `json:"phone"`
	ParentPhone    *string    `json:"parent_phone"`
	Audience       *string    `json:"audience"`
	Grade          *string    `json:"grade"`
	Field          *string    `json:"field"`
	Province       *string    `json:"province"`
	City           *string    `json:"city"`
	School         *string    `json:"school"`
	Source         *string    `json:"source"`
	Campaign       *string    `json:"campaign"`
	StageID        *uint      `json:"stage_id"`
	LostReasonID   *uint      `json:"lost_reason_id"`
	AssigneeID     *uint      `json:"assignee_id"` // 0 = nobody
	InterestedPlan *string    `json:"interested_plan"`
	DealToman      *int64     `json:"deal_toman"`
	NextFollowUpAt *time.Time `json:"next_follow_up_at"`
	ClearFollowUp  bool       `json:"clear_follow_up"`
	Consent        *bool      `json:"consent"`
	Note           *string    `json:"note"`
}

func set(dst *string, v *string, n int) {
	if v != nil {
		*dst = clip(*v, n)
	}
}

func (s *CrmService) apply(tx *gorm.DB, c *models.CrmContact, in ContactInput, userID *uint) ([]string, error) {
	var lines []string
	if in.Phone != nil {
		p := NormalizeIranMobile(*in.Phone)
		if p == "" {
			return nil, ErrLeadInvalidPhone
		}
		if p != c.Phone {
			var n int64
			tx.Model(&models.CrmContact{}).Where("phone = ? AND id <> ?", p, c.ID).Count(&n)
			if n > 0 {
				return nil, ErrCrmDuplicate
			}
			c.Phone = p
		}
	}
	if in.ParentPhone != nil {
		c.ParentPhone = NormalizeIranMobile(*in.ParentPhone)
		if c.ParentPhone == "" && strings.TrimSpace(*in.ParentPhone) != "" {
			return nil, ErrLeadInvalidPhone
		}
	}
	set(&c.Name, in.Name, 150)
	if in.Audience != nil {
		a := strings.ToUpper(strings.TrimSpace(*in.Audience))
		if a != "STUDENT" && a != "PARENT" {
			a = ""
		}
		c.Audience = a
	}
	set(&c.Grade, in.Grade, 30)
	set(&c.Field, in.Field, 30)
	set(&c.Province, in.Province, 40)
	set(&c.City, in.City, 60)
	set(&c.School, in.School, 120)
	if in.Source != nil {
		c.Source = NormalizeSource(*in.Source)
	}
	set(&c.Campaign, in.Campaign, 120)
	set(&c.InterestedPlan, in.InterestedPlan, 150)
	set(&c.Note, in.Note, 5000)
	if in.DealToman != nil && *in.DealToman >= 0 {
		c.DealToman = *in.DealToman
	}
	if in.Consent != nil {
		c.Consent = *in.Consent
	}
	if in.ClearFollowUp {
		c.NextFollowUpAt = nil
	} else if in.NextFollowUpAt != nil {
		t := *in.NextFollowUpAt
		c.NextFollowUpAt = &t
	}
	if in.AssigneeID != nil {
		var next *uint
		if *in.AssigneeID > 0 {
			var u models.User
			if err := tx.Where("id = ? AND is_active = ?", *in.AssigneeID, true).First(&u).Error; err != nil {
				return nil, ErrCrmBadAssignee
			}
			id := u.ID
			next = &id
			if c.AssigneeID == nil || *c.AssigneeID != id {
				lines = append(lines, "ASSIGN:ارجاع به "+strings.TrimSpace(u.FirstName+" "+u.LastName))
			}
		} else if c.AssigneeID != nil {
			lines = append(lines, "ASSIGN:ارجاع برداشته شد")
		}
		c.AssigneeID = next
	}
	if in.StageID != nil && *in.StageID != c.StageID {
		st, err := s.stage(tx, *in.StageID)
		if err != nil {
			return nil, err
		}
		c.StageID, c.StageChangedAt = st.ID, s.now()
		if st.Kind != models.CrmStageLost && st.Position > c.ReachedPos {
			c.ReachedPos = st.Position
		}
		if st.Kind != models.CrmStageLost {
			c.LostReasonID = nil
		}
		lines = append(lines, "STAGE:انتقال به «"+st.Name+"»")
	}
	if in.LostReasonID != nil {
		if *in.LostReasonID == 0 {
			c.LostReasonID = nil
		} else {
			var r models.CrmLostReason
			if err := tx.First(&r, *in.LostReasonID).Error; err != nil {
				return nil, ErrCrmBadLostReason
			}
			if c.LostReasonID == nil || *c.LostReasonID != r.ID {
				lines = append(lines, "STAGE:دلیل عدم خرید: "+r.Name)
			}
			id := r.ID
			c.LostReasonID = &id
		}
	}
	return lines, nil
}

func (s *CrmService) writeLog(tx *gorm.DB, contactID uint, userID *uint, lines []string) error {
	now := s.now()
	for _, l := range lines {
		kind, text, _ := strings.Cut(l, ":")
		if err := tx.Create(&models.CrmActivity{ContactID: contactID, UserID: userID, Kind: kind, Text: text, CreatedAt: now}).Error; err != nil {
			return err
		}
	}
	return nil
}

// Create adds a contact by hand (an agent's own lead).
func (s *CrmService) Create(ctx context.Context, in ContactInput, userID *uint) (*models.CrmContact, error) {
	if in.Phone == nil || NormalizeIranMobile(*in.Phone) == "" {
		return nil, ErrLeadInvalidPhone
	}
	var c models.CrmContact
	err := s.db.WithContext(ctx).Transaction(func(tx *gorm.DB) error {
		now := s.now()
		var n int64
		tx.Model(&models.CrmContact{}).Where("phone = ?", NormalizeIranMobile(*in.Phone)).Count(&n)
		if n > 0 {
			return ErrCrmDuplicate
		}
		first, err := s.firstStage(tx, models.CrmStageOpen)
		if err != nil {
			return err
		}
		c = models.CrmContact{StageID: first.ID, ReachedPos: first.Position, StageChangedAt: now, Requests: 1,
			LastRequestAt: now, Form: "ثبت دستی", Source: "direct", AssigneeID: userID}
		lines, err := s.apply(tx, &c, in, userID)
		if err != nil {
			return err
		}
		if err := tx.Create(&c).Error; err != nil {
			return err
		}
		return s.writeLog(tx, c.ID, userID, append([]string{"SUBMIT:ثبت دستی — منبع: " + SourceLabel(c.Source)}, lines...))
	})
	if err != nil {
		return nil, err
	}
	return &c, nil
}

// Update edits a contact and writes stage and assignment changes into its history.
func (s *CrmService) Update(ctx context.Context, id uint, in ContactInput, userID, scope *uint) (*models.CrmContact, error) {
	var c models.CrmContact
	err := s.db.WithContext(ctx).Transaction(func(tx *gorm.DB) error {
		q := tx.Clauses(clause.Locking{Strength: "UPDATE"})
		if scope != nil {
			q = q.Where("(assignee_id = ? OR assignee_id IS NULL)", *scope)
		}
		if err := q.First(&c, id).Error; err != nil {
			if errors.Is(err, gorm.ErrRecordNotFound) {
				return ErrCrmNotFound
			}
			return err
		}
		lines, err := s.apply(tx, &c, in, userID)
		if err != nil {
			return err
		}
		if err := tx.Save(&c).Error; err != nil {
			return err
		}
		return s.writeLog(tx, c.ID, userID, lines)
	})
	if err != nil {
		return nil, err
	}
	return &c, nil
}

// AddNote writes a call result or a note into a contact's history.
func (s *CrmService) AddNote(ctx context.Context, id uint, kind, text string, userID, scope *uint) (*models.CrmActivity, error) {
	text = clip(text, 3000)
	if text == "" {
		return nil, ErrCrmEmptyNote
	}
	if kind != "CALL" {
		kind = "NOTE"
	}
	c, _, err := s.Get(ctx, id, scope)
	if err != nil {
		return nil, err
	}
	now := s.now()
	a := models.CrmActivity{ContactID: id, UserID: userID, Kind: kind, Text: text, CreatedAt: now}
	return &a, s.db.WithContext(ctx).Transaction(func(tx *gorm.DB) error {
		// A logged call settles the follow-up that was due; the agent sets the next one if needed.
		if kind == "CALL" && c.NextFollowUpAt != nil && !c.NextFollowUpAt.After(now) {
			if err := tx.Model(&models.CrmContact{}).Where("id = ?", id).Update("next_follow_up_at", nil).Error; err != nil {
				return err
			}
		}
		return tx.Create(&a).Error
	})
}

func (s *CrmService) Delete(ctx context.Context, id uint) error {
	return s.db.WithContext(ctx).Transaction(func(tx *gorm.DB) error {
		res := tx.Delete(&models.CrmContact{}, id)
		if res.Error != nil {
			return res.Error
		}
		if res.RowsAffected == 0 {
			return ErrCrmNotFound
		}
		return tx.Where("contact_id = ?", id).Delete(&models.CrmActivity{}).Error
	})
}

// ---------------------------------------------------------------- reports

type CrmCount struct {
	Key   string `json:"key"`
	Label string `json:"label"`
	Total int64  `json:"total"`
	Won   int64  `json:"won"`
}

type CrmFunnelStep struct {
	StageID uint   `json:"stage_id"`
	Name    string `json:"name"`
	Kind    string `json:"kind"`
	Reached int64  `json:"reached"` // contacts that got at least this far
	Now     int64  `json:"now"`     // contacts sitting in this stage now
}

type CrmAgentRow struct {
	UserID  uint   `json:"user_id"`
	Name    string `json:"name"`
	Total   int64  `json:"total"`
	Won     int64  `json:"won"`
	Lost    int64  `json:"lost"`
	Open    int64  `json:"open"`
	Overdue int64  `json:"overdue"`
}

type CrmReport struct {
	Days        int             `json:"days"`
	Total       int64           `json:"total"`
	Won         int64           `json:"won"`
	Lost        int64           `json:"lost"`
	WonToman    int64           `json:"won_toman"`
	Today       int64           `json:"today"`
	Overdue     int64           `json:"overdue"`
	Unassigned  int64           `json:"unassigned"`
	Funnel      []CrmFunnelStep `json:"funnel"`
	Sources     []CrmCount      `json:"sources"`
	Forms       []CrmCount      `json:"forms"`
	LostReasons []CrmCount      `json:"lost_reasons"`
	Agents      []CrmAgentRow   `json:"agents"`
	Daily       []CrmCount      `json:"daily"` // key = YYYY-MM-DD (Tehran)
}

// Report summarises contacts that arrived in the last `days` days.
func (s *CrmService) Report(ctx context.Context, days int, scope *uint) (*CrmReport, error) {
	if days <= 0 || days > 3650 {
		days = 30
	}
	now := s.now()
	since := now.AddDate(0, 0, -days)
	db := s.db.WithContext(ctx)
	stages, err := s.Stages(ctx)
	if err != nil {
		return nil, err
	}
	kind := map[uint]models.CrmStageKind{}
	for _, st := range stages {
		kind[st.ID] = st.Kind
	}
	var list []models.CrmContact
	q := db.Where("created_at >= ?", since)
	if scope != nil {
		q = q.Where("(assignee_id = ? OR assignee_id IS NULL)", *scope)
	}
	if err := q.Find(&list).Error; err != nil {
		return nil, err
	}
	r := &CrmReport{Days: days}
	src := map[string]*CrmCount{}
	forms := map[string]*CrmCount{}
	lost := map[uint]int64{}
	agents := map[uint]*CrmAgentRow{}
	daily := map[string]int64{}
	reachedAt := map[int]int64{}
	nowIn := map[uint]int64{}
	todayKey := now.In(tehran).Format("2006-01-02")
	for _, c := range list {
		r.Total++
		k := kind[c.StageID]
		won := k == models.CrmStageWon
		if won {
			r.Won++
			r.WonToman += c.DealToman
		}
		if k == models.CrmStageLost {
			r.Lost++
			if c.LostReasonID != nil {
				lost[*c.LostReasonID]++
			} else {
				lost[0]++
			}
		}
		overdue := k == models.CrmStageOpen && c.NextFollowUpAt != nil && !c.NextFollowUpAt.After(now)
		if overdue {
			r.Overdue++
		}
		day := c.CreatedAt.In(tehran).Format("2006-01-02")
		daily[day]++
		if day == todayKey {
			r.Today++
		}
		if src[c.Source] == nil {
			src[c.Source] = &CrmCount{Key: c.Source, Label: SourceLabel(c.Source)}
		}
		src[c.Source].Total++
		if forms[c.Form] == nil {
			forms[c.Form] = &CrmCount{Key: c.Form, Label: c.Form}
		}
		forms[c.Form].Total++
		if won {
			src[c.Source].Won++
			forms[c.Form].Won++
		}
		reachedAt[c.ReachedPos]++
		nowIn[c.StageID]++
		if c.AssigneeID == nil {
			r.Unassigned++
			continue
		}
		a := agents[*c.AssigneeID]
		if a == nil {
			a = &CrmAgentRow{UserID: *c.AssigneeID}
			agents[*c.AssigneeID] = a
		}
		a.Total++
		switch k {
		case models.CrmStageWon:
			a.Won++
		case models.CrmStageLost:
			a.Lost++
		default:
			a.Open++
		}
		if overdue {
			a.Overdue++
		}
	}
	for _, st := range stages {
		step := CrmFunnelStep{StageID: st.ID, Name: st.Name, Kind: string(st.Kind), Now: nowIn[st.ID]}
		if st.Kind != models.CrmStageLost {
			for pos, n := range reachedAt {
				if pos >= st.Position {
					step.Reached += n
				}
			}
		} else {
			step.Reached = nowIn[st.ID]
		}
		r.Funnel = append(r.Funnel, step)
	}
	for _, v := range src {
		r.Sources = append(r.Sources, *v)
	}
	for _, v := range forms {
		r.Forms = append(r.Forms, *v)
	}
	reasons, _ := s.LostReasons(ctx)
	names := map[uint]string{0: "ثبت نشده"}
	for _, x := range reasons {
		names[x.ID] = x.Name
	}
	for id, n := range lost {
		r.LostReasons = append(r.LostReasons, CrmCount{Key: strconv.FormatUint(uint64(id), 10), Label: names[id], Total: n})
	}
	if len(agents) > 0 {
		ids := make([]uint, 0, len(agents))
		for id := range agents {
			ids = append(ids, id)
		}
		var users []models.User
		db.Where("id IN ?", ids).Find(&users)
		for _, u := range users {
			agents[u.ID].Name = strings.TrimSpace(u.FirstName + " " + u.LastName)
		}
		for _, a := range agents {
			r.Agents = append(r.Agents, *a)
		}
	}
	for i := days - 1; i >= 0; i-- {
		k := now.In(tehran).AddDate(0, 0, -i).Format("2006-01-02")
		r.Daily = append(r.Daily, CrmCount{Key: k, Total: daily[k]})
	}
	byTotal := func(x []CrmCount) {
		sort.Slice(x, func(i, j int) bool {
			return x[i].Total > x[j].Total || (x[i].Total == x[j].Total && x[i].Label < x[j].Label)
		})
	}
	byTotal(r.Sources)
	byTotal(r.Forms)
	byTotal(r.LostReasons)
	sort.Slice(r.Agents, func(i, j int) bool { return r.Agents[i].Total > r.Agents[j].Total })
	return r, nil
}

// Agents lists active users who can be assigned contacts.
func (s *CrmService) Agents(ctx context.Context) ([]CrmAgent, error) {
	var users []models.User
	if err := s.db.WithContext(ctx).Where("is_active = ?", true).Order("first_name, last_name").Find(&users).Error; err != nil {
		return nil, err
	}
	out := make([]CrmAgent, len(users))
	for i, u := range users {
		out[i] = CrmAgent{ID: u.ID, Name: strings.TrimSpace(u.FirstName + " " + u.LastName)}
	}
	return out, nil
}

type CrmAgent struct {
	ID   uint   `json:"id"`
	Name string `json:"name"`
}
