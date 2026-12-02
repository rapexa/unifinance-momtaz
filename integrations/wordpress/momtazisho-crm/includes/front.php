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
		'source'      => $s('source', 40),
		'campaign'    => $s('campaign', 120),
		'form'        => $s('form', 80) ?: 'فرم سایت',
		'landing_url' => esc_url_raw($s('landing_url', 255)),
		'referrer'    => esc_url_raw($s('referrer', 255)),
		'consent'     => !empty($p['consent']),
		'message'     => isset($p['message']) ? mb_substr(sanitize_textarea_field((string) $p['message']), 0, 1000) : '',
		'visitor_ip'  => $ip,
	);
	$msg = mzcrm_opt('thanks');
	$webinar = isset($p['webinar']) ? (int) $p['webinar'] : 0;
	if ($webinar && get_post_type($webinar) === 'mz_webinar') {
		$payload['form'] = 'وبینار: ' . mb_substr(get_the_title($webinar), 0, 70);
		$payload['message'] = 'ثبت‌نام وبینار ' . get_the_title($webinar);
		$msg = 'ثبت‌نامت انجام شد ✅ زمان برگزاری: ' . mzcrm_meta($webinar, 'date');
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
	if (in_array('audience', $fields, true)) {
		$h .= '<div class="mzcrm-seg" role="radiogroup" aria-label="ثبت‌کننده"><label><input type="radio" name="audience" value="STUDENT" checked> دانش‌آموزم</label><label><input type="radio" name="audience" value="PARENT"> والد دانش‌آموزم</label></div>';
	}
	if (in_array('consent', $fields, true)) {
		$h .= '<label class="mzcrm-check"><input type="checkbox" name="consent" value="1" checked> مایلم مطالب آموزشی و اطلاع‌رسانی‌های ممتازی‌شو را دریافت کنم.</label>';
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
