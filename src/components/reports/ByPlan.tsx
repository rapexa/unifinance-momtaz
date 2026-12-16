import { useState } from "react";
import { useQuery } from "@tanstack/react-query";
import { ChevronDown } from "lucide-react";
import { getReportByPlan } from "@/api/reportsApi";
import { cn } from "@/lib/utils";

const fa = (n: number) => n.toLocaleString("fa-IR");
const toman = (cents: number) => `${fa(Math.floor(cents / 10))} تومان`;

/** How many students each plan (package) has; tap a plan to see their names. */
export function ByPlanReport() {
  const q = useQuery({ queryKey: ["reports", "by-plan"], queryFn: getReportByPlan });
  const [open, setOpen] = useState<number | null>(null);
  const [show, setShow] = useState<"all" | "ACTIVE" | "INACTIVE" | "DELETED">("all");
  if (q.isLoading) return <div className="py-10 text-center text-sm text-muted-foreground">در حال بارگذاری…</div>;
  if (q.isError) return <div className="py-10 text-center text-sm text-destructive">{(q.error as Error).message}</div>;
  const groups = q.data ?? [];
  if (!groups.length) return <div className="py-10 text-center text-sm text-muted-foreground">هنوز دانش‌آموزی ثبت نشده.</div>;
  return (
    <div className="space-y-2">
      <p className="text-sm text-muted-foreground">طرح فعلی هر دانش‌آموز ملاک است. روی هر طرح بزن تا اسم‌ها باز شود؛ حذف‌شده‌ها هم شمرده می‌شوند تا معلوم باشد از هر طرح چند نفر رفته‌اند.</p>
      <div className="grid grid-cols-3 gap-2">
        {([["فعال", "active", "text-emerald-700"], ["غیرفعال", "inactive", "text-amber-700"], ["حذف‌شده", "deleted", "text-destructive"]] as const).map(([label, k, c]) => (
          <div key={k} className="rounded-xl border bg-card p-3 text-center">
            <div className={cn("text-xl font-black", c)}>{fa(groups.reduce((n, g) => n + (g[k] ?? 0), 0))}</div>
            <div className="text-xs text-muted-foreground">{label}</div>
          </div>
        ))}
      </div>
      {groups.map((g) => (
        <div key={g.plan_id} className="overflow-hidden rounded-xl border bg-card">
          <button
            type="button"
            onClick={() => { setOpen(open === g.plan_id ? null : g.plan_id); setShow("all"); }}
            aria-expanded={open === g.plan_id}
            className="flex min-h-14 w-full items-center gap-3 p-4 text-right hover:bg-muted/40"
          >
            <span className="min-w-0 flex-1">
              <span className="block truncate font-bold">{g.plan_name}</span>
              <span className="flex flex-wrap gap-x-2 text-xs text-muted-foreground">
                <span className="text-emerald-700">{fa(g.active)} فعال</span>
                {g.inactive > 0 && <span className="text-amber-700">{fa(g.inactive)} غیرفعال</span>}
                {g.deleted > 0 && <span className="text-destructive">{fa(g.deleted)} حذف‌شده</span>}
                <span>· پرداخت‌شده {toman(g.paid_cents)}</span>
              </span>
            </span>
            <span className="shrink-0 rounded-full bg-primary/10 px-3 py-1 text-sm font-bold text-primary">{fa(g.total)} نفر</span>
            <ChevronDown className={cn("h-5 w-5 shrink-0 text-muted-foreground transition-transform", open === g.plan_id && "rotate-180")} />
          </button>
          {open === g.plan_id && (
            <div className="overflow-x-auto border-t">
              <div className="flex gap-1.5 p-2">
                {([["all", "همه", g.total], ["ACTIVE", "فعال", g.active], ["INACTIVE", "غیرفعال", g.inactive], ["DELETED", "حذف‌شده", g.deleted]] as const).map(([v, l, n]) => (
                  <button key={v} type="button" onClick={() => setShow(v)} aria-pressed={show === v}
                    className={cn("rounded-full border px-3 py-1 text-xs font-bold", show === v ? "border-primary bg-primary text-primary-foreground" : "text-muted-foreground")}>{l} {fa(n ?? 0)}</button>
                ))}
              </div>
              <table className="w-full text-sm">
                <thead className="bg-muted/40 text-xs text-muted-foreground">
                  <tr>
                    <th className="p-2 text-right font-medium">نام</th>
                    <th className="p-2 text-right font-medium">موبایل</th>
                    <th className="p-2 text-right font-medium">مشاور</th>
                    <th className="p-2 text-right font-medium">مبلغ ثبت‌نام</th>
                    <th className="p-2 text-right font-medium">پرداخت‌شده</th>
                    <th className="p-2 text-right font-medium">وضعیت</th>
                  </tr>
                </thead>
                <tbody>
                  {g.students.filter((s) => show === "all" || (show === "INACTIVE" ? s.status !== "ACTIVE" && s.status !== "DELETED" : s.status === show)).map((s) => (
                    <tr key={s.student_id} className="border-t">
                      <td className="p-2 font-medium">{s.name}</td>
                      <td className="p-2" dir="ltr">{s.phone ? s.phone.replace(/\d/g, (d) => "۰۱۲۳۴۵۶۷۸۹"[+d]) : "—"}</td>
                      <td className="p-2">{s.advisor_name || "—"}</td>
                      <td className="p-2">{toman(s.enrollment_cents)}</td>
                      <td className="p-2">{toman(s.paid_cents)}</td>
                      <td className={cn("p-2", s.status === "DELETED" && "text-destructive")}>{s.status === "ACTIVE" ? "فعال" : s.status === "DELETED" ? "حذف‌شده" : "غیرفعال"}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}
        </div>
      ))}
    </div>
  );
}
