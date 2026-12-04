<?php
/**
 * Plugin Name: ممتازی‌شو CRM
 * Description: فرم «دریافت مشاوره»، پاپ‌آپ شماره‌گیری و ارسال خریدهای ووکامرس به قیف فروش سیستم مالی ممتازی‌شو.
 * Version: 1.6.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: Momtazisho
 * Text Domain: momtazisho-crm
 */

if (!defined('ABSPATH')) {
	exit;
}

define('MZCRM_VERSION', '1.6.0');
define('MZCRM_FILE', __FILE__);
define('MZCRM_DIR', plugin_dir_path(__FILE__));
define('MZCRM_URL', plugin_dir_url(__FILE__));
define('MZCRM_OPT', 'mzcrm_settings');
define('MZCRM_TEMPLATE', 'mzcrm-landing.php');

require_once MZCRM_DIR . 'includes/settings.php';
require_once MZCRM_DIR . 'includes/store.php';
require_once MZCRM_DIR . 'includes/front.php';
require_once MZCRM_DIR . 'includes/woocommerce.php';
require_once MZCRM_DIR . 'includes/app.php';
require_once MZCRM_DIR . 'includes/content.php';
require_once MZCRM_DIR . 'includes/landing.php';
require_once MZCRM_DIR . 'includes/studio.php';

register_activation_hook(__FILE__, 'mzcrm_activate');
register_deactivation_hook(__FILE__, 'mzcrm_deactivate');

function mzcrm_activate() {
	mzcrm_install_table();
	if (!wp_next_scheduled('mzcrm_retry')) {
		wp_schedule_event(time() + 300, 'hourly', 'mzcrm_retry');
	}
	add_option(MZCRM_OPT, mzcrm_defaults());
}

function mzcrm_deactivate() {
	wp_clear_scheduled_hook('mzcrm_retry');
}

/** Settings merged with defaults, so new options work on old installs. */
function mzcrm_opt($key = null) {
	$o = wp_parse_args((array) get_option(MZCRM_OPT, array()), mzcrm_defaults());
	// The CRM key can live in a server file (wp-content/mu-plugins/mz-crm-key.php defines MZCRM_KEY)
	// so it never has to be typed into a form.
	if (defined('MZCRM_KEY') && MZCRM_KEY) {
		$o['crm_key'] = MZCRM_KEY;
	}
	return $key === null ? $o : (isset($o[$key]) ? $o[$key] : null);
}

function mzcrm_defaults() {
	return array(
		'crm_url'        => '',
		'crm_key'        => '',
		'color'          => '#0b7d72',
		'form_title'     => 'برای موفقیت، از همین‌جا شروع کن!',
		'form_text'      => 'شماره‌ات رو وارد کن تا تیم مشاوره ممتازی‌شو باهات تماس بگیره.',
		'form_button'    => 'ثبت درخواست مشاوره',
		'thanks'         => 'درخواستت ثبت شد ✅ تیم مشاوره در اولین فرصت باهات تماس می‌گیره.',
		'popup_on'       => 0,
		'popup_delay'    => 15,
		'popup_days'     => 3,
		'popup_title'    => 'نمی‌دونی از کجا شروع کنی؟',
		'popup_text'     => 'با تیم مشاوره ممتازی‌شو صحبت کن.',
		'popup_button'   => 'درخواست مشاوره',
		'popup_image'    => '',
		'popup_exclude'  => 'cart,checkout,my-account',
		'links'          => array(
			'instagram' => '',
			'telegram'  => '',
			'app'       => 'https://moshavere.momtazisho.ir/app',
			'rismaan'   => '',
		),
		'woo_on'         => 1,
		'app_url'        => 'https://moshavere.momtazisho.ir',
		'server_ip'      => '130.185.75.183',
	);
}

/** Iranian mobile in 09xxxxxxxxx form, or '' (accepts Persian digits, +98, 0098, spaces). */
function mzcrm_mobile($raw) {
	$raw = (string) $raw;
	$raw = strtr($raw, array(
		'۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
		'٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
	));
	$d = preg_replace('/[^0-9+]/', '', $raw);
	if (strpos($d, '+98') === 0) {
		$d = '0' . substr($d, 3);
	} elseif (strpos($d, '0098') === 0) {
		$d = '0' . substr($d, 4);
	} elseif (strpos($d, '98') === 0 && strlen($d) === 12) {
		$d = '0' . substr($d, 2);
	} elseif (strpos($d, '9') === 0 && strlen($d) === 10) {
		$d = '0' . $d;
	}
	return preg_match('/^09\d{9}$/', $d) ? $d : '';
}

function mzcrm_grades() {
	return array('هفتم', 'هشتم', 'نهم', 'دهم', 'یازدهم', 'دوازدهم', 'پشت‌کنکوری');
}

function mzcrm_fields() {
	return array('تجربی', 'ریاضی', 'انسانی', 'هنر', 'زبان');
}

function mzcrm_provinces() {
	return array('آذربایجان شرقی', 'آذربایجان غربی', 'اردبیل', 'اصفهان', 'البرز', 'ایلام', 'بوشهر', 'تهران', 'چهارمحال و بختیاری',
		'خراسان جنوبی', 'خراسان رضوی', 'خراسان شمالی', 'خوزستان', 'زنجان', 'سمنان', 'سیستان و بلوچستان', 'فارس', 'قزوین',
		'قم', 'کردستان', 'کرمان', 'کرمانشاه', 'کهگیلویه و بویراحمد', 'گلستان', 'گیلان', 'لرستان', 'مازندران', 'مرکزی',
		'هرمزگان', 'همدان', 'یزد', 'خارج از کشور');
}
