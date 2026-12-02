<?php
/**
 * Bridge to the counselling app (moshavere.momtazisho.ir): the site shows the app's live packages,
 * specialists and videos, so plans and people are defined once (in the app admin) and every
 * "buy / book / start" button opens the app with ?src=site for attribution in the CRM.
 */

if (!defined('ABSPATH')) {
	exit;
}

function mzcrm_app_url($path = '') {
	$base = rtrim(mzcrm_opt('app_url') ?: 'https://moshavere.momtazisho.ir', '/');
	$path = '/' . ltrim($path, '/');
	return $base . $path . (strpos($path, '?') === false ? '?' : '&') . 'src=site';
}

/** GET a public app API path, cached for 10 minutes; a failed call serves the last good copy. */
function mzcrm_app_get($path) {
	$key = 'mzcrm_app_' . md5($path);
	$hit = get_transient($key);
	if ($hit !== false) {
		return $hit;
	}
	$base = rtrim(mzcrm_opt('app_url') ?: 'https://moshavere.momtazisho.ir', '/');
	$res = wp_remote_get($base . '/api/v1/' . ltrim($path, '/'), array('timeout' => 10, 'headers' => array('Accept' => 'application/json'), 'user-agent' => 'MomtazishoSite/1.0'));
	$data = null;
	if (!is_wp_error($res) && wp_remote_retrieve_response_code($res) === 200) {
		$json = json_decode(wp_remote_retrieve_body($res), true);
		$data = isset($json['items']) ? $json['items'] : $json;
	}
	if ($data === null) {
		$data = get_option($key . '_last', array());
		if (is_wp_error($res)) {
			update_option('mzcrm_app_error', $res->get_error_message() . ' @ ' . current_time('mysql'), false);
		}
		set_transient($key, $data, MINUTE_IN_SECONDS * 2);
		return $data;
	}
	update_option($key . '_last', $data, false);
	set_transient($key, $data, MINUTE_IN_SECONDS * 10);
	return $data;
}

function mzcrm_app_media($url) {
	if (!$url) {
		return '';
	}
	if (strpos($url, 'http') === 0) {
		return $url;
	}
	return rtrim(mzcrm_opt('app_url') ?: 'https://moshavere.momtazisho.ir', '/') . '/' . ltrim($url, '/');
}

function mzcrm_app_packages() {
	return array_values(array_filter((array) mzcrm_app_get('packages'), function ($p) {
		return !isset($p['active']) || $p['active'];
	}));
}

function mzcrm_app_specialists() {
	return (array) mzcrm_app_get('specialists');
}

function mzcrm_app_videos($category = '') {
	$all = (array) mzcrm_app_get('videos');
	if (!$category) {
		return $all;
	}
	return array_values(array_filter($all, function ($v) use ($category) {
		return isset($v['category']) && strpos($v['category'], $category) !== false;
	}));
}

function mzcrm_toman($n) {
	return number_format_i18n((float) $n) . ' تومان';
}

/** App tools that work without signing in, for the site's free toolbox. */
function mzcrm_tools() {
	return array(
		array('title' => 'محاسبه درصد آزمون', 'text' => 'درصد هر درس را با نمره منفی حساب کن.', 'path' => 'tools/percent', 'icon' => 'percent'),
		array('title' => 'معدل و تأثیر معدل', 'text' => 'معدل مؤثر کنکور و سهم سوابق تحصیلی.', 'path' => 'tools/gpa', 'icon' => 'gpa'),
		array('title' => 'جعبه لایتنر', 'text' => 'حفظیات را با مرور فاصله‌دار به حافظه بلندمدت ببر.', 'path' => 'tools/leitner', 'icon' => 'cards'),
		array('title' => 'تایمر مطالعه (پومودورو)', 'text' => 'مطالعه متمرکز با استراحت‌های کوتاه.', 'path' => 'tools/pomodoro', 'icon' => 'timer'),
		array('title' => 'ترکر تست', 'text' => 'ببین چند تست از هر کتاب مانده.', 'path' => 'tools/tracker', 'icon' => 'check'),
		array('title' => 'بانک فلش‌کارت', 'text' => 'فلش‌کارت‌های آماده هر درس.', 'path' => 'tools/flashbank', 'icon' => 'stack'),
		array('title' => 'مسیر پیشرفت', 'text' => 'برنامه قدم‌به‌قدم و پیگیری پیشرفت.', 'path' => 'path', 'icon' => 'route'),
		array('title' => 'ویدئوهای آموزشی', 'text' => 'روش مطالعه، انگیزه و تجربه رتبه‌ها.', 'path' => 'videos', 'icon' => 'play'),
	);
}
