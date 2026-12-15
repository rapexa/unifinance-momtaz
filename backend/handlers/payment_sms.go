package handlers

import (
	"fmt"
	"net/http"
	"strconv"
	"strings"
	"time"

	"github.com/gin-gonic/gin"
	"github.com/soheilsshh/unifinance-momtaz/models"
	"github.com/soheilsshh/unifinance-momtaz/services"
	"gorm.io/gorm"
)

// payLinkBodyKey holds the Melipayamak pattern used to text payment links. Free text with a link
// is often refused or does not reach numbers that block promotional texts; an approved pattern does.
const payLinkBodyKey = "pay_link_body_id"

// WithSMS lets the handler text payment links to students and parents.
func (h *PaymentHandler) WithSMS(sms *services.MelipayamakService, db *gorm.DB) *PaymentHandler {
	h.sms, h.db = sms, db
	return h
}

func (h *PaymentHandler) payLinkBody(c *gin.Context) int {
	var st models.AppSetting
	if h.db.WithContext(c.Request.Context()).Where("`key` = ?", payLinkBodyKey).First(&st).Error != nil {
		return 0
	}
	n, _ := strconv.Atoi(strings.TrimSpace(st.Value))
	return n
}

func payLink(id uint) string { return fmt.Sprintf("https://mali-momtazisho.ir/pay/%d", id) }

func tomansFa(cents int64) string {
	t := strconv.FormatInt(cents/10, 10)
	var b strings.Builder
	for i, r := range t {
		if i > 0 && (len(t)-i)%3 == 0 {
			b.WriteRune('٬')
		}
		b.WriteRune('۰' + (r - '0'))
	}
	return b.String()
}

func smsReason(err error) string {
	m := err.Error()
	switch {
	case strings.Contains(m, "35"):
		return "این شماره پیامک تبلیغاتی را در مخابرات بسته (لیست سیاه)؛ با الگوی تأییدشده می‌رسد."
	case strings.Contains(m, "not configured"):
		return "پنل پیامک یا خط ارسال تنظیم نشده است."
	default:
		return "ملی پیامک نپذیرفت."
	}
}

// SendLinkSMS handles POST /payments/:id/sms — texts the online payment link to the student and/or
// parents. Body: {"to": ["student","father","mother"]}.
func (h *PaymentHandler) SendLinkSMS(c *gin.Context) {
	if h.sms == nil || !h.sms.IsConfigured() {
		c.JSON(http.StatusBadRequest, gin.H{"error": "پنل پیامک تنظیم نشده است"})
		return
	}
	id, err := strconv.ParseUint(c.Param("id"), 10, 64)
	if err != nil {
		c.JSON(http.StatusBadRequest, gin.H{"error": "شناسه نامعتبر است"})
		return
	}
	var in struct {
		To []string `json:"to"`
	}
	_ = c.ShouldBindJSON(&in)
	p, err := h.service.GetByID(c.Request.Context(), uint(id))
	if err != nil || !h.requirePaymentAccess(c, p) {
		c.JSON(http.StatusNotFound, gin.H{"error": "پرداخت یافت نشد"})
		return
	}
	if p.IsLegacySchoolContractPayment() || p.StudentID == nil {
		c.JSON(http.StatusBadRequest, gin.H{"error": "برای این پرداخت لینک پیامکی نداریم"})
		return
	}
	if p.Status == models.PaymentStatusPaid || p.Status == models.PaymentStatusCancelled {
		c.JSON(http.StatusBadRequest, gin.H{"error": "این پرداخت باز نیست"})
		return
	}
	var st models.Student
	if err := h.db.WithContext(c.Request.Context()).First(&st, *p.StudentID).Error; err != nil {
		c.JSON(http.StatusNotFound, gin.H{"error": "دانش‌آموز یافت نشد"})
		return
	}
	if len(in.To) == 0 {
		in.To = []string{"student"}
	}
	seen := map[string]bool{}
	var phones []string
	for _, t := range in.To {
		ph := ""
		switch t {
		case "student":
			ph = st.Phone
		case "father":
			ph = st.FatherPhone
		case "mother":
			ph = st.MotherPhone
		}
		ph = services.NormalizeIranMobile(ph)
		if ph != "" && !seen[ph] {
			seen[ph] = true
			phones = append(phones, ph)
		}
	}
	if len(phones) == 0 {
		c.JSON(http.StatusBadRequest, gin.H{"error": "شماره موبایل معتبری برای گیرنده‌های انتخابی ثبت نشده"})
		return
	}
	name := strings.TrimSpace(st.FirstName + " " + st.LastName)
	amount := tomansFa(p.AmountCents)
	link := payLink(p.ID)
	body := h.payLinkBody(c)
	if body <= 0 && !h.sms.CanSendText() {
		c.JSON(http.StatusBadRequest, gin.H{"error": "نه الگوی پیامک لینک پرداخت ثبت شده و نه خط ارسال متن آزاد"})
		return
	}
	text := fmt.Sprintf("%s عزیز\nمبلغ %s تومان برای پرداخت آماده است.\nپرداخت آنلاین:\n%s\nممتازی‌شو", name, amount, link)
	type result struct {
		Phone string `json:"phone"`
		OK    bool   `json:"ok"`
		Error string `json:"error,omitempty"`
	}
	out := []result{}
	sent := 0
	for _, ph := range phones {
		var err error
		if body > 0 {
			err = h.sms.SendPattern(ph, body, []string{name, amount, strconv.FormatUint(uint64(p.ID), 10)})
		} else {
			err = h.sms.SendText(ph, text)
		}
		r := result{Phone: ph, OK: err == nil}
		if err != nil {
			r.Error = smsReason(err)
		} else {
			sent++
		}
		out = append(out, r)
		time.Sleep(100 * time.Millisecond)
	}
	code := http.StatusOK
	if sent == 0 {
		code = http.StatusBadGateway
	}
	c.JSON(code, gin.H{"results": out, "sent": sent, "pattern": body > 0, "error": map[bool]string{true: "", false: out[0].Error}[sent > 0]})
}

// LinkSMSSettings handles GET /payments/sms-settings.
func (h *PaymentHandler) LinkSMSSettings(c *gin.Context) {
	c.JSON(http.StatusOK, gin.H{"body_id": h.payLinkBody(c), "can_text": h.sms != nil && h.sms.CanSendText(),
		"pattern_text": "{0} عزیز\nمبلغ {1} تومان برای پرداخت آماده است.\nپرداخت آنلاین:\nmali-momtazisho.ir/pay/{2}\nممتازی‌شو"})
}

// SaveLinkSMSSettings handles PUT /payments/sms-settings {"body_id": 123}.
func (h *PaymentHandler) SaveLinkSMSSettings(c *gin.Context) {
	var in struct {
		BodyID int `json:"body_id"`
	}
	if err := c.ShouldBindJSON(&in); err != nil || in.BodyID < 0 || in.BodyID > 99999999 {
		c.JSON(http.StatusBadRequest, gin.H{"error": "کد الگو عدد است"})
		return
	}
	v := ""
	if in.BodyID > 0 {
		v = strconv.Itoa(in.BodyID)
	}
	if err := h.db.WithContext(c.Request.Context()).Save(&models.AppSetting{Key: payLinkBodyKey, Value: v}).Error; err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{"error": "ذخیره نشد"})
		return
	}
	c.JSON(http.StatusOK, gin.H{"body_id": in.BodyID})
}
