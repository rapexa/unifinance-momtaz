import { useMemo, useState } from "react";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { Copy, ExternalLink, Link2, Pencil, Plus, QrCode, Trash2 } from "lucide-react";
import QRCode from "qrcode";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Switch } from "@/components/ui/switch";
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select";
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from "@/components/ui/dialog";
import { toast } from "@/hooks/use-toast";
import { SOURCES, crmApi, type CrmLink, type CrmLinkInput, type CrmLinkPurpose, type CrmMeta } from "@/api/crmApi";
import { formatIsoDateTimeShamsi, toPersianDigits } from "@/lib/jalaliDate";
import { cn } from "@/lib/utils";

const fa = (n: number | string) => toPersianDigits(String(n));
const money = (n: number) => `${toPersianDigits(n.toLocaleString("en-US"))} تومان`;
/** 52,000,000 → «۵۲ میلیون» so it fits a small tile. */
const short = (n: number) => {
  if (!n) return "—";
  if (n >= 1e9) return `${fa(+(n / 1e9).toFixed(1))} میلیارد`;
  if (n >= 1e6) return `${fa(+(n / 1e6).toFixed(1))} میلیون`;
  return fa(n.toLocaleString("en-US"));
};
const pct = (a: number, b: number) => (b ? `${fa(Math.round((a / b) * 100))}٪` : "—");
const onError = (e: Error) => toast({ variant: "destructive", title: "خطا", description: e.message });
const NONE = "__none";

const copy = (text: string, what = "لینک") => {
  navigator.clipboard?.writeText(text);
  toast({ title: `${what} کپی شد` });
};

async function downloadQr(l: CrmLink) {
  const data = await QRCode.toDataURL(l.url, { width: 1024, margin: 2, errorCorrectionLevel: "M", color: { dark: "#0f2a5c", light: "#ffffff" } });
  const a = document.createElement("a");
  a.href = data;
  a.download = `qr-${l.code}.png`;
  a.click();
}

const empty = (purpose: string): CrmLinkInput => ({
  title: "", code: "", purpose, target: "", source: "", campaign: "", assignee_id: null, referrer_phone: "",
});

function LinkDialog({ link, meta, purposes, base, onClose }: {
  link: CrmLink | "new" | null; meta: CrmMeta; purposes: CrmLinkPurpose[]; base: string; onClose: () => void;
}) {
  const qc = useQueryClient();
  const editing = link && link !== "new" ? link : null;
  const [f, setF] = useState<CrmLinkInput>(() => editing ? {
    title: editing.title, purpose: editing.purpose, target: editing.target, source: editing.source,
    campaign: editing.campaign, assignee_id: editing.assignee_id, referrer_phone: editing.referrer_phone, active: editing.active,
  } : empty("lead"));
  const purpose = purposes.find((p) => p.key === f.purpose);
  // A target equal to the kind's default is shown empty, so switching kinds keeps working.
  const ownTarget = f.target && f.target !== purpose?.target ? f.target : "";
  const [advanced, setAdvanced] = useState(!!ownTarget || f.purpose === "custom");
  const set = <K extends keyof CrmLinkInput>(k: K, v: CrmLinkInput[K]) => setF((x) => ({ ...x, [k]: v }));
  const save = useMutation({
    mutationFn: () => {
      const body = { ...f, target: ownTarget };
      return editing ? crmApi.updateLink(editing.id, body) : crmApi.createLink(body);
    },
    onSuccess: (l) => {
      qc.invalidateQueries({ queryKey: ["crm-links"] });
      onClose();
      if (!editing) copy(l.url, "لینک تازه");
    },
    onError,
  });
  const needTarget = f.purpose === "custom";
  return (
    <Dialog open={!!link} onOpenChange={(o) => !o && onClose()}>
      <DialogContent dir="rtl" className="max-h-[90vh] overflow-y-auto text-right sm:max-w-lg">
        <DialogHeader>
          <DialogTitle>{editing ? "ویرایش لینک" : "لینک هوشمند جدید"}</DialogTitle>
          <DialogDescription>هر کس با این لینک بیاید و شماره بدهد، با منبع، کمپین و کارشناس همین لینک در قیف ثبت می‌شود.</DialogDescription>
        </DialogHeader>
        <div className="space-y-3">
          <div className="space-y-1.5">
            <Label>کاربرد لینک</Label>
            <Select value={f.purpose} onValueChange={(v) => { set("purpose", v); if (v === "custom") setAdvanced(true); }}>
              <SelectTrigger><SelectValue /></SelectTrigger>
              <SelectContent>{purposes.map((p) => <SelectItem key={p.key} value={p.key}>{p.label}</SelectItem>)}</SelectContent>
            </Select>
            {purpose?.hint && <p className="text-xs text-muted-foreground">{purpose.hint}</p>}
          </div>
          <div className="space-y-1.5">
            <Label>عنوان (برای خودتان)</Label>
            <Input value={f.title} onChange={(e) => set("title", e.target.value)} placeholder="مثلاً: استوری یلدا — اینستاگرام" autoFocus={!editing} />
          </div>
          {!editing && (
            <div className="space-y-1.5">
              <Label>آدرس کوتاه <span className="text-xs text-muted-foreground">(اختیاری؛ خالی = خودکار)</span></Label>
              <div dir="ltr" className="flex items-center overflow-hidden rounded-md border bg-muted/40 text-sm">
                <span className="shrink-0 px-2 text-muted-foreground">{base.replace(/^https:\/\//, "")}</span>
                <Input dir="ltr" className="rounded-none border-0 border-l bg-background" value={f.code ?? ""} placeholder="yalda"
                  onChange={(e) => set("code", e.target.value.replace(/[^A-Za-z0-9_-]/g, "").slice(0, 40))} />
              </div>
            </div>
          )}
          <div className="grid grid-cols-2 gap-3">
            <div className="space-y-1.5">
              <Label>منبع</Label>
              <Select value={f.source || NONE} onValueChange={(v) => set("source", v === NONE ? "" : v)}>
                <SelectTrigger><SelectValue /></SelectTrigger>
                <SelectContent>
                  <SelectItem value={NONE}>—</SelectItem>
                  {[...SOURCES.filter((s) => s.key !== "direct"), { key: "sms", label: "پیامک" }, { key: "eitaa", label: "ایتا" }, { key: "rubika", label: "روبیکا" }]
                    .map((s) => <SelectItem key={s.key} value={s.key}>{s.label}</SelectItem>)}
                </SelectContent>
              </Select>
            </div>
            <div className="space-y-1.5">
              <Label>کمپین</Label>
              <Input value={f.campaign} onChange={(e) => set("campaign", e.target.value)} placeholder="yalda-1405" />
            </div>
          </div>
          {meta.manager && (
            <div className="space-y-1.5">
              <Label>کارشناس این لینک</Label>
              <Select value={f.assignee_id ? String(f.assignee_id) : NONE} onValueChange={(v) => set("assignee_id", v === NONE ? null : Number(v))}>
                <SelectTrigger><SelectValue /></SelectTrigger>
                <SelectContent>
                  <SelectItem value={NONE}>تقسیم خودکار (نوبتی)</SelectItem>
                  {meta.agents.map((a) => <SelectItem key={a.id} value={String(a.id)}>{a.name}</SelectItem>)}
                </SelectContent>
              </Select>
              <p className="text-xs text-muted-foreground">پرونده‌های تازه این لینک مستقیم به این کارشناس می‌رسد.</p>
            </div>
          )}
          {f.purpose === "referral" && (
            <div className="space-y-1.5">
              <Label>موبایل دانش‌آموز معرف</Label>
              <Input dir="ltr" inputMode="tel" value={f.referrer_phone} onChange={(e) => set("referrer_phone", e.target.value)} placeholder="09xxxxxxxxx" />
              <p className="text-xs text-muted-foreground">کنار هر پرونده‌ای که از این لینک بیاید نوشته می‌شود «معرف: …».</p>
            </div>
          )}
          {advanced ? (
            <div className="space-y-1.5">
              <Label>آدرس مقصد {needTarget ? "*" : <span className="text-xs text-muted-foreground">(خالی = پیش‌فرض)</span>}</Label>
              <Input dir="ltr" value={ownTarget} onChange={(e) => set("target", e.target.value.trim())} placeholder={purpose?.target || "https://momtazisho.ir/..."} />
              <p className="text-xs text-muted-foreground">برای صفحه‌های momtazisho.ir و اپ، شماره‌ها خودکار به همین لینک وصل می‌شوند؛ برای سایت‌های دیگر فقط کلیک شمرده می‌شود.</p>
            </div>
          ) : (
            <button type="button" className="text-xs font-medium text-primary underline-offset-4 hover:underline" onClick={() => setAdvanced(true)}>
              تغییر صفحه مقصد
            </button>
          )}
          {editing && (
            <label className="flex items-center justify-between rounded-lg border p-3 text-sm">
              <span>لینک فعال است<span className="block text-xs text-muted-foreground">خاموش = بازکننده به صفحه اول سایت می‌رود</span></span>
              <Switch checked={f.active ?? true} onCheckedChange={(v) => set("active", v)} />
            </label>
          )}
        </div>
        <DialogFooter className="gap-2">
          <Button onClick={() => save.mutate()} disabled={!f.title.trim() || (needTarget && !ownTarget) || save.isPending}>
            {editing ? "ذخیره" : "ساخت و کپی لینک"}
          </Button>
          <Button variant="outline" onClick={onClose}>انصراف</Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  );
}

function LinkCard({ l, meta, onEdit, onDelete }: { l: CrmLink; meta: CrmMeta; onEdit: () => void; onDelete: () => void }) {
  const agent = meta.agents.find((a) => a.id === l.assignee_id);
  const stats: [string, string, string][] = [
    ["کلیک", fa(l.clicks), ""],
    ...(l.purpose === "app" || l.downloads ? [["دانلود اپ", fa(l.downloads ?? 0), l.clicks ? `${pct(l.downloads ?? 0, l.clicks)} کلیک‌ها` : ""] as [string, string, string]] : []),
    ["پرونده", fa(l.leads), l.clicks ? `${pct(l.leads, l.clicks)} کلیک‌ها` : ""],
    ["خرید", fa(l.won), l.leads ? `${pct(l.won, l.leads)} پرونده‌ها` : ""],
    ["فروش", short(l.won_toman), l.won_toman ? "تومان" : ""],
  ];
  return (
    <div className={cn("card-elevated space-y-3 p-4", !l.active && "opacity-60")}>
      <div className="flex items-start justify-between gap-2">
        <div className="min-w-0">
          <p className="truncate font-bold">{l.title}</p>
          <div className="mt-1 flex flex-wrap gap-1.5 text-xs">
            <span className="rounded-full bg-primary/10 px-2 py-0.5 font-medium text-primary">{l.purpose_label}</span>
            {l.source && <span className="rounded-full bg-muted px-2 py-0.5">{l.source_label}</span>}
            {l.campaign && <span className="rounded-full bg-muted px-2 py-0.5">کمپین: {l.campaign}</span>}
            {agent && <span className="rounded-full bg-muted px-2 py-0.5">کارشناس: {agent.name}</span>}
            {!l.active && <span className="rounded-full bg-rose-100 px-2 py-0.5 text-rose-800 dark:bg-rose-500/15 dark:text-rose-300">خاموش</span>}
          </div>
        </div>
        <div className="flex shrink-0 gap-1">
          <Button variant="ghost" size="icon" aria-label="ویرایش" onClick={onEdit}><Pencil className="h-4 w-4" /></Button>
          <Button variant="ghost" size="icon" aria-label="حذف" onClick={onDelete}><Trash2 className="h-4 w-4 text-destructive" /></Button>
        </div>
      </div>
      <div dir="ltr" className="flex items-center gap-1 rounded-lg bg-muted/60 p-1.5 pl-3">
        <span className="min-w-0 flex-1 truncate text-sm font-medium">{l.url.replace(/^https:\/\//, "")}</span>
        <Button size="sm" variant="ghost" aria-label="باز کردن مقصد" onClick={() => window.open(l.redirect, "_blank", "noopener")}><ExternalLink className="h-4 w-4" /></Button>
        <Button size="sm" variant="ghost" aria-label="دانلود QR" onClick={() => downloadQr(l)}><QrCode className="h-4 w-4" /></Button>
        <Button size="sm" onClick={() => copy(l.url)}><Copy className="mr-1 h-3.5 w-3.5" />کپی</Button>
      </div>
      <div className={cn("grid gap-2 text-center", stats.length > 4 ? "grid-cols-5" : "grid-cols-4")}>
        {stats.map(([k, v, sub]) => (
          <div key={k} className="rounded-lg border p-2">
            <p className="text-[11px] text-muted-foreground">{k}</p>
            <p className="mt-0.5 text-sm font-bold tabular-nums">{v}</p>
            {sub && <p className="text-[10px] text-muted-foreground">{sub}</p>}
          </div>
        ))}
      </div>
      <p className="text-[11px] text-muted-foreground">
        ساخته‌شده {formatIsoDateTimeShamsi(l.created_at).split(" ")[0]}
        {l.last_click_at && ` · آخرین کلیک ${formatIsoDateTimeShamsi(l.last_click_at)}`}
      </p>
    </div>
  );
}

export function LinksTab({ meta }: { meta: CrmMeta }) {
  const qc = useQueryClient();
  const q = useQuery({ queryKey: ["crm-links"], queryFn: crmApi.links, refetchInterval: 60000 });
  const [editing, setEditing] = useState<CrmLink | "new" | null>(null);
  const [purpose, setPurpose] = useState("all");
  const remove = useMutation({
    mutationFn: (id: number) => crmApi.deleteLink(id),
    onSuccess: () => { qc.invalidateQueries({ queryKey: ["crm-links"] }); toast({ title: "لینک حذف شد" }); },
    onError,
  });
  const links = useMemo(() => (q.data?.links ?? []).filter((l) => purpose === "all" || l.purpose === purpose), [q.data, purpose]);
  const sum = links.reduce((a, l) => ({ clicks: a.clicks + l.clicks, leads: a.leads + l.leads, won: a.won + l.won, toman: a.toman + l.won_toman }),
    { clicks: 0, leads: 0, won: 0, toman: 0 });

  if (!q.data) return <p className="py-10 text-center text-muted-foreground">{q.isError ? (q.error as Error).message : "در حال بارگذاری..."}</p>;
  return (
    <div className="space-y-4">
      <div className="flex flex-wrap items-center gap-2">
        <Button onClick={() => setEditing("new")}><Plus className="ml-1 h-4 w-4" />لینک جدید</Button>
        <Select value={purpose} onValueChange={setPurpose}>
          <SelectTrigger className="w-52"><SelectValue /></SelectTrigger>
          <SelectContent>
            <SelectItem value="all">همه کاربردها</SelectItem>
            {q.data.purposes.map((p) => <SelectItem key={p.key} value={p.key}>{p.label}</SelectItem>)}
          </SelectContent>
        </Select>
      </div>
      <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">
        {[["کلیک", fa(sum.clicks)], ["پرونده از لینک‌ها", `${fa(sum.leads)} (${pct(sum.leads, sum.clicks)})`], ["خرید", `${fa(sum.won)} (${pct(sum.won, sum.leads)})`], ["مبلغ فروش", money(sum.toman)]]
          .map(([l, v]) => <div key={l} className="card-elevated p-4"><p className="text-xs text-muted-foreground">{l}</p><p className="mt-1 text-lg font-bold tabular-nums">{v}</p></div>)}
      </div>
      {links.length === 0 ? (
        <div className="card-elevated flex flex-col items-center gap-3 p-10 text-center">
          <Link2 className="h-10 w-10 text-muted-foreground" />
          <p className="font-bold">هنوز لینکی نساخته‌اید</p>
          <p className="max-w-md text-sm text-muted-foreground">
            برای هر استوری، پست، پیامک، همایش یا مدرسه یک لینک کوتاه بسازید تا ببینید هر کدام چند کلیک، چند پرونده و چند خرید آورده است.
          </p>
          <Button onClick={() => setEditing("new")}><Plus className="ml-1 h-4 w-4" />ساخت اولین لینک</Button>
        </div>
      ) : (
        <div className="grid gap-3 lg:grid-cols-2">
          {links.map((l) => (
            <LinkCard key={l.id} l={l} meta={meta} onEdit={() => setEditing(l)}
              onDelete={() => { if (confirm(`لینک «${l.title}» حذف شود؟ پرونده‌هایی که با آن آمده‌اند می‌مانند، ولی این لینک دیگر کار نمی‌کند.`)) remove.mutate(l.id); }} />
          ))}
        </div>
      )}
      {editing && <LinkDialog key={editing === "new" ? "new" : editing.id} link={editing} meta={meta} purposes={q.data.purposes} base={q.data.base} onClose={() => setEditing(null)} />}
    </div>
  );
}
