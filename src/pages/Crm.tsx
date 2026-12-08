import { useEffect, useMemo, useState } from "react";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { useNavigate } from "react-router-dom";
import {
  AlarmClock, ArrowDown, ArrowUp, ChevronLeft, Copy, KeyRound, MessageSquare, Phone, PhoneCall, PhoneMissed, Plus, RefreshCw,
  Search, Trash2, UserPlus, UserRound,
} from "lucide-react";
import { MainLayout } from "@/components/layout/MainLayout";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Textarea } from "@/components/ui/textarea";
import { Switch } from "@/components/ui/switch";
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select";
import { Sheet, SheetContent, SheetHeader, SheetTitle } from "@/components/ui/sheet";
import { Dialog, DialogContent, DialogFooter, DialogHeader, DialogTitle } from "@/components/ui/dialog";
import { Tabs, TabsContent, TabsList, TabsTrigger } from "@/components/ui/tabs";
import { JalaliDatePicker } from "@/components/ui/jalali-date-picker";
import { toast } from "@/hooks/use-toast";
import { API_BASE } from "@/api/apiClient";
import {
  ACTIVITY_LABELS, FIELDS, GRADES, PROVINCES, SOURCES, STAGE_COLORS, crmApi, stageColor,
  type ContactPatch, type CrmContact, type CrmMeta, type CrmStage, type StageKind,
} from "@/api/crmApi";
import { formatIsoDateTimeShamsi, isoToJalaliString, jalaliToGregorianIso, toPersianDigits } from "@/lib/jalaliDate";
import { cn } from "@/lib/utils";
import { LinksTab } from "./CrmLinks";

const fa = (n: number | string) => toPersianDigits(String(n));
const money = (n: number) => `${toPersianDigits(n.toLocaleString("en-US"))} تومان`;
const onError = (e: Error) => toast({ variant: "destructive", title: "خطا", description: e.message });
const NONE = "__none";

function ago(iso: string) {
  const m = Math.max(0, Math.round((Date.now() - new Date(iso).getTime()) / 60000));
  if (m < 1) return "همین حالا";
  if (m < 60) return `${fa(m)} دقیقه پیش`;
  const h = Math.round(m / 60);
  if (h < 24) return `${fa(h)} ساعت پیش`;
  const d = Math.round(h / 24);
  return d < 31 ? `${fa(d)} روز پیش` : formatIsoDateTimeShamsi(iso).split(" ")[0];
}

const isDue = (c: CrmContact) => !!c.next_follow_up_at && new Date(c.next_follow_up_at).getTime() <= Date.now();
/** Follow-ups are set by day; 09:00 Tehran so the card turns red that morning. */
const followUpIso = (jalali: string) => (jalali ? `${jalaliToGregorianIso(jalali)}T09:00:00+03:30` : "");

function SelectField({ label, value, onChange, options, placeholder = "انتخاب کنید" }: {
  label: string; value: string; onChange: (v: string) => void; options: { value: string; label: string }[]; placeholder?: string;
}) {
  return (
    <div className="space-y-1.5">
      <Label className="text-xs text-muted-foreground">{label}</Label>
      <Select value={value || NONE} onValueChange={(v) => onChange(v === NONE ? "" : v)}>
        <SelectTrigger className="h-10"><SelectValue placeholder={placeholder} /></SelectTrigger>
        <SelectContent>
          <SelectItem value={NONE}>—</SelectItem>
          {options.map((o) => <SelectItem key={o.value} value={o.value}>{o.label}</SelectItem>)}
        </SelectContent>
      </Select>
    </div>
  );
}

const opts = (xs: string[]) => xs.map((x) => ({ value: x, label: x }));

// ---------------------------------------------------------------- board

/** "already our student" label for a CRM number. */
const studentTag = (m: { name: string; as?: string; status?: string }) =>
  `${m.as === "father" ? "پدرِ " : m.as === "mother" ? "مادرِ " : ""}دانش‌آموز ما${m.status && m.status !== "ACTIVE" ? " (قبلی)" : ""}`;

function ContactCard({ c, meta, onOpen }: { c: CrmContact; meta: CrmMeta; onOpen: () => void }) {
  const agent = meta.agents.find((a) => a.id === c.assignee_id);
  return (
    <button
      type="button"
      draggable
      onDragStart={(e) => e.dataTransfer.setData("text/plain", String(c.id))}
      onClick={onOpen}
      className={cn(
        "w-full rounded-xl border bg-card p-3 text-right shadow-sm transition hover:border-primary/50 hover:shadow focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary",
        isDue(c) && "border-rose-300 dark:border-rose-500/50",
      )}
    >
      <div className="flex items-start justify-between gap-2">
        <p className="min-w-0 truncate font-bold">{c.name || "بی‌نام"}</p>
        {c.requests > 1 && <span className="shrink-0 rounded-full bg-primary/10 px-2 py-0.5 text-[11px] font-bold text-primary">{fa(c.requests)} بار</span>}
      </div>
      <p className="mt-0.5 text-sm text-muted-foreground" dir="ltr">{fa(c.phone)}</p>
      <div className="mt-2 flex flex-wrap gap-1 text-[11px]">
        {c.student && <span className="rounded-full bg-emerald-100 px-2 py-0.5 font-bold text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-300" title={c.student.name}>{studentTag(c.student)}</span>}
        {c.audience === "PARENT" && <span className="rounded-full bg-amber-100 px-2 py-0.5 text-amber-800 dark:bg-amber-500/15 dark:text-amber-300">والد</span>}
        {c.grade && <span className="rounded-full bg-muted px-2 py-0.5">{c.grade}</span>}
        {c.field && <span className="rounded-full bg-muted px-2 py-0.5">{c.field}</span>}
        <span className="rounded-full bg-muted px-2 py-0.5">{c.source_label}</span>
      </div>
      <div className="mt-2 flex items-center justify-between gap-2 text-[11.5px] text-muted-foreground">
        <span className="truncate">{agent ? agent.name : "بدون کارشناس"}</span>
        {c.next_follow_up_at ? (
          <span className={cn("inline-flex shrink-0 items-center gap-1", isDue(c) && "font-bold text-rose-600 dark:text-rose-400")}>
            <AlarmClock className="h-3.5 w-3.5" />{isoToJalaliString(c.next_follow_up_at).slice(5)}
          </span>
        ) : <span className="shrink-0">{ago(c.last_request_at)}</span>}
      </div>
    </button>
  );
}

function Board({ meta, list, onOpen, onMove }: {
  meta: CrmMeta; list: CrmContact[]; onOpen: (id: number) => void; onMove: (id: number, stage: CrmStage) => void;
}) {
  const [over, setOver] = useState<number | null>(null);
  return (
    <div className="-mx-4 flex snap-x snap-mandatory gap-3 overflow-x-auto px-4 pb-4 sm:mx-0 sm:px-0">
      {meta.stages.map((st) => {
        const items = list.filter((c) => c.stage_id === st.id);
        return (
          <section
            key={st.id}
            aria-label={st.name}
            onDragOver={(e) => { e.preventDefault(); setOver(st.id); }}
            onDragLeave={() => setOver(null)}
            onDrop={(e) => { e.preventDefault(); setOver(null); const id = Number(e.dataTransfer.getData("text/plain")); if (id) onMove(id, st); }}
            className={cn("flex w-[82vw] max-w-[300px] shrink-0 snap-start flex-col rounded-2xl bg-muted/50 p-2.5 sm:w-72", over === st.id && "ring-2 ring-primary")}
          >
            <header className="mb-2 flex items-center gap-2 px-1">
              <span className={cn("h-2.5 w-2.5 rounded-full", stageColor(st.color).dot)} />
              <h3 className="flex-1 truncate text-sm font-bold">{st.name}</h3>
              <span className="rounded-full bg-background px-2 py-0.5 text-xs font-bold tabular-nums">{fa(items.length)}</span>
            </header>
            <div className="flex max-h-[65vh] flex-col gap-2 overflow-y-auto">
              {items.map((c) => <ContactCard key={c.id} c={c} meta={meta} onOpen={() => onOpen(c.id)} />)}
              {items.length === 0 && <p className="px-1 py-6 text-center text-xs text-muted-foreground">خالی</p>}
            </div>
          </section>
        );
      })}
    </div>
  );
}

// ---------------------------------------------------------------- contact sheet

function ContactSheet({ id, meta, onClose }: { id: number | null; meta: CrmMeta; onClose: () => void }) {
  const qc = useQueryClient();
  const navigate = useNavigate();
  const q = useQuery({ queryKey: ["crm-contact", id], queryFn: () => crmApi.contact(id!), enabled: !!id });
  const [f, setF] = useState<CrmContact | null>(null);
  const [note, setNote] = useState("");
  useEffect(() => { if (q.data) setF(q.data.contact); }, [q.data]);
  const refresh = () => { qc.invalidateQueries({ queryKey: ["crm-contacts"] }); qc.invalidateQueries({ queryKey: ["crm-contact", id] }); qc.invalidateQueries({ queryKey: ["crm-report"] }); };
  const save = useMutation({ mutationFn: (p: ContactPatch) => crmApi.update(id!, p), onSuccess: () => { refresh(); toast({ title: "ذخیره شد" }); }, onError });
  const quick = useMutation({ mutationFn: (p: ContactPatch) => crmApi.update(id!, p), onSuccess: refresh, onError });
  const addNote = useMutation({ mutationFn: (kind: "NOTE" | "CALL") => crmApi.note(id!, kind, note), onSuccess: () => { setNote(""); refresh(); }, onError });
  const noAnswer = useMutation({
    mutationFn: () => crmApi.noAnswer(id!),
    onSuccess: (r) => {
      refresh();
      toast({ title: `تماس بی‌پاسخ (بار ${fa(r.attempts)}) ثبت شد`, description: `فردا صبح دوباره در «پیگیری امروز» می‌آید${r.sms_sent ? "؛ پیامک «تماس گرفتیم» هم رفت." : "."}` });
    },
    onError,
  });
  const remove = useMutation({ mutationFn: () => crmApi.remove(id!), onSuccess: () => { refresh(); onClose(); toast({ title: "از قیف فروش حذف شد", description: "اطلاعات مالی دست نخورد." }); }, onError });
  const stage = meta.stages.find((s) => s.id === f?.stage_id);
  const set = <K extends keyof CrmContact>(k: K, v: CrmContact[K]) => setF((x) => (x ? { ...x, [k]: v } : x));

  const saveInfo = () => f && save.mutate({
    name: f.name, phone: f.phone, parent_phone: f.parent_phone, audience: f.audience, grade: f.grade, field: f.field,
    province: f.province, city: f.city, school: f.school, source: f.source, campaign: f.campaign,
    interested_plan: f.interested_plan, deal_toman: f.deal_toman, note: f.note, consent: f.consent,
  });

  return (
    <Sheet open={!!id} onOpenChange={(o) => !o && onClose()}>
      <SheetContent side="left" dir="rtl" className="w-full overflow-y-auto p-0 text-right sm:max-w-lg">
        {!f ? <>
          <SheetTitle className="sr-only">پرونده</SheetTitle>
          <p className="p-8 text-center text-muted-foreground">{q.isError ? (q.error as Error).message : "در حال بارگذاری..."}</p>
        </> : (
          <div className="space-y-5 p-5">
            <SheetHeader className="space-y-1 text-right">
              <SheetTitle className="text-xl">{f.name || "بی‌نام"}</SheetTitle>
              <div className="flex flex-wrap items-center gap-2 text-sm">
                <a href={`tel:${f.phone}`} dir="ltr" className="inline-flex items-center gap-1.5 rounded-lg bg-primary px-3 py-1.5 font-bold text-primary-foreground">
                  <Phone className="h-4 w-4" />{fa(f.phone)}
                </a>
                <Button variant="outline" size="sm" onClick={() => { navigator.clipboard?.writeText(f.phone); toast({ title: "شماره کپی شد" }); }}>
                  <Copy className="ml-1 h-3.5 w-3.5" />کپی
                </Button>
                {q.data && !q.data.contact.student && (
                  <Button variant="outline" size="sm" onClick={() => {
                    const p = new URLSearchParams({ new: "1", phone: f.phone });
                    if (f.name) p.set("name", f.name);
                    if (f.school) p.set("school", f.school);
                    if (f.parent_phone) p.set("parent_phone", f.parent_phone);
                    navigate(`/students?${p}`);
                  }}>
                    <UserPlus className="ml-1 h-3.5 w-3.5" />ثبت به‌عنوان دانش‌آموز
                  </Button>
                )}
                {q.data?.contact.student && (
                  <span className="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-bold text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-300">
                    {studentTag(q.data.contact.student)}: {q.data.contact.student.name}
                  </span>
                )}
              </div>
              {stage?.kind === "WON" && q.data && !q.data.contact.student && (
                <p className="rounded-lg bg-emerald-50 px-3 py-2 text-sm text-emerald-900 dark:bg-emerald-500/10 dark:text-emerald-200">
                  خرید کرده؛ با «ثبت به‌عنوان دانش‌آموز» به بخش مالی و پرونده دانش‌آموزان اضافه می‌شود. تا آن را نزنید خودکار اضافه نمی‌شود.
                </p>
              )}
              <p className="text-xs text-muted-foreground">
                از «{f.form}» · {f.source_label}{f.campaign && ` · ${f.campaign}`} · {formatIsoDateTimeShamsi(f.created_at)}
                {f.requests > 1 && ` · ${fa(f.requests)} بار درخواست داده`}
              </p>
            </SheetHeader>

            <div className="grid grid-cols-2 gap-3 rounded-2xl border p-3">
              <SelectField label="مرحله" value={String(f.stage_id)} onChange={(v) => v && quick.mutate({ stage_id: Number(v) })}
                options={meta.stages.map((s) => ({ value: String(s.id), label: s.name }))} />
              <SelectField label="کارشناس" value={f.assignee_id ? String(f.assignee_id) : ""} onChange={(v) => quick.mutate({ assignee_id: Number(v || 0) })}
                options={meta.agents.map((a) => ({ value: String(a.id), label: a.name }))} placeholder="بدون کارشناس" />
              {stage?.kind === "LOST" && (
                <div className="col-span-2">
                  <SelectField label="دلیل عدم خرید" value={f.lost_reason_id ? String(f.lost_reason_id) : ""} onChange={(v) => quick.mutate({ lost_reason_id: Number(v || 0) })}
                    options={meta.lost_reasons.filter((r) => r.active || r.id === f.lost_reason_id).map((r) => ({ value: String(r.id), label: r.name }))} />
                </div>
              )}
              <div className="col-span-2 space-y-1.5">
                <Label className="text-xs text-muted-foreground">پیگیری بعدی</Label>
                <JalaliDatePicker
                  value={isoToJalaliString(f.next_follow_up_at)}
                  onChange={(v) => quick.mutate(v ? { next_follow_up_at: followUpIso(v) } : { clear_follow_up: true })}
                  placeholder="تاریخ تماس بعدی"
                />
              </div>
            </div>

            <div className="space-y-2 rounded-2xl border p-3">
              <Textarea value={note} onChange={(e) => setNote(e.target.value)} rows={2} placeholder="نتیجه تماس یا یادداشت…" />
              <div className="flex gap-2">
                <Button size="sm" disabled={!note.trim() || addNote.isPending} onClick={() => addNote.mutate("CALL")}><PhoneCall className="ml-1 h-4 w-4" />ثبت تماس</Button>
                <Button size="sm" variant="outline" disabled={!note.trim() || addNote.isPending} onClick={() => addNote.mutate("NOTE")}><MessageSquare className="ml-1 h-4 w-4" />یادداشت</Button>
                <Button size="sm" variant="outline" className="mr-auto" disabled={noAnswer.isPending} onClick={() => noAnswer.mutate()}><PhoneMissed className="ml-1 h-4 w-4" />جواب نداد</Button>
              </div>
              <p className="text-[11px] text-muted-foreground">«ثبت تماس» پیگیری امروز را می‌بندد؛ «جواب نداد» پرونده را برای فردا صبح دوباره در صف می‌گذارد.</p>
            </div>

            <details className="group rounded-2xl border p-3" open={!f.name}>
              <summary className="flex cursor-pointer list-none items-center justify-between font-bold">
                اطلاعات پرونده <ChevronLeft className="h-4 w-4 transition group-open:-rotate-90" />
              </summary>
              <div className="mt-3 grid grid-cols-2 gap-3">
                <div className="col-span-2 space-y-1.5"><Label className="text-xs text-muted-foreground">نام</Label><Input value={f.name} onChange={(e) => set("name", e.target.value)} /></div>
                <div className="space-y-1.5"><Label className="text-xs text-muted-foreground">موبایل</Label><Input dir="ltr" inputMode="tel" value={f.phone} onChange={(e) => set("phone", e.target.value)} /></div>
                <div className="space-y-1.5"><Label className="text-xs text-muted-foreground">موبایل والدین</Label><Input dir="ltr" inputMode="tel" value={f.parent_phone} onChange={(e) => set("parent_phone", e.target.value)} /></div>
                <SelectField label="نوع" value={f.audience} onChange={(v) => set("audience", v as CrmContact["audience"])} options={[{ value: "STUDENT", label: "دانش‌آموز" }, { value: "PARENT", label: "والد" }]} />
                <SelectField label="پایه" value={f.grade} onChange={(v) => set("grade", v)} options={opts(GRADES)} />
                <SelectField label="رشته" value={f.field} onChange={(v) => set("field", v)} options={opts(FIELDS)} />
                <SelectField label="استان" value={f.province} onChange={(v) => set("province", v)} options={opts(PROVINCES)} />
                <div className="space-y-1.5"><Label className="text-xs text-muted-foreground">شهر</Label><Input value={f.city} onChange={(e) => set("city", e.target.value)} /></div>
                <div className="space-y-1.5"><Label className="text-xs text-muted-foreground">مدرسه</Label><Input value={f.school} onChange={(e) => set("school", e.target.value)} /></div>
                <SelectField label="منبع جذب" value={f.source} onChange={(v) => set("source", v || "direct")} options={SOURCES.map((s) => ({ value: s.key, label: s.label }))} />
                <div className="space-y-1.5"><Label className="text-xs text-muted-foreground">کمپین</Label><Input value={f.campaign} onChange={(e) => set("campaign", e.target.value)} /></div>
                <div className="space-y-1.5"><Label className="text-xs text-muted-foreground">طرح موردنظر</Label><Input value={f.interested_plan} onChange={(e) => set("interested_plan", e.target.value)} /></div>
                <div className="space-y-1.5"><Label className="text-xs text-muted-foreground">مبلغ قرارداد (تومان)</Label>
                  <Input dir="ltr" inputMode="numeric" value={f.deal_toman || ""} onChange={(e) => set("deal_toman", Number(e.target.value.replace(/[^\d]/g, "")) || 0)} /></div>
                <div className="col-span-2 space-y-1.5"><Label className="text-xs text-muted-foreground">توضیحات</Label><Textarea rows={3} value={f.note} onChange={(e) => set("note", e.target.value)} /></div>
                <label className="col-span-2 flex items-center justify-between rounded-xl bg-muted/50 px-3 py-2 text-sm">
                  اجازه ارسال پیام تبلیغاتی دارد <Switch checked={f.consent} onCheckedChange={(v) => set("consent", v)} />
                </label>
                <Button className="col-span-2" onClick={saveInfo} disabled={save.isPending}>ذخیره اطلاعات</Button>
              </div>
            </details>

            <section>
              <h3 className="mb-2 font-bold">سابقه</h3>
              <ol className="space-y-2 border-r-2 border-muted pr-3">
                {q.data?.activities.map((a) => (
                  <li key={a.ID} className="text-sm">
                    <span className="text-xs text-muted-foreground">{ACTIVITY_LABELS[a.Kind] ?? a.Kind} · {formatIsoDateTimeShamsi(a.CreatedAt)}
                      {a.UserID ? ` · ${meta.agents.find((x) => x.id === a.UserID)?.name ?? ""}` : ""}</span>
                    <p className="whitespace-pre-line leading-7">{a.Text}</p>
                  </li>
                ))}
              </ol>
            </section>

            {meta.manager && (
              <Button variant="ghost" className="w-full text-destructive" onClick={() => window.confirm("این مورد و سابقه تماس‌هایش از قیف فروش برای همیشه حذف شود؟\nدانش‌آموز، پرونده و اطلاعات مالی‌اش دست نمی‌خورد.") && remove.mutate()}>
                <Trash2 className="ml-1 h-4 w-4" />حذف از قیف فروش
              </Button>
            )}
          </div>
        )}
      </SheetContent>
    </Sheet>
  );
}

function AddDialog({ open, onClose, onCreated }: { open: boolean; onClose: () => void; onCreated: (id: number) => void }) {
  const qc = useQueryClient();
  const [p, setP] = useState<ContactPatch>({});
  const digits = (p.phone ?? "").replace(/[^0-9۰-۹]/g, "");
  const known = useQuery({ queryKey: ["crm-check", digits], queryFn: () => crmApi.checkPhone(digits), enabled: open && digits.length >= 11, staleTime: 30_000 });
  const create = useMutation({
    mutationFn: () => crmApi.create(p),
    onSuccess: (c) => { qc.invalidateQueries({ queryKey: ["crm-contacts"] }); setP({}); onClose(); onCreated(c.id); },
    onError,
  });
  return (
    <Dialog open={open} onOpenChange={(o) => !o && onClose()}>
      <DialogContent dir="rtl" className="text-right">
        <DialogHeader><DialogTitle>پرونده جدید</DialogTitle></DialogHeader>
        <div className="grid grid-cols-2 gap-3">
          <div className="col-span-2 space-y-1.5"><Label>موبایل *</Label><Input dir="ltr" inputMode="tel" autoFocus value={p.phone ?? ""} onChange={(e) => setP({ ...p, phone: e.target.value })} placeholder="09xxxxxxxxx" />
            {known.data?.student && <p role="status" className="rounded-lg bg-emerald-50 px-3 py-2 text-xs font-bold text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-300">این شماره را داریم: {studentTag(known.data.student)} — {known.data.student.name}. مراقب باش با یک فروش تازه قاطی نشود.</p>}
            {known.data?.contact_id && <p role="status" className="flex items-center justify-between gap-2 rounded-lg bg-amber-50 px-3 py-2 text-xs font-bold text-amber-800 dark:bg-amber-500/15 dark:text-amber-300">این شماره همین حالا در قیف فروش پرونده دارد.
              <Button size="sm" variant="outline" onClick={() => { onClose(); onCreated(known.data!.contact_id!); }}>باز کردن</Button></p>}
          </div>
          <div className="col-span-2 space-y-1.5"><Label>نام</Label><Input value={p.name ?? ""} onChange={(e) => setP({ ...p, name: e.target.value })} /></div>
          <SelectField label="پایه" value={p.grade ?? ""} onChange={(v) => setP({ ...p, grade: v })} options={opts(GRADES)} />
          <SelectField label="رشته" value={p.field ?? ""} onChange={(v) => setP({ ...p, field: v })} options={opts(FIELDS)} />
          <SelectField label="منبع جذب" value={p.source ?? ""} onChange={(v) => setP({ ...p, source: v })} options={SOURCES.map((s) => ({ value: s.key, label: s.label }))} />
          <SelectField label="نوع" value={p.audience ?? ""} onChange={(v) => setP({ ...p, audience: v })} options={[{ value: "STUDENT", label: "دانش‌آموز" }, { value: "PARENT", label: "والد" }]} />
        </div>
        <DialogFooter className="gap-2">
          <Button onClick={() => create.mutate()} disabled={!p.phone || create.isPending}>ثبت</Button>
          <Button variant="outline" onClick={onClose}>انصراف</Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  );
}

// ---------------------------------------------------------------- reports

function Bar({ label, value, max, sub, tone = "bg-primary" }: { label: string; value: number; max: number; sub?: string; tone?: string }) {
  return (
    <div>
      <div className="mb-1 flex justify-between gap-2 text-sm"><span className="truncate">{label}</span><span className="shrink-0 tabular-nums text-muted-foreground">{fa(value)}{sub && ` · ${sub}`}</span></div>
      <div className="h-2.5 overflow-hidden rounded-full bg-muted"><div className={cn("h-full rounded-full", tone)} style={{ width: `${max ? Math.max(2, (value / max) * 100) : 0}%` }} /></div>
    </div>
  );
}

const pct = (a: number, b: number) => (b ? `${fa(Math.round((a / b) * 100))}٪` : "—");

function Reports({ meta }: { meta: CrmMeta }) {
  const [days, setDays] = useState("30");
  const q = useQuery({ queryKey: ["crm-report", days], queryFn: () => crmApi.report(Number(days)) });
  const r = q.data;
  return (
    <div className="space-y-4">
      <Select value={days} onValueChange={setDays}>
        <SelectTrigger className="w-40"><SelectValue /></SelectTrigger>
        <SelectContent>
          {[["7", "۷ روز اخیر"], ["30", "۳۰ روز اخیر"], ["90", "۹۰ روز اخیر"], ["365", "یک سال اخیر"]].map(([v, l]) => <SelectItem key={v} value={v}>{l}</SelectItem>)}
        </SelectContent>
      </Select>
      {!r ? <p className="py-10 text-center text-muted-foreground">{q.isError ? (q.error as Error).message : "در حال بارگذاری..."}</p> : <>
        <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">
          {[
            ["درخواست‌ها", fa(r.total)], ["امروز", fa(r.today)], ["خرید موفق", `${fa(r.won)} (${pct(r.won, r.total)})`], ["مبلغ فروش", money(r.won_toman)],
            ["عدم خرید", fa(r.lost)], ["پیگیری عقب‌افتاده", fa(r.overdue)], ["بدون کارشناس", fa(r.unassigned)], ["در جریان", fa(r.total - r.won - r.lost)],
          ].map(([l, v]) => <div key={l} className="card-elevated p-4"><p className="text-xs text-muted-foreground">{l}</p><p className="mt-1 text-lg font-bold tabular-nums">{v}</p></div>)}
        </div>
        <div className="grid gap-4 lg:grid-cols-2">
          <div className="card-elevated space-y-3 p-4">
            <h3 className="font-bold">قیف فروش</h3>
            <p className="text-xs text-muted-foreground">چند نفر دست‌کم تا هر مرحله رسیده‌اند</p>
            {r.funnel.filter((s) => s.kind !== "LOST").map((s) => (
              <Bar key={s.stage_id} label={s.name} value={s.reached} max={r.total} sub={pct(s.reached, r.total)}
                tone={s.kind === "WON" ? "bg-emerald-500" : stageColor(meta.stages.find((x) => x.id === s.stage_id)?.color ?? "").dot} />
            ))}
          </div>
          <div className="card-elevated space-y-3 p-4">
            <h3 className="font-bold">دلایل عدم خرید</h3>
            {(r.lost_reasons ?? []).length === 0 && <p className="text-sm text-muted-foreground">موردی ثبت نشده.</p>}
            {(r.lost_reasons ?? []).map((x) => <Bar key={x.key} label={x.label} value={x.total} max={r.lost} tone="bg-rose-400" />)}
          </div>
          <div className="card-elevated space-y-3 p-4">
            <h3 className="font-bold">منابع جذب</h3>
            {(r.sources ?? []).map((x) => <Bar key={x.key} label={x.label} value={x.total} max={r.total} sub={`خرید ${fa(x.won)} (${pct(x.won, x.total)})`} />)}
          </div>
          <div className="card-elevated space-y-3 p-4">
            <h3 className="font-bold">فرم‌ها و صفحه‌ها</h3>
            {(r.forms ?? []).map((x) => <Bar key={x.key} label={x.label} value={x.total} max={r.total} sub={`خرید ${fa(x.won)}`} tone="bg-teal-500" />)}
          </div>
        </div>
        <div className="card-elevated overflow-x-auto p-4">
          <h3 className="mb-3 font-bold">عملکرد کارشناسان</h3>
          <table className="w-full min-w-[520px] text-sm">
            <thead className="text-xs text-muted-foreground"><tr className="text-right">
              {["کارشناس", "پرونده", "در جریان", "خرید", "نرخ تبدیل", "عدم خرید", "پیگیری عقب‌افتاده"].map((h) => <th key={h} className="pb-2 font-medium">{h}</th>)}
            </tr></thead>
            <tbody className="divide-y">
              {(r.agents ?? []).map((a) => (
                <tr key={a.user_id} className="tabular-nums">
                  <td className="py-2 font-bold">{a.name || "—"}</td><td>{fa(a.total)}</td><td>{fa(a.open)}</td><td>{fa(a.won)}</td>
                  <td>{pct(a.won, a.total)}</td><td>{fa(a.lost)}</td><td className={cn(a.overdue && "font-bold text-rose-600")}>{fa(a.overdue)}</td>
                </tr>
              ))}
            </tbody>
          </table>
          {(r.agents ?? []).length === 0 && <p className="pt-2 text-sm text-muted-foreground">هنوز پرونده‌ای به کارشناسی ارجاع نشده.</p>}
        </div>
        <div className="card-elevated p-4">
          <h3 className="mb-3 font-bold">درخواست روزانه</h3>
          <div className="flex h-28 items-end gap-[2px]" role="img" aria-label="نمودار درخواست روزانه">
            {r.daily.map((d) => {
              const max = Math.max(1, ...r.daily.map((x) => x.total));
              return <div key={d.key} title={`${isoToJalaliString(`${d.key}T12:00:00Z`)}: ${fa(d.total)}`} className="flex h-full min-w-0 flex-1 flex-col justify-end">
                <div className={d.total ? "rounded-t bg-primary" : "h-[2px] rounded bg-muted"} style={d.total ? { height: `${(d.total / max) * 100}%`, minHeight: 3 } : undefined} />
              </div>;
            })}
          </div>
        </div>
      </>}
    </div>
  );
}

// ---------------------------------------------------------------- settings

function StageRow({ st, first, last, onMove }: { st: CrmStage; first: boolean; last: boolean; onMove: (d: -1 | 1) => void }) {
  const qc = useQueryClient();
  const [v, setV] = useState({ name: st.name, kind: st.kind, color: st.color });
  const done = () => qc.invalidateQueries({ queryKey: ["crm-meta"] });
  const save = useMutation({ mutationFn: () => crmApi.updateStage(st.id, v), onSuccess: () => { done(); toast({ title: "ذخیره شد" }); }, onError });
  const del = useMutation({ mutationFn: () => crmApi.deleteStage(st.id), onSuccess: done, onError });
  const dirty = v.name !== st.name || v.kind !== st.kind || v.color !== st.color;
  return (
    <div className="flex flex-wrap items-center gap-2 rounded-xl border p-2">
      <div className="flex flex-col">
        <Button size="icon" variant="ghost" className="h-6 w-7" disabled={first} onClick={() => onMove(-1)} aria-label="بالاتر"><ArrowUp className="h-3.5 w-3.5" /></Button>
        <Button size="icon" variant="ghost" className="h-6 w-7" disabled={last} onClick={() => onMove(1)} aria-label="پایین‌تر"><ArrowDown className="h-3.5 w-3.5" /></Button>
      </div>
      <Input className="h-9 min-w-[140px] flex-1" value={v.name} onChange={(e) => setV({ ...v, name: e.target.value })} aria-label="نام مرحله" />
      <Select value={v.kind} onValueChange={(k) => setV({ ...v, kind: k as StageKind })}>
        <SelectTrigger className="h-9 w-32"><SelectValue /></SelectTrigger>
        <SelectContent><SelectItem value="OPEN">در جریان</SelectItem><SelectItem value="WON">خرید</SelectItem><SelectItem value="LOST">عدم خرید</SelectItem></SelectContent>
      </Select>
      <Select value={v.color || "slate"} onValueChange={(c) => setV({ ...v, color: c })}>
        <SelectTrigger className="h-9 w-28"><SelectValue /></SelectTrigger>
        <SelectContent>{Object.entries(STAGE_COLORS).map(([k, c]) => <SelectItem key={k} value={k}><span className={cn("ml-2 inline-block h-2.5 w-2.5 rounded-full", c.dot)} />{c.label}</SelectItem>)}</SelectContent>
      </Select>
      <Button size="sm" disabled={!dirty || save.isPending} onClick={() => save.mutate()}>ذخیره</Button>
      <Button size="icon" variant="ghost" className="text-destructive" onClick={() => window.confirm(`مرحله «${st.name}» حذف شود؟`) && del.mutate()} aria-label="حذف مرحله"><Trash2 className="h-4 w-4" /></Button>
    </div>
  );
}

function SettingsTab({ meta }: { meta: CrmMeta }) {
  const qc = useQueryClient();
  const done = () => qc.invalidateQueries({ queryKey: ["crm-meta"] });
  const [newStage, setNewStage] = useState("");
  const [newReason, setNewReason] = useState("");
  const [assign, setAssign] = useState<number[]>(meta.settings?.auto_assign ?? []);
  const [sms, setSms] = useState(String(meta.settings?.sms_body_id || ""));
  const [noAns, setNoAns] = useState(String(meta.settings?.noanswer_body_id || ""));
  const [digest, setDigest] = useState(String(meta.settings?.digest_body_id || ""));
  const [webinar, setWebinar] = useState(String(meta.settings?.webinar_body_id || ""));
  const [alertPhones, setAlertPhones] = useState((meta.settings?.alert_phones ?? []).join("، "));
  const [alertBody, setAlertBody] = useState(String(meta.settings?.alert_body_id || ""));
  const addStage = useMutation({ mutationFn: () => crmApi.createStage({ name: newStage, kind: "OPEN", color: "teal" }), onSuccess: () => { setNewStage(""); done(); }, onError });
  const reorder = useMutation({ mutationFn: crmApi.reorderStages, onSuccess: done, onError });
  const reason = useMutation({ mutationFn: (a: { id: number | null; name: string; active: boolean }) => crmApi.saveLostReason(a.id, a), onSuccess: () => { setNewReason(""); done(); }, onError });
  const saveSettings = useMutation({ mutationFn: () => crmApi.saveSettings({ auto_assign: assign, sms_body_id: Number(sms) || 0, noanswer_body_id: Number(noAns) || 0, digest_body_id: Number(digest) || 0, webinar_body_id: Number(webinar) || 0, alert_phones: alertPhones.split(/[,،\s]+/).filter(Boolean), alert_body_id: Number(alertBody) || 0 }), onSuccess: () => { done(); toast({ title: "ذخیره شد" }); }, onError });
  const rotate = useMutation({ mutationFn: crmApi.rotateKey, onSuccess: () => { done(); toast({ title: "کلید تازه ساخته شد", description: "کلید جدید را در افزونه وردپرس هم عوض کنید." }); }, onError });
  const move = (i: number, d: -1 | 1) => {
    const ids = meta.stages.map((s) => s.id);
    [ids[i], ids[i + d]] = [ids[i + d], ids[i]];
    reorder.mutate(ids);
  };
  const intakeUrl = `${API_BASE}/public/crm/leads`;
  const copy = (t: string) => { navigator.clipboard?.writeText(t); toast({ title: "کپی شد" }); };
  return (
    <div className="grid gap-4 xl:grid-cols-2">
      <section className="card-elevated space-y-3 p-4">
        <h3 className="font-bold">مراحل قیف فروش</h3>
        <p className="text-xs leading-6 text-muted-foreground">ترتیب ستون‌ها از بالا به پایین است. «خرید» و «عدم خرید» برای گزارش‌ها مهم‌اند؛ هر کدام دست‌کم یکی باید باشد.</p>
        {meta.stages.map((st, i) => <StageRow key={`${st.id}-${st.name}-${st.kind}-${st.color}`} st={st} first={i === 0} last={i === meta.stages.length - 1} onMove={(d) => move(i, d)} />)}
        <div className="flex gap-2">
          <Input value={newStage} onChange={(e) => setNewStage(e.target.value)} placeholder="نام مرحله تازه" />
          <Button disabled={!newStage.trim() || addStage.isPending} onClick={() => addStage.mutate()}><Plus className="ml-1 h-4 w-4" />افزودن</Button>
        </div>
      </section>

      <section className="card-elevated space-y-3 p-4">
        <h3 className="font-bold">دلایل عدم خرید</h3>
        {meta.lost_reasons.map((r) => (
          <div key={`${r.id}-${r.name}-${r.active}`} className="flex items-center gap-2">
            <Input className={cn("h-9", !r.active && "opacity-50")} defaultValue={r.name}
              onBlur={(e) => e.target.value.trim() && e.target.value !== r.name && reason.mutate({ id: r.id, name: e.target.value, active: r.active })} aria-label="دلیل" />
            <Switch checked={r.active} onCheckedChange={(v) => reason.mutate({ id: r.id, name: r.name, active: v })} aria-label="فعال" />
          </div>
        ))}
        <div className="flex gap-2">
          <Input value={newReason} onChange={(e) => setNewReason(e.target.value)} placeholder="دلیل تازه" />
          <Button disabled={!newReason.trim()} onClick={() => reason.mutate({ id: null, name: newReason, active: true })}><Plus className="ml-1 h-4 w-4" />افزودن</Button>
        </div>
      </section>

      <section className="card-elevated space-y-3 p-4">
        <h3 className="font-bold">ارجاع خودکار</h3>
        <p className="text-xs leading-6 text-muted-foreground">درخواست‌های تازه سایت به نوبت به این کارشناس‌ها داده می‌شود. اگر کسی انتخاب نشود، پرونده بدون کارشناس می‌ماند.</p>
        <div className="grid gap-1.5 sm:grid-cols-2">
          {meta.agents.map((a) => (
            <label key={a.id} className="flex items-center justify-between rounded-lg bg-muted/50 px-3 py-2 text-sm">
              {a.name}
              <Switch checked={assign.includes(a.id)} onCheckedChange={(v) => setAssign(v ? [...assign, a.id] : assign.filter((x) => x !== a.id))} />
            </label>
          ))}
        </div>
        <div className="space-y-1.5">
          <Label className="text-xs text-muted-foreground">کد الگوی پیامک تأیید (ملی‌پیامک، اختیاری)</Label>
          <Input dir="ltr" inputMode="numeric" value={sms} onChange={(e) => setSms(e.target.value.replace(/[^\d]/g, ""))} placeholder="مثلاً 345788" />
          <p className="text-xs text-muted-foreground">اگر پر باشد، به هر شماره تازه همین الگو فرستاده می‌شود. خالی = پیامک نمی‌رود.</p>
        </div>
        <div className="space-y-1.5">
          <Label className="text-xs text-muted-foreground">کد الگوی پیامک «تماس گرفتیم» (اختیاری)</Label>
          <Input dir="ltr" inputMode="numeric" value={noAns} onChange={(e) => setNoAns(e.target.value.replace(/[^\d]/g, ""))} placeholder="بدون متغیر" />
          <p className="text-xs text-muted-foreground">بعد از اولین «جواب نداد» به خود متقاضی فرستاده می‌شود؛ مثلاً «از ممتازی‌شو تماس گرفتیم؛ فردا دوباره تماس می‌گیریم.»</p>
        </div>
        <div className="space-y-1.5">
          <Label className="text-xs text-muted-foreground">کد الگوی پیامک صبحگاهی کارشناس (اختیاری)</Label>
          <Input dir="ltr" inputMode="numeric" value={digest} onChange={(e) => setDigest(e.target.value.replace(/[^\d]/g, ""))} placeholder="یک متغیر: تعداد" />
          <p className="text-xs text-muted-foreground">هر روز ساعت ۹ صبح به هر کارشناسی که پیگیری عقب‌افتاده دارد فرستاده می‌شود؛ مثلاً «امروز {0} پیگیری در قیف فروش داری.» شماره کارشناس از «کاربران» خوانده می‌شود.</p>
        </div>
        <div className="space-y-1.5">
          <Label className="text-xs text-muted-foreground">کد الگوی پیامک یادآوری وبینار (اختیاری)</Label>
          <Input dir="ltr" inputMode="numeric" value={webinar} onChange={(e) => setWebinar(e.target.value.replace(/[^\d]/g, ""))} placeholder="دو متغیر: عنوان، ساعت" />
          <p className="text-xs text-muted-foreground">حدود یک ساعت و نیم قبل از هر وبینار سایت، یک بار به همه ثبت‌نامی‌هایش فرستاده می‌شود؛ مثلاً «وبینار {0} ساعت {1} شروع می‌شود؛ لینک ورود در سایت ممتازی‌شو.»</p>
        </div>
        <div className="space-y-1.5 rounded-lg bg-muted/50 p-3">
          <Label className="text-xs font-semibold">پیامک به مدیر برای هر شماره تازه</Label>
          <Input dir="ltr" inputMode="tel" value={alertPhones} onChange={(e) => setAlertPhones(e.target.value)} placeholder="09xxxxxxxxx (تا ۵ شماره، با ویرگول جدا کنید)" />
          <Input dir="ltr" inputMode="numeric" value={alertBody} onChange={(e) => setAlertBody(e.target.value.replace(/[^\d]/g, ""))} placeholder="کد الگو — سه متغیر: نام، شماره، فرم" />
          <p className="text-xs text-muted-foreground">
            هر بار کسی در سایت شماره بگذارد، نام و شماره‌اش به این شماره‌ها پیامک می‌شود.
            {meta.settings?.alert_text_ok
              ? " اگر کد الگو خالی بماند، با خط اختصاصی پیامک فرستاده می‌شود."
              : " خط اختصاصی تنظیم نشده؛ برای ارسال، کد الگو لازم است؛ مثلاً «شماره جدید: {0} — {1} از {2}»."}
          </p>
        </div>
        <Button onClick={() => saveSettings.mutate()} disabled={saveSettings.isPending}>ذخیره</Button>
      </section>

      <section className="card-elevated space-y-3 p-4">
        <h3 className="flex items-center gap-2 font-bold"><KeyRound className="h-4 w-4" />اتصال سایت وردپرس</h3>
        <p className="text-xs leading-6 text-muted-foreground">این دو مقدار را در وردپرس، «تنظیمات ← ممتازی‌شو CRM» بگذارید. کلید را به کسی ندهید.</p>
        <div className="space-y-1.5"><Label className="text-xs text-muted-foreground">آدرس</Label>
          <div className="flex gap-2"><Input readOnly dir="ltr" value={intakeUrl} className="font-mono text-xs" /><Button variant="outline" size="icon" onClick={() => copy(intakeUrl)} aria-label="کپی آدرس"><Copy className="h-4 w-4" /></Button></div></div>
        <div className="space-y-1.5"><Label className="text-xs text-muted-foreground">کلید اتصال</Label>
          <div className="flex gap-2"><Input readOnly dir="ltr" type="password" value={meta.api_key ?? ""} className="font-mono text-xs" /><Button variant="outline" size="icon" onClick={() => copy(meta.api_key ?? "")} aria-label="کپی کلید"><Copy className="h-4 w-4" /></Button></div></div>
        <Button variant="outline" className="text-destructive" onClick={() => window.confirm("کلید تازه ساخته شود؟ تا کلید جدید را در وردپرس نگذارید، فرم‌های سایت ثبت نمی‌شوند.") && rotate.mutate()}>
          <RefreshCw className="ml-1 h-4 w-4" />ساخت کلید تازه
        </Button>
      </section>
    </div>
  );
}

// ---------------------------------------------------------------- page

const Crm = () => {
  const qc = useQueryClient();
  const meta = useQuery({ queryKey: ["crm-meta"], queryFn: crmApi.meta });
  const [search, setSearch] = useState("");
  const [q, setQ] = useState("");
  const [due, setDue] = useState(() => new URLSearchParams(window.location.search).get("due") === "1");
  const [mine, setMine] = useState(false);
  const [source, setSource] = useState("");
  const [open, setOpen] = useState<number | null>(null);
  const [adding, setAdding] = useState(false);
  useEffect(() => { const t = setTimeout(() => setQ(search), 300); return () => clearTimeout(t); }, [search]);
  const me = meta.data?.me;
  const list = useQuery({
    queryKey: ["crm-contacts", q, due, source, mine],
    queryFn: () => crmApi.contacts({ q, due: due ? "1" : undefined, source, assignee: mine && me ? String(me) : undefined, limit: "500" }),
    refetchInterval: 60000,
  });
  const move = useMutation({
    mutationFn: ({ id, stage }: { id: number; stage: CrmStage }) => crmApi.update(id, { stage_id: stage.id }),
    onSuccess: (_, { id, stage }) => {
      qc.invalidateQueries({ queryKey: ["crm-contacts"] });
      // LOST: ask for the reason right away; WON: offer to register them in finance.
      if (stage.kind === "LOST" || stage.kind === "WON") setOpen(id);
    },
    onError,
  });
  const dueCount = useMemo(() => (list.data?.data ?? []).filter(isDue).length, [list.data]);

  if (meta.isError) return <MainLayout title="قیف فروش"><p className="py-10 text-center text-destructive">{(meta.error as Error).message}</p></MainLayout>;
  if (!meta.data) return <MainLayout title="قیف فروش"><p className="py-10 text-center text-muted-foreground">در حال بارگذاری...</p></MainLayout>;
  const m = meta.data;

  return (
    <MainLayout title="قیف فروش" subtitle="درخواست‌های مشاوره سایت و پیگیری فروش">
      <div dir="rtl" className="space-y-4 text-right">
        <Tabs defaultValue="board" dir="rtl">
          <TabsList>
            <TabsTrigger value="board">پرونده‌ها</TabsTrigger>
            <TabsTrigger value="reports">گزارش‌ها</TabsTrigger>
            <TabsTrigger value="links">لینک‌ساز</TabsTrigger>
            {m.manager && <TabsTrigger value="settings">تنظیمات</TabsTrigger>}
          </TabsList>

          <TabsContent value="board" className="space-y-3">
            <div className="flex flex-wrap items-center gap-2">
              <div className="relative min-w-[200px] flex-1">
                <Search className="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                <Input value={search} onChange={(e) => setSearch(e.target.value)} placeholder="جستجوی نام یا شماره" className="pr-9" />
              </div>
              <Select value={source || "all"} onValueChange={(v) => setSource(v === "all" ? "" : v)}>
                <SelectTrigger className="w-36"><SelectValue /></SelectTrigger>
                <SelectContent>
                  <SelectItem value="all">همه منابع</SelectItem>
                  {SOURCES.map((s) => <SelectItem key={s.key} value={s.key}>{s.label}</SelectItem>)}
                </SelectContent>
              </Select>
              <Button variant={due ? "default" : "outline"} onClick={() => setDue(!due)}>
                <AlarmClock className="ml-1 h-4 w-4" />پیگیری امروز{!due && dueCount > 0 && <span className="mr-1.5 rounded-full bg-rose-500 px-1.5 text-xs text-white">{fa(dueCount)}</span>}
              </Button>
              {me && <Button variant={mine ? "default" : "outline"} onClick={() => setMine(!mine)}><UserRound className="ml-1 h-4 w-4" />پرونده‌های من</Button>}
              <Button onClick={() => setAdding(true)}><Plus className="ml-1 h-4 w-4" />پرونده جدید</Button>
            </div>
            <p className="text-xs text-muted-foreground">
              {fa(list.data?.total ?? 0)} پرونده · برای جابه‌جایی، کارت را به ستون دیگر بکشید یا روی آن بزنید و مرحله را عوض کنید.
            </p>
            {list.isError ? <p className="py-10 text-center text-destructive">{(list.error as Error).message}</p>
              : <Board meta={m} list={list.data?.data ?? []} onOpen={setOpen} onMove={(id, stage) => move.mutate({ id, stage })} />}
          </TabsContent>

          <TabsContent value="reports"><Reports meta={m} /></TabsContent>
          <TabsContent value="links"><LinksTab meta={m} /></TabsContent>
          {m.manager && <TabsContent value="settings"><SettingsTab key={JSON.stringify(m.settings)} meta={m} /></TabsContent>}
        </Tabs>
      </div>
      <ContactSheet id={open} meta={m} onClose={() => setOpen(null)} />
      <AddDialog open={adding} onClose={() => setAdding(false)} onCreated={setOpen} />
    </MainLayout>
  );
};

export default Crm;
