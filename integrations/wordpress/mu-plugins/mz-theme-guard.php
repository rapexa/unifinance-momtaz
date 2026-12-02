<?php
/**
 * Plugin Name: ممتازی‌شو — سازگاری قالب
 * Description: studiare-core فقط با قالب Studiare کار می‌کند و با هر قالب دیگری خطای مهلک می‌دهد؛ وقتی قالب ممتازی‌شو فعال است (یا در پیش‌نمایش است) آن را بارگذاری نمی‌کند. با برگشتن به Studiare خودکار دوباره کار می‌کند.
 */

if (!defined('ABSPATH')) {
	exit;
}

function mz_guard_theme_in_use() {
	$theme = 'momtazisho-theme';
	if (get_option('stylesheet') === $theme) {
		return true;
	}
	// Customizer live preview of our theme (customize.php?theme=… and its preview frame).
	foreach (array('customize_theme', 'theme') as $k) {
		if (isset($_REQUEST[$k]) && $_REQUEST[$k] === $theme && (isset($_REQUEST['customize_theme']) || strpos($_SERVER['REQUEST_URI'], 'customize.php') !== false || isset($_REQUEST['wp_customize']))) {
			return true;
		}
	}
	return false;
}

add_filter('option_active_plugins', function ($plugins) {
	if (!is_array($plugins) || !mz_guard_theme_in_use()) {
		return $plugins;
	}
	return array_values(array_filter($plugins, function ($p) {
		return strpos($p, 'studiare-core/') !== 0;
	}));
});
