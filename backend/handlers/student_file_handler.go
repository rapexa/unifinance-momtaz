package handlers

import (
	"log"
	"net/http"
	"sort"
	"strconv"
	"strings"
	"time"
	"unicode/utf8"

	"github.com/gin-gonic/gin"
	"gorm.io/gorm"

	"github.com/soheilsshh/unifinance-momtaz/models"
	"github.com/soheilsshh/unifinance-momtaz/pkg/jalali"
	"github.com/soheilsshh/unifinance-momtaz/services"
)

// Student files (Momtaz, 1405-09-16): every student's non-financial file — birthday, grade, field,
// province, city, school, plan, advisor, address and the parents — that secretaries fill in under
// the STUDENT_FILES permission, filtered on any field and messaged in groups (STUDENT_SMS).
// The only money here is the registration price (Momtaz, 1405-09-18: «گاهی طبق طرح‌ها عمل نمی‌کنیم»),
// which goes through the same enrollment sync as the students page; payments and balances stay there.

type StudentFileHandler struct {
	db       *gorm.DB
	sms      *services.MelipayamakService
	students *services.StudentService
	payments *services.PaymentService
}

func NewStudentFileHandler(db *gorm.DB, sms *services.MelipayamakService, students *services.StudentService, payments *services.PaymentService) *StudentFileHandler {
	return &StudentFileHandler{db: db, sms: sms, students: students, payments: payments}
}

// StudentFileDoc is one student's file.
type StudentFileDoc struct {
	ID          uint   `json:"id"`
	FirstName   string `json:"first_name"`
	LastName    string `json:"last_name"`
	Phone       string `json:"phone"`
	Status      string `json:"status"`
	BirthMonth  int    `json:"birth_month"`
	BirthDay    int    `json:"birth_day"`
	Grade       string `json:"grade"`
	Field       string `json:"field"`
	Province    string `json:"province"`
	City        string `json:"city"`
	SchoolName  string `json:"school_name"`
	SchoolType  string `json:"school_type"`
	PlanID      *uint  `json:"plan_id"`
	PlanName    string `json:"plan_name"`
	JoinDate    string `json:"join_date"` // YYYY-MM-DD (Gregorian, like the rest of the API)
	AdvisorID   *uint  `json:"advisor_id"`
	AdvisorName string `json:"advisor_name"`
	HomeAddress string `json:"home_address"`
	PostalCode  string `json:"postal_code"`
	FatherName  string `json:"father_name"`
	MotherName  string `json:"mother_name"`
	FatherJob   string `json:"father_job"`
	MotherJob   string `json:"mother_job"`
	FatherPhone string `json:"father_phone"`
	MotherPhone string `json:"mother_phone"`
	// EnrollmentToman is the registration price agreed with this student.
	EnrollmentToman int64    `json:"enrollment_toman"`
	Referrer        string   `json:"referrer"`
	RemovalReason   string   `json:"removal_reason"`
	EndDate         string   `json:"end_date"` // YYYY-MM-DD when the student left
	Missing         []string `json:"missing"`  // required fields still empty
}

func fullName(u *models.User) string {
	if u == nil {
		return ""
	}
	return strings.TrimSpace(u.FirstName + " " + u.LastName)
}

// requiredMissing lists the labels of the required (first block) fields still empty.
func requiredMissing(st *models.Student) []string {
	out := []string{}
	add := func(empty bool, label string) {
		if empty {
			out = append(out, label)
		}
	}
	add(strings.TrimSpace(st.FirstName) == "", "نام")
	add(strings.TrimSpace(st.LastName) == "", "نام خانوادگی")
	add(st.BirthMonth < 1, "ماه تولد")
	add(st.BirthDay < 1, "روز تولد")
	add(st.Field == "", "رشته")
	add(st.Grade == "", "پایه")
	add(st.Province == "", "استان")
	add(st.City == "", "شهر")
	add(strings.TrimSpace(st.SchoolName) == "", "مدرسه")
	add(st.SchoolType == "", "نوع مدرسه")
	add(st.CurrentPlanID == nil, "طرح ثبت‌نامی")
	add(st.JoinDate == nil, "تاریخ ثبت‌نام")
	add(st.AdvisorID == nil, "مشاور")
	add(strings.TrimSpace(st.HomeAddress) == "", "آدرس")
	add(st.PostalCode == "", "کد پستی")
	return out
}

func toFileDoc(st *models.Student) StudentFileDoc {
	d := StudentFileDoc{
		ID: st.ID, FirstName: st.FirstName, LastName: st.LastName, Phone: st.Phone, Status: string(st.Status),
		BirthMonth: st.BirthMonth, BirthDay: st.BirthDay, Grade: st.Grade, Field: st.Field, Province: st.Province, City: st.City,
		SchoolName: st.SchoolName, SchoolType: st.SchoolType, PlanID: st.CurrentPlanID, AdvisorID: st.AdvisorID,
		HomeAddress: st.HomeAddress, PostalCode: st.PostalCode, FatherName: st.FatherName, MotherName: st.MotherName,
		FatherJob: st.FatherJob, MotherJob: st.MotherJob, FatherPhone: st.FatherPhone, MotherPhone: st.MotherPhone,
		EnrollmentToman: services.EffectiveEnrollmentCents(st) / 10, Referrer: st.Referrer, RemovalReason: st.RemovalReason,
		Missing: requiredMissing(st),
	}
	if st.EndDate != nil {
		d.EndDate = st.EndDate.Format("2006-01-02")
	}
	if st.CurrentPlan != nil {
		d.PlanName = st.CurrentPlan.Name
	}
	d.AdvisorName = fullName(st.Advisor)
	if st.JoinDate != nil {
		d.JoinDate = st.JoinDate.Format("2006-01-02")
	}
	return d
}

// fileFilter turns the query string into conditions; every field of the file can be filtered.
func (h *StudentFileHandler) fileFilter(c *gin.Context) *gorm.DB {
	q := h.db.WithContext(c.Request.Context()).Model(&models.Student{})
	switch st := c.Query("status"); st {
	case "", "ACTIVE":
		q = q.Where("status = ?", models.StudentStatusActive)
	case "ALL":
	default:
		q = q.Where("status = ?", st)
	}
	if v := strings.TrimSpace(c.Query("q")); v != "" {
		like := "%" + v + "%"
		q = q.Where("CONCAT(first_name, ' ', last_name) LIKE ? OR phone LIKE ? OR father_phone LIKE ? OR mother_phone LIKE ?", like, like, like, like)
	}
	for _, k := range []string{"birth_month", "birth_day"} {
		if n, err := strconv.Atoi(c.Query(k)); err == nil && n > 0 {
			q = q.Where(k+" = ?", n)
		}
	}
	for _, k := range []string{"grade", "field", "province", "city", "school_type"} {
		if v := strings.TrimSpace(c.Query(k)); v != "" {
			q = q.Where(k+" = ?", v)
		}
	}
	if v := strings.TrimSpace(c.Query("school")); v != "" {
		q = q.Where("school_name = ?", v)
	}
	for k, col := range map[string]string{"plan_id": "current_plan_id", "advisor_id": "advisor_id"} {
		if n, err := strconv.ParseUint(c.Query(k), 10, 64); err == nil && n > 0 {
			q = q.Where(col+" = ?", n)
		}
	}
	// Registration date range in Jalali "1405/07/01".
	if t, ok := parseJalaliDay(c.Query("join_from")); ok {
		q = q.Where("join_date >= ?", t)
	}
	if t, ok := parseJalaliDay(c.Query("join_to")); ok {
		q = q.Where("join_date < ?", t.AddDate(0, 0, 1))
	}
	if c.Query("incomplete") == "1" {
		q = q.Where("birth_month = 0 OR birth_day = 0 OR grade = '' OR field = '' OR province = '' OR city = '' OR school_name = '' OR school_type = '' OR current_plan_id IS NULL OR join_date IS NULL OR advisor_id IS NULL OR home_address = '' OR postal_code = ''")
	}
	return q
}

// parseJalaliDay reads "1405/07/09" (Persian or Latin digits) as local midnight.
func parseJalaliDay(raw string) (time.Time, bool) {
	raw = strings.TrimSpace(latinDigits(raw))
	parts := strings.FieldsFunc(raw, func(r rune) bool { return r == '/' || r == '-' })
	if len(parts) != 3 {
		return time.Time{}, false
	}
	y, e1 := strconv.Atoi(parts[0])
	m, e2 := strconv.Atoi(parts[1])
	d, e3 := strconv.Atoi(parts[2])
	if e1 != nil || e2 != nil || e3 != nil || y < 1300 || y > 1700 || m < 1 || m > 12 || d < 1 || d > 31 {
		return time.Time{}, false
	}
	return jalali.DateOf(y, m, d, time.Local), true
}

func latinDigits(s string) string {
	return strings.Map(func(r rune) rune {
		switch {
		case r >= '۰' && r <= '۹':
			return '0' + (r - '۰')
		case r >= '٠' && r <= '٩':
			return '0' + (r - '٠')
		}
		return r
	}, s)
}

// List handles GET /student-files with filters and pages.
func (h *StudentFileHandler) List(c *gin.Context) {
	limit, _ := strconv.Atoi(c.DefaultQuery("limit", "50"))
	if limit < 1 || limit > 500 {
		limit = 50
	}
	page, _ := strconv.Atoi(c.DefaultQuery("page", "1"))
	if page < 1 {
		page = 1
	}
	var total int64
	if err := h.fileFilter(c).Count(&total).Error; err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{"error": "خطا در دریافت پرونده‌ها"})
		return
	}
	var list []models.Student
	if err := h.fileFilter(c).Preload("Advisor").Preload("CurrentPlan").Preload("Enrollments", "status = ?", models.EnrollmentStatusActive).Order("last_name, first_name, id").
		Limit(limit).Offset((page - 1) * limit).Find(&list).Error; err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{"error": "خطا در دریافت پرونده‌ها"})
		return
	}
	out := make([]StudentFileDoc, len(list))
	for i := range list {
		out[i] = toFileDoc(&list[i])
	}
	c.JSON(http.StatusOK, gin.H{"data": out, "total": total})
}

// Meta handles GET /student-files/meta: choices for the form and the filters.
func (h *StudentFileHandler) Meta(c *gin.Context) {
	ctx := c.Request.Context()
	type opt struct {
		ID   uint   `json:"id"`
		Name string `json:"name"`
	}
	var users []models.User
	h.db.WithContext(ctx).Where("is_active = ?", true).Order("first_name, last_name").Find(&users)
	advisors := []opt{}
	for i := range users {
		advisors = append(advisors, opt{users[i].ID, fullName(&users[i])})
	}
	var plans []models.Plan
	h.db.WithContext(ctx).Where("is_active = ?", true).Order("name").Find(&plans)
	planOpts := []opt{}
	for _, p := range plans {
		planOpts = append(planOpts, opt{p.ID, p.Name})
	}
	distinct := func(col string) []string {
		out := []string{}
		h.db.WithContext(ctx).Model(&models.Student{}).Where(col+" <> ''").Distinct().Order(col).Limit(500).Pluck(col, &out)
		return out
	}
	c.JSON(http.StatusOK, gin.H{
		"advisors": advisors, "plans": planOpts,
		"provinces": distinct("province"), "cities": distinct("city"), "schools": distinct("school_name"), "school_types": distinct("school_type"),
		"sms": h.sms != nil && h.sms.CanSendText(),
	})
}

// Get handles GET /student-files/:id.
func (h *StudentFileHandler) Get(c *gin.Context) {
	st, ok := h.load(c)
	if !ok {
		return
	}
	c.JSON(http.StatusOK, toFileDoc(st))
}

func (h *StudentFileHandler) load(c *gin.Context) (*models.Student, bool) {
	id, err := strconv.ParseUint(c.Param("id"), 10, 64)
	if err != nil {
		c.JSON(http.StatusBadRequest, gin.H{"error": "شناسه نامعتبر است"})
		return nil, false
	}
	var st models.Student
	if err := h.db.WithContext(c.Request.Context()).Preload("Advisor").Preload("CurrentPlan").Preload("Enrollments", "status = ?", models.EnrollmentStatusActive).First(&st, id).Error; err != nil {
		c.JSON(http.StatusNotFound, gin.H{"error": "دانش‌آموز یافت نشد"})
		return nil, false
	}
	return &st, true
}

// fileInput is what the file form sends; the money side of a student is never touched here.
type fileInput struct {
	FirstName   string `json:"first_name"`
	LastName    string `json:"last_name"`
	Phone       string `json:"phone"`
	BirthMonth  int    `json:"birth_month"`
	BirthDay    int    `json:"birth_day"`
	Grade       string `json:"grade"`
	Field       string `json:"field"`
	Province    string `json:"province"`
	City        string `json:"city"`
	SchoolName  string `json:"school_name"`
	SchoolType  string `json:"school_type"`
	PlanID      *uint  `json:"plan_id"`
	JoinDate    string `json:"join_date"` // Jalali 1405/07/01 or Gregorian 2026-09-23
	AdvisorID   *uint  `json:"advisor_id"`
	HomeAddress string `json:"home_address"`
	PostalCode  string `json:"postal_code"`
	FatherName  string `json:"father_name"`
	MotherName  string `json:"mother_name"`
	FatherJob   string `json:"father_job"`
	MotherJob   string `json:"mother_job"`
	FatherPhone string `json:"father_phone"`
	MotherPhone string `json:"mother_phone"`
	// EnrollmentToman nil leaves the price as it is; 0 clears it.
	EnrollmentToman *int64 `json:"enrollment_toman"`
	Referrer        string `json:"referrer"`
	RemovalReason   string `json:"removal_reason"`
}

func cut(s string, n int) string {
	s = strings.TrimSpace(s)
	if utf8.RuneCountInString(s) > n {
		s = string([]rune(s)[:n])
	}
	return s
}

// apply copies the form onto the student and returns an error message for the user, if any.
func (h *StudentFileHandler) apply(c *gin.Context, st *models.Student, in fileInput) string {
	st.FirstName, st.LastName = cut(in.FirstName, 100), cut(in.LastName, 100)
	st.BirthMonth, st.BirthDay = in.BirthMonth, in.BirthDay
	st.Grade, st.Field = cut(in.Grade, 30), cut(in.Field, 30)
	st.Province, st.City = cut(in.Province, 40), cut(in.City, 60)
	st.SchoolName, st.SchoolType = cut(in.SchoolName, 200), cut(in.SchoolType, 40)
	st.HomeAddress = cut(in.HomeAddress, 500)
	st.PostalCode = cut(latinDigits(in.PostalCode), 10)
	st.FatherName, st.MotherName = cut(in.FatherName, 100), cut(in.MotherName, 100)
	st.FatherJob, st.MotherJob = cut(in.FatherJob, 120), cut(in.MotherJob, 120)
	st.Referrer, st.RemovalReason = cut(in.Referrer, 120), cut(in.RemovalReason, 300)
	if in.EnrollmentToman != nil {
		if *in.EnrollmentToman < 0 || *in.EnrollmentToman > 10_000_000_000 {
			return "مبلغ ثبت‌نام درست نیست."
		}
		st.EnrollmentAmountCents = *in.EnrollmentToman * 10
	}
	phones := []*string{&st.Phone, &st.FatherPhone, &st.MotherPhone}
	for i, raw := range []string{in.Phone, in.FatherPhone, in.MotherPhone} {
		raw = strings.TrimSpace(latinDigits(raw))
		if raw == "" {
			*phones[i] = ""
			continue
		}
		n := services.NormalizeIranMobile(raw)
		if n == "" {
			return "شماره موبایل «" + raw + "» درست نیست؛ ۱۱ رقم و با ۰۹ شروع شود."
		}
		*phones[i] = n
	}
	if st.BirthMonth < 0 || st.BirthMonth > 12 || st.BirthDay < 0 || st.BirthDay > 31 || (st.BirthMonth > 6 && st.BirthDay > 30) {
		return "روز و ماه تولد درست نیست."
	}
	if st.PostalCode != "" && len(st.PostalCode) != 10 {
		return "کد پستی ۱۰ رقم است."
	}
	st.CurrentPlanID, st.CurrentPlan = nil, nil
	if in.PlanID != nil && *in.PlanID > 0 {
		var n int64
		h.db.WithContext(c.Request.Context()).Model(&models.Plan{}).Where("id = ?", *in.PlanID).Count(&n)
		if n == 0 {
			return "طرح انتخاب‌شده پیدا نشد."
		}
		st.CurrentPlanID = in.PlanID
	}
	st.AdvisorID, st.Advisor = nil, nil
	if in.AdvisorID != nil && *in.AdvisorID > 0 {
		var n int64
		h.db.WithContext(c.Request.Context()).Model(&models.User{}).Where("id = ?", *in.AdvisorID).Count(&n)
		if n == 0 {
			return "مشاور انتخاب‌شده پیدا نشد."
		}
		st.AdvisorID = in.AdvisorID
	}
	if raw := strings.TrimSpace(in.JoinDate); raw != "" {
		if t, ok := parseJalaliDay(raw); ok {
			st.JoinDate = &t
		} else if t, err := time.ParseInLocation("2006-01-02", raw, time.Local); err == nil {
			st.JoinDate = &t
		} else {
			return "تاریخ ثبت‌نام را مثل ۱۴۰۵/۰۷/۰۱ بنویس."
		}
	}
	if missing := requiredMissing(st); len(missing) > 0 {
		return "این موارد اجباری است: " + strings.Join(missing, "، ")
	}
	return ""
}

// Create handles POST /student-files: a new student entered by the office. The finance team
// completes the billing later from the students page; it starts as monthly with no commission.
func (h *StudentFileHandler) Create(c *gin.Context) {
	var in fileInput
	if err := c.ShouldBindJSON(&in); err != nil {
		c.JSON(http.StatusBadRequest, gin.H{"error": "اطلاعات ارسالی نامعتبر است"})
		return
	}
	st := models.Student{Status: models.StudentStatusActive, EnrollmentBillingMode: models.EnrollmentBillingMonthly,
		AdvisorCommissionKind: models.StudentAdvisorCommNone, RegistrationChannel: models.RegistrationChannelPrivate}
	if msg := h.apply(c, &st, in); msg != "" {
		c.JSON(http.StatusBadRequest, gin.H{"error": msg})
		return
	}
	if st.Phone != "" {
		var dup models.Student
		if h.db.WithContext(c.Request.Context()).Where("phone = ?", st.Phone).First(&dup).Error == nil {
			c.JSON(http.StatusConflict, gin.H{"error": "دانش‌آموزی با این شماره قبلاً ثبت شده: " + strings.TrimSpace(dup.FirstName+" "+dup.LastName), "student_id": dup.ID})
			return
		}
	}
	if err := h.db.WithContext(c.Request.Context()).Create(&st).Error; err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{"error": "ثبت پرونده انجام نشد"})
		return
	}
	h.syncEnrollment(c, st.ID, st.EnrollmentAmountCents)
	saved, _ := h.reload(c, st.ID)
	c.JSON(http.StatusCreated, toFileDoc(saved))
}

func samePlan(a, b *uint) bool {
	return (a == nil && b == nil) || (a != nil && b != nil && *a == *b)
}

// syncEnrollment keeps the active enrollment row and paid shares in step with the file's plan and
// price, the same way the students page does after a save.
func (h *StudentFileHandler) syncEnrollment(c *gin.Context, id uint, cents int64) {
	if h.students == nil {
		return
	}
	ctx := c.Request.Context()
	if err := h.students.SyncEnrollmentForStudent(ctx, id, cents); err != nil {
		log.Printf("student-files: enrollment sync for student %d: %v", id, err)
		return
	}
	if h.payments != nil {
		_ = h.payments.RecalculatePaidSharesForStudent(ctx, id)
	}
}

func (h *StudentFileHandler) reload(c *gin.Context, id uint) (*models.Student, error) {
	var st models.Student
	err := h.db.WithContext(c.Request.Context()).Preload("Advisor").Preload("CurrentPlan").Preload("Enrollments", "status = ?", models.EnrollmentStatusActive).First(&st, id).Error
	return &st, err
}

// Update handles PUT /student-files/:id; only the file's own columns are written.
func (h *StudentFileHandler) Update(c *gin.Context) {
	st, ok := h.load(c)
	if !ok {
		return
	}
	var in fileInput
	if err := c.ShouldBindJSON(&in); err != nil {
		c.JSON(http.StatusBadRequest, gin.H{"error": "اطلاعات ارسالی نامعتبر است"})
		return
	}
	oldPlan, oldPrice := st.CurrentPlanID, st.EnrollmentAmountCents
	if msg := h.apply(c, st, in); msg != "" {
		c.JSON(http.StatusBadRequest, gin.H{"error": msg})
		return
	}
	cols := []string{"enrollment_amount_cents", "referrer", "removal_reason", "first_name", "last_name", "phone", "birth_month", "birth_day", "grade", "field", "province", "city",
		"school_name", "school_type", "current_plan_id", "join_date", "advisor_id", "home_address", "postal_code",
		"father_name", "mother_name", "father_job", "mother_job", "father_phone", "mother_phone"}
	if err := h.db.WithContext(c.Request.Context()).Model(st).Select(cols).Updates(st).Error; err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{"error": "ذخیره پرونده انجام نشد"})
		return
	}
	if !samePlan(oldPlan, st.CurrentPlanID) || oldPrice != st.EnrollmentAmountCents {
		h.syncEnrollment(c, st.ID, st.EnrollmentAmountCents)
	}
	saved, _ := h.reload(c, st.ID)
	c.JSON(http.StatusOK, toFileDoc(saved))
}

// Message handles POST /student-files/message?<same filters>: a text to the filtered students,
// their fathers and/or mothers. With "preview": true it only counts the numbers.
func (h *StudentFileHandler) Message(c *gin.Context) {
	var in struct {
		To      []string `json:"to"` // student | father | mother
		Text    string   `json:"text"`
		Preview bool     `json:"preview"`
	}
	if err := c.ShouldBindJSON(&in); err != nil {
		c.JSON(http.StatusBadRequest, gin.H{"error": "اطلاعات ارسالی نامعتبر است"})
		return
	}
	cols := map[string]string{"student": "phone", "father": "father_phone", "mother": "mother_phone"}
	var pick []string
	for _, t := range in.To {
		if col, ok := cols[t]; ok {
			pick = append(pick, col)
		}
	}
	if len(pick) == 0 {
		c.JSON(http.StatusBadRequest, gin.H{"error": "گیرنده را انتخاب کن: دانش‌آموز، پدر یا مادر."})
		return
	}
	var rows []models.Student
	if err := h.fileFilter(c).Select("id, phone, father_phone, mother_phone").Limit(5000).Find(&rows).Error; err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{"error": "خطا در خواندن فهرست"})
		return
	}
	seen := map[string]bool{}
	for _, st := range rows {
		for _, col := range pick {
			n := map[string]string{"phone": st.Phone, "father_phone": st.FatherPhone, "mother_phone": st.MotherPhone}[col]
			if n = services.NormalizeIranMobile(n); n != "" {
				seen[n] = true
			}
		}
	}
	numbers := make([]string, 0, len(seen))
	for n := range seen {
		numbers = append(numbers, n)
	}
	sort.Strings(numbers)
	if in.Preview {
		c.JSON(http.StatusOK, gin.H{"students": len(rows), "numbers": len(numbers)})
		return
	}
	text := strings.TrimSpace(in.Text)
	if utf8.RuneCountInString(text) < 5 || utf8.RuneCountInString(text) > 600 {
		c.JSON(http.StatusBadRequest, gin.H{"error": "متن پیام بین ۵ تا ۶۰۰ حرف باشد."})
		return
	}
	if len(numbers) == 0 {
		c.JSON(http.StatusBadRequest, gin.H{"error": "با این فیلترها شماره‌ای برای ارسال نیست."})
		return
	}
	if len(numbers) > 2000 {
		c.JSON(http.StatusBadRequest, gin.H{"error": "حداکثر ۲۰۰۰ شماره در هر ارسال؛ فیلتر را محدودتر کن."})
		return
	}
	if h.sms == nil || !h.sms.CanSendText() {
		c.JSON(http.StatusServiceUnavailable, gin.H{"error": "خط پیامک برای متن آزاد تنظیم نشده است."})
		return
	}
	by := currentUser(c)
	go func() {
		sent, failed := 0, 0
		for _, n := range numbers {
			if err := h.sms.SendText(n, text); err != nil {
				failed++
			} else {
				sent++
			}
			time.Sleep(150 * time.Millisecond)
		}
		uid := uint(0)
		if by != nil {
			uid = *by
		}
		log.Printf("student-files: group message by user %d sent=%d failed=%d", uid, sent, failed)
	}()
	c.JSON(http.StatusAccepted, gin.H{"queued": len(numbers)})
}
