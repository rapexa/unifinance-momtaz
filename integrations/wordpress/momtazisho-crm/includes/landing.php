<?php
/**
 * App landing page (/app/) tracking: page views and download presses per ad source, campaign and smart
 * link, counted on our own server so the numbers do not depend on an ad network. Presses that came
 * through a /go/ link are also counted on that link in the finance CRM.
 */
if (!defined('ABSPATH')) {
	exit;
}

const MZCRM_LANDING_STORES = array('apk', 'bazaar', 'myket', 'web');

add_action('rest_api_init', function () {
	register_rest_route('momtazisho/v1', '/track', array(
		'methods'             => 'POST',
		'permission_callback' => '__return_true',
		'callback'            => 'mzcrm_landing_track',
	));
});

function mzcrm_landing_clean($v, $len) {
	return mb_substr(preg_replace('/[^\p{L}\p{N}_.\- ]/u', '', (string) $v), 0, $len);
}

function mzcrm_landing_track(WP_REST_Request $req) {
	$ua = isset($_SERVER['HTTP_USER_AGENT']) ? (string) wp_unslash($_SERVER['HTTP_USER_AGENT']) : ''; // phpcs:ignore
	if (!$ua || preg_match('/bot|crawl|spider|slurp|preview|fetch|monitor|curl|wget|python|headless/i', $ua)) {
		return new WP_REST_Response(array('ok' => false), 200);
	}
	$ev = (string) $req->get_param('ev');
	$store = (string) $req->get_param('store');
	if ($ev !== 'view' && !($ev === 'download' && in_array($store, MZCRM_LANDING_STORES, true))) {
		return new WP_REST_Response(array('ok' => false), 400);
	}
	// At most 30 events an hour from one address, so a reload loop cannot inflate the numbers.
	$ip = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : ''; // phpcs:ignore
	$rk = 'mzcrm_trk_' . md5($ip);
	$n = (int) get_transient($rk);
	if ($n >= 30) {
		return new WP_REST_Response(array('ok' => false), 429);
	}
	set_transient($rk, $n + 1, HOUR_IN_SECONDS);

	$src = mzcrm_landing_clean($req->get_param('src'), 40);
	$camp = mzcrm_landing_clean($req->get_param('campaign'), 60);
	$lk = preg_replace('/[^A-Za-z0-9_-]/', '', mb_substr((string) $req->get_param('lk'), 0, 40));
	$key = wp_date('Y-m-d') . '|' . $src . '|' . $camp . '|' . $lk;
	$all = get_option('mzcrm_landing_stats', array());
	if (!is_array($all)) {
		$all = array();
	}
	if (!isset($all[$key])) {
		$all[$key] = array('view' => 0, 'apk' => 0, 'bazaar' => 0, 'myket' => 0, 'web' => 0);
	}
	$all[$key][$ev === 'view' ? 'view' : $store]++;
	// Keep about four months of rows.
	if (count($all) > 3000) {
		ksort($all);
		$all = array_slice($all, -2500, null, true);
	}
	update_option('mzcrm_landing_stats', $all, false);

	if ($ev === 'download' && $lk !== '') {
		$o = mzcrm_opt();
		if ($o['crm_url'] && $o['crm_key']) {
			wp_remote_post(preg_replace('#/leads/?$#', '/links/' . rawurlencode($lk) . '/download', $o['crm_url']), array(
				'timeout'  => 3,
				'blocking' => false,
				'headers'  => array('Content-Type' => 'application/json', 'X-CRM-Key' => $o['crm_key']),
				'body'     => wp_json_encode(array('ua' => mb_substr(sanitize_text_field($ua), 0, 300))),
			));
		}
	}
	return new WP_REST_Response(array('ok' => true), 200);
}

add_action('admin_menu', function () {
	add_submenu_page('index.php', 'گزارش لندینگ اپ', 'گزارش لندینگ اپ', 'manage_options', 'mzcrm-landing', 'mzcrm_landing_report');
});

/** Dashboard → «گزارش لندینگ اپ»: the last N days grouped by source, campaign and link. */
function mzcrm_landing_report() {
	$days = isset($_GET['days']) ? max(1, min(120, (int) $_GET['days'])) : 30; // phpcs:ignore
	$from = wp_date('Y-m-d', time() - ($days - 1) * DAY_IN_SECONDS);
	$rows = array();
	$total = array('view' => 0, 'apk' => 0, 'bazaar' => 0, 'myket' => 0, 'web' => 0);
	foreach ((array) get_option('mzcrm_landing_stats', array()) as $k => $v) {
		list($d, $src, $camp, $lk) = array_pad(explode('|', $k), 4, '');
		if ($d < $from) {
			continue;
		}
		$g = $src . '|' . $camp . '|' . $lk;
		if (!isset($rows[$g])) {
			$rows[$g] = array('src' => $src, 'camp' => $camp, 'lk' => $lk) + array_fill_keys(array_keys($total), 0);
		}
		foreach ($total as $f => $_) {
			$rows[$g][$f] += (int) ($v[$f] ?? 0);
			$total[$f] += (int) ($v[$f] ?? 0);
		}
	}
	uasort($rows, function ($a, $b) { return $b['view'] <=> $a['view']; });
	$dl = function ($r) { return $r['apk'] + $r['bazaar'] + $r['myket'] + $r['web']; };
	$pct = function ($a, $b) { return $b ? round(100 * $a / $b) . '٪' : '—'; };
	echo '<div class="wrap"><h1>گزارش لندینگ اپ</h1>';
	echo '<p>آدرس لندینگ: <code>' . esc_html(home_url('/app/')) . '</code> — برای هر تبلیغ در «قیف فروش ← لینک‌ها» یک لینک «تبلیغ و دانلود اپ» بسازید تا بازدید، دانلود و ثبت‌نام همان تبلیغ جدا شمرده شود. ثبت‌نام‌ها و فروش هر لینک در خود قیف فروش دیده می‌شود.</p>';
	echo '<p>';
	foreach (array(7, 30, 90) as $d) {
		echo '<a class="button' . ($d === $days ? ' button-primary' : '') . '" href="' . esc_url(add_query_arg('days', $d)) . '">' . esc_html($d) . ' روز اخیر</a> ';
	}
	echo '</p><table class="widefat striped"><thead><tr><th>منبع</th><th>کمپین</th><th>کد لینک</th><th>بازدید</th><th>APK مستقیم</th><th>بازار</th><th>مایکت</th><th>نسخه وب</th><th>کل دانلود</th><th>نرخ تبدیل</th></tr></thead><tbody>';
	if (!$rows) {
		echo '<tr><td colspan="10">هنوز بازدیدی ثبت نشده است.</td></tr>';
	}
	foreach (array_merge($rows, array('total' => array('src' => 'جمع', 'camp' => '', 'lk' => '') + $total)) as $g => $r) {
		echo '<tr' . ($g === 'total' ? ' style="font-weight:700"' : '') . '><td>' . esc_html($r['src'] ?: 'مستقیم') . '</td><td>' . esc_html($r['camp']) . '</td><td><code>' . esc_html($r['lk']) . '</code></td>';
		foreach (array('view', 'apk', 'bazaar', 'myket', 'web') as $f) {
			echo '<td>' . esc_html(number_format_i18n($r[$f])) . '</td>';
		}
		echo '<td>' . esc_html(number_format_i18n($dl($r))) . '</td><td>' . esc_html($pct($dl($r), $r['view'])) . '</td></tr>';
	}
	echo '</tbody></table><p class="description">ربات‌ها شمرده نمی‌شوند و هر بازدیدکننده در هر بار باز کردن صفحه یک بار حساب می‌شود.</p></div>';
}
