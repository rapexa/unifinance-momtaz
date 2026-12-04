<?php
/**
 * Home page, in the order Momtaz set: consultation first, then plans, events, free tests and tools,
 * students' voices and top ranks, articles, and the Momtazisho family. Plans, specialists and videos
 * come live from the app; ranks, voices and webinars are edited in wp-admin.
 */
if (!defined('ABSPATH')) {
	exit;
}
get_header();
$plugin = mzt_has_plugin();
?>

<?php
$specs_all = $plugin ? mzcrm_app_specialists() : array();
$online = count(array_filter($specs_all, function ($x) { return !empty($x['online']); }));
$faces = array_slice(array_values(array_filter($specs_all, function ($x) { return !empty($x['photo']); })), 0, 5);
?>
<section class="hero" id="consult" data-parallax>
	<canvas class="aurora" aria-hidden="true"></canvas>
	<div class="hero-bg" aria-hidden="true"><i></i><i></i><i></i></div>
	<div class="wrap">
		<div class="hero-copy">
			<span class="pill"><span class="live" aria-hidden="true"></span><?php echo $online ? esc_html(mzt_fa($online) . ' متخصص همین الان آنلاین هستن') : esc_html(mzt_mod('hero_kicker')); ?></span>
			<h1 class="split"><?php echo wp_kses(mzt_mod('hero_title'), array('mark' => array(), 'br' => array())); ?></h1>
			<p class="hero-lead"><?php echo esc_html(mzt_mod('hero_text')); ?></p>
			<?php
			if ($plugin) {
				echo mzcrm_form_html(array('form' => 'صفحه اصلی سایت', 'fields' => '', 'compact' => true, 'button' => 'مشاوره رایگان می‌خوام')); // phpcs:ignore
				echo '<p class="hero-note">شماره‌ات رو بذار؛ مشاور ممتازی‌شو امروز باهات تماس می‌گیره.</p>';
			}
			?>
			<div class="hero-links">
				<a href="#plans"><?php echo mzt_icon('grid'); // phpcs:ignore ?>طرح‌های مشاوره</a>
				<a href="<?php echo esc_url(mzt_app('specialists?call=1')); ?>"><?php echo mzt_icon('phone'); // phpcs:ignore ?>تماس فوری با متخصص</a>
				<a href="#tools"><?php echo mzt_icon('tools'); // phpcs:ignore ?>ابزارهای رایگان</a>
			</div>
			<?php if ($faces) : ?>
				<div class="team-row">
					<div class="faces"><?php foreach ($faces as $f) : ?><img src="<?php echo esc_url(mzcrm_app_media($f['photo'])); ?>" alt="" width="38" height="38" loading="lazy"><?php endforeach; ?></div>
					<small><b><?php echo esc_html(mzt_fa(count($specs_all))); ?> مشاور و روانشناس</b><br>کنار تو و خانواده‌ات</small>
				</div>
			<?php endif; ?>
		</div>
		<div class="founder">
			<div class="stage3d" data-tilt3d>
			<div class="ring" aria-hidden="true"></div>
			<div class="gyro" aria-hidden="true"><i></i><i></i><i></i></div>
			<span class="orb o1" data-depth="1.4" aria-hidden="true"></span><span class="orb o2" data-depth="-1.1" aria-hidden="true"></span><span class="orb o3" data-depth="1.8" aria-hidden="true"></span><span class="orb o4" data-depth="-0.6" aria-hidden="true"></span>
			<img src="<?php echo esc_url(get_template_directory_uri() . '/assets/img/momtaz.webp'); ?>" alt="<?php echo esc_attr(mzt_mod('founder_name') . ' — ' . mzt_mod('founder_title')); ?>" width="811" height="555" fetchpriority="high">
			<div class="glass g1" data-depth="0.8"><span class="ico"><?php echo mzt_icon('chat'); // phpcs:ignore ?></span><span><b>مشاور تحصیلی + روانشناس</b><small>همراهی تا روز کنکور</small></span></div>
			<div class="glass g2" data-depth="-0.9"><span class="ico"><?php echo mzt_icon('route'); // phpcs:ignore ?></span><span><b>برنامه شخصی هر هفته</b><small>داخل اپ ممتازی‌شو</small></span></div>
			<div class="glass g3" data-depth="0.6"><span class="ico"><?php echo mzt_icon('parent'); // phpcs:ignore ?></span><span><b>جلسه ویژه خانواده</b><small>بدون فشار و تنش</small></span></div>
			</div>
			<div class="founder-name"><b><?php echo esc_html(mzt_mod('founder_name')); ?></b> · <?php echo esc_html(mzt_mod('founder_title')); ?></div>
		</div>
	</div>
	<div class="marquee" aria-hidden="true"><div class="marquee-track">
		<?php $topics = array('روش مطالعه', 'برنامه‌ریزی شخصی', 'تمرکز و حواس‌پرتی', 'مدیریت اضطراب آزمون', 'کنترل گوشی', 'تحلیل کارنامه', 'انتخاب رشته', 'مشاوره خانواده', 'جبران عقب‌ماندگی', 'تکنیک‌های تست‌زنی');
		foreach (array_merge($topics, $topics) as $t) { echo '<span>' . esc_html($t) . '</span>'; } ?>
	</div></div>
</section>

<?php $pk0 = $plugin ? mzcrm_app_packages() : array(); ?>
<section class="stats">
	<div class="wrap">
		<div class="stats-grid stagger">
			<div><b class="text-grad" data-count="<?php echo (int) count($specs_all); ?>">۰</b><span>مشاور و روانشناس</span></div>
			<?php if ($online > 0) : ?><div><b class="text-grad" data-count="<?php echo (int) $online; ?>">۰</b><span>متخصص آنلاین همین الان</span></div><?php endif; ?>
			<div><b class="text-grad" data-count="<?php echo (int) ($pk0 ? $pk0[0]['durationMonths'] : 3); ?>">۰</b><span>ماه همراهی مستمر</span></div>
			<div><b class="text-grad" data-count="<?php echo (int) count($plugin ? mzcrm_tools() : array()); ?>">۰</b><span>ابزار رایگان درسی</span></div>
		</div>
	</div>
</section>

<section class="section m-hide" style="padding-bottom:0">
	<div class="wrap">
		<div class="bento stagger">
			<a class="b-main tilt" href="#plans">
				<span class="ico"><?php echo mzt_icon('chat'); // phpcs:ignore ?></span>
				<div><h3>مشاوره تحصیلی و روانشناسی</h3><p>یک مشاور و یک روانشناس اختصاصی، برنامه هفتگی و پیگیری تا نتیجه.</p></div>
				<span class="go">دیدن طرح‌ها <?php echo mzt_icon('arrow'); // phpcs:ignore ?></span>
			</a>
			<a class="tilt" href="<?php echo esc_url(home_url('/courses/')); ?>"><span class="ico navy"><?php echo mzt_icon('video'); // phpcs:ignore ?></span><div><h3>دوره‌ها</h3><p>ویدئویی و قدم‌به‌قدم</p></div></a>
			<a class="tilt" href="#tests"><span class="ico amber"><?php echo mzt_icon('test'); // phpcs:ignore ?></span><div><h3>آزمون‌ها</h3><p>خودشناسی رایگان + کارنامه</p></div></a>
			<a class="tilt" href="#tools"><span class="ico rose"><?php echo mzt_icon('tools'); // phpcs:ignore ?></span><div><h3>ابزارها</h3><p>درصد، معدل، لایتنر، تایمر</p></div></a>
			<a class="tilt" href="<?php echo esc_url(get_post_type_archive_link('mz_rank') ?: mzt_app('videos')); ?>"><span class="ico"><?php echo mzt_icon('star'); // phpcs:ignore ?></span><div><h3>رتبه‌های برتر</h3><p>تجربه و روش مطالعه</p></div></a>
		</div>
	</div>
</section>

<?php $packages = $plugin ? mzcrm_app_packages() : array(); ?>
<section class="section" id="plans">
	<div class="wrap">
		<?php mzt_head('طرح‌های مشاوره', 'همراهی که نتیجه می‌ده', 'یک مشاور تحصیلی و یک روانشناس، کنار تو و خانواده‌ات.', mzt_app('package'), 'همه طرح‌ها'); ?>
		<div class="grid grid-3 stagger">
			<?php foreach (array_slice($packages, 0, 2) as $i => $p) : ?>
				<article class="card plan tilt <?php echo $i === 0 ? 'is-featured' : ''; ?>">
					<?php if (!empty($p['oldPrice']) && $p['oldPrice'] > $p['price']) : ?><span class="badge">تخفیف ویژه</span><?php elseif ($i === 0) : ?><span class="badge brand">پیشنهادی</span><?php endif; ?>
					<h3><?php echo esc_html($p['title']); ?></h3>
					<p class="muted" style="margin:0"><?php echo esc_html(isset($p['subtitle']) ? $p['subtitle'] : ''); ?></p>
					<div class="price">
						<b><?php echo esc_html(mzt_fa(mzcrm_toman($p['price']))); ?></b>
						<?php if (!empty($p['oldPrice']) && $p['oldPrice'] > $p['price']) : ?><s><?php echo esc_html(mzt_fa(mzcrm_toman($p['oldPrice']))); ?></s><?php endif; ?>
					</div>
					<ul>
						<?php if (!empty($p['durationMonths'])) : ?><li><?php echo esc_html(mzt_fa($p['durationMonths'])); ?> ماه همراهی مستمر</li><?php endif; ?>
						<li>مشاور تحصیلی اختصاصی + روانشناس</li>
						<li>برنامه‌ریزی شخصی و پیگیری عملکرد</li>
						<li>جلسه ماهانه برای خانواده</li>
						<li>دسترسی کامل به ابزارها و دوره‌های اپ</li>
					</ul>
					<div class="actions">
						<a class="btn btn-primary magnetic" href="<?php echo esc_url(mzt_app('package?id=' . (int) $p['id'])); ?>">خرید و انتخاب مشاور</a>
						<a class="btn btn-light" href="<?php echo esc_url(mzt_consult_url()); ?>">قبل از خرید سؤال دارم</a>
					</div>
				</article>
			<?php endforeach; ?>
			<article class="card plan tilt">
				<span class="badge navy">بدون خرید پکیج</span>
				<h3>مشاوره تلفنی</h3>
				<p class="muted" style="margin:0">با متخصص دلخواهت ۱۰، ۲۰ یا ۳۰ دقیقه صحبت کن.</p>
				<ul style="margin-top:14px">
					<li>انتخاب متخصص از روی پروفایل و نظرات</li>
					<li>پرداخت به اندازه زمان مکالمه</li>
					<li>مناسب برای قبل از تصمیم به خرید</li>
				</ul>
				<div class="actions">
					<a class="btn btn-primary" href="<?php echo esc_url(mzt_app('specialists?call=1')); ?>">انتخاب متخصص</a>
				</div>
			</article>
		</div>
	</div>
</section>

<?php $specs = array_slice($specs_all, 0, 12); if ($specs) : ?>
<section class="section" style="padding-top:0">
	<div class="wrap">
		<?php mzt_head('تیم ممتازی‌شو', 'مشاورها و روانشناس‌هایی که کنارت هستن', '', mzt_app('specialists'), 'همه متخصص‌ها'); ?>
		<div class="rail">
			<?php foreach ($specs as $s) : $photo = isset($s['avatar']) ? mzcrm_app_media($s['avatar']) : (isset($s['photo']) ? mzcrm_app_media($s['photo']) : ''); ?>
				<a class="card person tilt" href="<?php echo esc_url(mzt_app('specialists/' . (int) $s['id'])); ?>" style="color:inherit">
					<div class="person-top">
						<?php if ($photo) : ?><img class="avatar" src="<?php echo esc_url($photo); ?>" alt="" loading="lazy" width="60" height="60"><?php else : ?><span class="avatar"><?php echo esc_html(mb_substr($s['name'], 0, 1)); ?></span><?php endif; ?>
						<div><h3><?php echo esc_html($s['name']); ?></h3><span class="badge <?php echo $s['kind'] === 'psychologist' ? 'navy' : 'brand'; ?>"><?php echo $s['kind'] === 'psychologist' ? 'روانشناس' : 'مشاور تحصیلی'; ?></span></div>
					</div>
					<p><?php echo esc_html(wp_trim_words(isset($s['title']) && $s['title'] ? $s['title'] . ' — ' . (isset($s['bio']) ? $s['bio'] : '') : (isset($s['bio']) ? $s['bio'] : ''), 22)); ?></p>
				</a>
			<?php endforeach; ?>
		</div>
	</div>
</section>
<?php endif; ?>

<?php $webinars = $plugin ? mzcrm_upcoming_webinars(3) : array(); if ($webinars) : ?>
<section class="section" style="padding-top:0">
	<div class="wrap">
		<?php mzt_head('رویدادهای ممتازی‌شو', 'وبینارهای پیش رو', 'ویژه دانش‌آموزان و والدین — ثبت‌نام با شماره موبایل', get_post_type_archive_link('mz_webinar')); ?>
		<div class="grid grid-3">
			<?php foreach ($webinars as $w) : $ts = mzcrm_webinar_ts($w->ID); ?>
				<a class="card webinar reveal" href="<?php echo esc_url(get_permalink($w)); ?>" style="color:inherit">
					<div class="date-box"><b><?php echo esc_html($ts ? wp_date('j', $ts) : '—'); ?></b><span><?php echo esc_html($ts ? wp_date('F', $ts) : ''); ?></span></div>
					<div><h3 style="font-size:1rem;margin:0 0 4px"><?php echo esc_html(get_the_title($w)); ?></h3>
						<div class="meta"><?php if ($ts) : ?><span><?php echo esc_html(wp_date('l H:i', $ts)); ?></span><?php endif; ?><span><?php echo (int) mzcrm_meta($w->ID, 'price') > 0 ? esc_html(mzt_fa(mzcrm_toman(mzcrm_meta($w->ID, 'price')))) : 'رایگان'; ?></span></div>
						<span class="more" style="min-height:auto;margin-top:6px">ثبت‌نام رایگان <?php echo mzt_icon('arrow'); // phpcs:ignore ?></span>
					</div>
				</a>
			<?php endforeach; ?>
		</div>
	</div>
</section>
<?php endif; ?>

<section class="section" id="tests" style="padding-top:0">
	<div class="wrap">
		<div class="band reveal">
			<div class="band-grid">
				<div>
					<span class="kicker" style="background:rgba(255,255,255,.14);color:#fff">رایگان</span>
					<h2>برای بهتر درس خوندن، اول خودت رو بهتر بشناس</h2>
					<p>با «نقشه پیشرفت من» و آزمون‌های خودشناسی ممتازی‌شو، موانع مطالعه‌ات رو پیدا کن و کارنامه اختصاصی بگیر.</p>
				</div>
				<div class="grid">
					<a class="btn btn-primary" style="background:#fff;color:var(--brand-ink)" href="<?php echo esc_url(mzt_app('path')); ?>"><?php echo mzt_icon('route'); // phpcs:ignore ?>شروع نقشه پیشرفت من</a>
					<a class="btn btn-ghost" href="<?php echo esc_url(mzt_app('tools')); ?>"><?php echo mzt_icon('test'); // phpcs:ignore ?>همه آزمون‌ها و ابزارها</a>
				</div>
			</div>
		</div>
	</div>
</section>

<section class="section" id="tools" style="padding-top:0">
	<div class="wrap">
		<?php mzt_head('جعبه ابزار رایگان', 'ابزارهایی که هر روز لازمت می‌شه', 'بدون ثبت‌نام استفاده کن؛ برای ذخیره نتیجه، عضو شو.', mzt_app('tools'), 'همه ابزارها'); ?>
		<?php $countdown = mzt_countdown(); if ($countdown) : ?><div style="margin-bottom:18px"><?php echo $countdown; // phpcs:ignore ?></div><?php endif; ?>
		<div class="grid grid-4 stagger m-4">
			<a class="card tile tilt" href="<?php echo esc_url(home_url('/self-check/')); ?>">
				<span class="ico amber"><?php echo mzt_icon('check'); // phpcs:ignore ?></span>
				<span><h3>عارضه‌یابی تحصیلی</h3><p>۲ دقیقه؛ ببین مشکل درس خوندنت کجاست (+ گوشی و تمرکز).</p></span>
			</a>
			<?php foreach (($plugin ? mzcrm_tools() : array()) as $i => $t) : $tone = array('', 'navy', 'amber', 'rose'); ?>
				<a class="card tile tilt" href="<?php echo esc_url(mzt_app($t['path'])); ?>">
					<span class="ico <?php echo esc_attr($tone[$i % 4]); ?>"><?php echo mzt_icon($t['icon']); // phpcs:ignore ?></span>
					<span><h3><?php echo esc_html($t['title']); ?></h3><p><?php echo esc_html($t['text']); ?></p></span>
				</a>
			<?php endforeach; ?>
		</div>
	</div>
</section>

<?php $voices = $plugin ? mzcrm_voices(array('posts_per_page' => 8)) : array(); ?>
<section class="section" id="voices" style="padding-top:0">
	<div class="wrap">
		<?php mzt_head('صدای واقعی دانش‌آموزان', 'از زبان خودشون بشنو', 'تجربه دانش‌آموزهایی که با ممتازی‌شو مسیرشون عوض شد.', get_post_type_archive_link('mz_voice')); ?>
		<?php if ($voices) : ?>
			<div class="rail">
				<?php foreach ($voices as $v) : $probs = wp_get_post_terms($v->ID, 'mz_problem', array('fields' => 'names')); ?>
					<article class="card voice tilt">
						<div class="voice-head">
							<span class="ico"><?php echo mzt_icon('mic'); // phpcs:ignore ?></span>
							<div><h3><?php echo esc_html(get_the_title($v)); ?></h3><div class="meta"><span><?php echo esc_html(mzcrm_meta($v->ID, 'grade')); ?></span><?php if ($probs) : ?><span><?php echo esc_html($probs[0]); ?></span><?php endif; ?></div></div>
						</div>
						<?php if (mzcrm_meta($v->ID, 'before') || mzcrm_meta($v->ID, 'after')) : ?>
							<div class="voice-change"><span><?php echo esc_html(mzcrm_meta($v->ID, 'before')); ?></span><b aria-hidden="true">←</b><span><?php echo esc_html(mzcrm_meta($v->ID, 'after')); ?></span></div>
						<?php endif; ?>
						<?php echo mzt_voice_player(mzcrm_meta($v->ID, 'audio'), get_the_title($v)) . mzt_voice_extras($v); // phpcs:ignore ?>
					</article>
				<?php endforeach; ?>
			</div>
		<?php else : ?>
			<p class="empty">ویس‌های رضایت از «پیشخوان ← صدای دانش‌آموزان» اضافه می‌شوند (با تیک رضایت صاحب ویس).</p>
		<?php endif; ?>
	</div>
</section>

<?php
$ranks = $plugin ? get_posts(array('post_type' => 'mz_rank', 'posts_per_page' => 8, 'meta_key' => '_mz_featured', 'meta_value' => '1')) : array();
if (!$ranks && $plugin) {
	$ranks = get_posts(array('post_type' => 'mz_rank', 'posts_per_page' => 8));
}
$rank_videos = (!$ranks && $plugin) ? array_slice(mzcrm_app_videos('رتبه'), 0, 8) : array();
if ($ranks || $rank_videos) : ?>
<section class="section" style="padding-top:0">
	<div class="wrap">
		<?php mzt_head('باشگاه رتبه‌های برتر', 'از تجربه رتبه‌های برتر یاد بگیر', 'روش مطالعه، مسیر پیشرفت و اشتباه‌هایی که نباید تکرار کنی.', $ranks ? get_post_type_archive_link('mz_rank') : mzt_app('videos')); ?>
		<div class="rail">
			<?php foreach ($ranks as $r) : ?>
				<a class="card media-card rank-card tilt" href="<?php echo esc_url(get_permalink($r)); ?>">
					<div class="thumb"><?php echo get_the_post_thumbnail($r, 'mz-square', array('loading' => 'lazy', 'alt' => '')); // phpcs:ignore ?>
						<?php if (mzcrm_meta($r->ID, 'video')) : ?><span class="play"><?php echo mzt_icon('play'); // phpcs:ignore ?></span><?php endif; ?>
						<div class="rank-badge"><b><?php echo esc_html(get_the_title($r)); ?></b><span>رتبه <?php echo esc_html(mzcrm_meta($r->ID, 'rank')); ?> · <?php echo esc_html(mzcrm_meta($r->ID, 'field')); ?> <?php echo esc_html(mzcrm_meta($r->ID, 'year')); ?></span></div>
					</div>
				</a>
			<?php endforeach; ?>
			<?php foreach ($rank_videos as $v) : ?>
				<a class="card media-card reveal" href="<?php echo esc_url(mzt_app('videos/' . (int) $v['id'])); ?>">
					<div class="thumb"><?php if (!empty($v['cover'])) : ?><img src="<?php echo esc_url(mzcrm_app_media($v['cover'])); ?>" alt="" loading="lazy"><?php endif; ?><span class="play"><?php echo mzt_icon('play'); // phpcs:ignore ?></span></div>
					<div class="media-body"><h3><?php echo esc_html($v['title']); ?></h3><div class="meta"><span><?php echo esc_html(isset($v['teacher']) ? $v['teacher'] : ''); ?></span></div></div>
				</a>
			<?php endforeach; ?>
		</div>
	</div>
</section>
<?php endif; ?>

<?php
$videos = ($plugin && post_type_exists('mz_video')) ? get_posts(array('post_type' => 'mz_video', 'posts_per_page' => 8, 'meta_key' => '_mz_featured', 'meta_value' => '1')) : array();
if (!$videos && $plugin && post_type_exists('mz_video')) {
	$videos = get_posts(array('post_type' => 'mz_video', 'posts_per_page' => 8));
}
if ($videos) : ?>
<section class="section" style="padding-top:0">
	<div class="wrap">
		<?php mzt_head('ویدیوها', 'کوتاه، کاربردی، از زبان ممتاز', 'نکته‌های مطالعه، انگیزه و برنامه‌ریزی.', get_post_type_archive_link('mz_video')); ?>
		<div class="rail">
			<?php foreach ($videos as $v) : ?>
				<a class="card media-card tilt" href="<?php echo esc_url(get_permalink($v)); ?>"><?php echo mzt_video_thumb($v); // phpcs:ignore ?><div class="media-body"><h3><?php echo esc_html(get_the_title($v)); ?></h3></div></a>
			<?php endforeach; ?>
		</div>
	</div>
</section>
<?php endif; ?>

<section class="section" style="padding-top:0">
	<div class="wrap">
		<div class="card reveal" style="padding:24px;display:grid;gap:18px">
			<div class="band-grid" style="display:grid;gap:18px">
				<div>
					<span class="kicker"><?php echo mzt_icon('parent'); // phpcs:ignore ?> باشگاه والدین</span>
					<h2 style="font-size:clamp(1.3rem,1.1rem + 1vw,1.8rem)">به فرزندتون کمک کنید، بدون فشار و تنش</h2>
					<p class="muted">وبینارهای رایگان والدین، راهنمای ارتباط با نوجوان، ارزیابی عادت‌های تحصیلی فرزند و جلسه مشاوره ویژه خانواده.</p>
				</div>
				<div class="grid grid-2">
					<a class="btn btn-primary" href="<?php echo esc_url(get_term_link('والدین', 'mz_audience') && !is_wp_error(get_term_link('والدین', 'mz_audience')) ? get_term_link('والدین', 'mz_audience') : mzt_consult_url()); ?>">مطالب و وبینارهای والدین</a>
					<a class="btn btn-light" href="<?php echo esc_url(add_query_arg('who', 'parent', mzt_consult_url())); ?>">درخواست جلسه مشاوره والدین</a>
				</div>
			</div>
		</div>
	</div>
</section>

<?php $posts = get_posts(array('posts_per_page' => 4)); if ($posts) : ?>
<section class="section" style="padding-top:0">
	<div class="wrap">
		<?php mzt_head('مجله آموزشی', 'جدیدترین مطالب', 'روش مطالعه · برنامه‌ریزی · تمرکز · کنکور', get_permalink(get_option('page_for_posts')) ?: home_url('/?post_type=post')); ?>
		<div class="grid grid-4 m-3">
			<?php foreach ($posts as $p) : ?>
				<a class="card media-card tilt" href="<?php echo esc_url(get_permalink($p)); ?>">
					<div class="thumb"><?php echo get_the_post_thumbnail($p, 'mz-article', array('loading' => 'lazy', 'alt' => '')); // phpcs:ignore ?></div>
					<div class="media-body"><h3><?php echo esc_html(get_the_title($p)); ?></h3><div class="meta"><span><?php echo esc_html(mzt_fa(mzt_reading_time($p))); ?> دقیقه مطالعه</span></div></div>
				</a>
			<?php endforeach; ?>
		</div>
	</div>
</section>
<?php endif; ?>

<section class="section faq" style="padding-top:0">
	<div class="wrap" style="max-width:860px">
		<?php mzt_head('سؤال‌های پرتکرار', 'قبل از شروع بدون'); ?>
		<details><summary>مشاوره ممتازی‌شو چطور انجام می‌شه؟</summary><p>بعد از انتخاب طرح، یک مشاور تحصیلی و یک روانشناس به تو اختصاص داده می‌شن. برنامه، پیگیری و جلسه‌ها داخل اپ ممتازی‌شو انجام می‌شه و جلسه ماهانه هم برای خانواده داریم.</p></details>
		<details><summary>قبل از خرید می‌تونم با یک مشاور صحبت کنم؟</summary><p>بله. شماره‌ات رو بذار تا کارشناس ما تماس بگیره، یا از بخش «مشاوره تلفنی» با متخصص دلخواهت چند دقیقه صحبت کن.</p></details>
		<details><summary>ابزارها و آزمون‌ها واقعاً رایگانن؟</summary><p>بله. بیشتر ابزارها بدون ثبت‌نام کار می‌کنن؛ برای ذخیره نتیجه و گرفتن کارنامه کامل، با شماره موبایل عضو می‌شی.</p></details>
		<details><summary>اطلاعات و شماره من کجا استفاده می‌شه؟</summary><p>فقط برای تماس تیم مشاوره ممتازی‌شو. نتیجه آزمون‌های روانشناسی محرمانه است و در اختیار تیم فروش قرار نمی‌گیره.</p></details>
	</div>
</section>

<section class="section" style="padding-top:0">
	<div class="wrap">
		<div class="band reveal" data-parallax>
			<canvas class="aurora" aria-hidden="true"></canvas>
			<div class="band-grid">
				<div>
					<h2 class="split">خانواده ممتازی‌شو</h2>
					<p>اپ ممتازی‌شو رو نصب کن: برنامه روزانه، لایتنر، تایمر مطالعه، چت با مشاور و دوره‌ها همه‌جا همراهته.</p>
					<a class="btn btn-light magnetic" href="<?php echo esc_url(mzt_app('app')); ?>"><?php echo mzt_icon('download'); // phpcs:ignore ?>دانلود اپ ممتازی‌شو</a>
					<div class="socials" style="margin-top:16px">
					<?php foreach (array('instagram' => 'اینستاگرام', 'telegram' => 'تلگرام', 'rismaan' => 'ریسمان') as $k => $label) : if (mzt_link($k)) : ?>
						<a href="<?php echo esc_url(mzt_link($k)); ?>" target="_blank" rel="noopener"><?php echo mzt_icon($k === 'rismaan' ? 'heart' : $k); // phpcs:ignore ?><?php echo esc_html($label); ?></a>
					<?php endif; endforeach; ?>
					<a href="<?php echo esc_url(mzt_app('')); ?>"><?php echo mzt_icon('app'); // phpcs:ignore ?>نسخه وب اپ</a>
					</div>
				</div>
				<div class="phone3d" aria-hidden="true">
					<span class="phone-glow"></span>
					<div class="phone"><div class="screen">
						<div class="sb"><small>برنامه امروز</small><b>۶ ساعت مطالعه · ۳ درس</b></div>
						<div class="row"><div class="tile2"><i></i>لایتنر<br><small>۲۴ کارت مرور</small></div><div class="tile2"><i></i>پومودورو<br><small>۴ جلسه</small></div></div>
						<div><small>پیشرفت هفته</small><div class="bar2"><span></span></div></div>
						<div class="chatb">سلام! برنامه این هفته رو برات چیدم 🌱</div>
						<div class="chatb me">ممنون، شروع کردم</div>
						<div class="chatb">عالیه؛ شب گزارش بده</div>
					</div></div>
				</div>
			</div>
		</div>
	</div>
</section>

<?php get_footer(); ?>
