<?php
/**
 * Visitor side: the REST endpoint the forms post to, the [momtazisho_lead_form] shortcode, the
 * popup, the bare landing-page template for Instagram/Telegram links, and first-touch tracking.
 */

if (!defined('ABSPATH')) {
	exit;
}

// ---------------------------------------------------------------- REST endpoint

add_action('rest_api_init', function () {
	register_rest_route('momtazisho/v1', '/lead', array(
		'methods'             => 'POST',
		'callback'            => 'mzcrm_rest_lead',
		'permission_callback' => '__return_true', // public form; protected by honeypot + per-IP limit
	));
});

function mzcrm_client_ip() {
	foreach (array('HTTP_CF_CONNECTING_IP', 'HTTP_X_REAL_IP', 'REMOTE_ADDR') as $k) {
		if (!empty($_SERVER[$k])) {
			return sanitize_text_field(wp_unslash($_SERVER[$k]));
		}
	}
	return '';
}

function mzcrm_pick($value, array $allowed) {
	$value = sanitize_text_field((string) $value);
	return in_array($value, $allowed, true) ? $value : '';
}

function mzcrm_rest_lead(WP_REST_Request $req) {
	$p = $req->get_json_params();
	if (!is_array($p)) {
		$p = $req->get_body_params();
	}
	if (!empty($p['website'])) { // honeypot: people never see this field
		return new WP_REST_Response(array('ok' => true), 200);
	}
	$phone = mzcrm_mobile(isset($p['phone']) ? $p['phone'] : '');
	if (!$phone) {
		return new WP_REST_Response(array('error' => 'شماره موبایل درست نیست؛ مثل ۰۹۱۲۱۲۳۴۵۶۷ بنویس.'), 400);
	}
	$ip = mzcrm_client_ip();
	$key = 'mzcrm_rl_' . md5($ip);
	$n = (int) get_transient($key);
	if ($n >= 6) {
		return new WP_REST_Response(array('error' => 'چند بار ثبت کردی؛ کمی بعد دوباره امتحان کن.'), 429);
	}
	set_transient($key, $n + 1, HOUR_IN_SECONDS);

	$s = function ($k, $len = 120) use ($p) {
		return isset($p[$k]) ? mb_substr(sanitize_text_field((string) $p[$k]), 0, $len) : '';
	};
	$aud = strtoupper($s('audience', 10));
	$payload = array(
		'event'       => 'lead',
		'phone'       => $phone,
		'name'        => $s('name', 150),
		'audience'    => in_array($aud, array('STUDENT', 'PARENT'), true) ? $aud : '',
		'grade'       => mzcrm_pick($s('grade'), mzcrm_grades()),
		'field'       => mzcrm_pick($s('field'), mzcrm_fields()),
		'province'    => mzcrm_pick($s('province'), mzcrm_provinces()),
		'city'        => $s('city', 60),
		'school'      => $s('school', 120),
		'link'        => preg_replace('/[^A-Za-z0-9_-]/', '', $s('link', 40)),
		'source'      => $s('source', 40),
		'campaign'    => $s('campaign', 120),
		'form'        => $s('form', 80) ?: 'فرم سایت',
		'landing_url' => esc_url_raw($s('landing_url', 255)),
		'referrer'    => esc_url_raw($s('referrer', 255)),
		'consent'     => !empty($p['consent']),
		'message'     => isset($p['message']) ? mb_substr(sanitize_textarea_field((string) $p['message']), 0, 1000) : '',
		'visitor_ip'  => $ip,
	);
	$when = mzcrm_pick(isset($p['calltime']) ? $p['calltime'] : '', mzcrm_call_times());
	if ($when) {
		$payload['message'] = trim('زمان مناسب تماس: ' . $when . "\n" . $payload['message']);
	}
	$msg = mzcrm_opt('thanks');
	$webinar = isset($p['webinar']) ? (int) $p['webinar'] : 0;
	if ($webinar && get_post_type($webinar) === 'mz_webinar') {
		$payload['form'] = 'وبینار: ' . mb_substr(get_the_title($webinar), 0, 70);
		$payload['message'] = 'ثبت‌نام وبینار ' . get_the_title($webinar);
		$wts = mzcrm_webinar_ts($webinar);
		$msg = 'ثبت‌نامت انجام شد ✅ زمان برگزاری: ' . ($wts ? wp_date('l j F، ساعت H:i', $wts) : mzcrm_meta($webinar, 'date'));
		$join = mzcrm_meta($webinar, 'join');
		if ($join) {
			$msg .= ' — لینک ورود: ' . esc_url($join);
		}
		$n = (int) get_post_meta($webinar, '_mz_registered', true);
		update_post_meta($webinar, '_mz_registered', $n + 1);
	}
	mzcrm_record($payload, true); // kept locally even if the CRM is down; retried hourly
	return new WP_REST_Response(array('ok' => true, 'message' => $msg), 200);
}

// ---------------------------------------------------------------- assets

add_action('wp_enqueue_scripts', function () {
	wp_register_style('mzcrm', MZCRM_URL . 'assets/mzcrm.css', array(), MZCRM_VERSION);
	wp_register_script('mzcrm', MZCRM_URL . 'assets/mzcrm.js', array(), MZCRM_VERSION, true);
	wp_add_inline_style('mzcrm', ':root{--mzcrm-c:' . sanitize_hex_color(mzcrm_opt('color') ?: '#0b7d72') . '}');
	$o = mzcrm_opt();
	wp_localize_script('mzcrm', 'MZCRM', array(
		'endpoint'   => esc_url_raw(rest_url('momtazisho/v1/lead')),
		'thanks'     => $o['thanks'],
		'popupDelay' => max(0, (int) $o['popup_delay']),
		'popupDays'  => max(1, (int) $o['popup_days']),
	));
	// Tracking runs on every page so the first source is remembered before the visitor reaches a form.
	wp_enqueue_style('mzcrm');
	wp_enqueue_script('mzcrm');
});

// WP Rocket: do not delay or combine our script, otherwise the popup and tracking wait for a click.
add_filter('rocket_delay_js_exclusions', function ($list) {
	$list[] = 'momtazisho-crm/assets/mzcrm.js';
	$list[] = 'MZCRM';
	return $list;
});
add_filter('rocket_exclude_js', function ($list) {
	$list[] = '/wp-content/plugins/momtazisho-crm/assets/mzcrm.js';
	return $list;
});

// ---------------------------------------------------------------- form markup

function mzcrm_select($name, $label, array $options) {
	$id = 'mzcrm-' . $name . '-' . wp_rand(1000, 9999);
	$h = '<label class="mzcrm-field" for="' . esc_attr($id) . '"><span>' . esc_html($label) . ' <em>(اختیاری)</em></span>';
	$h .= '<select id="' . esc_attr($id) . '" name="' . esc_attr($name) . '"><option value="">انتخاب کن</option>';
	foreach ($options as $o) {
		$h .= '<option value="' . esc_attr($o) . '">' . esc_html($o) . '</option>';
	}
	return $h . '</select></label>';
}

/** The consultation form; used by the shortcode, the landing template and (phone-only) the popup. */
function mzcrm_form_html(array $a) {
	$a = wp_parse_args($a, array(
		'form'    => 'صفحه دریافت مشاوره',
		'button'  => mzcrm_opt('form_button'),
		'fields'  => 'grade,field,province',
		'compact' => false,
		'webinar' => 0,
		'audience' => '', // fixed audience (STUDENT/PARENT) for pages meant for one group
	));
	$fields = array_filter(array_map('trim', explode(',', $a['fields'])));
	$pid = 'mzcrm-phone-' . wp_rand(1000, 9999);
	$h = '<form class="mzcrm-form' . ($a['compact'] ? ' is-compact' : '') . '" data-form="' . esc_attr($a['form']) . '" novalidate>';
	$h .= '<label class="mzcrm-field" for="' . esc_attr($pid) . '"><span>شماره موبایل <b aria-hidden="true">*</b></span>';
	$h .= '<input id="' . esc_attr($pid) . '" name="phone" type="tel" inputmode="numeric" autocomplete="tel" dir="ltr" required placeholder="09xx xxx xxxx" maxlength="16"></label>';
	if (in_array('name', $fields, true)) {
		$h .= '<label class="mzcrm-field"><span>نام <em>(اختیاری)</em></span><input name="name" type="text" autocomplete="name" maxlength="80"></label>';
	}
	if (in_array('grade', $fields, true)) {
		$h .= mzcrm_select('grade', 'پایه تحصیلی', mzcrm_grades());
	}
	if (in_array('field', $fields, true)) {
		$h .= mzcrm_select('field', 'رشته تحصیلی', mzcrm_fields());
	}
	if (in_array('province', $fields, true)) {
		$h .= mzcrm_select('province', 'استان', mzcrm_provinces());
	}
	if (in_array('school', $fields, true)) {
		$h .= '<label class="mzcrm-field"><span>نام مدرسه</span><input name="school" type="text" maxlength="120"></label>';
	}
	if (in_array('city', $fields, true)) {
		$h .= '<label class="mzcrm-field"><span>شهر <em>(اختیاری)</em></span><input name="city" type="text" maxlength="60"></label>';
	}
	if (in_array('message', $fields, true)) {
		$h .= '<label class="mzcrm-field"><span>نظر یا پیشنهادت</span><textarea name="message" rows="4" maxlength="1000"></textarea></label>';
	}
	if (in_array('calltime', $fields, true)) {
		$h .= mzcrm_select('calltime', 'بهترین زمان تماس', mzcrm_call_times());
	}
	if (in_array('audience', $fields, true)) {
		$h .= '<div class="mzcrm-seg" role="radiogroup" aria-label="ثبت‌کننده"><label><input type="radio" name="audience" value="STUDENT" checked> دانش‌آموزم</label><label><input type="radio" name="audience" value="PARENT"> والد دانش‌آموزم</label></div>';
	}
	if (in_array('consent', $fields, true)) {
		$h .= '<label class="mzcrm-check"><input type="checkbox" name="consent" value="1" checked> مایلم مطالب آموزشی و اطلاع‌رسانی‌های ممتازی‌شو را دریافت کنم.</label>';
	}
	if (in_array($a['audience'], array('STUDENT', 'PARENT'), true) && !in_array('audience', $fields, true)) {
		$h .= '<input type="hidden" name="audience" value="' . esc_attr($a['audience']) . '">';
	}
	if (!empty($a['webinar'])) {
		$h .= '<input type="hidden" name="webinar" value="' . (int) $a['webinar'] . '">';
	}
	$h .= '<input type="text" name="website" class="mzcrm-hp" tabindex="-1" autocomplete="off" aria-hidden="true">';
	$h .= '<button type="submit" class="mzcrm-btn">' . esc_html($a['button']) . '</button>';
	$h .= '<p class="mzcrm-msg" role="status" aria-live="polite"></p>';
	return $h . '</form>';
}

add_shortcode('momtazisho_lead_form', function ($atts) {
	$atts = shortcode_atts(array(
		'title'  => mzcrm_opt('form_title'),
		'text'   => mzcrm_opt('form_text'),
		'button' => mzcrm_opt('form_button'),
		'form'   => 'صفحه دریافت مشاوره',
		'fields' => 'grade,field,province',
		'webinar' => 0,
	), $atts, 'momtazisho_lead_form');
	$h = '<div class="mzcrm-card">';
	if ($atts['title']) {
		$h .= '<h2 class="mzcrm-title">' . esc_html($atts['title']) . '</h2>';
	}
	if ($atts['text']) {
		$h .= '<p class="mzcrm-text">' . esc_html($atts['text']) . '</p>';
	}
	$h .= mzcrm_form_html(array('form' => $atts['form'], 'button' => $atts['button'], 'fields' => $atts['fields'], 'webinar' => (int) $atts['webinar']));
	return $h . '</div>';
});

// ---------------------------------------------------------------- popup

function mzcrm_popup_allowed() {
	$o = mzcrm_opt();
	if (empty($o['popup_on']) || is_admin() || wp_doing_ajax() || is_feed() || is_embed()) {
		return false;
	}
	if (is_page_template(MZCRM_TEMPLATE)) {
		return false;
	}
	$obj = get_queried_object();
	$slug = ($obj && isset($obj->post_name)) ? $obj->post_name : '';
	$exclude = array_filter(array_map('trim', explode(',', (string) $o['popup_exclude'])));
	return !$slug || !in_array(rawurldecode($slug), array_map('rawurldecode', $exclude), true);
}

add_action('wp_footer', function () {
	if (!mzcrm_popup_allowed()) {
		return;
	}
	$o = mzcrm_opt();
	?>
	<div class="mzcrm-pop" id="mzcrm-pop" role="dialog" aria-modal="true" aria-labelledby="mzcrm-pop-title" hidden>
		<div class="mzcrm-pop-card">
			<button type="button" class="mzcrm-x" data-mzcrm-close aria-label="بستن">×</button>
			<?php if ($o['popup_image']) : ?>
				<img class="mzcrm-pop-img" src="<?php echo esc_url($o['popup_image']); ?>" alt="" loading="lazy" width="600" height="300">
			<?php endif; ?>
			<h2 id="mzcrm-pop-title" class="mzcrm-title"><?php echo esc_html($o['popup_title']); ?></h2>
			<p class="mzcrm-text"><?php echo esc_html($o['popup_text']); ?></p>
			<?php echo mzcrm_form_html(array('form' => 'پاپ‌آپ سایت', 'button' => $o['popup_button'], 'fields' => '', 'compact' => true)); // phpcs:ignore ?>
			<button type="button" class="mzcrm-later" data-mzcrm-close>فعلاً نه، می‌خوام سایت رو ببینم</button>
		</div>
	</div>
	<?php
}, 50);

// ---------------------------------------------------------------- landing template

add_filter('theme_page_templates', function ($templates) {
	$templates[MZCRM_TEMPLATE] = 'ممتازی‌شو: صفحه دریافت مشاوره (بدون منو)';
	return $templates;
});

add_filter('template_include', function ($template) {
	if (is_singular('page') && get_page_template_slug() === MZCRM_TEMPLATE) {
		return MZCRM_DIR . 'templates/landing.php';
	}
	return $template;
}, 99);

// ---------------------------------------------------------------- form presets for smart links

/**
 * Ready-made versions of the consultation page, picked with ?form=<key> by the link builder's link
 * kinds (school sign-up, instalment, survey, ...). Unknown keys fall back to the page's own form.
 */
function mzcrm_form_presets() {
	return array(
		'school'      => array('form' => 'ثبت‌نام مدرسه', 'title' => 'همکاری ممتازی‌شو با مدرسه‌ها', 'text' => 'مدیر یا مشاور مدرسه هستید؟ شماره و نام مدرسه را بنویسید تا برای برنامه مشاوره گروهی دانش‌آموزان هماهنگ کنیم.', 'fields' => 'name,school,city,province', 'button' => 'ثبت درخواست مدرسه'),
		'general'     => array('form' => 'ثبت‌نام عمومی', 'title' => '', 'text' => '', 'fields' => 'name,grade,field,province,audience', 'button' => ''),
		'installment' => array('form' => 'پرداخت قسط', 'title' => 'پرداخت قسط', 'text' => 'شماره‌ای را که با آن ثبت‌نام کرده‌ای بنویس تا لینک پرداخت قسطت برایت فرستاده شود.', 'fields' => 'name', 'button' => 'دریافت لینک پرداخت'),
		'profile'     => array('form' => 'تکمیل اطلاعات', 'title' => 'تکمیل اطلاعات', 'text' => 'با تکمیل این اطلاعات، مشاورت برنامه دقیق‌تری برایت می‌چیند.', 'fields' => 'name,grade,field,province,city,school,audience', 'button' => 'ثبت اطلاعات'),
		'survey'      => array('form' => 'نظرسنجی', 'title' => 'نظرت برای ما مهم است', 'text' => 'تجربه‌ات از ممتازی‌شو را بنویس؛ همه نظرها را می‌خوانیم.', 'fields' => 'name,message', 'button' => 'ارسال نظر'),
		'referral'    => array('form' => 'معرفی دوستان', 'title' => 'دوستت ممتازی‌شو را به تو پیشنهاد داده', 'text' => 'شماره‌ات را بنویس تا یک جلسه مشاوره برایت هماهنگ کنیم.', 'fields' => 'name,grade,field', 'button' => 'رزرو جلسه مشاوره'),
	);
}

function mzcrm_form_preset() {
	$key = isset($_GET['form']) ? sanitize_key(wp_unslash($_GET['form'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$all = mzcrm_form_presets();
	return isset($all[$key]) ? $all[$key] : null;
}

// ---------------------------------------------------------------- short links: /go/<code>

/**
 * momtazisho.ir/go/<code> → asks the finance CRM where the link points (which also counts the click)
 * and redirects. If the CRM cannot be reached, the last known target or the consultation page is used,
 * still carrying the code so the lead is credited to the link.
 */
add_action('init', function () {
	if (is_admin() || wp_doing_ajax() || empty($_SERVER['REQUEST_URI'])) {
		return;
	}
	$path = wp_parse_url(wp_unslash($_SERVER['REQUEST_URI']), PHP_URL_PATH); // phpcs:ignore
	$home = rtrim((string) wp_parse_url(home_url('/'), PHP_URL_PATH), '/');
	if (!$path || !preg_match('#^' . preg_quote($home, '#') . '/go/([A-Za-z0-9_-]{2,40})/?$#', rawurldecode($path), $m)) {
		return;
	}
	$to = mzcrm_go_resolve($m[1]);
	nocache_headers();
	header('X-Robots-Tag: noindex, nofollow');
	wp_redirect($to, 302, 'Momtazisho'); // phpcs:ignore WordPress.Security.SafeRedirect -- targets include the app domain
	exit;
}, 0);

function mzcrm_go_resolve($code) {
	$cache = 'mzcrm_go_' . md5($code);
	$o = mzcrm_opt();
	if ($o['crm_url'] && $o['crm_key']) {
		$url = preg_replace('#/leads/?$#', '/links/' . rawurlencode($code) . '/click', $o['crm_url']);
		$ua = isset($_SERVER['HTTP_USER_AGENT']) ? mb_substr(sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT'])), 0, 300) : '';
		$res = wp_remote_post($url, array(
			'timeout' => 4,
			'headers' => array('Content-Type' => 'application/json', 'X-CRM-Key' => $o['crm_key']),
			'body'    => wp_json_encode(array('ua' => $ua)),
		));
		if (!is_wp_error($res) && (int) wp_remote_retrieve_response_code($res) === 200) {
			$j = json_decode(wp_remote_retrieve_body($res), true);
			if (is_array($j) && !empty($j['url']) && preg_match('#^https://#', $j['url'])) {
				if (!empty($j['ok'])) {
					set_transient($cache, $j['url'], WEEK_IN_SECONDS);
				} else {
					delete_transient($cache);
				}
				return $j['url'];
			}
		}
	}
	$known = get_transient($cache);
	return $known ? $known : home_url('/moshavere/?lk=' . rawurlencode($code));
}

function mzcrm_call_times() {
	return array('صبح (۹ تا ۱۲)', 'ظهر (۱۲ تا ۱۶)', 'عصر (۱۶ تا ۱۹)', 'شب (۱۹ تا ۲۱)');
}
