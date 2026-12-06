import { API_BASE, apiFail, authFetch, getAuthHeaders } from "./apiClient";

export type StageKind = "OPEN" | "WON" | "LOST";

export interface CrmStage {
  id: number;
  name: string;
  position: number;
  kind: StageKind;
  color: string;
}

export interface CrmLostReason {
  id: number;
  name: string;
  position: number;
  active: boolean;
}

export interface CrmAgent {
  id: number;
  name: string;
}

export interface CrmSettings {
  auto_assign: number[];
  sms_body_id: number;
  noanswer_body_id: number;
  digest_body_id: number;
  webinar_body_id: number;
  alert_phones: string[];
  alert_body_id: number;
  /** read-only: a free-text sender line is configured */
  alert_text_ok?: boolean;
}

export interface CrmMeta {
  stages: CrmStage[];
  lost_reasons: CrmLostReason[];
  agents: CrmAgent[];
  manager: boolean;
  me: number | null;
  api_key?: string;
  settings?: CrmSettings;
}

export interface CrmContact {
  id: number;
  name: string;
  phone: string;
  parent_phone: string;
  audience: "" | "STUDENT" | "PARENT";
  grade: string;
  field: string;
  province: string;
  city: string;
  school: string;
  source: string;
  source_label: string;
  campaign: string;
  form: string;
  landing_url: string;
  referrer: string;
  link_id: number | null;
  stage_id: number;
  stage_changed_at: string;
  lost_reason_id: number | null;
  assignee_id: number | null;
  interested_plan: string;
  deal_toman: number;
  next_follow_up_at: string | null;
  consent: boolean;
  note: string;
  requests: number;
  last_request_at: string;
  created_at: string;
  /** an enrolled student this number belongs to (the student, or as = father / mother) */
  student?: { id: number; name: string; status?: string; as?: "student" | "father" | "mother" };
}

export interface CrmActivity {
  ID: number;
  ContactID: number;
  UserID: number | null;
  Kind: "SUBMIT" | "NOTE" | "CALL" | "STAGE" | "ASSIGN" | "PURCHASE" | "EDIT" | "SMS";
  Text: string;
  CreatedAt: string;
}

export interface CrmCount {
  key: string;
  label: string;
  total: number;
  won: number;
}

export interface CrmReport {
  days: number;
  total: number;
  won: number;
  lost: number;
  won_toman: number;
  today: number;
  overdue: number;
  unassigned: number;
  funnel: { stage_id: number; name: string; kind: StageKind; reached: number; now: number }[];
  sources: CrmCount[] | null;
  forms: CrmCount[] | null;
  lost_reasons: CrmCount[] | null;
  agents: { user_id: number; name: string; total: number; won: number; lost: number; open: number; overdue: number }[] | null;
  daily: CrmCount[];
}

export type ContactPatch = Partial<{
  name: string;
  phone: string;
  parent_phone: string;
  audience: string;
  grade: string;
  field: string;
  province: string;
  city: string;
  school: string;
  source: string;
  campaign: string;
  stage_id: number;
  lost_reason_id: number;
  assignee_id: number;
  interested_plan: string;
  deal_toman: number;
  next_follow_up_at: string;
  clear_follow_up: boolean;
  consent: boolean;
  note: string;
}>;

export interface CrmLinkPurpose {
  key: string;
  label: string;
  target: string;
  hint: string;
}

export interface CrmLink {
  id: number;
  code: string;
  title: string;
  purpose: string;
  purpose_label: string;
  target: string;
  source: string;
  source_label: string;
  campaign: string;
  assignee_id: number | null;
  referrer_phone: string;
  active: boolean;
  clicks: number;
  downloads?: number;
  last_click_at: string | null;
  created_at: string;
  url: string;
  redirect: string;
  leads: number;
  won: number;
  won_toman: number;
}

export interface CrmLinkInput {
  title: string;
  code?: string;
  purpose: string;
  target: string;
  source: string;
  campaign: string;
  assignee_id: number | null;
  referrer_phone: string;
  active?: boolean;
}

async function call<T>(path: string, init: RequestInit = {}, fallback = "خطا در ارتباط با سرور"): Promise<T> {
  const res = await authFetch(`${API_BASE}${path}`, {
    ...init,
    headers: { "Content-Type": "application/json", ...getAuthHeaders(), ...(init.headers ?? {}) },
  });
  if (res.status === 204) return undefined as T;
  const data = await res.json().catch(() => null);
  if (!res.ok) apiFail(data, fallback, res);
  return data as T;
}

const json = (method: string, body: unknown): RequestInit => ({ method, body: JSON.stringify(body) });

export const crmApi = {
  meta: () => call<CrmMeta>("/crm/meta"),
  contacts: (params: Record<string, string | undefined>) => {
    const q = new URLSearchParams();
    Object.entries(params).forEach(([k, v]) => v && q.set(k, v));
    return call<{ data: CrmContact[]; total: number; stage_counts: Record<string, number> }>(`/crm/contacts?${q}`);
  },
  checkPhone: (phone: string) => call<{ phone?: string; contact_id?: number; student?: { id: number; name: string; status: string; as: string } }>(`/crm/check-phone?phone=${encodeURIComponent(phone)}`),
  contact: (id: number) => call<{ contact: CrmContact; activities: CrmActivity[] }>(`/crm/contacts/${id}`),
  create: (p: ContactPatch) => call<CrmContact>("/crm/contacts", json("POST", p), "ثبت پرونده ناموفق بود"),
  update: (id: number, p: ContactPatch) => call<CrmContact>(`/crm/contacts/${id}`, json("PATCH", p), "ذخیره ناموفق بود"),
  remove: (id: number) => call<void>(`/crm/contacts/${id}`, { method: "DELETE" }, "حذف ناموفق بود"),
  note: (id: number, kind: "NOTE" | "CALL", text: string) =>
    call<CrmActivity>(`/crm/contacts/${id}/notes`, json("POST", { kind, text }), "ثبت یادداشت ناموفق بود"),
  noAnswer: (id: number) =>
    call<{ attempts: number; next_follow_up_at: string; sms_sent: boolean; sms_enabled: boolean }>(`/crm/contacts/${id}/no-answer`, { method: "POST" }, "ثبت ناموفق بود"),
  dueCount: () => call<{ count: number }>("/crm/due-count"),
  report: (days: number) => call<CrmReport>(`/crm/reports?days=${days}`),
  createStage: (p: { name: string; kind: StageKind; color: string }) => call<CrmStage>("/crm/stages", json("POST", p)),
  updateStage: (id: number, p: { name: string; kind: StageKind; color: string }) => call<CrmStage>(`/crm/stages/${id}`, json("PUT", p)),
  deleteStage: (id: number) => call<void>(`/crm/stages/${id}`, { method: "DELETE" }),
  reorderStages: (ids: number[]) => call<void>("/crm/stages/order", json("PUT", { ids })),
  saveLostReason: (id: number | null, p: { name: string; active: boolean }) =>
    call<CrmLostReason>(id ? `/crm/lost-reasons/${id}` : "/crm/lost-reasons", json(id ? "PUT" : "POST", p)),
  saveSettings: (p: CrmSettings) => call<CrmSettings>("/crm/settings", json("PUT", p)),
  links: () => call<{ links: CrmLink[]; purposes: CrmLinkPurpose[]; base: string }>("/crm/links"),
  createLink: (p: CrmLinkInput) => call<CrmLink>("/crm/links", json("POST", p), "ساخت لینک ناموفق بود"),
  updateLink: (id: number, p: CrmLinkInput) => call<CrmLink>(`/crm/links/${id}`, json("PUT", p), "ذخیره لینک ناموفق بود"),
  deleteLink: (id: number) => call<void>(`/crm/links/${id}`, { method: "DELETE" }, "حذف لینک ناموفق بود"),
  rotateKey: () => call<{ api_key: string }>("/crm/settings/key", { method: "POST" }),
};

/** Tailwind classes per stage colour (literal so the build keeps them). */
export const STAGE_COLORS: Record<string, { dot: string; chip: string; label: string }> = {
  sky: { dot: "bg-sky-500", chip: "bg-sky-100 text-sky-800 dark:bg-sky-500/15 dark:text-sky-300", label: "آبی" },
  amber: { dot: "bg-amber-500", chip: "bg-amber-100 text-amber-800 dark:bg-amber-500/15 dark:text-amber-300", label: "زرد" },
  orange: { dot: "bg-orange-500", chip: "bg-orange-100 text-orange-800 dark:bg-orange-500/15 dark:text-orange-300", label: "نارنجی" },
  violet: { dot: "bg-violet-500", chip: "bg-violet-100 text-violet-800 dark:bg-violet-500/15 dark:text-violet-300", label: "بنفش" },
  fuchsia: { dot: "bg-fuchsia-500", chip: "bg-fuchsia-100 text-fuchsia-800 dark:bg-fuchsia-500/15 dark:text-fuchsia-300", label: "صورتی" },
  teal: { dot: "bg-teal-500", chip: "bg-teal-100 text-teal-800 dark:bg-teal-500/15 dark:text-teal-300", label: "فیروزه‌ای" },
  emerald: { dot: "bg-emerald-500", chip: "bg-emerald-100 text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-300", label: "سبز" },
  rose: { dot: "bg-rose-500", chip: "bg-rose-100 text-rose-800 dark:bg-rose-500/15 dark:text-rose-300", label: "قرمز" },
  slate: { dot: "bg-slate-400", chip: "bg-muted text-muted-foreground", label: "خاکستری" },
};

export const stageColor = (c: string) => STAGE_COLORS[c] ?? STAGE_COLORS.slate;

export const GRADES = ["هفتم", "هشتم", "نهم", "دهم", "یازدهم", "دوازدهم", "پشت‌کنکوری", "دانشجو"];
export const FIELDS = ["تجربی", "ریاضی", "انسانی", "هنر", "زبان", "فنی و حرفه‌ای"];
export const PROVINCES = [
  "آذربایجان شرقی", "آذربایجان غربی", "اردبیل", "اصفهان", "البرز", "ایلام", "بوشهر", "تهران", "چهارمحال و بختیاری",
  "خراسان جنوبی", "خراسان رضوی", "خراسان شمالی", "خوزستان", "زنجان", "سمنان", "سیستان و بلوچستان", "فارس", "قزوین",
  "قم", "کردستان", "کرمان", "کرمانشاه", "کهگیلویه و بویراحمد", "گلستان", "گیلان", "لرستان", "مازندران", "مرکزی",
  "هرمزگان", "همدان", "یزد", "خارج از کشور",
];
export const SOURCES: { key: string; label: string }[] = [
  { key: "instagram", label: "اینستاگرام" },
  { key: "telegram", label: "تلگرام" },
  { key: "google", label: "گوگل" },
  { key: "site", label: "سایت" },
  { key: "ads", label: "تبلیغات" },
  { key: "referral", label: "معرفی دوستان" },
  { key: "app", label: "اپ ممتازی‌شو" },
  { key: "direct", label: "مستقیم" },
];
export const ACTIVITY_LABELS: Record<CrmActivity["Kind"], string> = {
  SUBMIT: "ثبت فرم",
  NOTE: "یادداشت",
  CALL: "تماس",
  STAGE: "تغییر مرحله",
  ASSIGN: "ارجاع",
  PURCHASE: "خرید",
  EDIT: "ویرایش",
  SMS: "پیامک",
};
