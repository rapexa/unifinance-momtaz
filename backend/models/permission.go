package models

import "gorm.io/gorm"

// Permission is a string constant for RBAC (e.g. DASHBOARD, STUDENTS, USERS).
type Permission string

const (
	PermDashboard Permission = "DASHBOARD"
	PermStudents  Permission = "STUDENTS"
	PermUsers     Permission = "USERS"
	PermPlans     Permission = "PLANS"
	PermPayments  Permission = "PAYMENTS"
	PermPayroll   Permission = "PAYROLL"
	PermReminders Permission = "REMINDERS"
	PermReports   Permission = "REPORTS"
	PermSettings  Permission = "SETTINGS"
	PermCRM       Permission = "CRM"
	// PermStudentFiles opens every student's file (no money) for viewing and entering, e.g. for secretaries.
	PermStudentFiles Permission = "STUDENT_FILES"
	// PermStudentSMS sends a text message to a filtered list of students or their parents.
	PermStudentSMS Permission = "STUDENT_SMS"
)

// AllPermissions lists every permission for UI and validation.
var AllPermissions = []Permission{
	PermDashboard, PermStudents, PermUsers, PermPlans, PermPayments,
	PermPayroll, PermReminders, PermReports, PermSettings, PermCRM,
	PermStudentFiles, PermStudentSMS,
}

// UserPermission links a user to a permission (for RBAC).
type UserPermission struct {
	gorm.Model
	UserID     uint       `gorm:"not null;uniqueIndex:idx_user_permission"`
	Permission Permission `gorm:"type:varchar(64);not null;uniqueIndex:idx_user_permission"`
	User       *User      `gorm:"constraint:OnDelete:CASCADE"`
}
