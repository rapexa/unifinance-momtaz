<?php
/**
 * /self-check: free quick self-checks (study diagnosis, phone use, focus) and the konkur countdown.
 * Each check scores itself in the browser; the result, with the weak areas, can go to the sales CRM
 * so a counsellor calls with something concrete to talk about. Simple self-checks, not psychological
 * tests: no diagnosis is made.
 */
if (!defined('ABSPATH')) {
	exit;
}
get_header();

$checks = array(
	'study' => array(
		'kicker' => 'عارضه‌یابی تحصیلی',
		'title'  => 'مشکل درس خوندنت دقیقاً کجاست؟',
		'text'   => '۱۰ جمله؛ برای هر کدوم نزدیک‌ترین گزینه رو انتخاب کن. آخرش می‌بینی کدوم بخش‌ها بیشترین کار رو لازم دارن.',
		'form'   => 'خودسنجی: عارضه‌یابی تحصیلی',
		'items'  => array(
			array('برنامه‌ریزی', 'برنامه هفتگی مشخص دارم و بیشتر روزها طبقش پیش می‌رم.'),
			array('کیفیت مطالعه', 'بعد از خوندن هر مبحث، تست همون مبحث رو می‌زنم.'),
			array('مرور', 'مطالب هفته‌های قبل رو به‌طور منظم مرور می‌کنم.'),
			array('تحلیل آزمون', 'بعد از هر آزمون، اشتباه‌هام رو جدا می‌کنم و دلیلشون رو پیدا می‌کنم.'),
			array('درس‌های ضعیف', 'برای درس‌هایی که ضعیف‌ترم وقت جدا و برنامه مشخص دارم.'),
			array('مدیریت زمان آزمون', 'سر جلسه آزمون وقت کم نمیارم و ترتیب جواب دادنم مشخصه.'),
			array('تمرکز', 'می‌تونم حداقل ۴۵ دقیقه پشت سر هم با تمرکز بخونم.'),
			array('خواب', 'شب‌ها حدود ۷ ساعت و در ساعت تقریباً ثابتی می‌خوابم.'),
			array('انگیزه', 'می‌دونم برای چی می‌خونم و هدف روشنی (رشته، تراز یا رتبه) دارم.'),
			array('استرس', 'استرس آزمون جلوی درس خوندن یا خوابم رو نمی‌گیره.'),
		),
		'bands'  => array(
			array(15, 'پایه‌ات محکمه', 'عادت‌های اصلی سر جاشه؛ با یه برنامه دقیق‌تر و تحلیل منظم آزمون‌ها می‌تونی جهش بعدی رو بسازی.'),
			array(9, 'پایه خوب، چند گره کلیدی', 'معمولاً با درست کردن همین چند بخش، نتیجه آزمون‌ها زود بهتر می‌شه.'),
			array(0, 'الان بهترین وقت برای شروع درسته', 'نگران نباش؛ این عادت‌ها با یه برنامه واقع‌بینانه و پیگیری هفتگی ساخته می‌شن.'),
		),
	),
	'phone' => array(
		'kicker' => 'چک‌لیست گوشی',
		'title'  => 'گوشی چقدر از وقت درست رو می‌گیره؟',
		'text'   => '۶ جمله درباره عادت‌های گوشیت. جواب درست و غلط نداره؛ فقط واقعی جواب بده.',
		'form'   => 'خودسنجی: استفاده از گوشی',
		'items'  => array(
			array('گوشی سر درس', 'موقع درس خوندن گوشی توی یه اتاق دیگه یا خاموشه.'),
			array('اعلان‌ها', 'اعلان (نوتیفیکیشن) شبکه‌های اجتماعی رو خاموش کرده‌ام.'),
			array('زمان شبکه‌های اجتماعی', 'روزی کمتر از ۲ ساعت توی شبکه‌های اجتماعی هستم.'),
			array('گوشی قبل خواب', 'نیم ساعت آخر قبل خواب سراغ گوشی نمی‌رم.'),
			array('شروع روز', 'صبح‌ها اول کاری گوشی رو چک نمی‌کنم.'),
			array('استراحت واقعی', 'وقت استراحت بین درس، به جای گوشی واقعاً استراحت می‌کنم.'),
		),
		'bands'  => array(
			array(9, 'گوشی تحت کنترل توئه', 'عالیه؛ همین عادت‌ها رو نگه دار و ساعت‌های مطالعه‌ات رو بالاتر ببر.'),
			array(5, 'گوشی بخشی از وقتت رو می‌بره', 'با چند قانون ساده (جای ثابت گوشی، اعلان خاموش) چند ساعت در هفته برمی‌گرده.'),
			array(0, 'گوشی داره وقت درست رو می‌خوره', 'خیلی‌ها همین‌جا بودن؛ با یه برنامه قدم‌به‌قدم و پیگیری، کنترلش برمی‌گرده دست خودت.'),
		),
	),
	'focus' => array(
		'kicker' => 'سنجش تمرکز',
		'title'  => 'تمرکزت سر درس چطوره؟',
		'text'   => '۶ جمله درباره جلسه‌های مطالعه‌ات.',
		'form'   => 'خودسنجی: تمرکز',
		'items'  => array(
			array('مدت تمرکز', 'می‌تونم ۴۵ دقیقه پشت سر هم بخونم بدون اینکه حواسم پرت بشه.'),
			array('فکرهای مزاحم', 'سر درس ذهنم کمتر سراغ فکرهای دیگه می‌ره.'),
			array('محیط مطالعه', 'جای مطالعه‌ام ثابت، خلوت و مرتبه.'),
			array('هدف جلسه', 'قبل از شروع هر جلسه می‌دونم دقیقاً چی رو باید تموم کنم.'),
			array('استراحت', 'بین جلسه‌ها استراحت کوتاه و منظم دارم.'),
			array('خواب‌آلودگی', 'سر درس خواب‌آلود و بی‌حال نیستم.'),
		),
		'bands'  => array(
			array(9, 'تمرکز خوبی داری', 'حالا وقتشه کیفیت مطالعه رو با تست‌زنی هدفمند بالاتر ببری.'),
			array(5, 'تمرکزت قابل بهتر شدنه', 'معمولاً با هدف مشخص برای هر جلسه و تایمر مطالعه، تمرکز زود بهتر می‌شه.'),
			array(0, 'تمرکز الان گره اصلیه', 'تمرکز یه مهارته، نه استعداد؛ با تمرین درست و برنامه‌ای که بهت بخوره ساخته می‌شه.'),
		),
	),
);
$opts = array(2 => 'بیشتر وقت‌ها', 1 => 'گاهی', 0 => 'به‌ندرت');
?>
<section class="page-hero"><div class="wrap"><?php mzt_breadcrumb(); ?>
	<span class="kicker">خودسنجی رایگان</span>
	<h1>چند دقیقه برای شناختن خودت</h1>
	<p class="muted" style="max-width:640px">خودسنجی‌های کوتاه و رایگان ممتازی‌شو؛ نتیجه رو همین‌جا می‌بینی و اگه خواستی، مشاور با همین نتیجه باهات تماس می‌گیره. این‌ها خودارزیابی ساده‌اند، نه تست روان‌شناسی یا تشخیص.</p>
	<div class="chips" style="margin-top:14px">
		<?php foreach ($checks as $id => $c) : ?><a class="chip" href="#check-<?php echo esc_attr($id); ?>"><?php echo esc_html($c['kicker']); ?></a><?php endforeach; ?>
	</div>
</div></section>

<?php $countdown = mzt_countdown(); if ($countdown) : ?>
<section class="section" style="padding-top:20px;padding-bottom:0"><div class="wrap"><?php echo $countdown; // phpcs:ignore ?></div></section>
<?php endif; ?>

<?php foreach ($checks as $id => $c) : ?>
<section class="section" id="check-<?php echo esc_attr($id); ?>" style="padding-top:28px"><div class="wrap">
	<?php mzt_head($c['kicker'], $c['title'], $c['text']); ?>
	<form class="card mzt-habits mzt-check reveal" style="padding:20px" novalidate
		data-items="<?php echo esc_attr(wp_json_encode(wp_list_pluck($c['items'], 0))); ?>"
		data-bands="<?php echo esc_attr(wp_json_encode($c['bands'])); ?>"
		data-name="<?php echo esc_attr($c['kicker']); ?>">
		<ol class="habits-list">
			<?php foreach ($c['items'] as $i => $it) : ?>
				<li>
					<p><?php echo esc_html($it[1]); ?></p>
					<div class="habit-opts" role="radiogroup" aria-label="<?php echo esc_attr($it[1]); ?>">
						<?php foreach ($opts as $v => $l) : ?>
							<label><input type="radio" name="q<?php echo (int) $i; ?>" value="<?php echo (int) $v; ?>" required> <?php echo esc_html($l); ?></label>
						<?php endforeach; ?>
					</div>
				</li>
			<?php endforeach; ?>
		</ol>
		<button type="submit" class="btn btn-primary">دیدن نتیجه</button>
		<p class="muted habit-err" role="alert" hidden>لطفاً به همه جمله‌ها جواب بده.</p>
	</form>
	<div class="card habit-result" style="padding:20px;margin-top:16px" hidden aria-live="polite">
		<h3 class="habit-title"></h3>
		<p class="muted habit-text"></p>
		<ul class="check-weak" hidden></ul>
		<?php
		if (function_exists('mzcrm_form_html')) {
			echo mzcrm_form_html(array('form' => $c['form'], 'fields' => 'name,grade,field,calltime,audience', 'button' => 'می‌خوام مشاور با این نتیجه تماس بگیره')); // phpcs:ignore
		}
		?>
	</div>
</div></section>
<?php endforeach; ?>

<section class="section"><div class="wrap">
	<?php mzt_head('ابزارهای بیشتر', 'ابزارهای رایگان اپ', 'درصد، معدل، لایتنر و تایمر مطالعه؛ بدون ثبت‌نام.', mzt_app('tools'), 'همه ابزارها'); ?>
	<p><a class="btn btn-ghost" href="<?php echo esc_url(home_url('/parents/')); ?>">خودارزیابی ویژه والدین</a></p>
</div></section>

<script>
(function () {
  var fa = function (n) { return String(n).replace(/\d/g, function (d) { return '۰۱۲۳۴۵۶۷۸۹'[d]; }); };
  document.querySelectorAll('form.mzt-check').forEach(function (f) {
    var box = f.nextElementSibling, items = JSON.parse(f.dataset.items), bands = JSON.parse(f.dataset.bands);
    f.addEventListener('submit', function (e) {
      e.preventDefault();
      var score = 0, weak = [], missing = false;
      items.forEach(function (area, i) {
        var c = f.querySelector('input[name="q' + i + '"]:checked');
        if (!c) { missing = true; return; }
        score += +c.value;
        if (+c.value === 0) weak.push(area);
      });
      f.querySelector('.habit-err').hidden = !missing;
      if (missing) return;
      var band = bands[bands.length - 1];
      for (var b = 0; b < bands.length; b++) { if (score >= bands[b][0]) { band = bands[b]; break; } }
      box.querySelector('.habit-title').textContent = band[1] + ' (امتیاز ' + fa(score) + ' از ' + fa(items.length * 2) + ')';
      box.querySelector('.habit-text').textContent = band[2] + ' شماره‌ات رو بذار تا مشاور ممتازی‌شو با همین نتیجه باهات حرف بزنه.';
      var ul = box.querySelector('.check-weak');
      ul.innerHTML = '';
      weak.forEach(function (w) { var li = document.createElement('li'); li.textContent = w; ul.appendChild(li); });
      if (weak.length) { var h = document.createElement('li'); h.className = 'check-weak-head'; h.textContent = 'بخش‌هایی که بیشترین کار رو لازم دارن:'; ul.insertBefore(h, ul.firstChild); }
      ul.hidden = !weak.length;
      var form = box.querySelector('form');
      if (form) {
        var m = form.querySelector('input[name="message"]');
        if (!m) { m = document.createElement('input'); m.type = 'hidden'; m.name = 'message'; form.appendChild(m); }
        m.value = f.dataset.name + ': ' + score + ' از ' + (items.length * 2) + (weak.length ? '\nنیاز به کار: ' + weak.join('، ') : '');
      }
      box.hidden = false;
      box.scrollIntoView({ behavior: 'smooth', block: 'center' });
    });
  });
})();
</script>
<?php
get_footer();
