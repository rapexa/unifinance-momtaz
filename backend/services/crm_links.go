package services

import (
	"context"
	"crypto/rand"
	"errors"
	"net/url"
	"regexp"
	"strings"

	"github.com/soheilsshh/unifinance-momtaz/models"
	"gorm.io/gorm"
)

// Smart link builder: short tracked links (momtazisho.ir/go/<code>) for every kind of campaign.
// The website resolves the code here, counts the click and forwards the visitor to the target with
// src/campaign/lk attached; forms then send lk back so the lead is counted for the link.

var (
	ErrCrmLinkTitle  = errors.New("عنوان لینک را وارد کنید")
	ErrCrmLinkCode   = errors.New("کد لینک فقط حروف انگلیسی، عدد، خط تیره و زیرخط (۲ تا ۴۰ کاراکتر) است")
	ErrCrmLinkTaken  = errors.New("این کد لینک قبلاً ساخته شده است")
	ErrCrmLinkTarget = errors.New("آدرس مقصد باید با https:// شروع شود")
	ErrCrmLinkPhone  = errors.New("شماره معرف درست نیست")
)

// SiteURL and AppURL are the public addresses the default link targets point to.
const (
	SiteURL = "https://momtazisho.ir"
	AppURL  = "https://moshavere.momtazisho.ir"
)

// CrmLinkPurpose is one kind of link Momtaz asked for, with where it goes by default.
type CrmLinkPurpose struct {
	Key    string `json:"key"`
	Label  string `json:"label"`
	Target string `json:"target"`
	Hint   string `json:"hint"`
}

// CrmLinkPurposes lists the link kinds in the order the builder shows them.
var CrmLinkPurposes = []CrmLinkPurpose{
	{"lead", "جذب لید (دریافت مشاوره)", SiteURL + "/moshavere/", "صفحه دریافت مشاوره؛ فقط شماره اجباری"},
	{"app", "تبلیغ و دانلود اپ", SiteURL + "/app/", "لندینگ دانلود اپ؛ بازدید، دانلود و ثبت‌نام هر تبلیغ جدا شمرده می‌شود"},
	{"signup_personal", "ثبت‌نام فردی در اپ", AppURL + "/login", "ورود و ثبت‌نام در اپ مشاوره"},
	{"signup_school", "ثبت‌نام مدرسه", SiteURL + "/moshavere/?form=school", "فرم مخصوص مدارس (نام مدرسه و شهر)"},
	{"signup_general", "ثبت‌نام عمومی", SiteURL + "/moshavere/?form=general", "فرم کامل با نام، پایه و رشته"},
	{"renewal", "تمدید طرح", AppURL + "/package", "صفحه طرح‌ها در اپ"},
	{"installment", "پرداخت قسط", SiteURL + "/moshavere/?form=installment", "شماره را می‌گیرد تا لینک پرداخت قسط فرستاده شود"},
	{"event", "همایش / وبینار", SiteURL + "/webinar/", "فهرست وبینارها؛ برای یک وبینار خاص آدرس همان را بگذارید"},
	{"profile", "تکمیل اطلاعات", SiteURL + "/moshavere/?form=profile", "فرم کامل اطلاعات دانش‌آموز"},
	{"survey", "نظرسنجی", SiteURL + "/moshavere/?form=survey", "نظر و پیشنهاد با شماره"},
	{"referral", "معرفی دوستان", SiteURL + "/moshavere/?form=referral", "لینک اختصاصی هر دانش‌آموز برای دعوت دوستانش"},
	{"custom", "آدرس دلخواه", "", "هر صفحه دیگری از سایت یا اپ"},
}

func purposeOf(key string) (CrmLinkPurpose, bool) {
	for _, p := range CrmLinkPurposes {
		if p.Key == key {
			return p, true
		}
	}
	return CrmLinkPurpose{}, false
}

// PurposeLabel returns the Persian name of a link kind.
func PurposeLabel(key string) string {
	if p, ok := purposeOf(key); ok {
		return p.Label
	}
	return key
}

var linkCodeRe = regexp.MustCompile(`^[A-Za-z0-9_-]{2,40}$`)

func randomCode() string {
	const abc = "abcdefghjkmnpqrstuvwxyz23456789"
	b := make([]byte, 6)
	_, _ = rand.Read(b)
	for i := range b {
		b[i] = abc[int(b[i])%len(abc)]
	}
	return string(b)
}

// ownHost reports whether u points at one of our sites, which read src/campaign/lk.
func ownHost(u *url.URL) bool {
	h := strings.ToLower(u.Hostname())
	return h == "momtazisho.ir" || strings.HasSuffix(h, ".momtazisho.ir")
}

// RedirectURL is where /go/<code> sends the visitor: the target plus the tracking parameters.
func RedirectURL(l *models.CrmLink) string {
	u, err := url.Parse(l.Target)
	if err != nil || u.Host == "" {
		return SiteURL + "/moshavere/?lk=" + url.QueryEscape(l.Code)
	}
	q := u.Query()
	if ownHost(u) {
		if l.Source != "" {
			q.Set("src", l.Source)
		}
		if l.Campaign != "" {
			q.Set("campaign", l.Campaign)
		}
		q.Set("lk", l.Code)
	} else {
		if l.Source != "" {
			q.Set("utm_source", l.Source)
		}
		if l.Campaign != "" {
			q.Set("utm_campaign", l.Campaign)
		}
	}
	u.RawQuery = q.Encode()
	return u.String()
}

// CrmLinkInput is what the builder form sends.
type CrmLinkInput struct {
	Title         string `json:"title"`
	Code          string `json:"code"`
	Purpose       string `json:"purpose"`
	Target        string `json:"target"`
	Source        string `json:"source"`
	Campaign      string `json:"campaign"`
	AssigneeID    *uint  `json:"assignee_id"` // 0 or null = rotation
	ReferrerPhone string `json:"referrer_phone"`
	Active        *bool  `json:"active"`
}

// CrmLinkRow is one link with its results.
type CrmLinkRow struct {
	models.CrmLink
	PurposeLabel string `json:"purpose_label"`
	SourceLabel  string `json:"source_label"`
	URL          string `json:"url"`      // the short link to share
	Redirect     string `json:"redirect"` // where it lands
	Leads        int64  `json:"leads"`
	Won          int64  `json:"won"`
	WonToman     int64  `json:"won_toman"`
}

func (s *CrmService) linkRow(l models.CrmLink, leads, won, toman int64) CrmLinkRow {
	return CrmLinkRow{CrmLink: l, PurposeLabel: PurposeLabel(l.Purpose), SourceLabel: SourceLabel(l.Source),
		URL: SiteURL + "/go/" + l.Code, Redirect: RedirectURL(&l), Leads: leads, Won: won, WonToman: toman}
}

// Links lists the links with clicks, leads and sales. A non-manager (scope) sees the links given to
// them or made by them.
func (s *CrmService) Links(ctx context.Context, scope *uint) ([]CrmLinkRow, error) {
	db := s.db.WithContext(ctx)
	var links []models.CrmLink
	q := db.Order("id DESC")
	if scope != nil {
		q = q.Where("assignee_id = ? OR created_by = ?", *scope, *scope)
	}
	if err := q.Find(&links).Error; err != nil {
		return nil, err
	}
	type agg struct {
		LinkID uint
		Leads  int64
		Won    int64
		Toman  int64
	}
	var rows []agg
	db.Table("crm_contacts AS c").
		Select("c.link_id, COUNT(*) AS leads, SUM(CASE WHEN s.kind = ? THEN 1 ELSE 0 END) AS won, "+
			"COALESCE(SUM(CASE WHEN s.kind = ? THEN c.deal_toman ELSE 0 END),0) AS toman", models.CrmStageWon, models.CrmStageWon).
		Joins("JOIN crm_stages s ON s.id = c.stage_id").
		Where("c.link_id IS NOT NULL").Group("c.link_id").Scan(&rows)
	by := map[uint]agg{}
	for _, r := range rows {
		by[r.LinkID] = r
	}
	out := make([]CrmLinkRow, 0, len(links))
	for _, l := range links {
		a := by[l.ID]
		out = append(out, s.linkRow(l, a.Leads, a.Won, a.Toman))
	}
	return out, nil
}

func (s *CrmService) linkByID(tx *gorm.DB, id uint, scope *uint) (*models.CrmLink, error) {
	var l models.CrmLink
	q := tx.Where("id = ?", id)
	if scope != nil {
		q = q.Where("created_by = ?", *scope)
	}
	if err := q.First(&l).Error; err != nil {
		if errors.Is(err, gorm.ErrRecordNotFound) {
			return nil, ErrCrmNotFound
		}
		return nil, err
	}
	return &l, nil
}

// applyLink validates in onto l. scope (non-manager) always owns the leads of their links.
func (s *CrmService) applyLink(tx *gorm.DB, l *models.CrmLink, in CrmLinkInput, scope *uint) error {
	l.Title = clip(in.Title, 150)
	if l.Title == "" {
		return ErrCrmLinkTitle
	}
	p, ok := purposeOf(in.Purpose)
	if !ok {
		p, _ = purposeOf("lead")
	}
	l.Purpose = p.Key
	target := strings.TrimSpace(in.Target)
	if target == "" {
		target = p.Target
	}
	u, err := url.Parse(target)
	if target == "" || err != nil || u.Scheme != "https" || u.Host == "" {
		return ErrCrmLinkTarget
	}
	l.Target = clip(target, 500)
	if in.Source == "" {
		l.Source = ""
	} else {
		l.Source = NormalizeSource(in.Source)
	}
	if l.Source == "" && p.Key == "referral" {
		l.Source = "referral"
	}
	l.Campaign = clip(in.Campaign, 120)
	l.ReferrerPhone = ""
	if strings.TrimSpace(in.ReferrerPhone) != "" {
		if l.ReferrerPhone = NormalizeIranMobile(in.ReferrerPhone); l.ReferrerPhone == "" {
			return ErrCrmLinkPhone
		}
	}
	switch {
	case scope != nil:
		l.AssigneeID = scope
	case in.AssigneeID != nil && *in.AssigneeID > 0:
		var n int64
		tx.Model(&models.User{}).Where("id = ? AND is_active = ?", *in.AssigneeID, true).Count(&n)
		if n == 0 {
			return ErrCrmBadAssignee
		}
		id := *in.AssigneeID
		l.AssigneeID = &id
	default:
		l.AssigneeID = nil
	}
	if in.Active != nil {
		l.Active = *in.Active
	}
	return nil
}

// CreateLink makes a new link; an empty code gets a random one.
func (s *CrmService) CreateLink(ctx context.Context, in CrmLinkInput, userID, scope *uint) (*CrmLinkRow, error) {
	db := s.db.WithContext(ctx)
	l := models.CrmLink{Active: true, CreatedBy: userID}
	if err := s.applyLink(db, &l, in, scope); err != nil {
		return nil, err
	}
	l.Active = true
	code := strings.TrimSpace(in.Code)
	if code == "" {
		for i := 0; i < 5; i++ {
			code = randomCode()
			var n int64
			db.Model(&models.CrmLink{}).Where("code = ?", code).Count(&n)
			if n == 0 {
				break
			}
		}
	}
	if !linkCodeRe.MatchString(code) {
		return nil, ErrCrmLinkCode
	}
	var n int64
	db.Model(&models.CrmLink{}).Where("code = ?", code).Count(&n)
	if n > 0 {
		return nil, ErrCrmLinkTaken
	}
	l.Code = code
	if err := db.Create(&l).Error; err != nil {
		return nil, err
	}
	row := s.linkRow(l, 0, 0, 0)
	return &row, nil
}

// UpdateLink edits a link; its code stays, because it may already be printed or shared.
func (s *CrmService) UpdateLink(ctx context.Context, id uint, in CrmLinkInput, scope *uint) (*CrmLinkRow, error) {
	db := s.db.WithContext(ctx)
	l, err := s.linkByID(db, id, scope)
	if err != nil {
		return nil, err
	}
	if err := s.applyLink(db, l, in, scope); err != nil {
		return nil, err
	}
	if err := db.Save(l).Error; err != nil {
		return nil, err
	}
	row := s.linkRow(*l, 0, 0, 0)
	return &row, nil
}

// DeleteLink removes a link; contacts that came through it keep their file.
func (s *CrmService) DeleteLink(ctx context.Context, id uint, scope *uint) error {
	return s.db.WithContext(ctx).Transaction(func(tx *gorm.DB) error {
		l, err := s.linkByID(tx, id, scope)
		if err != nil {
			return err
		}
		if err := tx.Model(&models.CrmContact{}).Where("link_id = ?", l.ID).Update("link_id", nil).Error; err != nil {
			return err
		}
		return tx.Delete(l).Error
	})
}

// botUA matches link-preview fetchers and scripts, which should not count as clicks. In-app browsers
// (Instagram, Telegram) are people and do count.
var botUA = regexp.MustCompile(`(?i)(googlebot|bingbot|telegrambot|twitterbot|yandex(bot|images)|baiduspider|applebot|duckduckbot|slackbot|discordbot|linkedinbot|bot/|crawl|spider|slurp|facebookexternalhit|curl/|wget/|python-|go-http-client|headlesschrome)|^WhatsApp`)

// Click resolves /go/<code>: it counts a human click and returns where to send the visitor.
// ok is false for an unknown or switched-off link.
func (s *CrmService) Click(ctx context.Context, code, userAgent string) (string, bool) {
	db := s.db.WithContext(ctx)
	var l models.CrmLink
	if !linkCodeRe.MatchString(code) || db.Where("code = ?", code).First(&l).Error != nil || !l.Active {
		return SiteURL + "/", false
	}
	if userAgent != "" && !botUA.MatchString(userAgent) {
		now := s.now()
		db.Model(&models.CrmLink{}).Where("id = ?", l.ID).
			Updates(map[string]any{"clicks": gorm.Expr("clicks + 1"), "last_click_at": now})
	}
	return RedirectURL(&l), true
}

// Download counts a press on an app download button that came through this link.
func (s *CrmService) Download(ctx context.Context, code, userAgent string) bool {
	if !linkCodeRe.MatchString(code) || userAgent == "" || botUA.MatchString(userAgent) {
		return false
	}
	res := s.db.WithContext(ctx).Model(&models.CrmLink{}).Where("code = ?", code).
		UpdateColumn("downloads", gorm.Expr("downloads + 1"))
	return res.Error == nil && res.RowsAffected > 0
}

// linkForIntake finds the link a form submission came through (even a switched-off one, since the
// visitor clicked it while it was on).
func (s *CrmService) linkForIntake(tx *gorm.DB, code string) *models.CrmLink {
	code = strings.TrimSpace(code)
	if !linkCodeRe.MatchString(code) {
		return nil
	}
	var l models.CrmLink
	if tx.Where("code = ?", code).First(&l).Error != nil {
		return nil
	}
	return &l
}
