package models

import "time"

// Sales CRM: everyone who left a phone number on the website (consultation form, popup, free
// tests, webinars, shop purchases) or was added by a sales agent, moved through a funnel of
// stages that the manager defines.

// CrmStageKind says what reaching a stage means: still in progress, bought, or did not buy.
type CrmStageKind string

const (
	CrmStageOpen CrmStageKind = "OPEN"
	CrmStageWon  CrmStageKind = "WON"
	CrmStageLost CrmStageKind = "LOST"
)

// CrmStage is one column of the sales funnel.
type CrmStage struct {
	ID        uint         `gorm:"primaryKey" json:"id"`
	Name      string       `gorm:"size:80;not null" json:"name"`
	Position  int          `gorm:"not null;default:0;index" json:"position"`
	Kind      CrmStageKind `gorm:"size:10;not null;default:OPEN" json:"kind"`
	Color     string       `gorm:"size:20" json:"color"`
	CreatedAt time.Time    `json:"-"`
	UpdatedAt time.Time    `json:"-"`
}

// CrmLostReason is a reason a contact did not buy ("price", "parents disagreed", ...).
type CrmLostReason struct {
	ID       uint   `gorm:"primaryKey" json:"id"`
	Name     string `gorm:"size:120;not null" json:"name"`
	Position int    `gorm:"not null;default:0" json:"position"`
	Active   bool   `gorm:"not null;default:true" json:"active"`
}

// CrmContact is one person (student or parent), identified by their mobile number so that
// repeated requests land in the same file instead of creating duplicates.
type CrmContact struct {
	ID          uint   `gorm:"primaryKey"`
	Name        string `gorm:"size:150"`
	Phone       string `gorm:"size:20;not null;uniqueIndex"`
	ParentPhone string `gorm:"size:20"`
	// Audience: STUDENT | PARENT | "" (unknown)
	Audience string `gorm:"size:10"`
	Grade    string `gorm:"size:30"`
	Field    string `gorm:"size:30"`
	Province string `gorm:"size:40"`
	City     string `gorm:"size:60"`
	School   string `gorm:"size:120"`

	// Where they came from: source (instagram, telegram, google, ...), campaign and the form.
	Source     string `gorm:"size:40;index"`
	Campaign   string `gorm:"size:120"`
	Form       string `gorm:"size:80"`
	LandingURL string `gorm:"size:255"`
	Referrer   string `gorm:"size:255"`

	// LinkID is the smart link (/go/<code>) that first brought this contact, if any.
	LinkID *uint `gorm:"index"`

	StageID        uint       `gorm:"not null;index"`
	ReachedPos     int        `gorm:"not null;default:0"` // furthest non-lost stage position, for the funnel
	StageChangedAt time.Time  `gorm:"index"`
	LostReasonID   *uint      `gorm:"index"`
	AssigneeID     *uint      `gorm:"index"`
	InterestedPlan string     `gorm:"size:150"`
	DealToman      int64      `gorm:"not null;default:0"`
	NextFollowUpAt *time.Time `gorm:"index"`
	Consent        bool       `gorm:"not null;default:false"` // agreed to receive marketing messages
	Note           string     `gorm:"type:text"`

	Requests      int       `gorm:"not null;default:1"`
	LastRequestAt time.Time `gorm:"index"`
	CreatedAt     time.Time `gorm:"index"`
	UpdatedAt     time.Time
}

// CrmActivity is one line of a contact's history: a form submission, a call, a note, a stage move.
type CrmActivity struct {
	ID        uint      `gorm:"primaryKey"`
	ContactID uint      `gorm:"not null;index"`
	UserID    *uint     `gorm:"index"`
	Kind      string    `gorm:"size:20;not null"` // SUBMIT | NOTE | CALL | STAGE | ASSIGN | PURCHASE | EDIT
	Text      string    `gorm:"type:text"`
	CreatedAt time.Time `gorm:"index"`
}

// CrmLink is a short tracked link (momtazisho.ir/go/<code>) made in the link builder: it sends the
// visitor to a page with its source, campaign and own code attached, so clicks, leads and sales can be
// counted per link, and new contacts from it go to the link's agent.
type CrmLink struct {
	ID       uint   `gorm:"primaryKey" json:"id"`
	Code     string `gorm:"size:40;not null;uniqueIndex" json:"code"`
	Title    string `gorm:"size:150;not null" json:"title"`
	Purpose  string `gorm:"size:20;not null;index" json:"purpose"`
	Target   string `gorm:"size:500;not null" json:"target"` // destination before tracking parameters
	Source   string `gorm:"size:40" json:"source"`
	Campaign string `gorm:"size:120" json:"campaign"`
	// AssigneeID receives new contacts that arrive through this link (instead of the rotation).
	AssigneeID *uint `gorm:"index" json:"assignee_id"`
	// ReferrerPhone is the student who shares a "refer a friend" link.
	ReferrerPhone string     `gorm:"size:20" json:"referrer_phone"`
	Active        bool       `gorm:"not null;default:true" json:"active"`
	Clicks        int64      `gorm:"not null;default:0" json:"clicks"`
	LastClickAt   *time.Time `json:"last_click_at"`
	// Downloads counts presses on an app download button on the site's app landing page.
	Downloads int64     `gorm:"not null;default:0" json:"downloads"`
	CreatedBy *uint     `gorm:"index" json:"created_by"`
	CreatedAt time.Time `json:"created_at"`
	UpdatedAt time.Time `json:"-"`
}

const (
	AppSettingCrmAPIKey     = "crm_api_key"
	AppSettingCrmAutoAssign = "crm_auto_assign" // comma-separated user ids, assigned in turn
	AppSettingCrmAssignNext = "crm_assign_next"
	AppSettingCrmSmsBodyID  = "crm_sms_body_id" // optional Melipayamak pattern sent to a new contact
	// Optional pattern sent to a contact after an unanswered call ("we called you, we'll call again").
	AppSettingCrmNoAnswerBodyID = "crm_noanswer_body_id"
	// Optional pattern sent each morning to every agent with due follow-ups; one variable: the count.
	AppSettingCrmDigestBodyID = "crm_digest_body_id"
	AppSettingCrmDigestDay    = "crm_digest_day" // last day (YYYY-MM-DD Tehran) the digest went out
	// Optional pattern sent to webinar registrants shortly before it starts; variables: title, time.
	AppSettingCrmWebinarBodyID = "crm_webinar_body_id"
	// Managers who get an SMS for every number left on the site (comma-separated) and the optional pattern for it.
	AppSettingCrmAlertPhones = "crm_alert_phones"
	AppSettingCrmAlertBodyID = "crm_alert_body_id"
)
