<?php
/**
 * ممتازی‌شو theme. Content types, forms, CRM and app data come from the «ممتازی‌شو CRM» plugin;
 * every helper here degrades gracefully when the plugin is off.
 */

if (!defined('ABSPATH')) {
	exit;
}

define('MZT_VER', '2.0.1');

add_action('after_setup_theme', function () {
	add_theme_support('title-tag');
	add_theme_support('post-thumbnails');
	add_theme_support('custom-logo', array('height' => 84, 'width' => 260, 'flex-width' => true, 'flex-height' => true));
	add_theme_support('html5', array('search-form', 'gallery', 'caption', 'style', 'script', 'navigation-widgets'));
	add_theme_support('responsive-embeds');
	add_theme_support('align-wide');
	add_theme_support('woocommerce');
	add_theme_support('editor-styles');
	register_nav_menus(array(
		'primary' => 'منوی اصلی',
		'footer'  => 'منوی پایین سایت',
	));
});

add_action('wp_enqueue_scripts', function () {
	wp_enqueue_style('mzt', get_stylesheet_uri(), array(), MZT_VER);
	wp_enqueue_script('mzt', get_template_directory_uri() . '/assets/theme.js', array(), MZT_VER, true);
	wp_enqueue_script('mzt-fx', get_template_directory_uri() . '/assets/fx.js', array(), MZT_VER, true);
});

add_action('wp_head', function () {
	echo '<link rel="preload" href="' . esc_url(get_template_directory_uri() . '/assets/fonts/vazirmatn-arabic.woff2') . '" as="font" type="font/woff2" crossorigin>' . "\n";
	echo '<meta name="theme-color" content="#0b1f4d">' . "\n";
	echo "<script>document.documentElement.classList.remove('no-js')</script>\n";
}, 1);

add_filter('language_attributes', function ($out) {
	return $out . ' class="no-js"';
});

add_filter('excerpt_length', function () {
	return 22;
});
add_filter('excerpt_more', function () {
	return '…';
});

// ---------------------------------------------------------------- customizer: home page texts

add_action('customize_register', function ($c) {
	$c->add_section('mzt_home', array('title' => 'صفحه اصلی ممتازی‌شو', 'priority' => 30));
	$fields = array(
		'hero_kicker' => array('برچسب بالای عنوان', 'مشاوره تحصیلی و روانشناسی'),
		'founder_name'  => array('نام بنیان‌گذار (زیر عکس)', 'ممتاز'),
		'founder_title' => array('عنوان بنیان‌گذار', 'بنیان‌گذار ممتازی‌شو'),
		'hero_title'  => array('عنوان اصلی', 'برای کنکور تنها نیستی؛ <mark>مسیرت رو با هم می‌سازیم</mark>'),
		'hero_text'   => array('متن زیر عنوان', 'مشاور تحصیلی و روانشناس کنارت هستن تا با برنامه درست، بدون فشار و سردرگمی به هدفت برسی.'),
		'stat1_n'     => array('آمار ۱ — عدد', ''),
		'stat1_t'     => array('آمار ۱ — عنوان', 'دانش‌آموز همراه'),
		'stat2_n'     => array('آمار ۲ — عدد', ''),
		'stat2_t'     => array('آمار ۲ — عنوان', 'رتبه زیر ۱۰۰۰'),
		'stat3_n'     => array('آمار ۳ — عدد', ''),
		'stat3_t'     => array('آمار ۳ — عنوان', 'سال تجربه'),
		'phone'       => array('شماره تماس (فوتر)', ''),
		'address'     => array('نشانی (فوتر)', ''),
		'enamad'      => array('کد نماد اعتماد (HTML)', ''),
		'konkur_date' => array('تاریخ کنکور برای شمارش معکوس (شمسی، مثلاً ۱۴۰۶/۰۴/۱۰؛ خالی = نمایش داده نمی‌شود)', ''),
	);
	// The app landing page (/app/) for ads: store addresses and the ad tracking IDs.
	$c->add_section('mzt_applanding', array('title' => 'لندینگ دانلود اپ (/app)', 'priority' => 31));
	foreach (array(
		'app_apk'    => 'آدرس فایل APK (خالی = فایل روی سرور اپ)',
		'app_bazaar' => 'آدرس اپ در کافه‌بازار (خالی = دکمه پنهان)',
		'app_myket'  => 'آدرس اپ در مایکت (خالی = دکمه پنهان)',
		'app_gtm'    => 'شناسه Google Tag Manager (مثل GTM-XXXXXXX، اختیاری)',
		'app_ga4'    => 'شناسه Google Analytics 4 (مثل G-XXXXXXXXXX، اختیاری)',
	) as $k => $label) {
		$c->add_setting('mzt_' . $k, array('default' => '', 'sanitize_callback' => in_array($k, array('app_gtm', 'app_ga4'), true) ? 'sanitize_text_field' : 'esc_url_raw'));
		$c->add_control('mzt_' . $k, array('label' => $label, 'section' => 'mzt_applanding', 'type' => in_array($k, array('app_gtm', 'app_ga4'), true) ? 'text' : 'url'));
	}
	foreach ($fields as $k => $d) {
		$c->add_setting('mzt_' . $k, array('default' => $d[1], 'sanitize_callback' => $k === 'enamad' ? 'mzt_kses_badge' : 'wp_kses_post'));
		$c->add_control('mzt_' . $k, array('label' => $d[0], 'section' => 'mzt_home', 'type' => in_array($k, array('hero_text', 'enamad'), true) ? 'textarea' : 'text'));
	}
});

/** Jalali → Gregorian (the usual jdf arithmetic). */
function mzt_jalali_to_gregorian($jy, $jm, $jd) {
	$jy += 1595;
	$days = -355668 + 365 * $jy + intdiv($jy, 33) * 8 + intdiv(($jy % 33) + 3, 4) + $jd + ($jm < 7 ? ($jm - 1) * 31 : (($jm - 7) * 30) + 186);
	$gy = 400 * intdiv($days, 146097);
	$days %= 146097;
	if ($days > 36524) {
		$gy += 100 * intdiv(--$days, 36524);
		$days %= 36524;
		if ($days >= 365) {
			$days++;
		}
	}
	$gy += 4 * intdiv($days, 1461);
	$days %= 1461;
	if ($days > 365) {
		$gy += intdiv($days - 1, 365);
		$days = ($days - 1) % 365;
	}
	$gd = $days + 1;
	$len = array(0, 31, (($gy % 4 === 0 && $gy % 100 !== 0) || $gy % 400 === 0) ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31);
	for ($gm = 0; $gm < 13 && $gd > $len[$gm]; $gm++) {
		$gd -= $len[$gm];
	}
	return array($gy, $gm, $gd);
}

/** The konkur morning (8:00 Tehran) from the customizer date, Jalali or Gregorian; 0 if unset or past. */
function mzt_konkur_ts() {
	$raw = strtr((string) get_theme_mod('mzt_konkur_date', ''), array('۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9'));
	if (!preg_match('/(\d{4})\D+(\d{1,2})\D+(\d{1,2})/', $raw, $m)) {
		return 0;
	}
	list($y, $mo, $d) = array((int) $m[1], (int) $m[2], (int) $m[3]);
	if ($y < 1700) {
		list($y, $mo, $d) = mzt_jalali_to_gregorian($y, $mo, $d);
	}
	if (!checkdate($mo, $d, $y)) {
		return 0;
	}
	$t = (new DateTimeImmutable('now', new DateTimeZone('Asia/Tehran')))->setDate($y, $mo, $d)->setTime(8, 0)->getTimestamp();
	return $t > time() ? $t : 0;
}

/** «۲۱۴ روز تا کنکور» card; the numbers are recounted in the browser so a cached page stays right. */
function mzt_countdown() {
	$ts = mzt_konkur_ts();
	if (!$ts) {
		return '';
	}
	$days = (int) floor(($ts - time()) / DAY_IN_SECONDS);
	$h = '<div class="card countdown reveal" data-until="' . (int) $ts . '"><span class="kicker">شمارش معکوس کنکور</span><div class="cd-row">';
	foreach (array('d' => array($days, 'روز'), 'h' => array(0, 'ساعت'), 'm' => array(0, 'دقیقه')) as $k => $v) {
		$h .= '<div><b data-cd="' . $k . '">' . esc_html(mzt_fa($v[0])) . '</b><small>' . esc_html($v[1]) . '</small></div>';
	}
	$h .= '</div><p class="muted" style="margin:8px 0 0">هر روز این عدد کم می‌شه؛ برنامه‌ات چقدر جلوئه؟</p></div>';
	$h .= "<script>(function(){var c=document.querySelector('.countdown[data-until]');if(!c)return;var fa=function(n){return String(n).replace(/\\d/g,function(d){return '۰۱۲۳۴۵۶۷۸۹'[d];});};function t(){var s=Math.max(0,c.dataset.until-Date.now()/1000);c.querySelector('[data-cd=d]').textContent=fa(Math.floor(s/86400));c.querySelector('[data-cd=h]').textContent=fa(Math.floor(s%86400/3600));c.querySelector('[data-cd=m]').textContent=fa(Math.floor(s%3600/60));}t();setInterval(t,30000);})();</script>";
	return $h;
}

function mzt_kses_badge($v) {
	return wp_kses($v, array('a' => array('href' => true, 'target' => true, 'referrerpolicy' => true), 'img' => array('src' => true, 'alt' => true, 'style' => true, 'id' => true, 'code' => true, 'referrerpolicy' => true)));
}

function mzt_mod($k) {
	$defaults = array('hero_kicker' => 'مشاوره تحصیلی و روانشناسی', 'founder_name' => 'ممتاز', 'founder_title' => 'بنیان‌گذار ممتازی‌شو', 'hero_title' => 'برای کنکور تنها نیستی؛ <mark>مسیرت رو با هم می‌سازیم</mark>',
		'hero_text' => 'مشاور تحصیلی و روانشناس کنارت هستن تا با برنامه درست، بدون فشار و سردرگمی به هدفت برسی.',
		'stat1_t' => 'دانش‌آموز همراه', 'stat2_t' => 'رتبه زیر ۱۰۰۰', 'stat3_t' => 'سال تجربه');
	return get_theme_mod('mzt_' . $k, isset($defaults[$k]) ? $defaults[$k] : '');
}

// ---------------------------------------------------------------- helpers

function mzt_has_plugin() {
	return function_exists('mzcrm_opt');
}

function mzt_app($path = '') {
	return mzt_has_plugin() ? mzcrm_app_url($path) : 'https://moshavere.momtazisho.ir/' . ltrim($path, '/');
}

function mzt_link($key) {
	if (!mzt_has_plugin()) {
		return '';
	}
	$l = (array) mzcrm_opt('links');
	return isset($l[$key]) ? $l[$key] : '';
}

function mzt_consult_url() {
	$p = get_page_by_path('moshavere');
	return $p && $p->post_status === 'publish' ? get_permalink($p) : home_url('/#consult');
}

function mzt_fa($s) {
	return strtr((string) $s, array('0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹'));
}

function mzt_reading_time($post = null) {
	$words = count(preg_split('/\s+/u', wp_strip_all_tags(get_post_field('post_content', $post)), -1, PREG_SPLIT_NO_EMPTY));
	return max(1, (int) round($words / 200));
}

/** Inline SVG icons (stroke style, 24px grid). */
function mzt_icon($name) {
	$p = array(
		'chat'    => '<path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12Z"/>',
		'play'    => '<path d="M7 5.5v13l11-6.5-11-6.5Z" fill="currentColor"/>',
		'pause'   => '<path d="M8 5h3v14H8zM13 5h3v14h-3z" fill="currentColor" stroke="none"/>',
		'book'    => '<path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v15H6.5A2.5 2.5 0 0 0 4 20.5v-15Z"/><path d="M4 20.5A2.5 2.5 0 0 1 6.5 18H20v3H6.5"/>',
		'test'    => '<path d="M9 3h6M10 3v6l-5 9a2 2 0 0 0 1.7 3h10.6a2 2 0 0 0 1.7-3l-5-9V3"/><path d="M7.5 14h9"/>',
		'tools'   => '<path d="M14.7 6.3a4 4 0 0 0 5 5L21 13l-8 8-3-3 8-8M3 21l6-6"/><circle cx="6" cy="6" r="3"/>',
		'home'    => '<path d="M3 11 12 4l9 7v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1v-9Z"/>',
		'grid'    => '<rect x="3" y="3" width="7" height="7" rx="2"/><rect x="14" y="3" width="7" height="7" rx="2"/><rect x="3" y="14" width="7" height="7" rx="2"/><rect x="14" y="14" width="7" height="7" rx="2"/>',
		'user'    => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
		'menu'    => '<path d="M4 7h16M4 12h16M4 17h16"/>',
		'close'   => '<path d="M6 6l12 12M18 6 6 18"/>',
		'phone'   => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2Z"/>',
		'arrow'   => '<path d="M15 6l-6 6 6 6"/>',
		'star'    => '<path d="m12 3 2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9L12 3Z"/>',
		'mic'     => '<rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3"/>',
		'video'   => '<rect x="3" y="6" width="13" height="12" rx="2"/><path d="m16 10 5-3v10l-5-3"/>',
		'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
		'percent' => '<path d="M19 5 5 19"/><circle cx="7" cy="7" r="2.5"/><circle cx="17" cy="17" r="2.5"/>',
		'gpa'     => '<path d="M3 20h18M6 16V9M11 16V5M16 16v-5M21 16v-3"/>',
		'cards'   => '<rect x="3" y="6" width="13" height="14" rx="2"/><path d="M8 3h11a2 2 0 0 1 2 2v11"/>',
		'timer'   => '<circle cx="12" cy="13" r="8"/><path d="M12 9v4l2.5 2.5M9 2h6"/>',
		'check'   => '<path d="M4 12.5 9 17.5 20 6.5"/>',
		'stack'   => '<path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="m3 13 9 5 9-5"/>',
		'route'   => '<circle cx="6" cy="18" r="3"/><circle cx="18" cy="6" r="3"/><path d="M9 18h6a3 3 0 0 0 0-6H9a3 3 0 0 1 0-6h6"/>',
		'heart'   => '<path d="M12 20s-7-4.5-9-9a5 5 0 0 1 9-3 5 5 0 0 1 9 3c-2 4.5-9 9-9 9Z"/>',
		'parent'  => '<circle cx="8" cy="7" r="3"/><circle cx="17" cy="9" r="2.5"/><path d="M2 20a6 6 0 0 1 12 0M14 20a4 4 0 0 1 8 0"/>',
		'instagram' => '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor"/>',
		'telegram' => '<path d="m21 4-18 7 6 2 2 6 3-4 5 4 2-15ZM9 13l9-6"/>',
		'app'     => '<rect x="6" y="2" width="12" height="20" rx="3"/><path d="M11 18h2"/>',
		'search'  => '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
		'clock'   => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
		'download' => '<path d="M12 3v12m0 0-5-5m5 5 5-5M4 21h16"/>',
	);
	$d = isset($p[$name]) ? $p[$name] : $p['star'];
	return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
}

function mzt_breadcrumb() {
	echo '<nav class="breadcrumb" aria-label="مسیر"><a href="' . esc_url(home_url('/')) . '">خانه</a>';
	if (is_singular('post')) {
		$cat = get_the_category();
		if ($cat) {
			echo ' / <a href="' . esc_url(get_category_link($cat[0])) . '">' . esc_html($cat[0]->name) . '</a>';
		}
	} elseif (is_singular() && get_post_type() !== 'page') {
		$o = get_post_type_object(get_post_type());
		echo ' / <a href="' . esc_url(get_post_type_archive_link(get_post_type())) . '">' . esc_html($o->labels->name) . '</a>';
	}
	echo '</nav>';
}

/** Section heading with optional "see all" link. */
function mzt_head($kicker, $title, $text = '', $more = '', $more_label = 'مشاهده همه') {
	echo '<div class="section-head reveal"><div>';
	if ($kicker) {
		echo '<span class="kicker">' . esc_html($kicker) . '</span>';
	}
	echo '<h2 class="split">' . esc_html($title) . '</h2>';
	if ($text) {
		echo '<p>' . esc_html($text) . '</p>';
	}
	echo '</div>';
	if ($more) {
		echo '<a class="more" href="' . esc_url($more) . '">' . esc_html($more_label) . ' ' . mzt_icon('arrow') . '</a>'; // phpcs:ignore
	}
	echo '</div>';
}

function mzt_voice_player($url, $label) {
	if (!$url) {
		return '';
	}
	return '<div class="player" data-player><button type="button" aria-label="' . esc_attr('پخش ویس ' . $label) . '">' . mzt_icon('play') . '</button><div class="bar" role="progressbar" aria-label="پیشرفت پخش" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0"><i></i></div><time>۰:۰۰</time><audio preload="none" src="' . esc_url($url) . '"></audio></div>';
}

/**
 * What a voice card shows besides the audio: the written testimonial (the voice's excerpt) and the
 * report card or chat screenshot (its featured image), which opens full size.
 */
function mzt_voice_extras($v) {
	$h = '';
	$quote = has_excerpt($v) ? get_the_excerpt($v) : '';
	if ($quote) {
		$h .= '<blockquote class="voice-quote">' . esc_html(wp_trim_words($quote, 45, '…')) . '</blockquote>';
	}
	if (has_post_thumbnail($v)) {
		$full = get_the_post_thumbnail_url($v, 'full');
		$h .= '<a class="voice-card-img" href="' . esc_url($full) . '" target="_blank" rel="noopener" aria-label="' . esc_attr('دیدن کارنامه ' . get_the_title($v)) . '">'
			. get_the_post_thumbnail($v, 'medium_large', array('loading' => 'lazy', 'alt' => 'کارنامه ' . get_the_title($v)))
			. '<span>' . esc_html('دیدن کارنامه') . '</span></a>';
	}
	return $h;
}

/** A related lead offer shown at the end of articles and rank pages. */
function mzt_cta($title = 'نمی‌دونی از کجا شروع کنی؟', $text = 'شماره‌ات رو بذار؛ مشاور ممتازی‌شو باهات تماس می‌گیره و قدم اول رو با هم برمی‌داریم.', $form = '') {
	echo '<div class="cta-box"><h3>' . esc_html($title) . '</h3><p class="muted" style="margin:0">' . esc_html($text) . '</p>';
	if (function_exists('mzcrm_form_html')) {
		echo mzcrm_form_html(array('form' => $form ?: ('مقاله: ' . get_the_title()), 'fields' => 'grade', 'button' => 'تماس مشاور با من')); // phpcs:ignore
	} else {
		echo '<a class="btn btn-primary" href="' . esc_url(mzt_consult_url()) . '">دریافت مشاوره</a>';
	}
	echo '</div>';
}

// Studiare/Elementor leftovers must not break our layout: drop their front-end assets on our templates.
add_action('wp_enqueue_scripts', function () {
	foreach (array('studiare-style', 'studiare-main', 'redux-google-fonts-studiare') as $h) {
		wp_dequeue_style($h);
	}
}, 100);

/** The video archive shows 24 a page and can be narrowed to one student problem (?problem=slug). */
add_action('pre_get_posts', function ($q) {
	if (is_admin() || !$q->is_main_query() || !$q->is_post_type_archive('mz_video')) {
		return;
	}
	$q->set('posts_per_page', 24);
	$p = isset($_GET['problem']) ? sanitize_title(wp_unslash($_GET['problem'])) : ''; // phpcs:ignore
	if ($p) {
		$q->set('tax_query', array(array('taxonomy' => 'mz_problem', 'field' => 'slug', 'terms' => $p))); // phpcs:ignore
	}
});

/** A video card's picture: its cover, else a frame of the uploaded file, else the plain gradient. */
function mzt_video_thumb($v) {
	$url = function_exists('mzcrm_meta') ? (string) mzcrm_meta($v->ID, 'video') : '';
	$h = '<div class="thumb">';
	if (has_post_thumbnail($v)) {
		$h .= get_the_post_thumbnail($v, 'mz-article', array('loading' => 'lazy', 'alt' => ''));
	} elseif ($url && strpos($url, 'aparat.com') === false) {
		$h .= '<video muted playsinline preload="metadata" src="' . esc_url($url) . '#t=0.5" aria-hidden="true" tabindex="-1"></video>';
	}
	return $h . '<span class="play">' . mzt_icon('play') . '</span></div>';
}

function mzt_default_menu() {
	$m = array('مشاوره' => home_url('/#plans'), 'دوره‌ها' => home_url('/courses/'), 'آزمون‌ها' => home_url('/#tests'), 'ابزارها' => home_url('/#tools'));
	if (post_type_exists('mz_rank')) {
		$m['رتبه‌های برتر'] = get_post_type_archive_link('mz_rank');
		$m['وبینارها'] = get_post_type_archive_link('mz_webinar');
	}
	if (post_type_exists('mz_video') && wp_count_posts('mz_video')->publish) {
		$m['ویدیوها'] = get_post_type_archive_link('mz_video');
	}
	$blog = get_option('page_for_posts');
	$m['مجله'] = $blog ? get_permalink($blog) : home_url('/?post_type=post');
	return $m;
}

// The old home page was built with Elementor, which forces its own template; our front page wins.
add_filter('template_include', function ($template) {
	if (is_front_page() && !is_home() && !isset($_GET['elementor-preview'])) {
		return get_template_directory() . '/front-page.php';
	}
	return $template;
}, 999);

// Our own pages (courses from the app, parents' club) win over any Elementor/Studiare template that an
// old page with the same address may carry.
add_filter('template_include', function ($template) {
	foreach (array('courses', 'parents', 'self-check', 'app', 'schools') as $slug) {
		if (is_page($slug) && !isset($_GET['elementor-preview'])) { // phpcs:ignore WordPress.Security.NonceVerification
			return get_template_directory() . '/page-' . $slug . '.php';
		}
	}
	return $template;
}, 999);

// Create the pages behind /courses, /parents and /self-check, and the magazine sections, once (also after a zip update of the theme).
add_action('init', function () {
	if (get_option('mzt_pages_ver') === '4') {
		return;
	}
	foreach (array('courses' => 'دوره‌های آموزشی', 'parents' => 'باشگاه والدین', 'self-check' => 'خودسنجی رایگان', 'app' => 'دانلود اپ ممتازی‌شو', 'schools' => 'همکاری با مدارس') as $slug => $title) {
		if (!get_page_by_path($slug)) {
			wp_insert_post(array('post_type' => 'page', 'post_status' => 'publish', 'post_name' => $slug, 'post_title' => $title, 'post_content' => ''));
		}
	}
	// Magazine sections; existing categories with the same name are left alone.
	foreach (array('konkur' => 'کنکور', 'study-method' => 'روش مطالعه', 'planning' => 'برنامه‌ریزی', 'focus' => 'تمرکز و انگیزه', 'psychology' => 'روانشناسی', 'major' => 'انتخاب رشته') as $slug => $name) {
		if (!term_exists($name, 'category') && !term_exists($slug, 'category')) {
			wp_insert_term($name, 'category', array('slug' => $slug));
		}
	}
	update_option('mzt_pages_ver', '4');
}, 30);

// WP Rocket: our motion scripts must run on load, not on the first click.
add_filter('rocket_delay_js_exclusions', function ($l) { $l[] = 'momtazisho-theme/assets/'; return $l; });

// ---------------------------------------------------------------- magazine: reading-time filter

/** Reading minutes are kept on each post so the magazine can be narrowed to short, medium or long reads. */
function mzt_store_reading_time($id) {
	if (get_post_type($id) === 'post' && !wp_is_post_revision($id)) {
		update_post_meta($id, '_mzt_rt', mzt_reading_time($id));
	}
}
add_action('save_post_post', 'mzt_store_reading_time');

/** The magazine's length buckets: key => [label, min minutes, max minutes]. */
function mzt_lengths() {
	return array('short' => array('کوتاه (تا ۵ دقیقه)', 0, 5), 'mid' => array('متوسط (۶ تا ۱۰ دقیقه)', 6, 10), 'long' => array('بلند (بیش از ۱۰ دقیقه)', 11, 9999));
}

function mzt_current_length() {
	$l = isset($_GET['len']) ? sanitize_key(wp_unslash($_GET['len'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	return isset(mzt_lengths()[$l]) ? $l : '';
}

add_action('pre_get_posts', function ($q) {
	if (is_admin() || !$q->is_main_query() || !($q->is_home() || $q->is_category() || $q->is_search() || $q->is_tag())) {
		return;
	}
	$len = mzt_current_length();
	if (!$len) {
		return;
	}
	// Posts written before this theme version get their minutes once.
	if (get_option('mzt_rt_ver') !== '1') {
		foreach (get_posts(array('post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids')) as $id) {
			mzt_store_reading_time($id);
		}
		update_option('mzt_rt_ver', '1', false);
	}
	$b = mzt_lengths()[$len];
	$q->set('meta_query', array(array('key' => '_mzt_rt', 'value' => array($b[1], $b[2]), 'compare' => 'BETWEEN', 'type' => 'NUMERIC'))); // phpcs:ignore
});
