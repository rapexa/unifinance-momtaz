import { API_BASE, apiFail, authFetch, getAuthHeaders } from "./apiClient";

/** A student's non-financial file (پرونده). */
export interface StudentFile {
  id: number;
  first_name: string;
  last_name: string;
  phone: string;
  status: string;
  birth_month: number;
  birth_day: number;
  grade: string;
  field: string;
  province: string;
  city: string;
  school_name: string;
  school_type: string;
  plan_id: number | null;
  plan_name: string;
  join_date: string;
  advisor_id: number | null;
  advisor_name: string;
  home_address: string;
  postal_code: string;
  father_name: string;
  mother_name: string;
  father_job: string;
  mother_job: string;
  father_phone: string;
  mother_phone: string;
  /** Registration price agreed with this student (toman); 0 when not set. */
  enrollment_toman: number;
  referrer: string;
  removal_reason: string;
  end_date: string;
  missing: string[];
}

export type StudentFileInput = Omit<StudentFile, "id" | "status" | "plan_name" | "advisor_name" | "missing" | "enrollment_toman" | "end_date"> & {
  /** Omit or null to keep the price as it is. */
  enrollment_toman?: number | null;
};

export interface StudentFileMeta {
  advisors: { id: number; name: string }[];
  plans: { id: number; name: string }[];
  provinces: string[];
  cities: string[];
  schools: string[];
  school_types: string[];
  sms: boolean;
}

export type FileFilters = Record<string, string | undefined>;

export interface RegistrationMonth {
  month: number;
  label: string;
  joins: number;
  removals: number;
  net: number;
  enrolled_toman: number;
}

export interface RegistrationRow {
  id: number;
  name: string;
  phone: string;
  grade: string;
  field: string;
  city: string;
  school: string;
  plan: string;
  advisor: string;
  channel: string;
  status: string;
  join_date: string;
  end_date: string;
  days: number;
  enrollment_toman: number;
  referrer: string;
  removal_reason: string;
}

export interface AdvisorRegistrations {
  advisor_id: number | null;
  name: string;
  joins: number;
  removals: number;
  active: number;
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

const qs = (f: FileFilters) => {
  const q = new URLSearchParams();
  Object.entries(f).forEach(([k, v]) => v && q.set(k, v));
  return q.toString();
};

export const studentFilesApi = {
  meta: () => call<StudentFileMeta>("/student-files/meta"),
  list: (f: FileFilters) => call<{ data: StudentFile[]; total: number }>(`/student-files?${qs(f)}`),
  create: (p: StudentFileInput) => call<StudentFile>("/student-files", { method: "POST", body: JSON.stringify(p) }, "ثبت پرونده ناموفق بود"),
  update: (id: number, p: StudentFileInput) => call<StudentFile>(`/student-files/${id}`, { method: "PUT", body: JSON.stringify(p) }, "ذخیره پرونده ناموفق بود"),
  message: (f: FileFilters, body: { to: string[]; text: string; preview: boolean }) =>
    call<{ students?: number; numbers?: number; queued?: number }>(`/student-messages?${qs(f)}`, { method: "POST", body: JSON.stringify(body) }, "ارسال پیام ناموفق بود"),
  registrations: (year?: number) =>
    call<{ year: number; months: RegistrationMonth[]; joins: number; removals: number; enrolled_toman: number; active: number; by_advisor: AdvisorRegistrations[]; reasons: { reason: string; n: number }[] }>(`/dashboard/registrations${year ? `?year=${year}` : ""}`),
  /** month 0 = the whole year; advisorId 0 = students without an advisor. */
  registrationDetail: (year: number, month: number, kind: "joins" | "removals", advisorId?: number | null) =>
    call<{ data: RegistrationRow[]; label: string }>(
      `/dashboard/registrations/detail?year=${year}&month=${month}&kind=${kind}${advisorId !== undefined ? `&advisor_id=${advisorId ?? 0}` : ""}`,
    ),
};
