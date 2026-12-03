package services

import (
	"context"
	"fmt"
	"log"
	"strconv"
	"strings"
	"time"

	"github.com/soheilsshh/unifinance-momtaz/models"
	"gorm.io/gorm"
)

// Automatic follow-up: unanswered calls are retried the next morning (with an optional SMS to the
// contact), and every morning each agent gets an SMS with how many follow-ups are waiting.

const noAnswerPrefix = "تماس بی‌پاسخ"

// NoAnswerResult tells the agent what happened after "did not answer".
type NoAnswerResult struct {
	Attempts   int       `json:"attempts"`
	NextAt     time.Time `json:"next_follow_up_at"`
	SmsSent    bool      `json:"sms_sent"`
	SmsEnabled bool      `json:"sms_enabled"`
}

// nextMorning is 10:00 Tehran on the next day.
func nextMorning(now time.Time) time.Time {
	t := now.In(tehran).AddDate(0, 0, 1)
	return time.Date(t.Year(), t.Month(), t.Day(), 10, 0, 0, 0, tehran)
}

// NoAnswer records an unanswered call, schedules the retry for tomorrow morning and, if a pattern is
// set, sends the contact an SMS (only on the first unanswered call, so nobody gets several).
func (s *CrmService) NoAnswer(ctx context.Context, id uint, userID, scope *uint) (*NoAnswerResult, error) {
	c, _, err := s.Get(ctx, id, scope)
	if err != nil {
		return nil, err
	}
	now := s.now()
	var attempts int64
	s.db.WithContext(ctx).Model(&models.CrmActivity{}).
		Where("contact_id = ? AND kind = ? AND text LIKE ?", id, "CALL", noAnswerPrefix+"%").Count(&attempts)
	attempts++
	next := nextMorning(now)
	out := &NoAnswerResult{Attempts: int(attempts), NextAt: next}
	body := s.Settings(ctx).NoAnswerBodyID
	out.SmsEnabled = body > 0 && s.sms != nil
	text := fmt.Sprintf("%s (بار %d) — تماس بعدی فردا صبح", noAnswerPrefix, attempts)
	if out.SmsEnabled && attempts == 1 {
		out.SmsSent = true
		text += " — پیامک «تماس گرفتیم» فرستاده شد"
	}
	err = s.db.WithContext(ctx).Transaction(func(tx *gorm.DB) error {
		if err := tx.Model(&models.CrmContact{}).Where("id = ?", id).Update("next_follow_up_at", next).Error; err != nil {
			return err
		}
		return tx.Create(&models.CrmActivity{ContactID: id, UserID: userID, Kind: "CALL", Text: text, CreatedAt: now}).Error
	})
	if err != nil {
		return nil, err
	}
	if out.SmsSent {
		go func(to string) {
			if err := s.sms.SendPattern(to, body, nil); err != nil {
				log.Printf("crm: no-answer sms to %s: %v", to, err)
			}
		}(c.Phone)
	}
	return out, nil
}

// DueCount is how many follow-ups are due now: the user's own, or all of them for a manager.
func (s *CrmService) DueCount(ctx context.Context, scope *uint) int64 {
	var n int64
	q := s.db.WithContext(ctx).Model(&models.CrmContact{}).
		Joins("JOIN crm_stages s ON s.id = crm_contacts.stage_id").
		Where("s.kind = ? AND crm_contacts.next_follow_up_at IS NOT NULL AND crm_contacts.next_follow_up_at <= ?", models.CrmStageOpen, s.now())
	if scope != nil {
		q = q.Where("crm_contacts.assignee_id = ? OR crm_contacts.assignee_id IS NULL", *scope)
	}
	q.Count(&n)
	return n
}

// RunDigest sends each agent the morning SMS with their due follow-ups, once a day after 9:00 Tehran.
// It returns how many agents were messaged.
func (s *CrmService) RunDigest(ctx context.Context) int {
	body := s.Settings(ctx).DigestBodyID
	if body <= 0 || s.sms == nil {
		return 0
	}
	now := s.now().In(tehran)
	if now.Hour() < 9 || now.Hour() >= 12 {
		return 0
	}
	day := now.Format("2006-01-02")
	if s.setting(ctx, models.AppSettingCrmDigestDay) == day {
		return 0
	}
	if err := s.setSetting(ctx, models.AppSettingCrmDigestDay, day); err != nil {
		return 0
	}
	type row struct {
		AssigneeID uint
		N          int64
	}
	var rows []row
	s.db.WithContext(ctx).Model(&models.CrmContact{}).
		Select("crm_contacts.assignee_id, COUNT(*) AS n").
		Joins("JOIN crm_stages s ON s.id = crm_contacts.stage_id").
		Where("s.kind = ? AND crm_contacts.assignee_id IS NOT NULL AND crm_contacts.next_follow_up_at IS NOT NULL AND crm_contacts.next_follow_up_at <= ?",
			models.CrmStageOpen, s.now()).
		Group("crm_contacts.assignee_id").Scan(&rows)
	sent := 0
	for _, r := range rows {
		var u models.User
		if s.db.WithContext(ctx).Select("id", "phone", "is_active").First(&u, r.AssigneeID).Error != nil || !u.IsActive {
			continue
		}
		phone := NormalizeIranMobile(u.Phone)
		if phone == "" {
			continue
		}
		if err := s.sms.SendPattern(phone, body, []string{strconv.FormatInt(r.N, 10)}); err != nil {
			log.Printf("crm: digest sms to agent %d: %v", u.ID, err)
			continue
		}
		sent++
	}
	return sent
}

const webinarReminderPrefix = "یادآوری وبینار"

// WebinarReminderResult says how many registrants were messaged.
type WebinarReminderResult struct {
	Enabled bool `json:"enabled"`
	Sent    int  `json:"sent"`
	Skipped int  `json:"skipped"`
}

// WebinarReminder sends the webinar pattern to every CRM contact who signed up through the given
// webinar form (the website's «وبینار: <title>»), once per contact: a CALL-free activity marks it.
// Only existing CRM contacts are messaged, so the site key cannot be used to text arbitrary numbers.
func (s *CrmService) WebinarReminder(ctx context.Context, form, title, at string) (*WebinarReminderResult, error) {
	form = clip(strings.TrimSpace(form), 80)
	if !strings.HasPrefix(form, "وبینار: ") {
		return nil, ErrCrmBadWebinar
	}
	body := s.Settings(ctx).WebinarBodyID
	out := &WebinarReminderResult{Enabled: body > 0 && s.sms != nil}
	if !out.Enabled {
		return out, nil
	}
	submitted := "%«" + form + "»%"
	marker := webinarReminderPrefix + " «" + form + "»"
	var contacts []models.CrmContact
	err := s.db.WithContext(ctx).Select("id", "phone").
		Where("id IN (?)", s.db.Model(&models.CrmActivity{}).Select("contact_id").
			Where("kind = ? AND text LIKE ?", "SUBMIT", submitted)).
		Where("id NOT IN (?)", s.db.Model(&models.CrmActivity{}).Select("contact_id").
			Where("kind = ? AND text = ?", "SMS", marker)).
		Limit(1000).Find(&contacts).Error
	if err != nil {
		return nil, err
	}
	params := []string{clip(title, 60), clip(at, 30)}
	for _, c := range contacts {
		if err := s.sms.SendPattern(c.Phone, body, params); err != nil {
			log.Printf("crm: webinar reminder to contact %d: %v", c.ID, err)
			out.Skipped++
			continue
		}
		s.db.WithContext(ctx).Create(&models.CrmActivity{ContactID: c.ID, Kind: "SMS", Text: marker, CreatedAt: s.now()})
		out.Sent++
	}
	return out, nil
}
