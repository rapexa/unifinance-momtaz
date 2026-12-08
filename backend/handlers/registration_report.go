package handlers

import (
	"net/http"
	"sort"
	"strconv"
	"time"

	"github.com/gin-gonic/gin"
	"gorm.io/gorm"

	"github.com/soheilsshh/unifinance-momtaz/middleware"
	"github.com/soheilsshh/unifinance-momtaz/models"
	"github.com/soheilsshh/unifinance-momtaz/pkg/jalali"
)

// Registration dashboard (Momtaz, 1405-09-16): how many students joined and how many left in each
// Jalali month of a year, and a click on a month lists them with their details.
// A join is the advisory start date (JoinDate, or the record date when it is empty); a removal is
// the day the student stopped being active (EndDate, for INACTIVE and DELETED students; the last
// edit for rows deactivated before EndDate existed, as billing does).
// Since 1405-09-18 the year also breaks down by advisor and removal reason, and a month of 0 in
// the detail lists the whole year (optionally one advisor's students).

type RegistrationReportHandler struct{ db *gorm.DB }

func NewRegistrationReportHandler(db *gorm.DB) *RegistrationReportHandler {
	return &RegistrationReportHandler{db: db}
}

func jalaliYearOf(t time.Time) int {
	y, m, d := t.Date()
	return jalali.FromGregorian(y, int(m), d).Year
}

func monthRange(jy, jm int) (time.Time, time.Time) {
	start := jalali.DateOf(jy, jm, 1, time.Local)
	ny, nm := jy, jm+1
	if nm > 12 {
		ny, nm = jy+1, 1
	}
	return start, jalali.DateOf(ny, nm, 1, time.Local)
}

func (h *RegistrationReportHandler) scoped(c *gin.Context) *gorm.DB {
	q := h.db.WithContext(c.Request.Context()).Model(&models.Student{})
	if scope := middleware.DataScopeUserID(c); scope != nil {
		q = q.Where("advisor_id = ?", *scope)
	}
	return q
}

const (
	joinExpr = "COALESCE(join_date, created_at)"
	endExpr  = "COALESCE(end_date, updated_at)"
)

// removedIn limits q to students who left in [from, to).
func removedIn(q *gorm.DB, from, to time.Time) *gorm.DB {
	return q.Where("status <> ? AND "+endExpr+" >= ? AND "+endExpr+" < ?", models.StudentStatusActive, from, to)
}

func joinedIn(q *gorm.DB, from, to time.Time) *gorm.DB {
	return q.Where(joinExpr+" >= ? AND "+joinExpr+" < ?", from, to)
}

// yearRange is the whole Jalali year.
func yearRange(jy int) (time.Time, time.Time) {
	return jalali.DateOf(jy, 1, 1, time.Local), jalali.DateOf(jy+1, 1, 1, time.Local)
}

// Months handles GET /dashboard/registrations?year=1405.
func (h *RegistrationReportHandler) Months(c *gin.Context) {
	year, _ := strconv.Atoi(c.Query("year"))
	if year < 1390 || year > 1500 {
		year = jalaliYearOf(time.Now())
	}
	type month struct {
		Month    int    `json:"month"`
		Label    string `json:"label"`
		Joins    int64  `json:"joins"`
		Removals int64  `json:"removals"`
		Net      int64  `json:"net"`
		// Enrolled is the contract total of the month's new students, in toman.
		Enrolled int64 `json:"enrolled_toman"`
	}
	out := make([]month, 12)
	var tj, tr, te int64
	for m := 1; m <= 12; m++ {
		from, to := monthRange(year, m)
		x := month{Month: m, Label: jalali.MonthNames[m-1]}
		var sum struct {
			N int64
			S int64
		}
		joinedIn(h.scoped(c), from, to).Select("COUNT(*) AS n, COALESCE(SUM(enrollment_amount_cents),0) AS s").Scan(&sum)
		x.Joins, x.Enrolled = sum.N, sum.S/10
		removedIn(h.scoped(c), from, to).Count(&x.Removals)
		x.Net = x.Joins - x.Removals
		tj, tr, te = tj+x.Joins, tr+x.Removals, te+x.Enrolled
		out[m-1] = x
	}
	var active int64
	h.scoped(c).Where("status = ?", models.StudentStatusActive).Count(&active)

	// Per advisor over the year: joins, removals and how many of them are still active.
	from, to := yearRange(year)
	type advRow struct {
		AdvisorID *uint  `json:"advisor_id"`
		Name      string `json:"name"`
		Joins     int64  `json:"joins"`
		Removals  int64  `json:"removals"`
		Active    int64  `json:"active"`
	}
	type cnt struct {
		AdvisorID *uint
		N         int64
	}
	byAdv := map[uint]*advRow{}
	get := func(id *uint) *advRow {
		k := uint(0)
		if id != nil {
			k = *id
		}
		if r, ok := byAdv[k]; ok {
			return r
		}
		r := &advRow{AdvisorID: id}
		byAdv[k] = r
		return r
	}
	var cs []cnt
	joinedIn(h.scoped(c), from, to).Select("advisor_id, COUNT(*) AS n").Group("advisor_id").Scan(&cs)
	for _, x := range cs {
		get(x.AdvisorID).Joins = x.N
	}
	cs = nil
	removedIn(h.scoped(c), from, to).Select("advisor_id, COUNT(*) AS n").Group("advisor_id").Scan(&cs)
	for _, x := range cs {
		get(x.AdvisorID).Removals = x.N
	}
	cs = nil
	h.scoped(c).Where("status = ?", models.StudentStatusActive).Select("advisor_id, COUNT(*) AS n").Group("advisor_id").Scan(&cs)
	for _, x := range cs {
		get(x.AdvisorID).Active = x.N
	}
	ids := []uint{}
	for k := range byAdv {
		if k != 0 {
			ids = append(ids, k)
		}
	}
	var users []models.User
	if len(ids) > 0 {
		h.db.WithContext(c.Request.Context()).Unscoped().Where("id IN ?", ids).Find(&users)
	}
	for i := range users {
		if r, ok := byAdv[users[i].ID]; ok {
			r.Name = fullName(&users[i])
		}
	}
	advisors := make([]advRow, 0, len(byAdv))
	for _, r := range byAdv {
		if r.Name == "" {
			r.Name = "بدون مشاور"
		}
		advisors = append(advisors, *r)
	}
	sort.Slice(advisors, func(i, j int) bool {
		if advisors[i].Removals != advisors[j].Removals {
			return advisors[i].Removals > advisors[j].Removals
		}
		return advisors[i].Joins > advisors[j].Joins
	})

	// Removal reasons over the year, most common first.
	type reason struct {
		Reason string `json:"reason"`
		N      int64  `json:"n"`
	}
	var reasons []reason
	removedIn(h.scoped(c), from, to).Select("COALESCE(NULLIF(TRIM(removal_reason), ''), 'ثبت نشده') AS reason, COUNT(*) AS n").
		Group("reason").Order("n DESC").Limit(30).Scan(&reasons)
	if reasons == nil {
		reasons = []reason{}
	}
	c.JSON(http.StatusOK, gin.H{"year": year, "months": out, "joins": tj, "removals": tr, "enrolled_toman": te, "active": active,
		"by_advisor": advisors, "reasons": reasons})
}

// Detail handles GET /dashboard/registrations/detail?year=1405&month=9&kind=joins|removals.
func (h *RegistrationReportHandler) Detail(c *gin.Context) {
	year, _ := strconv.Atoi(c.Query("year"))
	m, _ := strconv.Atoi(c.Query("month"))
	if year < 1390 || year > 1500 || m < 0 || m > 12 {
		c.JSON(http.StatusBadRequest, gin.H{"error": "سال یا ماه نامعتبر است"})
		return
	}
	from, to := yearRange(year)
	label := strconv.Itoa(year)
	if m > 0 {
		from, to = monthRange(year, m)
		label = jalali.MonthNames[m-1] + " " + label
	} else {
		label = "سال " + label
	}
	q := h.scoped(c).Preload("Advisor").Preload("CurrentPlan")
	switch adv := c.Query("advisor_id"); adv {
	case "":
	case "0":
		q = q.Where("advisor_id IS NULL")
	default:
		if n, err := strconv.ParseUint(adv, 10, 64); err == nil {
			q = q.Where("advisor_id = ?", n)
		}
	}
	removals := c.Query("kind") == "removals"
	if removals {
		q = removedIn(q, from, to).Order(endExpr + ", id")
	} else {
		q = joinedIn(q, from, to).Order(joinExpr + ", id")
	}
	var list []models.Student
	if err := q.Limit(1000).Find(&list).Error; err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{"error": "خطا در دریافت فهرست"})
		return
	}
	type row struct {
		ID       uint   `json:"id"`
		Name     string `json:"name"`
		Phone    string `json:"phone"`
		Grade    string `json:"grade"`
		Field    string `json:"field"`
		City     string `json:"city"`
		School   string `json:"school"`
		Plan     string `json:"plan"`
		Advisor  string `json:"advisor"`
		Channel  string `json:"channel"`
		Status   string `json:"status"`
		JoinDate string `json:"join_date"`
		EndDate  string `json:"end_date"`
		Days     int    `json:"days"` // how long they stayed, for removals
		Amount   int64  `json:"enrollment_toman"`
		Referrer string `json:"referrer"`
		Reason   string `json:"removal_reason"`
	}
	out := make([]row, 0, len(list))
	for i := range list {
		st := &list[i]
		r := row{ID: st.ID, Name: st.FirstName + " " + st.LastName, Phone: st.Phone, Grade: st.Grade, Field: st.Field, City: st.City,
			School: st.SchoolName, Advisor: fullName(st.Advisor), Channel: string(st.RegistrationChannel), Status: string(st.Status), Amount: st.EnrollmentAmountCents / 10,
			Referrer: st.Referrer, Reason: st.RemovalReason}
		if st.CurrentPlan != nil {
			r.Plan = st.CurrentPlan.Name
		}
		join := st.CreatedAt
		if st.JoinDate != nil {
			join = *st.JoinDate
		}
		r.JoinDate = jalali.FormatDate(join)
		if end := st.EndDate; end != nil || st.Status != models.StudentStatusActive {
			if end == nil {
				end = &st.UpdatedAt
			}
			r.EndDate = jalali.FormatDate(*end)
			r.Days = int(end.Sub(join).Hours() / 24)
		}
		out = append(out, r)
	}
	c.JSON(http.StatusOK, gin.H{"data": out, "label": label})
}
