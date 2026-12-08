import { useEffect, useState, type ReactNode } from "react";
import { useLocation, useNavigate } from "react-router-dom";
import { keepPreviousData, useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { AlertTriangle, ChevronLeft, ChevronRight, FilterX, FolderOpen, MessageSquareText, Plus, Search, UserRound } from "lucide-react";
import { MainLayout } from "@/components/layout/MainLayout";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Textarea } from "@/components/ui/textarea";
import { Badge } from "@/components/ui/badge";
import { Switch } from "@/components/ui/switch";
import { Dialog, DialogContent, DialogFooter, DialogHeader, DialogTitle } from "@/components/ui/dialog";
import { JalaliDatePicker } from "@/components/ui/jalali-date-picker";
import { toast } from "@/hooks/use-toast";
import { useCurrentUser } from "@/hooks/useCurrentUser";
import { JALALI_MONTH_NAMES, isoToJalaliString, parseJalaliParts, toPersianDigits, todayJalaliString } from "@/lib/jalaliDate";
import { cn } from "@/lib/utils";
import { studentFilesApi, type FileFilters, type StudentFile, type StudentFileInput, type StudentFileMeta } from "@/api/studentFilesApi";

/*
 * Student files (Momtaz, 1405-09-16): the office's file of every student beyond money — filled in by
 * secretaries, filtered on any field (especially the birth month) and messaged in groups.
 */

export const GRADES = ["هفتم", "هشتم", "نهم", "دهم", "یازدهم", "دوازدهم", "فارغ‌التحصیل"];
export const FIELDS = ["ریاضی", "تجربی", "انسانی", "هنر", "زبان", "فنی و حرفه‌ای", "کاردانش", "متوسطه اول"];
const SCHOOL_TYPES = ["دولتی", "غیردولتی", "استعدادهای درخشان (سمپاد)", "نمونه دولتی", "شاهد", "هنرستان", "سایر"];
const PROVINCES = ["آذربایجان شرقی", "آذربایجان غربی", "اردبیل", "اصفهان", "البرز", "ایلام", "بوشهر", "تهران", "چهارمحال و بختیاری", "خراسان جنوبی", "خراسان رضوی", "خراسان شمالی", "خوزستان", "زنجان", "سمنان", "سیستان و بلوچستان", "فارس", "قزوین", "قم", "کردستان", "کرمان", "کرمانشاه", "کهگیلویه و بویراحمد", "گلستان", "گیلان", "لرستان", "مازندران", "مرکزی", "هرمزگان", "همدان", "یزد"];
const fa = (n: number | string) => toPersianDigits(String(n));
const onError = (e: Error) => toast({ variant: "destructive", title: "خطا", description: e.message });
const selectCls = "h-10 w-full rounded-md border border-input bg-background px-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring";
const uniq = (a: string[], b: string[]) => [...new Set([...a, ...b])];

function Field({ label, required, children, className }: { label: string; required?: boolean; children: ReactNode; className?: string }) {
  return (
    <div className={cn("space-y-1.5", className)}>
      <Label className="text-xs text-muted-foreground">{label}{required && <span className="text-destructive"> *</span>}</Label>
      {children}
    </div>
  );
}

function Pick({ value, onChange, options, all = "همه", ...rest }: { value: string; onChange: (v: string) => void; options: { value: string; label: string }[]; all?: string; "aria-label"?: string }) {
  return (
    <select className={selectCls} value={value} onChange={(e) => onChange(e.target.value)} {...rest}>
      <option value="">{all}</option>
      {options.map((o) => <option key={o.value} value={o.value}>{o.label}</option>)}
    </select>
  );
}

const strOpts = (xs: string[]) => xs.map((x) => ({ value: x, label: x }));
const monthOpts = JALALI_MONTH_NAMES.map((m, i) => ({ value: String(i + 1), label: m }));

const blank: StudentFileInput = {
  first_name: "", last_name: "", phone: "", birth_month: 0, birth_day: 0, grade: "", field: "", province: "", city: "", school_name: "", school_type: "",
  plan_id: null, join_date: "", advisor_id: null, home_address: "", postal_code: "", father_name: "", mother_name: "", father_job: "", mother_job: "", father_phone: "", mother_phone: "",
  referrer: "", removal_reason: "",
};

/** A new file started from elsewhere (the CRM's «ثبت پرونده»), passed as router state. */
export type FileDraft = Partial<Pick<StudentFileInput, "first_name" | "last_name" | "phone" | "father_phone" | "mother_phone" | "referrer">>;

const digits = (s: string) => s.replace(/[۰-۹]/g, (d) => String("۰۱۲۳۴۵۶۷۸۹".indexOf(d))).replace(/[^0-9]/g, "");
const grouped = (s: string) => (s ? Number(s).toLocaleString("fa-IR") : "");

function FileDialog({ file, meta, draft, onClose }: { file: StudentFile | "new"; meta: StudentFileMeta; draft?: FileDraft; onClose: () => void }) {
  const qc = useQueryClient();
  const isNew = file === "new";
  const [f, setF] = useState<StudentFileInput>(() => {
    if (isNew) return { ...blank, ...draft };
    const { enrollment_toman: _p, end_date: _e, ...rest } = file;
    return { ...rest, join_date: isoToJalaliString(file.join_date) };
  });
  const startPrice = isNew || !file.enrollment_toman ? "" : String(file.enrollment_toman);
  const [price, setPrice] = useState(startPrice);
  const removed = !isNew && file.status !== "ACTIVE";
  const set = <K extends keyof StudentFileInput>(k: K, v: StudentFileInput[K]) => setF((x) => ({ ...x, [k]: v }));
  const save = useMutation({
    mutationFn: () => {
      // The price is sent only when it was changed, so opening and saving a file never touches billing.
      const body = { ...f, enrollment_toman: price !== startPrice ? Number(price || 0) : null };
      return isNew ? studentFilesApi.create(body) : studentFilesApi.update(file.id, body);
    },
    onSuccess: () => { qc.invalidateQueries({ queryKey: ["student-files"] }); toast({ title: isNew ? "پرونده ثبت شد" : "پرونده ذخیره شد" }); onClose(); },
    onError,
  });
  const txt = (k: keyof StudentFileInput, label: string, required?: boolean, extra?: Partial<React.ComponentProps<typeof Input>>) => (
    <Field label={label} required={required}><Input value={(f[k] as string) ?? ""} onChange={(e) => set(k, e.target.value as never)} {...extra} /></Field>
  );
  return (
    <Dialog open onOpenChange={(o) => !o && onClose()}>
      <DialogContent dir="rtl" className="max-h-[92vh] max-w-3xl overflow-y-auto">
        <DialogHeader><DialogTitle>{isNew ? "پرونده جدید" : `پرونده ${file.first_name} ${file.last_name}`}</DialogTitle></DialogHeader>
        <section className="space-y-3">
          <h3 className="text-sm font-bold">اطلاعات اصلی <span className="font-normal text-muted-foreground">(اجباری)</span></h3>
          <div className="grid gap-3 sm:grid-cols-3">
            {txt("first_name", "نام", true)}
            {txt("last_name", "نام خانوادگی", true)}
            {txt("phone", "موبایل دانش‌آموز", false, { dir: "ltr", inputMode: "tel", placeholder: "09xxxxxxxxx" })}
            <Field label="ماه تولد" required><Pick value={f.birth_month ? String(f.birth_month) : ""} onChange={(v) => set("birth_month", Number(v))} options={monthOpts} all="انتخاب" /></Field>
            <Field label="روز تولد" required><Pick value={f.birth_day ? String(f.birth_day) : ""} onChange={(v) => set("birth_day", Number(v))} options={Array.from({ length: f.birth_month > 6 ? 30 : 31 }, (_, i) => ({ value: String(i + 1), label: fa(i + 1) }))} all="انتخاب" /></Field>
            <Field label="پایه" required><Pick value={f.grade} onChange={(v) => set("grade", v)} options={strOpts(GRADES)} all="انتخاب" /></Field>
            <Field label="رشته" required><Pick value={f.field} onChange={(v) => set("field", v)} options={strOpts(FIELDS)} all="انتخاب" /></Field>
            <Field label="استان" required><Pick value={f.province} onChange={(v) => set("province", v)} options={strOpts(PROVINCES)} all="انتخاب" /></Field>
            <Field label="شهر" required><Input list="sf-cities" value={f.city} onChange={(e) => set("city", e.target.value)} /></Field>
            <Field label="مدرسه" required><Input list="sf-schools" value={f.school_name} onChange={(e) => set("school_name", e.target.value)} /></Field>
            <Field label="نوع مدرسه" required><Pick value={f.school_type} onChange={(v) => set("school_type", v)} options={strOpts(uniq(SCHOOL_TYPES, meta.school_types))} all="انتخاب" /></Field>
            <Field label="طرح ثبت‌نامی" required><Pick value={f.plan_id ? String(f.plan_id) : ""} onChange={(v) => set("plan_id", v ? Number(v) : null)} options={meta.plans.map((p) => ({ value: String(p.id), label: p.name }))} all="انتخاب" /></Field>
            <Field label="تاریخ ثبت‌نام" required><JalaliDatePicker value={f.join_date} onChange={(v) => set("join_date", v)} /></Field>
            <Field label="مشاور" required><Pick value={f.advisor_id ? String(f.advisor_id) : ""} onChange={(v) => set("advisor_id", v ? Number(v) : null)} options={meta.advisors.map((a) => ({ value: String(a.id), label: a.name }))} all="انتخاب" /></Field>
            {txt("postal_code", "کد پستی", true, { dir: "ltr", inputMode: "numeric", maxLength: 10 })}
            <Field label="آدرس" required className="sm:col-span-3"><Input value={f.home_address} onChange={(e) => set("home_address", e.target.value)} /></Field>
          </div>
        </section>
        <section className="space-y-3 border-t pt-4">
          <h3 className="text-sm font-bold">ثبت‌نام <span className="font-normal text-muted-foreground">(اختیاری)</span></h3>
          <div className="grid gap-3 sm:grid-cols-3">
            <Field label="مبلغ ثبت‌نام (تومان)">
              <Input inputMode="numeric" dir="ltr" className="text-left tabular-nums" placeholder="مثلاً ۱۲٬۰۰۰٬۰۰۰" value={grouped(price)} onChange={(e) => setPrice(digits(e.target.value).slice(0, 11))} />
              <p className="text-[11px] text-muted-foreground">وقتی با طرح فرق دارد بنویسید؛ در بخش مالی هم همین مبلغ حساب می‌شود.</p>
            </Field>
            {txt("referrer", "معرف", false, { placeholder: "مثلاً نام دانش‌آموز، اینستاگرام، مدرسه" })}
          </div>
          {removed && (
            <div className="grid gap-3 rounded-md border border-destructive/30 bg-destructive/5 p-3 sm:grid-cols-3">
              <p className="text-sm text-destructive sm:col-span-3">این دانش‌آموز {file.status === "DELETED" ? "حذف شده" : "غیرفعال است"}{file.end_date ? ` (از ${fa(isoToJalaliString(file.end_date))})` : ""}.</p>
              <Field label="علت حذف" className="sm:col-span-3"><Input value={f.removal_reason} maxLength={300} onChange={(e) => set("removal_reason", e.target.value)} placeholder="مثلاً هزینه، رضایت نداشت، تغییر رشته، کنکور تمام شد" /></Field>
            </div>
          )}
        </section>
        <section className="space-y-3 border-t pt-4">
          <h3 className="text-sm font-bold">پدر و مادر <span className="font-normal text-muted-foreground">(اختیاری)</span></h3>
          <div className="grid gap-3 sm:grid-cols-3">
            {txt("father_name", "نام پدر")}
            {txt("father_job", "شغل پدر")}
            {txt("father_phone", "موبایل پدر", false, { dir: "ltr", inputMode: "tel" })}
            {txt("mother_name", "نام مادر")}
            {txt("mother_job", "شغل مادر")}
            {txt("mother_phone", "موبایل مادر", false, { dir: "ltr", inputMode: "tel" })}
          </div>
        </section>
        <datalist id="sf-cities">{meta.cities.map((c) => <option key={c} value={c} />)}</datalist>
        <datalist id="sf-schools">{meta.schools.map((c) => <option key={c} value={c} />)}</datalist>
        <DialogFooter className="gap-2">
          <Button variant="outline" onClick={onClose}>انصراف</Button>
          <Button onClick={() => save.mutate()} disabled={save.isPending}>{save.isPending ? "در حال ذخیره…" : "ذخیره پرونده"}</Button>
        </DialogFooter>
        {isNew && <p className="text-xs text-muted-foreground">این پرونده همان دانش‌آموزِ بخش مالی است و در صفحه «دانش‌آموزان» هم دیده می‌شود. اقساط و سهم مشاور را تیم مالی همان‌جا کامل می‌کند.</p>}
      </DialogContent>
    </Dialog>
  );
}

function MessageDialog({ filters, total, onClose }: { filters: FileFilters; total: number; onClose: () => void }) {
  const [to, setTo] = useState<string[]>(["student"]);
  const [text, setText] = useState("");
  const [confirm, setConfirm] = useState(false);
  const preview = useQuery({ queryKey: ["sf-preview", filters, to], queryFn: () => studentFilesApi.message(filters, { to, text: "", preview: true }), enabled: to.length > 0 });
  const send = useMutation({
    mutationFn: () => studentFilesApi.message(filters, { to, text, preview: false }),
    onSuccess: (r) => { toast({ title: "پیام در صف ارسال است", description: `${fa(r.queued ?? 0)} شماره` }); onClose(); },
    onError,
  });
  const toggle = (k: string) => setTo((x) => (x.includes(k) ? x.filter((y) => y !== k) : [...x, k]));
  return (
    <Dialog open onOpenChange={(o) => !o && onClose()}>
      <DialogContent dir="rtl" className="max-w-lg">
        <DialogHeader><DialogTitle>پیامک گروهی</DialogTitle></DialogHeader>
        <p className="text-sm text-muted-foreground">به {fa(total)} دانش‌آموزی که با فیلترهای فعلی پیدا شده‌اند.</p>
        <div className="flex flex-wrap gap-4">
          {[["student", "خود دانش‌آموز"], ["father", "پدر"], ["mother", "مادر"]].map(([k, l]) => (
            <label key={k} className="flex cursor-pointer items-center gap-2 text-sm"><input type="checkbox" checked={to.includes(k)} onChange={() => toggle(k)} className="rounded border-input" />{l}</label>
          ))}
        </div>
        <Textarea rows={5} maxLength={600} value={text} onChange={(e) => { setText(e.target.value); setConfirm(false); }} placeholder="مثلاً: تولدت مبارک! ممتازی‌شو برایت بهترین‌ها را آرزو می‌کند." />
        <p className="text-xs text-muted-foreground">{fa(text.length)} از ۶۰۰ حرف · هر ۷۰ حرف فارسی یک پیامک حساب می‌شود.</p>
        <p className="rounded-md bg-muted px-3 py-2 text-sm">{preview.isLoading ? "در حال شمردن…" : preview.data ? `${fa(preview.data.numbers ?? 0)} شماره (تکراری‌ها یک بار)` : "گیرنده را انتخاب کن"}</p>
        <DialogFooter className="gap-2">
          <Button variant="outline" onClick={onClose}>انصراف</Button>
          {!confirm ? <Button disabled={text.trim().length < 5 || !preview.data?.numbers} onClick={() => setConfirm(true)}>ارسال</Button>
            : <Button variant="destructive" disabled={send.isPending} onClick={() => send.mutate()}>{send.isPending ? "در حال ارسال…" : `بله، به ${fa(preview.data?.numbers ?? 0)} شماره بفرست`}</Button>}
        </DialogFooter>
      </DialogContent>
    </Dialog>
  );
}

const PAGE = 50;

export default function StudentFiles() {
  const { profile } = useCurrentUser();
  const canSms = !!profile && (profile.permissions === undefined || profile.full_access || profile.permissions.includes("STUDENT_SMS"));
  const [filters, setFilters] = useState<FileFilters>({});
  const [page, setPage] = useState(1);
  const location = useLocation();
  const navigate = useNavigate();
  // The CRM sends a won contact here to start their file.
  const [draft] = useState<FileDraft | undefined>(() => (location.state as { draft?: FileDraft } | null)?.draft);
  const [open, setOpen] = useState<StudentFile | "new" | null>(() => (draft ? "new" : null));
  useEffect(() => { if (draft) navigate(location.pathname, { replace: true, state: null }); }, []); // eslint-disable-line react-hooks/exhaustive-deps
  const [msg, setMsg] = useState(false);
  const setFilter = (k: string, v: string) => { setFilters((x) => ({ ...x, [k]: v || undefined })); setPage(1); };
  const meta = useQuery({ queryKey: ["student-files", "meta"], queryFn: studentFilesApi.meta });
  const q = useQuery({ queryKey: ["student-files", filters, page], queryFn: () => studentFilesApi.list({ ...filters, page: String(page), limit: String(PAGE) }), placeholderData: keepPreviousData });
  const m = meta.data;
  const active = Object.values(filters).filter(Boolean).length;
  const pages = Math.max(1, Math.ceil((q.data?.total ?? 0) / PAGE));
  const thisMonth = parseJalaliParts(todayJalaliString())?.jm ?? 0;

  return (
    <MainLayout title="پرونده دانش‌آموزان" subtitle="اطلاعات تحصیلی و خانوادگی، فیلتر و پیامک گروهی">
      <div className="mb-4 flex flex-wrap items-center gap-2">
        <div className="relative min-w-[220px] flex-1">
          <Search className="absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
          <Input className="pr-9" placeholder="جستجوی نام یا شماره" value={filters.q ?? ""} onChange={(e) => setFilter("q", e.target.value)} />
        </div>
        <Button onClick={() => setOpen("new")} disabled={!m}><Plus className="ml-1 h-4 w-4" />پرونده جدید</Button>
        {canSms && <Button variant="outline" onClick={() => setMsg(true)} disabled={!q.data?.total}><MessageSquareText className="ml-1 h-4 w-4" />پیامک به این فهرست</Button>}
        <Button variant="ghost" onClick={() => thisMonth && setFilter("birth_month", String(thisMonth))}>متولدین این ماه</Button>
      </div>

      <div className="card-elevated mb-4 grid grid-cols-2 gap-3 p-4 sm:grid-cols-3 lg:grid-cols-6">
        <Field label="ماه تولد"><Pick aria-label="ماه تولد" value={filters.birth_month ?? ""} onChange={(v) => setFilter("birth_month", v)} options={monthOpts} /></Field>
        <Field label="پایه"><Pick aria-label="پایه" value={filters.grade ?? ""} onChange={(v) => setFilter("grade", v)} options={strOpts(GRADES)} /></Field>
        <Field label="رشته"><Pick aria-label="رشته" value={filters.field ?? ""} onChange={(v) => setFilter("field", v)} options={strOpts(FIELDS)} /></Field>
        <Field label="استان"><Pick aria-label="استان" value={filters.province ?? ""} onChange={(v) => setFilter("province", v)} options={strOpts(uniq(m?.provinces ?? [], []))} /></Field>
        <Field label="شهر"><Pick aria-label="شهر" value={filters.city ?? ""} onChange={(v) => setFilter("city", v)} options={strOpts(m?.cities ?? [])} /></Field>
        <Field label="مدرسه"><Pick aria-label="مدرسه" value={filters.school ?? ""} onChange={(v) => setFilter("school", v)} options={strOpts(m?.schools ?? [])} /></Field>
        <Field label="نوع مدرسه"><Pick aria-label="نوع مدرسه" value={filters.school_type ?? ""} onChange={(v) => setFilter("school_type", v)} options={strOpts(m?.school_types ?? [])} /></Field>
        <Field label="طرح ثبت‌نامی"><Pick aria-label="طرح" value={filters.plan_id ?? ""} onChange={(v) => setFilter("plan_id", v)} options={(m?.plans ?? []).map((p) => ({ value: String(p.id), label: p.name }))} /></Field>
        <Field label="مشاور"><Pick aria-label="مشاور" value={filters.advisor_id ?? ""} onChange={(v) => setFilter("advisor_id", v)} options={(m?.advisors ?? []).map((a) => ({ value: String(a.id), label: a.name }))} /></Field>
        <Field label="ثبت‌نام از"><JalaliDatePicker value={filters.join_from ?? ""} onChange={(v) => setFilter("join_from", v)} clearable /></Field>
        <Field label="ثبت‌نام تا"><JalaliDatePicker value={filters.join_to ?? ""} onChange={(v) => setFilter("join_to", v)} clearable /></Field>
        <Field label="وضعیت"><Pick aria-label="وضعیت" value={filters.status ?? ""} onChange={(v) => setFilter("status", v)} all="فعال" options={[{ value: "INACTIVE", label: "غیرفعال" }, { value: "DELETED", label: "حذف‌شده" }, { value: "ALL", label: "همه" }]} /></Field>
        <label className="col-span-2 flex items-center gap-2 text-sm"><Switch checked={filters.incomplete === "1"} onCheckedChange={(v) => setFilter("incomplete", v ? "1" : "")} />فقط پرونده‌های ناقص</label>
        {active > 0 && <Button variant="ghost" className="sm:col-span-1" onClick={() => { setFilters({}); setPage(1); }}><FilterX className="ml-1 h-4 w-4" />پاک کردن فیلترها</Button>}
      </div>

      <div className="card-elevated overflow-hidden">
        <div className="flex items-center justify-between border-b px-4 py-3 text-sm">
          <span className="font-bold">{q.data ? `${fa(q.data.total)} دانش‌آموز` : "…"}</span>
          {pages > 1 && <span className="flex items-center gap-1">
            <Button size="icon" variant="ghost" aria-label="صفحه قبل" disabled={page <= 1} onClick={() => setPage(page - 1)}><ChevronRight className="h-4 w-4" /></Button>
            {fa(page)} از {fa(pages)}
            <Button size="icon" variant="ghost" aria-label="صفحه بعد" disabled={page >= pages} onClick={() => setPage(page + 1)}><ChevronLeft className="h-4 w-4" /></Button>
          </span>}
        </div>
        {q.isError ? <p className="p-8 text-center text-destructive">{(q.error as Error).message}</p>
          : !q.data ? <p className="p-8 text-center text-muted-foreground">در حال بارگذاری…</p>
          : !q.data.data.length ? <div className="flex flex-col items-center gap-2 p-10 text-muted-foreground"><FolderOpen className="h-8 w-8" />پرونده‌ای با این فیلترها نیست.</div>
          : <div className="overflow-x-auto">
            <table className="w-full text-sm">
              <thead className="bg-muted/50 text-xs text-muted-foreground">
                <tr>{["نام", "تولد", "پایه و رشته", "شهر", "مدرسه", "طرح", "مشاور", "ثبت‌نام", "پرونده"].map((h) => <th key={h} className="px-3 py-2 text-start font-medium">{h}</th>)}</tr>
              </thead>
              <tbody>
                {q.data.data.map((s) => (
                  <tr key={s.id} onClick={() => setOpen(s)} className="cursor-pointer border-t hover:bg-muted/40">
                    <td className="px-3 py-2.5"><span className="flex items-center gap-2 font-medium"><UserRound className="h-4 w-4 text-muted-foreground" />{s.first_name} {s.last_name}</span></td>
                    <td className="px-3 py-2.5">{s.birth_month ? `${fa(s.birth_day || "؟")} ${JALALI_MONTH_NAMES[s.birth_month - 1]}` : "—"}</td>
                    <td className="px-3 py-2.5">{[s.grade, s.field].filter(Boolean).join(" · ") || "—"}</td>
                    <td className="px-3 py-2.5">{s.city || "—"}</td>
                    <td className="px-3 py-2.5">{s.school_name || "—"}{s.school_type && <span className="block text-xs text-muted-foreground">{s.school_type}</span>}</td>
                    <td className="px-3 py-2.5">{s.plan_name || "—"}</td>
                    <td className="px-3 py-2.5">{s.advisor_name || "—"}</td>
                    <td className="px-3 py-2.5">{s.join_date ? fa(isoToJalaliString(s.join_date)) : "—"}</td>
                    <td className="px-3 py-2.5">{s.missing.length ? <Badge variant="outline" className="gap-1 border-amber-400 text-amber-700" title={s.missing.join("، ")}><AlertTriangle className="h-3 w-3" />{fa(s.missing.length)} مورد ناقص</Badge> : <Badge variant="outline" className="border-emerald-400 text-emerald-700">کامل</Badge>}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>}
      </div>

      {open && m && <FileDialog file={open} meta={m} draft={open === "new" ? draft : undefined} onClose={() => setOpen(null)} />}
      {msg && <MessageDialog filters={filters} total={q.data?.total ?? 0} onClose={() => setMsg(false)} />}
    </MainLayout>
  );
}
