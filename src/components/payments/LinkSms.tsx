import { useState } from "react";
import { useQuery, useQueryClient } from "@tanstack/react-query";
import { MessageSquareText } from "lucide-react";
import { Button } from "@/components/ui/button";
import { getLinkSmsSettings, saveLinkSmsSettings, sendPaymentLinkSms, type LinkSmsResult } from "@/api/paymentsApi";

const who = [
  { key: "student", label: "خود دانش‌آموز" },
  { key: "father", label: "پدر" },
  { key: "mother", label: "مادر" },
];
const fa = (s: string) => s.replace(/\d/g, (d) => "۰۱۲۳۴۵۶۷۸۹"[+d]);

/** Sends the payment link by SMS from inside the link dialog, so staff do not copy it by hand. */
export function LinkSms({ paymentId }: { paymentId: number }) {
  const qc = useQueryClient();
  const settings = useQuery({ queryKey: ["payments", "sms-settings"], queryFn: getLinkSmsSettings });
  const [to, setTo] = useState<string[]>(["student"]);
  const [busy, setBusy] = useState(false);
  const [result, setResult] = useState<LinkSmsResult | null>(null);
  const [err, setErr] = useState("");
  const [edit, setEdit] = useState(false);
  const [body, setBody] = useState("");
  const send = async () => {
    setBusy(true); setErr(""); setResult(null);
    try { setResult(await sendPaymentLinkSms(paymentId, to)); } catch (e) { setErr((e as Error).message); } finally { setBusy(false); }
  };
  const save = async () => {
    try { await saveLinkSmsSettings(Number(body) || 0); setEdit(false); qc.invalidateQueries({ queryKey: ["payments", "sms-settings"] }); } catch (e) { setErr((e as Error).message); }
  };
  const s = settings.data;
  return (
    <div className="space-y-2 rounded-lg border p-3">
      <p className="text-sm font-semibold">ارسال لینک با پیامک</p>
      <div className="flex flex-wrap gap-2">
        {who.map((w) => (
          <label key={w.key} className="flex min-h-9 cursor-pointer items-center gap-1.5 rounded-full border px-3 text-sm">
            <input type="checkbox" checked={to.includes(w.key)} onChange={(e) => setTo(e.target.checked ? [...to, w.key] : to.filter((x) => x !== w.key))} />
            {w.label}
          </label>
        ))}
      </div>
      <Button size="sm" className="w-full gap-2" disabled={busy || !to.length} onClick={send}>
        <MessageSquareText className="h-4 w-4" />{busy ? "در حال ارسال…" : "ارسال پیامک لینک پرداخت"}
      </Button>
      {result && (
        <ul className="space-y-1 text-xs">
          {result.results.map((r) => (
            <li key={r.phone} className={r.ok ? "text-emerald-700 dark:text-emerald-400" : "text-destructive"}>
              <span dir="ltr">{fa(r.phone)}</span>: {r.ok ? "فرستاده شد" : r.error}
            </li>
          ))}
        </ul>
      )}
      {err && <p className="text-xs text-destructive">{err}</p>}
      {s && (
        <div className="text-xs leading-6 text-muted-foreground">
          {s.body_id ? <>با الگوی ملی پیامک (کد {fa(String(s.body_id))}) فرستاده می‌شود.</> : <>بدون الگو، متن آزاد با لینک فرستاده می‌شود و به شماره‌هایی که پیامک تبلیغاتی را بسته‌اند نمی‌رسد.</>}
          {" "}
          <button type="button" className="font-semibold text-primary underline-offset-2 hover:underline" onClick={() => { setEdit(!edit); setBody(s.body_id ? String(s.body_id) : ""); }}>{s.body_id ? "تغییر الگو" : "ثبت کد الگو"}</button>
          {edit && (
            <div className="mt-2 space-y-2">
              <p>این متن را در پنل ملی پیامک (وب‌سرویس خدماتی ← الگوی جدید) ثبت کن و بعد از تأیید، کدش را اینجا بنویس:</p>
              <pre className="whitespace-pre-wrap rounded bg-muted p-2 font-[inherit] text-foreground">{s.pattern_text}</pre>
              <div className="flex gap-2">
                <input dir="ltr" inputMode="numeric" className="h-9 flex-1 rounded-md border bg-background px-2 text-sm" value={body} onChange={(e) => setBody(e.target.value.replace(/\D/g, ""))} placeholder="مثلاً 345788" />
                <Button size="sm" onClick={save}>ذخیره</Button>
              </div>
            </div>
          )}
        </div>
      )}
    </div>
  );
}
