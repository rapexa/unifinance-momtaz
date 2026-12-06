package handlers

import (
	"net/http"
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
// the day the student stopped being active (EndDate, for INACTIVE and DELETED students).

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

const joinExpr = "COALESCE(join_date, created_at)"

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
		h.scoped(c).Select("COUNT(*) AS n, COALESCE(SUM(enrollment_amount_cents),0) AS s").
			Where(joinExpr+" >= ? AND "+joinExpr+" < ?", from, to).Scan(&sum)
		x.Joins, x.Enrolled = sum.N, sum.S/10
		h.scoped(c).Where("status <> ? AND end_date >= ? AND end_date < ?", models.StudentStatusActive, from, to).Count(&x.Removals)
		x.Net = x.Joins - x.Removals
		tj, tr, te = tj+x.Joins, tr+x.Removals, te+x.Enrolled
		out[m-1] = x
	}
	var active int64
	h.scoped(c).Where("status = ?", models.StudentStatusActive).Count(&active)
	c.JSON(http.StatusOK, gin.H{"year": year, "months": out, "joins": tj, "removals": tr, "enrolled_toman": te, "active": active})
}

// Detail handles GET /dashboard/registrations/detail?year=1405&month=9&kind=joins|removals.
func (h *RegistrationReportHandler) Detail(c *gin.Context) {
	year, _ := strconv.Atoi(c.Query("year"))
	m, _ := strconv.Atoi(c.Query("month"))
	if year < 1390 || year > 1500 || m < 1 || m > 12 {
		c.JSON(http.StatusBadRequest, gin.H{"error": "سال یا ماه نامعتبر است"})
		return
	}
	from, to := monthRange(year, m)
	q := h.scoped(c).Preload("Advisor").Preload("CurrentPlan")
	removals := c.Query("kind") == "removals"
	if removals {
		q = q.Where("status <> ? AND end_date >= ? AND end_date < ?", models.StudentStatusActive, from, to).Order("end_date, id")
	} else {
		q = q.Where(joinExpr+" >= ? AND "+joinExpr+" < ?", from, to).Order(joinExpr + ", id")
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
	}
	out := make([]row, 0, len(list))
	for i := range list {
		st := &list[i]
		r := row{ID: st.ID, Name: st.FirstName + " " + st.LastName, Phone: st.Phone, Grade: st.Grade, Field: st.Field, City: st.City,
			School: st.SchoolName, Advisor: fullName(st.Advisor), Channel: string(st.RegistrationChannel), Status: string(st.Status), Amount: st.EnrollmentAmountCents / 10}
		if st.CurrentPlan != nil {
			r.Plan = st.CurrentPlan.Name
		}
		join := st.CreatedAt
		if st.JoinDate != nil {
			join = *st.JoinDate
		}
		r.JoinDate = jalali.FormatDate(join)
		if st.EndDate != nil {
			r.EndDate = jalali.FormatDate(*st.EndDate)
			r.Days = int(st.EndDate.Sub(join).Hours() / 24)
		}
		out = append(out, r)
	}
	c.JSON(http.StatusOK, gin.H{"data": out, "label": jalali.MonthNames[m-1] + " " + strconv.Itoa(year)})
}
