package handlers

import (
	"errors"
	"net/http"
	"strconv"
	"time"

	"github.com/gin-gonic/gin"
	"github.com/soheilsshh/unifinance-momtaz/middleware"
	"github.com/soheilsshh/unifinance-momtaz/models"
	"github.com/soheilsshh/unifinance-momtaz/services"
)

// CrmHandler serves the sales funnel: website intake (with the site key) and the agents' panel.
type CrmHandler struct {
	svc *services.CrmService
}

func NewCrmHandler(svc *services.CrmService) *CrmHandler { return &CrmHandler{svc: svc} }

func crmFail(c *gin.Context, err error) {
	code := http.StatusInternalServerError
	msg := "خطا در انجام عملیات"
	switch {
	case errors.Is(err, services.ErrCrmNotFound):
		code, msg = http.StatusNotFound, err.Error()
	case errors.Is(err, services.ErrCrmDuplicate), errors.Is(err, services.ErrCrmLinkTaken):
		code, msg = http.StatusConflict, err.Error()
	case errors.Is(err, services.ErrCrmRateLimited):
		code, msg = http.StatusTooManyRequests, err.Error()
	case errors.Is(err, services.ErrCrmBadKey):
		code, msg = http.StatusUnauthorized, err.Error()
	case errors.Is(err, services.ErrLeadInvalidPhone), errors.Is(err, services.ErrCrmBadStage),
		errors.Is(err, services.ErrCrmStageInUse), errors.Is(err, services.ErrCrmLastStage),
		errors.Is(err, services.ErrCrmEmptyName), errors.Is(err, services.ErrCrmEmptyNote),
		errors.Is(err, services.ErrCrmBadAssignee), errors.Is(err, services.ErrCrmBadLostReason),
		errors.Is(err, services.ErrCrmLinkTitle), errors.Is(err, services.ErrCrmLinkCode),
		errors.Is(err, services.ErrCrmLinkTarget), errors.Is(err, services.ErrCrmLinkPhone),
		errors.Is(err, services.ErrCrmBadWebinar):
		code, msg = http.StatusBadRequest, err.Error()
	}
	c.JSON(code, gin.H{"error": msg})
}

func currentUser(c *gin.Context) *uint {
	if v, ok := c.Get(middleware.ContextUserIDKey); ok {
		if id, ok := v.(uint); ok {
			return &id
		}
	}
	return nil
}

func idParamCrm(c *gin.Context) (uint, bool) {
	id, err := strconv.ParseUint(c.Param("id"), 10, 64)
	if err != nil || id == 0 {
		c.JSON(http.StatusBadRequest, gin.H{"error": "شناسه نامعتبر است"})
		return 0, false
	}
	return uint(id), true
}

func contactDTO(x *models.CrmContact) gin.H {
	return gin.H{
		"id": x.ID, "name": x.Name, "phone": x.Phone, "parent_phone": x.ParentPhone, "audience": x.Audience,
		"grade": x.Grade, "field": x.Field, "province": x.Province, "city": x.City, "school": x.School,
		"source": x.Source, "source_label": services.SourceLabel(x.Source), "campaign": x.Campaign, "form": x.Form,
		"landing_url": x.LandingURL, "referrer": x.Referrer, "link_id": x.LinkID,
		"stage_id": x.StageID, "stage_changed_at": x.StageChangedAt, "lost_reason_id": x.LostReasonID,
		"assignee_id": x.AssigneeID, "interested_plan": x.InterestedPlan, "deal_toman": x.DealToman,
		"next_follow_up_at": x.NextFollowUpAt, "consent": x.Consent, "note": x.Note,
		"requests": x.Requests, "last_request_at": x.LastRequestAt, "created_at": x.CreatedAt,
	}
}

// Intake handles POST /public/crm/leads from the website; the site key is in X-CRM-Key.
func (h *CrmHandler) Intake(c *gin.Context) {
	if !h.svc.CheckAPIKey(c.Request.Context(), c.GetHeader("X-CRM-Key")) {
		crmFail(c, services.ErrCrmBadKey)
		return
	}
	var in services.Intake
	if err := c.ShouldBindJSON(&in); err != nil {
		c.JSON(http.StatusBadRequest, gin.H{"error": "اطلاعات ارسالی نامعتبر است"})
		return
	}
	x, created, err := h.svc.Submit(c.Request.Context(), in)
	if err != nil {
		crmFail(c, err)
		return
	}
	c.JSON(http.StatusOK, gin.H{"ok": true, "id": x.ID, "new": created})
}

// Meta handles GET /crm/meta: stages, lost reasons, agents and (for managers) the site key.
func (h *CrmHandler) Meta(c *gin.Context) {
	ctx := c.Request.Context()
	stages, err := h.svc.Stages(ctx)
	if err != nil {
		crmFail(c, err)
		return
	}
	reasons, _ := h.svc.LostReasons(ctx)
	agents, _ := h.svc.Agents(ctx)
	out := gin.H{"stages": stages, "lost_reasons": reasons, "agents": agents, "manager": middleware.DataScopeUserID(c) == nil,
		"me": currentUser(c)}
	if middleware.DataScopeUserID(c) == nil {
		key, _ := h.svc.APIKey(ctx)
		out["api_key"] = key
		out["settings"] = h.svc.Settings(ctx)
	}
	c.JSON(http.StatusOK, out)
}

func (h *CrmHandler) filter(c *gin.Context) services.CrmFilter {
	f := services.CrmFilter{Scope: middleware.DataScopeUserID(c), Source: c.Query("source"), Query: c.Query("q"), Due: c.Query("due") == "1"}
	if v, err := strconv.ParseUint(c.Query("stage"), 10, 64); err == nil {
		f.StageID = uint(v)
	}
	if v := c.Query("assignee"); v != "" {
		if n, err := strconv.ParseUint(v, 10, 64); err == nil {
			id := uint(n)
			f.AssigneeID = &id
		}
	}
	f.Limit, _ = strconv.Atoi(c.Query("limit"))
	return f
}

// List handles GET /crm/contacts?stage=&source=&assignee=&q=&due=1&limit=
func (h *CrmHandler) List(c *gin.Context) {
	f := h.filter(c)
	list, total, err := h.svc.List(c.Request.Context(), f)
	if err != nil {
		crmFail(c, err)
		return
	}
	counts, _ := h.svc.StageCounts(c.Request.Context(), f)
	out := make([]gin.H, len(list))
	phones := make([]string, 0, len(list)*2)
	for i := range list {
		phones = append(phones, list[i].Phone)
		if list[i].ParentPhone != "" {
			phones = append(phones, list[i].ParentPhone)
		}
	}
	known := h.svc.StudentsByPhones(c.Request.Context(), phones)
	for i := range list {
		out[i] = contactDTO(&list[i])
		if m, ok := known[list[i].Phone]; ok {
			out[i]["student"] = m
		} else if m, ok := known[list[i].ParentPhone]; ok && list[i].ParentPhone != "" {
			out[i]["student"] = m
		}
	}
	c.JSON(http.StatusOK, gin.H{"data": out, "total": total, "stage_counts": counts})
}

// Get handles GET /crm/contacts/:id with history.
func (h *CrmHandler) Get(c *gin.Context) {
	id, ok := idParamCrm(c)
	if !ok {
		return
	}
	x, acts, err := h.svc.Get(c.Request.Context(), id, middleware.DataScopeUserID(c))
	if err != nil {
		crmFail(c, err)
		return
	}
	dto := contactDTO(x)
	if sid, name := h.svc.StudentByPhone(c.Request.Context(), x.Phone); sid > 0 {
		dto["student"] = gin.H{"id": sid, "name": name}
	}
	c.JSON(http.StatusOK, gin.H{"contact": dto, "activities": acts})
}

// Create handles POST /crm/contacts (manual add).
func (h *CrmHandler) Create(c *gin.Context) {
	var in services.ContactInput
	if err := c.ShouldBindJSON(&in); err != nil {
		c.JSON(http.StatusBadRequest, gin.H{"error": "اطلاعات ارسالی نامعتبر است"})
		return
	}
	x, err := h.svc.Create(c.Request.Context(), in, currentUser(c))
	if err != nil {
		crmFail(c, err)
		return
	}
	dto := contactDTO(x)
	if m, ok := h.svc.StudentsByPhones(c.Request.Context(), []string{x.Phone})[x.Phone]; ok {
		dto["student"] = m
	}
	c.JSON(http.StatusCreated, dto)
}

// CheckPhone handles GET /crm/check-phone?phone=: is this number already a CRM contact or one of
// our enrolled students (or their parent)? The add form asks while the number is typed.
func (h *CrmHandler) CheckPhone(c *gin.Context) {
	p := services.NormalizeIranMobile(c.Query("phone"))
	if p == "" {
		c.JSON(http.StatusOK, gin.H{})
		return
	}
	out := gin.H{"phone": p}
	if m, ok := h.svc.StudentsByPhones(c.Request.Context(), []string{p})[p]; ok {
		out["student"] = m
	}
	if id := h.svc.ContactIDByPhone(c.Request.Context(), p); id > 0 {
		out["contact_id"] = id
	}
	c.JSON(http.StatusOK, out)
}

// Update handles PATCH /crm/contacts/:id.
func (h *CrmHandler) Update(c *gin.Context) {
	id, ok := idParamCrm(c)
	if !ok {
		return
	}
	var in services.ContactInput
	if err := c.ShouldBindJSON(&in); err != nil {
		c.JSON(http.StatusBadRequest, gin.H{"error": "اطلاعات ارسالی نامعتبر است"})
		return
	}
	x, err := h.svc.Update(c.Request.Context(), id, in, currentUser(c), middleware.DataScopeUserID(c))
	if err != nil {
		crmFail(c, err)
		return
	}
	c.JSON(http.StatusOK, contactDTO(x))
}

// AddNote handles POST /crm/contacts/:id/notes {kind: NOTE|CALL, text}.
func (h *CrmHandler) AddNote(c *gin.Context) {
	id, ok := idParamCrm(c)
	if !ok {
		return
	}
	var in struct {
		Kind string `json:"kind"`
		Text string `json:"text"`
	}
	if err := c.ShouldBindJSON(&in); err != nil {
		c.JSON(http.StatusBadRequest, gin.H{"error": "اطلاعات ارسالی نامعتبر است"})
		return
	}
	a, err := h.svc.AddNote(c.Request.Context(), id, in.Kind, in.Text, currentUser(c), middleware.DataScopeUserID(c))
	if err != nil {
		crmFail(c, err)
		return
	}
	c.JSON(http.StatusCreated, a)
}

// Delete handles DELETE /crm/contacts/:id (managers only).
func (h *CrmHandler) Delete(c *gin.Context) {
	if !requireAdmin(c) {
		return
	}
	id, ok := idParamCrm(c)
	if !ok {
		return
	}
	if err := h.svc.Delete(c.Request.Context(), id); err != nil {
		crmFail(c, err)
		return
	}
	c.Status(http.StatusNoContent)
}

// Report handles GET /crm/reports?days=30.
func (h *CrmHandler) Report(c *gin.Context) {
	days, _ := strconv.Atoi(c.Query("days"))
	r, err := h.svc.Report(c.Request.Context(), days, middleware.DataScopeUserID(c))
	if err != nil {
		crmFail(c, err)
		return
	}
	c.JSON(http.StatusOK, r)
}

// ---------------------------------------------------------------- manager settings

type stageReq struct {
	Name  string              `json:"name"`
	Kind  models.CrmStageKind `json:"kind"`
	Color string              `json:"color"`
}

func (h *CrmHandler) CreateStage(c *gin.Context) {
	if !requireAdmin(c) {
		return
	}
	var in stageReq
	if err := c.ShouldBindJSON(&in); err != nil {
		c.JSON(http.StatusBadRequest, gin.H{"error": "اطلاعات ارسالی نامعتبر است"})
		return
	}
	st, err := h.svc.CreateStage(c.Request.Context(), in.Name, in.Kind, in.Color)
	if err != nil {
		crmFail(c, err)
		return
	}
	c.JSON(http.StatusCreated, st)
}

func (h *CrmHandler) UpdateStage(c *gin.Context) {
	if !requireAdmin(c) {
		return
	}
	id, ok := idParamCrm(c)
	if !ok {
		return
	}
	var in stageReq
	if err := c.ShouldBindJSON(&in); err != nil {
		c.JSON(http.StatusBadRequest, gin.H{"error": "اطلاعات ارسالی نامعتبر است"})
		return
	}
	st, err := h.svc.UpdateStage(c.Request.Context(), id, in.Name, in.Kind, in.Color)
	if err != nil {
		crmFail(c, err)
		return
	}
	c.JSON(http.StatusOK, st)
}

func (h *CrmHandler) DeleteStage(c *gin.Context) {
	if !requireAdmin(c) {
		return
	}
	id, ok := idParamCrm(c)
	if !ok {
		return
	}
	if err := h.svc.DeleteStage(c.Request.Context(), id); err != nil {
		crmFail(c, err)
		return
	}
	c.Status(http.StatusNoContent)
}

func (h *CrmHandler) ReorderStages(c *gin.Context) {
	if !requireAdmin(c) {
		return
	}
	var in struct {
		IDs []uint `json:"ids"`
	}
	if err := c.ShouldBindJSON(&in); err != nil {
		c.JSON(http.StatusBadRequest, gin.H{"error": "اطلاعات ارسالی نامعتبر است"})
		return
	}
	if err := h.svc.ReorderStages(c.Request.Context(), in.IDs); err != nil {
		crmFail(c, err)
		return
	}
	c.JSON(http.StatusOK, gin.H{"ok": true})
}

func (h *CrmHandler) SaveLostReason(c *gin.Context) {
	if !requireAdmin(c) {
		return
	}
	var id uint
	if c.Param("id") != "" {
		var ok bool
		if id, ok = idParamCrm(c); !ok {
			return
		}
	}
	var in struct {
		Name   string `json:"name"`
		Active *bool  `json:"active"`
	}
	if err := c.ShouldBindJSON(&in); err != nil {
		c.JSON(http.StatusBadRequest, gin.H{"error": "اطلاعات ارسالی نامعتبر است"})
		return
	}
	active := in.Active == nil || *in.Active
	r, err := h.svc.SaveLostReason(c.Request.Context(), id, in.Name, active)
	if err != nil {
		crmFail(c, err)
		return
	}
	c.JSON(http.StatusOK, r)
}

func (h *CrmHandler) SaveSettings(c *gin.Context) {
	if !requireAdmin(c) {
		return
	}
	var in services.CrmSettings
	if err := c.ShouldBindJSON(&in); err != nil {
		c.JSON(http.StatusBadRequest, gin.H{"error": "اطلاعات ارسالی نامعتبر است"})
		return
	}
	if err := h.svc.SaveSettings(c.Request.Context(), in); err != nil {
		crmFail(c, err)
		return
	}
	c.JSON(http.StatusOK, h.svc.Settings(c.Request.Context()))
}

func (h *CrmHandler) RotateKey(c *gin.Context) {
	if !requireAdmin(c) {
		return
	}
	k, err := h.svc.RotateAPIKey(c.Request.Context())
	if err != nil {
		crmFail(c, err)
		return
	}
	c.JSON(http.StatusOK, gin.H{"api_key": k, "at": time.Now()})
}

// ---------------------------------------------------------------- smart links

// LinkClick handles POST /public/crm/links/:code/click from the website's /go/<code> page.
func (h *CrmHandler) LinkClick(c *gin.Context) {
	if !h.svc.CheckAPIKey(c.Request.Context(), c.GetHeader("X-CRM-Key")) {
		crmFail(c, services.ErrCrmBadKey)
		return
	}
	var in struct {
		UA string `json:"ua"`
	}
	_ = c.ShouldBindJSON(&in)
	to, ok := h.svc.Click(c.Request.Context(), c.Param("code"), in.UA)
	c.JSON(http.StatusOK, gin.H{"ok": ok, "url": to})
}

// LinkDownload handles POST /public/crm/links/:code/download from the website's app landing page.
func (h *CrmHandler) LinkDownload(c *gin.Context) {
	if !h.svc.CheckAPIKey(c.Request.Context(), c.GetHeader("X-CRM-Key")) {
		crmFail(c, services.ErrCrmBadKey)
		return
	}
	var in struct {
		UA string `json:"ua"`
	}
	_ = c.ShouldBindJSON(&in)
	c.JSON(http.StatusOK, gin.H{"ok": h.svc.Download(c.Request.Context(), c.Param("code"), in.UA)})
}

// WebinarReminder handles POST /public/crm/webinar-reminder from the website's cron, shortly before a
// webinar starts: it texts that webinar's registrants once.
func (h *CrmHandler) WebinarReminder(c *gin.Context) {
	if !h.svc.CheckAPIKey(c.Request.Context(), c.GetHeader("X-CRM-Key")) {
		crmFail(c, services.ErrCrmBadKey)
		return
	}
	var in struct {
		Form  string `json:"form"`
		Title string `json:"title"`
		At    string `json:"at"`
	}
	if err := c.ShouldBindJSON(&in); err != nil {
		crmFail(c, services.ErrCrmBadWebinar)
		return
	}
	out, err := h.svc.WebinarReminder(c.Request.Context(), in.Form, in.Title, in.At)
	if err != nil {
		crmFail(c, err)
		return
	}
	c.JSON(http.StatusOK, out)
}

// Links handles GET /crm/links: the builder's list with clicks, leads and sales, plus the link kinds.
func (h *CrmHandler) Links(c *gin.Context) {
	rows, err := h.svc.Links(c.Request.Context(), middleware.DataScopeUserID(c))
	if err != nil {
		crmFail(c, err)
		return
	}
	c.JSON(http.StatusOK, gin.H{"links": rows, "purposes": services.CrmLinkPurposes, "base": services.SiteURL + "/go/"})
}

func (h *CrmHandler) CreateLink(c *gin.Context) {
	var in services.CrmLinkInput
	if err := c.ShouldBindJSON(&in); err != nil {
		c.JSON(http.StatusBadRequest, gin.H{"error": "اطلاعات ارسالی نامعتبر است"})
		return
	}
	row, err := h.svc.CreateLink(c.Request.Context(), in, currentUser(c), middleware.DataScopeUserID(c))
	if err != nil {
		crmFail(c, err)
		return
	}
	c.JSON(http.StatusCreated, row)
}

func (h *CrmHandler) UpdateLink(c *gin.Context) {
	id, ok := idParamCrm(c)
	if !ok {
		return
	}
	var in services.CrmLinkInput
	if err := c.ShouldBindJSON(&in); err != nil {
		c.JSON(http.StatusBadRequest, gin.H{"error": "اطلاعات ارسالی نامعتبر است"})
		return
	}
	row, err := h.svc.UpdateLink(c.Request.Context(), id, in, middleware.DataScopeUserID(c))
	if err != nil {
		crmFail(c, err)
		return
	}
	c.JSON(http.StatusOK, row)
}

func (h *CrmHandler) DeleteLink(c *gin.Context) {
	id, ok := idParamCrm(c)
	if !ok {
		return
	}
	if err := h.svc.DeleteLink(c.Request.Context(), id, middleware.DataScopeUserID(c)); err != nil {
		crmFail(c, err)
		return
	}
	c.Status(http.StatusNoContent)
}

// NoAnswer handles POST /crm/contacts/:id/no-answer: log an unanswered call and retry tomorrow.
func (h *CrmHandler) NoAnswer(c *gin.Context) {
	id, ok := idParamCrm(c)
	if !ok {
		return
	}
	out, err := h.svc.NoAnswer(c.Request.Context(), id, currentUser(c), middleware.DataScopeUserID(c))
	if err != nil {
		crmFail(c, err)
		return
	}
	c.JSON(http.StatusOK, out)
}

// DueCount handles GET /crm/due-count for the header badge.
func (h *CrmHandler) DueCount(c *gin.Context) {
	c.JSON(http.StatusOK, gin.H{"count": h.svc.DueCount(c.Request.Context(), middleware.DataScopeUserID(c))})
}
