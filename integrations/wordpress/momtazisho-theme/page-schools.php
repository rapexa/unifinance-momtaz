<?php
/**
 * /schools/: cooperation with schools. What the institute offers a school, how it starts, and a request
 * form that reaches the sales CRM as «ثبت‌نام مدرسه» (the same form the school smart links use), so each
 * school's requests and sign-ups can be counted through its own /go/ link.
 */
if (!defined('ABSPATH')) {
	exit;
}
get_header();
$offers = array(
	array('video', 'کارگاه و وبینار برای دانش‌آموزان', 'روش مطالعه، برنامه‌ریزی، تمرکز، مدیریت اضطراب آزمون و انتخاب رشته؛ متناسب با پایه دانش‌آموزان مدرسه.'),
	array('parent', 'جلسه ویژه والدین', 'همراهی درست با نوجوان در سال تحصیلی و کنکور، بدون فشار و تنش؛ با حضور مشاور و روانشناس.'),
	array('chat', 'مشاور و روانشناس اختصاصی', 'هر دانش‌آموزی که بخواهد، یک مشاور تحصیلی و یک روانشناس با برنامه هفتگی و پیگیری دارد.'),
	array('tools', 'اپ ممتازی‌شو برای همه دانش‌آموزان', 'پانسیون مطالعه آنلاین، نمونه سوالات امتحان نهایی، لایتنر، ترکر تست و ابزارهای درسی رایگان.'),
	array('test', 'خودسنجی و عارضه‌یابی', 'خودسنجی‌های رایگان مطالعه، تمرکز و استفاده از گوشی؛ تا نیاز هر کلاس روشن شود.'),
	array('route', 'لینک ثبت‌نام اختصاصی مدرسه', 'هر مدرسه لینک خودش را دارد؛ درخواست‌ها و ثبت‌نام‌های دانش‌آموزان آن مدرسه جدا دیده می‌شود.'),
);
$steps = array(
	array('ثبت درخواست', 'نام مدرسه، شهر و شماره تماس را در فرم پایین بنویسید.'),
	array('جلسه هماهنگی', 'کارشناس ممتازی‌شو تماس می‌گیرد و بر اساس پایه‌ها و نیاز مدرسه، برنامه پیشنهادی را می‌چیند.'),
	array('شروع همکاری', 'لینک اختصاصی مدرسه ساخته می‌شود و کارگاه‌ها و همراهی دانش‌آموزان شروع می‌شود.'),
);
$faq = array(
	array('هزینه همکاری چقدر است؟', 'بستگی به تعداد دانش‌آموزان و خدماتی دارد که مدرسه انتخاب می‌کند؛ در جلسه هماهنگی دقیق اعلام می‌شود. ابزارها و خودسنجی‌های اپ برای همه دانش‌آموزان رایگان است.'),
	array('برنامه‌ها حضوری است یا آنلاین؟', 'وبینارها، مشاوره و ابزارها آنلاین و داخل اپ ممتازی‌شو انجام می‌شود. اگر مدرسه برنامه حضوری بخواهد، در جلسه هماهنگی درباره‌اش صحبت می‌کنیم.'),
	array('اطلاعات دانش‌آموزان محرمانه می‌ماند؟', 'بله. گفتگوهای مشاوره و روانشناسی خصوصی است و فقط بین دانش‌آموز و متخصص او می‌ماند.'),
	array('برای کدام پایه‌ها مناسب است؟', 'از متوسطه اول تا دوازدهم و داوطلبان کنکور؛ برنامه هر پایه جدا چیده می‌شود.'),
);
?>
<section class="page-hero"><div class="wrap"><?php mzt_breadcrumb(); ?>
	<span class="kicker">همکاری با مدارس</span>
	<h1>مشاوره و روانشناسی، کنار همه دانش‌آموزان مدرسه شما</h1>
	<p class="muted" style="max-width:640px">ممتازی‌شو در کنار مدیر و مشاور مدرسه، با کارگاه، جلسه والدین، مشاور و روانشناس اختصاصی و اپ مطالعه، به دانش‌آموزان کمک می‌کند با برنامه درست و بدون فشار پیش بروند.</p>
	<p style="display:flex;gap:10px;flex-wrap:wrap;margin-top:18px">
		<a class="btn btn-primary" href="#school-form">درخواست همکاری</a>
		<a class="btn btn-light" href="<?php echo esc_url(home_url('/self-check/')); ?>">خودسنجی رایگان دانش‌آموزان</a>
	</p>
</div></section>

<section class="section" style="padding-top:20px"><div class="wrap">
	<?php mzt_head('برای مدرسه شما', 'چه کارهایی با هم می‌کنیم'); ?>
	<div class="grid grid-3 stagger">
		<?php foreach ($offers as $o) : ?>
			<div class="card reveal" style="padding:20px"><span class="ico"><?php echo mzt_icon($o[0]); // phpcs:ignore ?></span><h3 style="margin:10px 0 6px"><?php echo esc_html($o[1]); ?></h3><p class="muted" style="margin:0"><?php echo esc_html($o[2]); ?></p></div>
		<?php endforeach; ?>
	</div>
</div></section>

<section class="section" style="padding-top:0"><div class="wrap">
	<?php mzt_head('شروع همکاری', 'در سه قدم'); ?>
	<ol class="grid grid-3" style="list-style:none;padding:0;margin:0">
		<?php foreach ($steps as $i => $s) : ?>
			<li class="card reveal" style="padding:20px"><b class="text-grad" style="font-size:1.8rem"><?php echo esc_html(mzt_fa($i + 1)); ?></b><h3 style="margin:6px 0"><?php echo esc_html($s[0]); ?></h3><p class="muted" style="margin:0"><?php echo esc_html($s[1]); ?></p></li>
		<?php endforeach; ?>
	</ol>
</div></section>

<section class="section" id="school-form" style="padding-top:0"><div class="wrap">
	<div class="card" style="padding:22px;max-width:640px;margin:0 auto">
		<h2 style="margin:0 0 6px">درخواست همکاری مدرسه</h2>
		<p class="muted" style="margin:0 0 14px">مدیر، معاون یا مشاور مدرسه هستید؟ فرم را پر کنید؛ کارشناس ممتازی‌شو برای جلسه هماهنگی تماس می‌گیرد.</p>
		<?php
		if (function_exists('mzcrm_form_html')) {
			echo mzcrm_form_html(array('form' => 'ثبت‌نام مدرسه', 'fields' => 'name,school,province,city,calltime,message', 'button' => 'ثبت درخواست همکاری')); // phpcs:ignore
		}
		?>
	</div>
</div></section>

<section class="section faq" style="padding-top:0"><div class="wrap">
	<?php mzt_head('سؤال‌های رایج', 'قبل از شروع'); ?>
	<div style="max-width:760px">
		<?php foreach ($faq as $f) : ?>
			<details class="card" style="padding:16px 18px;margin-bottom:10px"><summary style="font-weight:700;cursor:pointer"><?php echo esc_html($f[0]); ?></summary><p class="muted" style="margin:10px 0 0"><?php echo esc_html($f[1]); ?></p></details>
		<?php endforeach; ?>
	</div>
</div></section>
<?php
get_footer();
