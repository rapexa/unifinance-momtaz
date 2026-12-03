<?php
/**
 * /parents: the parents' club. A short study-habits self-check (not a psychological test), parent
 * webinars and articles (tagged «والدین»), the app's parent panel, and a parent-session request that
 * reaches the sales CRM as audience PARENT with the self-check result attached.
 */
if (!defined('ABSPATH')) {
	exit;
}
get_header();
$by_parent = array(array('taxonomy' => 'mz_audience', 'field' => 'name', 'terms' => array('والدین')));
$webinars = post_type_exists('mz_webinar') ? get_posts(array(
	'post_type' => 'mz_webinar', 'posts_per_page' => 3, 'tax_query' => $by_parent, // phpcs:ignore WordPress.DB.SlowDBQuery
	'meta_key' => '_mz_date', 'orderby' => 'meta_value', 'order' => 'ASC',
	'meta_query' => array(array('key' => '_mz_date', 'value' => wp_date('Y-m-d\TH:i'), 'compare' => '>=')), // phpcs:ignore WordPress.DB.SlowDBQuery
)) : array();
$articles = get_posts(array('post_type' => 'post', 'posts_per_page' => 6, 'tax_query' => $by_parent)); // phpcs:ignore WordPress.DB.SlowDBQuery
$habits = array(
	'برنامه مطالعه هفتگی مشخصی دارد و بیشتر روزها طبقش پیش می‌رود.',
	'شب‌ها حدود ۷ ساعت و در ساعت تقریباً ثابتی می‌خوابد.',
	'موقع درس خواندن گوشی را کنار می‌گذارد.',
	'بعد از هر آزمون، اشتباه‌هایش را مرور می‌کند.',
	'وقتی در درسی گیر می‌کند، خودش دنبال کمک می‌رود.',
	'درباره درس و نتیجه آزمون‌ها بدون تنش با شما حرف می‌زند.',
	'استرس آزمون خواب و غذا خوردنش را به هم نمی‌ریزد.',
	'برای امسال هدف روشنی دارد (تراز، رشته یا رتبه مشخص).',
);
?>
<section class="page-hero"><div class="wrap"><?php mzt_breadcrumb(); ?>
	<span class="kicker">باشگاه والدین ممتازی‌شو</span>
	<h1>همراه فرزندتان، نه ناظر او</h1>
	<p class="muted" style="max-width:640px">بیشتر موفقیت‌های تحصیلی از خانه شروع می‌شود: خواب منظم، برنامه واقع‌بینانه و گفت‌وگوی بدون فشار. اینجا ابزار، وبینار و جلسه مشاوره ویژه والدین را پیدا می‌کنید.</p>
</div></section>

<section class="section" style="padding-top:20px"><div class="wrap">
	<?php mzt_head('خودارزیابی ۲ دقیقه‌ای', 'عادت‌های تحصیلی فرزندتان چطور است؟', 'برای هر جمله، نزدیک‌ترین گزینه را انتخاب کنید. این یک خودارزیابی ساده است، نه تست روان‌شناسی یا تشخیص.'); ?>
	<form class="card mzt-habits reveal" id="mzt-habits" style="padding:20px" novalidate>
		<ol class="habits-list">
			<?php foreach ($habits as $i => $h) : ?>
				<li>
					<p><?php echo esc_html($h); ?></p>
					<div class="habit-opts" role="radiogroup" aria-label="<?php echo esc_attr($h); ?>">
						<?php foreach (array(2 => 'بیشتر وقت‌ها', 1 => 'گاهی', 0 => 'به‌ندرت') as $v => $l) : ?>
							<label><input type="radio" name="h<?php echo (int) $i; ?>" value="<?php echo (int) $v; ?>" required> <?php echo esc_html($l); ?></label>
						<?php endforeach; ?>
					</div>
				</li>
			<?php endforeach; ?>
		</ol>
		<button type="submit" class="btn btn-primary">دیدن نتیجه</button>
		<p class="muted habit-err" role="alert" hidden>لطفاً به همه جمله‌ها جواب بدهید.</p>
	</form>
	<div class="card habit-result" id="mzt-habit-result" style="padding:20px;margin-top:16px" hidden aria-live="polite">
		<h3 class="habit-title"></h3>
		<p class="muted habit-text"></p>
		<?php
		if (function_exists('mzcrm_form_html')) {
			echo mzcrm_form_html(array('form' => 'باشگاه والدین: خودارزیابی', 'fields' => 'name,grade,calltime', 'button' => 'رزرو جلسه مشاوره والدین', 'audience' => 'PARENT')); // phpcs:ignore
		}
		?>
	</div>
</div></section>

<?php if ($webinars) : ?>
<section class="section"><div class="wrap">
	<?php mzt_head('وبینار والدین', 'وبینارهای پیش رو', '', get_post_type_archive_link('mz_webinar')); ?>
	<div class="grid grid-3">
		<?php foreach ($webinars as $w) : $ts = strtotime(mzcrm_meta($w->ID, 'date')); ?>
			<a class="card media-card reveal" href="<?php echo esc_url(get_permalink($w)); ?>">
				<div class="thumb poster"><?php echo get_the_post_thumbnail($w, 'mz-webinar', array('loading' => 'lazy', 'alt' => '')); // phpcs:ignore ?><span class="tag badge brand"><?php echo esc_html(wp_date('j F — H:i', $ts)); ?></span></div>
				<div class="media-body"><h3><?php echo esc_html(get_the_title($w)); ?></h3></div>
			</a>
		<?php endforeach; ?>
	</div>
</div></section>
<?php endif; ?>

<section class="section"><div class="wrap">
	<?php mzt_head('پنل والدین در اپ', 'پیشرفت فرزندتان را هر روز ببینید'); ?>
	<div class="grid grid-3">
		<?php
		foreach (array(
			array('route', 'گزارش مطالعه و تست', 'ساعت مطالعه، تست‌ها و پیشرفت هفتگی فرزندتان در یک صفحه.'),
			array('chat', 'ارتباط با مشاور', 'پیام به مشاور فرزند و دیدن خلاصه جلسه‌ها.'),
			array('check', 'برنامه هفتگی', 'برنامه‌ای که مشاور چیده و میزان انجامش.'),
		) as $f) :
			?>
			<div class="card reveal" style="padding:20px"><span class="ico"><?php echo mzt_icon($f[0]); // phpcs:ignore ?></span><h3 style="margin:10px 0 6px"><?php echo esc_html($f[1]); ?></h3><p class="muted" style="margin:0"><?php echo esc_html($f[2]); ?></p></div>
		<?php endforeach; ?>
	</div>
	<p style="margin-top:18px"><a class="btn btn-primary" href="<?php echo esc_url(mzt_app('login?role=parent')); ?>">ورود والدین به اپ</a></p>
</div></section>

<?php if ($articles) : ?>
<section class="section"><div class="wrap">
	<?php mzt_head('مجله والدین', 'برای پدر و مادرها'); ?>
	<div class="grid grid-3">
		<?php foreach ($articles as $p) : ?>
			<a class="card media-card reveal" href="<?php echo esc_url(get_permalink($p)); ?>"><div class="thumb"><?php echo get_the_post_thumbnail($p, 'mz-article', array('loading' => 'lazy', 'alt' => '')); // phpcs:ignore ?></div><div class="media-body"><h3><?php echo esc_html(get_the_title($p)); ?></h3></div></a>
		<?php endforeach; ?>
	</div>
</div></section>
<?php endif; ?>

<script>
(function () {
  var f = document.getElementById('mzt-habits'), box = document.getElementById('mzt-habit-result');
  if (!f || !box) return;
  var items = <?php echo wp_json_encode($habits); ?>;
  f.addEventListener('submit', function (e) {
    e.preventDefault();
    var score = 0, weak = [], missing = false;
    items.forEach(function (t, i) {
      var c = f.querySelector('input[name="h' + i + '"]:checked');
      if (!c) { missing = true; return; }
      var v = +c.value; score += v;
      if (v === 0) weak.push(t);
    });
    f.querySelector('.habit-err').hidden = !missing;
    if (missing) return;
    var fa = function (n) { return String(n).replace(/\d/g, function (d) { return '۰۱۲۳۴۵۶۷۸۹'[d]; }); };
    var title, text;
    if (score >= 12) { title = 'عادت‌های خوبی دارد'; text = 'پایه درست است؛ یک برنامه دقیق و پیگیری هفتگی می‌تواند جهش بعدی را بسازد.'; }
    else if (score >= 7) { title = 'پایه خوب، چند عادت کلیدی نیاز به کار دارد'; text = 'معمولاً با درست کردن خواب، گوشی و مرور آزمون‌ها نتیجه‌ها زود بهتر می‌شود.'; }
    else { title = 'الان بهترین زمان برای کمک است'; text = 'نگران نباشید؛ این عادت‌ها با یک برنامه واقع‌بینانه و همراهی درست قابل ساختن‌اند.'; }
    box.querySelector('.habit-title').textContent = title + ' (امتیاز ' + fa(score) + ' از ' + fa(items.length * 2) + ')';
    box.querySelector('.habit-text').textContent = text + ' شماره‌تان را بگذارید تا مشاور ممتازی‌شو برای یک جلسه والدین با شما هماهنگ کند.';
    var form = box.querySelector('form');
    if (form) {
      var m = form.querySelector('input[name="message"]');
      if (!m) { m = document.createElement('input'); m.type = 'hidden'; m.name = 'message'; form.appendChild(m); }
      m.value = 'خودارزیابی والدین: ' + score + ' از ' + (items.length * 2) + (weak.length ? '\nنیاز به کار: ' + weak.join(' / ') : '');
    }
    box.hidden = false;
    box.scrollIntoView({ behavior: 'smooth', block: 'center' });
  });
})();
</script>
<?php
get_footer();
