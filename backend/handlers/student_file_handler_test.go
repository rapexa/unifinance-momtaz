package handlers

import (
	"testing"
	"time"

	"github.com/soheilsshh/unifinance-momtaz/models"
)

func TestRequiredMissingAndJalaliDates(t *testing.T) {
	st := &models.Student{FirstName: "سارا", LastName: "احمدی"}
	if got := requiredMissing(st); len(got) != 13 || got[0] != "ماه تولد" {
		t.Fatalf("missing = %v", got)
	}
	plan, adv := uint(1), uint(2)
	join := time.Now()
	st.BirthMonth, st.BirthDay, st.Grade, st.Field, st.Province, st.City = 7, 12, "دوازدهم", "تجربی", "تهران", "تهران"
	st.SchoolName, st.SchoolType, st.CurrentPlanID, st.JoinDate, st.AdvisorID = "فرزانگان", "سمپاد", &plan, &join, &adv
	st.HomeAddress, st.PostalCode = "خیابان آزادی", "1234567890"
	if got := requiredMissing(st); len(got) != 0 {
		t.Fatalf("complete file still missing %v", got)
	}
	d, ok := parseJalaliDay("۱۴۰۵/۰۹/۱۶")
	if !ok || d.Format("2006-01-02") != "2026-12-07" {
		t.Fatalf("parseJalaliDay = %v %v", d, ok)
	}
	if _, ok := parseJalaliDay("1405/13/01"); ok {
		t.Fatal("month 13 accepted")
	}
	from, to := monthRange(1405, 12)
	if from.Format("2006-01-02") != "2027-02-20" || to.Format("2006-01-02") != "2027-03-21" {
		t.Fatalf("esfand 1405 = %v .. %v", from, to)
	}
}

func TestParseJalaliDayRejectsGregorian(t *testing.T) {
	if _, ok := parseJalaliDay("2026-11-23"); ok {
		t.Fatal("a Gregorian date must not be read as Jalali")
	}
	if _, ok := parseJalaliDay("۱۴۰۵/۰۹/۰۲"); !ok {
		t.Fatal("Jalali date with Persian digits should parse")
	}
}
