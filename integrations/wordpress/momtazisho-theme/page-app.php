<?php
/**
 * /app/: the landing page for app ads. No site menu (one goal: install the app). Every view and every
 * download press is counted per source, campaign and /go/ link (Dashboard → «گزارش لندینگ اپ»), and
 * pushed to Google Tag Manager / GA4 when their IDs are set in the customizer.
 */
if (!defined('ABSPATH')) {
	exit;
}
$apk = trim((string) get_theme_mod('mzt_app_apk', '')) ?: 'https://moshavere.momtazisho.ir/download/momtazisho.apk';
$bazaar = trim((string) get_theme_mod('mzt_app_bazaar', ''));
$myket = trim((string) get_theme_mod('mzt_app_myket', ''));
$gtm = preg_replace('/[^A-Z0-9-]/', '', strtoupper((string) get_theme_mod('mzt_app_gtm', '')));
$ga4 = preg_replace('/[^A-Z0-9-]/', '', strtoupper((string) get_theme_mod('mzt_app_ga4', '')));
$specs = function_exists('mzcrm_app_specialists') ? mzcrm_app_specialists() : array();
$tools = function_exists('mzcrm_tools') ? mzcrm_tools() : array();
$features = array(
	array('chat', 'مشاور و روانشناس اختصاصی', 'برنامه هفتگی شخصی، گفتگو و تماس تلفنی با متخصص.'),
	array('parent', 'پانسیون مطالعه آنلاین', 'کنار بچه‌های دیگر درس بخوان؛ تایمرت مال خودت است.'),
	array('test', 'نمونه سوال نهایی و ابزارها', 'نمونه سوالات امتحان نهایی، لایتنر، ترکر تست، درصد و معدل.'),
	array('star', 'مطالعه بازی‌گونه', 'هر دقیقه تمرکز امتیاز و سکه دارد؛ با دوستانت مسابقه بده.'),
);
?><!doctype html>
<html <?php language_attributes(); ?> dir="rtl">
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, follow">
<title>دانلود اپ ممتازی‌شو — مشاور کنکور و پانسیون مطالعه</title>
<?php if ($gtm) : ?>
<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','<?php echo esc_js($gtm); ?>');</script>
<?php endif; ?>
<?php if ($ga4) : ?>
<script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo esc_attr($ga4); ?>"></script>
<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','<?php echo esc_js($ga4); ?>');</script>
<?php endif; ?>
<?php wp_head(); ?>
<style>
html, body { overflow-x: hidden; }
.appl { overflow-x: clip; min-height: 100dvh; background: radial-gradient(120% 60% at 50% 0%, #173a8a 0%, #0b1f4d 55%, #081638 100%); color: #fff; }
.appl a { color: inherit; }
.appl-top { display: flex; align-items: center; justify-content: space-between; max-width: 560px; margin: 0 auto; padding: 16px 20px; }
.appl-top img { height: 30px; width: auto; }
.appl-top a.site { font-size: .85rem; opacity: .75; }
.appl-hero { max-width: 560px; margin: 0 auto; padding: 8px 20px 0; text-align: center; }
.appl-hero h1 { font-size: clamp(1.6rem, 6.4vw, 2.3rem); line-height: 1.5; margin: 10px 0 8px; color: #fff; }
.appl-hero h1 mark { background: none; color: #6ff0b6; }
.appl-hero p { color: rgba(235,242,255,.82); line-height: 1.9; margin: 0 auto 18px; max-width: 30em; }
.appl-pill { display: inline-flex; gap: 8px; align-items: center; padding: 6px 14px; border-radius: 999px; background: rgba(255,255,255,.1); font-size: .85rem; }
.appl-dl { display: grid; gap: 10px; max-width: 420px; margin: 0 auto; }
.appl-btn { display: flex; align-items: center; gap: 12px; min-height: 60px; padding: 0 16px; border-radius: 18px; font-weight: 800; text-decoration: none; background: rgba(255,255,255,.08); border: 1px solid rgba(255,255,255,.18); }
.appl-btn small { display: block; font-weight: 500; font-size: .78rem; opacity: .75; }
.appl-btn .i { display: grid; place-items: center; width: 40px; height: 40px; border-radius: 12px; background: #fff; color: #0b1f4d; font-weight: 900; flex: none; }
.appl-btn.main { background: linear-gradient(90deg, #29a173, #2fc489); border: 0; box-shadow: 0 14px 30px -12px #29a173; font-size: 1.08rem; }
.appl-btn.main .i { color: #29a173; }
.appl-btn:active { transform: scale(.98); }
.appl-note { font-size: .8rem; opacity: .7; margin: 10px 0 0; }
.appl-face { position: relative; margin: 26px auto 0; max-width: 340px; }
.appl-face img { width: 100%; height: auto; display: block; filter: drop-shadow(0 24px 30px rgba(0,0,0,.35)); }
.appl-face span { position: absolute; bottom: 12px; left: 50%; transform: translateX(-50%); white-space: nowrap; padding: 7px 14px; border-radius: 999px; background: rgba(8,23,57,.78); font-size: .84rem; }
.appl-body { background: #f4f8ff; color: #13213f; border-radius: 28px 28px 0 0; padding: 28px 20px 40px; }
.appl-body .in { max-width: 560px; margin: 0 auto; }
.appl-stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; margin-bottom: 22px; text-align: center; }
.appl-stats div { background: #fff; border-radius: 16px; padding: 12px 6px; box-shadow: 0 8px 20px -14px rgba(11,31,77,.4); }
.appl-stats b { display: block; font-size: 1.3rem; color: #1f5fd0; }
.appl-stats span { font-size: .78rem; color: #5b6b8c; }
.appl-feat { display: grid; gap: 10px; }
.appl-feat div { display: flex; gap: 12px; align-items: flex-start; background: #fff; border-radius: 18px; padding: 14px; box-shadow: 0 8px 20px -14px rgba(11,31,77,.4); }
.appl-feat .ico { flex: none; }
.appl-feat h3 { margin: 0 0 2px; font-size: 1rem; }
.appl-feat p { margin: 0; color: #5b6b8c; font-size: .9rem; line-height: 1.8; }
.appl-body h2 { font-size: 1.15rem; margin: 28px 0 10px; }
.appl-faq details { background: #fff; border-radius: 14px; padding: 12px 14px; margin-bottom: 8px; }
.appl-faq summary { font-weight: 700; cursor: pointer; }
.appl-faq p { color: #5b6b8c; line-height: 1.9; margin: 8px 0 0; }
.appl-again { margin-top: 24px; }
.appl-again .appl-btn { color: #fff; }
.appl-foot { text-align: center; font-size: .8rem; color: #5b6b8c; margin-top: 22px; }
</style>
</head>
<body <?php body_class('app-landing'); ?>>
<?php if ($gtm) : ?><noscript><iframe src="https://www.googletagmanager.com/ns.html?id=<?php echo esc_attr($gtm); ?>" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript><?php endif; ?>
<main class="appl">
	<div class="appl-top">
		<img src="<?php echo esc_url(get_template_directory_uri() . '/assets/img/logo-white.png'); ?>" alt="ممتازی‌شو" width="120" height="30">
		<a class="site" href="<?php echo esc_url(home_url('/')); ?>">سایت ممتازی‌شو</a>
	</div>
	<section class="appl-hero">
		<span class="appl-pill">رایگان · اندروید و نسخه وب</span>
		<h1>مشاور کنکور و پانسیون مطالعه، <mark>توی گوشی خودت</mark></h1>
		<p>برنامه هفتگی با مشاور و روانشناس، مطالعه کنار بچه‌های دیگر، نمونه سوالات نهایی و ابزارهای درسی؛ همه در اپ ممتازی‌شو.</p>
		<div class="appl-dl">
			<a class="appl-btn main" data-store="apk" href="<?php echo esc_url($apk); ?>"><span class="i">↓</span><span>دانلود مستقیم اپ<small>اندروید · نصب در کمتر از یک دقیقه</small></span></a>
			<?php if ($bazaar) : ?><a class="appl-btn" data-store="bazaar" href="<?php echo esc_url($bazaar); ?>" target="_blank" rel="noopener"><span class="i">ب</span><span>دریافت از کافه‌بازار<small>نصب و به‌روزرسانی خودکار</small></span></a><?php endif; ?>
			<?php if ($myket) : ?><a class="appl-btn" data-store="myket" href="<?php echo esc_url($myket); ?>" target="_blank" rel="noopener"><span class="i">م</span><span>دریافت از مایکت<small>نصب و به‌روزرسانی خودکار</small></span></a><?php endif; ?>
			<a class="appl-btn" data-store="web" data-app href="<?php echo esc_url(mzt_app('login')); ?>"><span class="i">◎</span><span>استفاده بدون نصب<small>نسخه وب؛ آیفون و کامپیوتر</small></span></a>
		</div>
		<p class="appl-note">ثبت‌نام فقط با شماره موبایل؛ بدون پرداخت.</p>
		<div class="appl-face">
			<img src="<?php echo esc_url(get_template_directory_uri() . '/assets/img/momtaz.webp'); ?>" alt="ممتاز، بنیان‌گذار ممتازی‌شو" width="811" height="555" fetchpriority="high">
			<span><b>ممتاز</b> · بنیان‌گذار ممتازی‌شو</span>
		</div>
	</section>
	<section class="appl-body">
		<div class="in">
			<div class="appl-stats">
				<?php if (count($specs) > 0) : ?><div><b><?php echo esc_html(mzt_fa(count($specs))); ?></b><span>مشاور و روانشناس</span></div><?php endif; ?>
				<?php if (count($tools) > 0) : ?><div><b><?php echo esc_html(mzt_fa(count($tools))); ?></b><span>ابزار رایگان</span></div><?php endif; ?>
				<div><b>۲۴/۷</b><span>پانسیون باز است</span></div>
			</div>
			<div class="appl-feat">
				<?php foreach ($features as $f) : ?>
					<div><span class="ico"><?php echo mzt_icon($f[0]); // phpcs:ignore ?></span><span><h3><?php echo esc_html($f[1]); ?></h3><p><?php echo esc_html($f[2]); ?></p></span></div>
				<?php endforeach; ?>
			</div>
			<h2>سؤال‌های رایج</h2>
			<div class="appl-faq">
				<details><summary>اپ رایگان است؟</summary><p>نصب، ثبت‌نام، پانسیون، ابزارها و نمونه سوالات رایگان‌اند. فقط برای پکیج مشاوره یا تماس تلفنی با متخصص پرداخت می‌کنی.</p></details>
				<details><summary>نصب مستقیم امن است؟</summary><p>فایل از سرور خود ممتازی‌شو دانلود می‌شود. اگر گوشی اجازه نصب خواست، «نصب از این منبع» را برای مرورگرت روشن کن.</p></details>
				<details><summary>آیفون دارم؛ چه کنم؟</summary><p>دکمه «استفاده بدون نصب» را بزن؛ نسخه وب همه امکانات اپ را دارد و می‌توانی آن را به صفحه اصلی گوشی اضافه کنی.</p></details>
			</div>
			<?php if (function_exists('mzcrm_form_html')) : ?>
				<h2>ترجیح می‌دهی مشاور خودش تماس بگیرد؟</h2>
				<?php echo mzcrm_form_html(array('form' => 'لندینگ دانلود اپ', 'fields' => '', 'compact' => true, 'button' => 'تماس بگیرید')); // phpcs:ignore ?>
			<?php endif; ?>
			<div class="appl-again"><a class="appl-btn main" data-store="apk" href="<?php echo esc_url($apk); ?>"><span class="i">↓</span><span>دانلود اپ ممتازی‌شو</span></a></div>
			<p class="appl-foot">© ممتازی‌شو — <a href="<?php echo esc_url(home_url('/')); ?>">momtazisho.ir</a></p>
		</div>
	</section>
</main>
<script>
(function () {
  var q = new URLSearchParams(location.search), t = {};
  try { t = JSON.parse(localStorage.getItem('mzcrm_touch') || '{}') || {}; } catch (e) {}
  var clean = function (v, n) { return String(v || '').replace(/[<>"'&]/g, '').slice(0, n); };
  var src = clean(q.get('utm_source') || q.get('src') || t.s, 40);
  var campaign = clean(q.get('utm_campaign') || q.get('campaign') || t.c, 60);
  var lk = String(q.get('lk') || t.k || '').replace(/[^A-Za-z0-9_-]/g, '').slice(0, 40);
  var url = <?php echo wp_json_encode(rest_url('momtazisho/v1/track')); ?>;
  var send = function (body) {
    var data = JSON.stringify(Object.assign({ src: src, campaign: campaign, lk: lk }, body));
    if (navigator.sendBeacon && navigator.sendBeacon(url, new Blob([data], { type: 'application/json' }))) return;
    fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: data, keepalive: true }).catch(function () {});
  };
  window.dataLayer = window.dataLayer || [];
  if (!sessionStorage.getItem('mzapp-view')) { sessionStorage.setItem('mzapp-view', '1'); send({ ev: 'view' }); }
  // The web version carries the source on to the app, so a sign-up is credited to the same ad.
  document.querySelectorAll('[data-app]').forEach(function (a) {
    var u = new URL(a.href);
    if (lk) u.searchParams.set('lk', lk);
    if (src) u.searchParams.set('src', src);
    if (campaign) u.searchParams.set('campaign', campaign);
    a.href = u.toString();
  });
  document.querySelectorAll('[data-store]').forEach(function (a) {
    a.addEventListener('click', function () {
      var store = a.getAttribute('data-store'), k = 'mzapp-dl-' + store;
      window.dataLayer.push({ event: 'app_download', store: store, source: src, campaign: campaign });
      if (typeof window.gtag === 'function') window.gtag('event', 'app_download', { store: store });
      if (!sessionStorage.getItem(k)) { sessionStorage.setItem(k, '1'); send({ ev: 'download', store: store }); }
    });
  });
})();
</script>
<?php wp_footer(); ?>
</body>
</html>
