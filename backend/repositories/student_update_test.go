package repositories

import (
	"context"
	"os"
	"testing"

	"gorm.io/driver/mysql"
	"gorm.io/gorm"
	"gorm.io/gorm/logger"

	"github.com/soheilsshh/unifinance-momtaz/models"
)

// Editing a student loaded with its advisor, plan and contract must store the new choices, not
// the ones that were loaded with it. Needs a MySQL database: UF_TEST_DSN=user:pass@tcp(host:port)/db
func TestStudentUpdateKeepsNewAdvisorAndPlan(t *testing.T) {
	dsn := os.Getenv("UF_TEST_DSN")
	if dsn == "" {
		t.Skip("UF_TEST_DSN not set")
	}
	db, err := gorm.Open(mysql.Open(dsn+"?parseTime=True&loc=Local"), &gorm.Config{Logger: logger.Discard})
	if err != nil {
		t.Fatal(err)
	}
	for _, m := range []any{&models.Role{}, &models.Organization{}, &models.User{}, &models.Plan{}, &models.SchoolContract{}, &models.Student{}, &models.StudentRolePayout{}, &models.Enrollment{}} {
		if err := db.AutoMigrate(m); err != nil {
			t.Fatal(err)
		}
	}
	role := models.Role{Code: "t-advisor", Name: "مشاور"}
	db.Where(models.Role{Code: role.Code}).FirstOrCreate(&role)
	a1 := models.User{FirstName: "الف", LastName: "یک", Email: "a1-update-test@x.ir", RoleID: role.ID}
	a2 := models.User{FirstName: "ب", LastName: "دو", Email: "a2-update-test@x.ir", RoleID: role.ID}
	db.Unscoped().Where("email IN ?", []string{a1.Email, a2.Email}).Delete(&models.User{})
	db.Create(&a1)
	db.Create(&a2)
	p1 := models.Plan{Name: "طرح یک", Type: "MONTHLY"}
	p2 := models.Plan{Name: "طرح دو", Type: "MONTHLY"}
	db.Create(&p1)
	db.Create(&p2)
	st := models.Student{FirstName: "دانش", LastName: "آموز", AdvisorID: &a1.ID, CurrentPlanID: &p1.ID}
	if err := db.Create(&st).Error; err != nil {
		t.Fatal(err)
	}
	repo := NewStudentRepository(db)
	ctx := context.Background()
	got, err := repo.FindByID(ctx, st.ID)
	if err != nil || got.Advisor == nil || got.CurrentPlan == nil {
		t.Fatal("associations not loaded", err)
	}
	// Fresh pointers, as the handler gets from the request body. GORM writes through these
	// pointers, so comparing against a2.ID itself would hide the bug.
	wantAdvisor, wantPlan := a2.ID, p2.ID
	newAdvisor, newPlan := wantAdvisor, wantPlan
	got.AdvisorID, got.CurrentPlanID, got.LastName = &newAdvisor, &newPlan, "تازه"
	if err := repo.Update(ctx, got); err != nil {
		t.Fatal(err)
	}
	var after models.Student
	db.First(&after, st.ID)
	if after.LastName != "تازه" {
		t.Fatal("plain field not saved")
	}
	if after.AdvisorID == nil || *after.AdvisorID != wantAdvisor {
		t.Fatalf("advisor change lost: %v", after.AdvisorID)
	}
	if after.CurrentPlanID == nil || *after.CurrentPlanID != wantPlan {
		t.Fatalf("plan change lost: %v", after.CurrentPlanID)
	}
	// Clearing the advisor must stick too.
	got, _ = repo.FindByID(ctx, st.ID)
	got.AdvisorID = nil
	repo.Update(ctx, got)
	db.First(&after, st.ID)
	if after.AdvisorID != nil {
		t.Fatal("advisor not cleared")
	}
}

func TestUserUpdateKeepsNewRole(t *testing.T) {
	dsn := os.Getenv("UF_TEST_DSN")
	if dsn == "" {
		t.Skip("UF_TEST_DSN not set")
	}
	db, err := gorm.Open(mysql.Open(dsn+"?parseTime=True&loc=Local"), &gorm.Config{Logger: logger.Discard})
	if err != nil {
		t.Fatal(err)
	}
	if err := db.AutoMigrate(&models.Role{}, &models.User{}); err != nil {
		t.Fatal(err)
	}
	r1 := models.Role{Code: "t-role-1", Name: "یک"}
	r2 := models.Role{Code: "t-role-2", Name: "دو"}
	db.Where(models.Role{Code: r1.Code}).FirstOrCreate(&r1)
	db.Where(models.Role{Code: r2.Code}).FirstOrCreate(&r2)
	u := models.User{FirstName: "ک", LastName: "ر", Email: "role-update-test@x.ir", RoleID: r1.ID}
	db.Unscoped().Where("email = ?", u.Email).Delete(&models.User{})
	db.Create(&u)
	repo := NewUserRepository(db)
	got, err := repo.FindByID(context.Background(), u.ID)
	if err != nil || got.Role == nil {
		t.Fatal("role not loaded", err)
	}
	got.RoleID = r2.ID
	if err := repo.Update(context.Background(), got); err != nil {
		t.Fatal(err)
	}
	var after models.User
	db.First(&after, u.ID)
	if after.RoleID != r2.ID {
		t.Fatalf("role change lost: %d", after.RoleID)
	}
}
