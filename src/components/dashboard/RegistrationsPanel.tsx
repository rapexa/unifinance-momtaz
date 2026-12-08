import { useState } from "react";
import { useQuery } from "@tanstack/react-query";
import { Bar, BarChart, CartesianGrid, ResponsiveContainer, Tooltip, XAxis, YAxis } from "recharts";
import { ChevronLeft, ChevronRight, UserMinus, UserPlus, Users } from "lucide-react";
import { Button } from "@/components/ui/button";
import { Dialog, DialogContent, DialogHeader, DialogTitle } from "@/components/ui/dialog";
import { parseJalaliParts, toPersianDigits, todayJalaliString } from "@/lib/jalaliDate";
import { cn } from "@/lib/utils";
import { studentFilesApi, type AdvisorRegistrations, type RegistrationMonth } from "@/api/studentFilesApi";

/*
 * Registration dashboard (Momtaz, 1405-09-16): joins and removals of each Jalali month, with a
 * click on a month (or its bar) listing those students with their details. Since 1405-09-18 also
 * per advisor (who loses the most students) and why students leave.
 */

const fa = (n: number | string) => toPersianDigits(String(n));
const toman = (n: number) => Math.round(n).toLocaleString("fa-IR");
type Kind = "joins" | "removals";
type Open = { month: number; kind: Kind; advisor?: AdvisorRegistrations };

function DetailDialog({ year, month, kind, advisor, onClose }: Open & { year: number; onClose: () => void }) {
  const advisorId = advisor ? advisor.advisor_id : undefined;
  const q = useQuery({ queryKey: ["registrations-detail", year, month, kind, advisorId], queryFn: () => studentFilesApi.registrationDetail(year, month, kind, advisorId) });
  const removals = kind === "removals";
  const sum = q.data?.data.reduce((a, r) => a + r.enrollment_toman, 0) ?? 0;
  return (
    <Dialog open onOpenChange={(o) => !o && onClose()}>
      <DialogContent dir="rtl" className="max-h-[90vh] max-w-5xl overflow-y-auto">
        <DialogHeader><DialogTitle>{removals ? "حذفی‌های" : "جذبی‌های"} {fa(q.data?.label ?? "")}{advisor && ` · ${advisor.name}`}</DialogTitle></DialogHeader>
        {q.isLoading ? <p className="py-8 text-center text-muted-foreground">در حال بارگذاری…</p>
          : q.isError ? <p className="py-8 text-center text-destructive">{(q.error as Error).message}</p>
          : !q.data?.data.length ? <p className="py-8 text-center text-muted-foreground">در این ماه کسی {removals ? "حذف نشده" : "ثبت‌نام نکرده"}.</p>
          : <>
            <p className="text-sm text-muted-foreground">{fa(q.data.data.length)} نفر · جمع مبلغ ثبت‌نام {toman(sum)} تومان</p>
            <div className="overflow-x-auto">
              <table className="w-full text-sm">
                <thead className="bg-muted/50 text-xs text-muted-foreground">
                  <tr>{["نام", "پایه و رشته", "شهر و مدرسه", "طرح", "مشاور", "نوع", "ثبت‌نام", ...(removals ? ["حذف", "مدت", "علت حذف"] : ["معرف"]), "مبلغ (تومان)"].map((h) => <th key={h} className="whitespace-nowrap px-3 py-2 text-start font-medium">{h}</th>)}</tr>
                </thead>
                <tbody>
                  {q.data.data.map((r) => (
                    <tr key={r.id} className="border-t">
                      <td className="px-3 py-2 font-medium">{r.name}<span className="block text-xs text-muted-foreground" dir="ltr">{r.phone ? fa(r.phone) : ""}</span></td>
                      <td className="px-3 py-2">{[r.grade, r.field].filter(Boolean).join(" · ") || "—"}</td>
                      <td className="px-3 py-2">{[r.city, r.school].filter(Boolean).join(" · ") || "—"}</td>
                      <td className="px-3 py-2">{r.plan || "—"}</td>
                      <td className="px-3 py-2">{r.advisor || "—"}</td>
                      <td className="px-3 py-2">{r.channel === "SCHOOL" ? "مدرسه" : "آزاد"}</td>
                      <td className="whitespace-nowrap px-3 py-2">{fa(r.join_date)}</td>
                      {removals
                        ? <><td className="whitespace-nowrap px-3 py-2">{r.end_date ? fa(r.end_date) : "—"}</td><td className="whitespace-nowrap px-3 py-2">{fa(r.days)} روز</td>
                          <td className={cn("min-w-40 px-3 py-2", !r.removal_reason && "text-muted-foreground")}>{r.removal_reason || "ثبت نشده"}</td></>
                        : <td className="px-3 py-2">{r.referrer || "—"}</td>}
                      <td className="px-3 py-2">{r.enrollment_toman ? toman(r.enrollment_toman) : "—"}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          </>}
      </DialogContent>
    </Dialog>
  );
}

export function RegistrationsPanel() {
  const thisYear = parseJalaliParts(todayJalaliString())?.jy ?? 1405;
  const [year, setYear] = useState(thisYear);
  const [open, setOpen] = useState<Open | null>(null);
  const q = useQuery({ queryKey: ["registrations", year], queryFn: () => studentFilesApi.registrations(year) });
  const d = q.data;
  const chart = (d?.months ?? []).map((m: RegistrationMonth) => ({ ...m, removalsNeg: -m.removals }));
  const Cell = ({ m, kind }: { m: RegistrationMonth; kind: Kind }) => {
    const n = kind === "joins" ? m.joins : m.removals;
    return <button disabled={!n} onClick={() => setOpen({ month: m.month, kind })}
      className={cn("min-w-10 rounded-md px-2 py-1 font-bold tabular-nums transition-colors", n ? (kind === "joins" ? "text-emerald-700 hover:bg-emerald-50" : "text-destructive hover:bg-red-50") : "text-muted-foreground")}>{fa(n)}</button>;
  };
  return (
    <div className="space-y-4">
      <div className="flex flex-wrap items-center justify-between gap-2">
        <h2 className="text-lg font-bold">ثبت‌نام و ریزش دانش‌آموزان</h2>
        <div className="flex items-center gap-1">
          <Button size="icon" variant="ghost" aria-label="سال قبل" onClick={() => setYear(year - 1)}><ChevronRight className="h-4 w-4" /></Button>
          <span className="min-w-16 text-center font-bold">{fa(year)}</span>
          <Button size="icon" variant="ghost" aria-label="سال بعد" disabled={year >= thisYear} onClick={() => setYear(year + 1)}><ChevronLeft className="h-4 w-4" /></Button>
        </div>
      </div>
      <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">
        {[
          { t: "دانش‌آموز فعال الان", v: d?.active, icon: Users, c: "text-primary" },
          { t: `جذبی‌های ${fa(year)}`, v: d?.joins, icon: UserPlus, c: "text-emerald-600" },
          { t: `حذفی‌های ${fa(year)}`, v: d?.removals, icon: UserMinus, c: "text-destructive" },
          { t: "مبلغ ثبت‌نام جذبی‌ها (تومان)", v: d ? toman(d.enrolled_toman) : undefined, icon: UserPlus, c: "text-foreground" },
        ].map((k) => (
          <div key={k.t} className="card-elevated p-4">
            <p className="flex items-center gap-1.5 text-xs text-muted-foreground"><k.icon className={cn("h-4 w-4", k.c)} />{k.t}</p>
            <p className={cn("mt-1 text-2xl font-black tabular-nums", k.c)}>{k.v === undefined ? "—" : typeof k.v === "number" ? fa(k.v) : k.v}</p>
          </div>
        ))}
      </div>
      <div className="card-elevated p-4">
        <div className="h-56" dir="ltr">
          <ResponsiveContainer width="100%" height="100%">
            <BarChart data={chart} margin={{ top: 8, right: 8, left: -16, bottom: 0 }} stackOffset="sign"
              onClick={(e) => { const m = (e as { activePayload?: { payload: RegistrationMonth }[] })?.activePayload?.[0]?.payload; if (m?.joins) setOpen({ month: m.month, kind: "joins" }) }}>
              <CartesianGrid strokeDasharray="3 3" vertical={false} />
              <XAxis dataKey="label" reversed tick={{ fontSize: 11 }} />
              <YAxis orientation="right" allowDecimals={false} tickFormatter={(v) => fa(Math.abs(v))} tick={{ fontSize: 11 }} />
              <Tooltip formatter={(v: number, n: string) => [fa(Math.abs(v)), n === "joins" ? "جذب" : "حذف"]} labelStyle={{ direction: "rtl" }} />
              <Bar dataKey="joins" stackId="a" fill="#10b981" radius={[4, 4, 0, 0]} cursor="pointer" />
              <Bar dataKey="removalsNeg" stackId="a" fill="#ef4444" radius={[0, 0, 4, 4]} />
            </BarChart>
          </ResponsiveContainer>
        </div>
        <p className="mt-1 text-center text-xs text-muted-foreground">سبز: جذب · قرمز: حذف. روی عدد هر ماه بزن تا فهرستش را ببینی.</p>
      </div>
      <div className="card-elevated overflow-x-auto">
        <table className="w-full text-sm">
          <thead className="bg-muted/50 text-xs text-muted-foreground">
            <tr>{["ماه", "جذبی", "حذفی", "خالص", "مبلغ ثبت‌نام جذبی‌ها (تومان)"].map((h) => <th key={h} className="px-3 py-2 text-start font-medium">{h}</th>)}</tr>
          </thead>
          <tbody>
            {(d?.months ?? []).map((m) => (
              <tr key={m.month} className="border-t">
                <td className="px-3 py-1.5 font-medium">{m.label}</td>
                <td className="px-3 py-1.5"><Cell m={m} kind="joins" /></td>
                <td className="px-3 py-1.5"><Cell m={m} kind="removals" /></td>
                <td className={cn("px-3 py-1.5 font-bold tabular-nums", m.net > 0 ? "text-emerald-700" : m.net < 0 ? "text-destructive" : "text-muted-foreground")} dir="ltr">{fa(m.net > 0 ? `+${m.net}` : m.net)}</td>
                <td className="px-3 py-1.5 tabular-nums">{m.enrolled_toman ? toman(m.enrolled_toman) : "—"}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
      <div className="grid gap-4 lg:grid-cols-3">
        <div className="card-elevated overflow-x-auto lg:col-span-2">
          <h3 className="px-4 pt-4 text-sm font-bold">به تفکیک مشاور · {fa(year)}</h3>
          <p className="px-4 text-xs text-muted-foreground">بیشترین حذفی بالاتر. روی عدد بزن تا اسم‌ها را ببینی.</p>
          <table className="mt-2 w-full text-sm">
            <thead className="bg-muted/50 text-xs text-muted-foreground">
              <tr>{["مشاور", "جذبی", "حذفی", "درصد ریزش", "فعال الان"].map((h) => <th key={h} className="px-3 py-2 text-start font-medium">{h}</th>)}</tr>
            </thead>
            <tbody>
              {(d?.by_advisor ?? []).map((a) => {
                const rate = a.joins ? Math.round((a.removals / a.joins) * 100) : null;
                const btn = (kind: Kind, n: number) => (
                  <button disabled={!n} onClick={() => setOpen({ month: 0, kind, advisor: a })}
                    className={cn("min-w-10 rounded-md px-2 py-1 font-bold tabular-nums transition-colors", n ? (kind === "joins" ? "text-emerald-700 hover:bg-emerald-50" : "text-destructive hover:bg-red-50") : "text-muted-foreground")}>{fa(n)}</button>
                );
                return (
                  <tr key={a.advisor_id ?? 0} className="border-t">
                    <td className="px-3 py-1.5 font-medium">{a.name}</td>
                    <td className="px-3 py-1.5">{btn("joins", a.joins)}</td>
                    <td className="px-3 py-1.5">{btn("removals", a.removals)}</td>
                    <td className={cn("px-3 py-1.5 tabular-nums", rate !== null && rate >= 20 ? "font-bold text-destructive" : "text-muted-foreground")}>{rate === null ? "—" : `${fa(rate)}٪`}</td>
                    <td className="px-3 py-1.5 tabular-nums">{fa(a.active)}</td>
                  </tr>
                );
              })}
              {d && !d.by_advisor.length && <tr><td colSpan={5} className="px-3 py-6 text-center text-muted-foreground">در این سال ثبت‌نامی نیست.</td></tr>}
            </tbody>
          </table>
        </div>
        <div className="card-elevated p-4">
          <h3 className="text-sm font-bold">علت حذف‌ها · {fa(year)}</h3>
          <p className="text-xs text-muted-foreground">علت را در پرونده دانش‌آموز یا موقع حذف بنویسید.</p>
          <ul className="mt-3 space-y-2">
            {(d?.reasons ?? []).map((r) => {
              const pct = d?.removals ? (r.n / d.removals) * 100 : 0;
              return (
                <li key={r.reason} className="space-y-1">
                  <div className="flex justify-between gap-2 text-sm"><span className={cn(r.reason === "ثبت نشده" && "text-muted-foreground")}>{r.reason}</span><span className="font-bold tabular-nums">{fa(r.n)}</span></div>
                  <div className="h-1.5 rounded-full bg-muted"><div className="h-full rounded-full bg-destructive/70" style={{ width: `${pct}%` }} /></div>
                </li>
              );
            })}
            {d && !d.reasons.length && <li className="text-sm text-muted-foreground">در این سال حذفی نبوده.</li>}
          </ul>
          {!!d?.removals && <Button variant="outline" size="sm" className="mt-4 w-full" onClick={() => setOpen({ month: 0, kind: "removals" })}>همه حذفی‌های {fa(year)}</Button>}
        </div>
      </div>
      {open && <DetailDialog year={year} {...open} onClose={() => setOpen(null)} />}
    </div>
  );
}
