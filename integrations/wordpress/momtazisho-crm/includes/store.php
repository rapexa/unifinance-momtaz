<?php
/**
 * Every submission is kept in a local table first and then sent to the CRM, so nothing is lost
 * when the CRM server is unreachable; failed rows are retried hourly by WP-Cron.
 */

if (!defined('ABSPATH')) {
	exit;
}

function mzcrm_table() {
	global $wpdb;
	return $wpdb->prefix . 'mzcrm_leads';
}

function mzcrm_install_table() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$t = mzcrm_table();
	$charset = $wpdb->get_charset_collate();
	dbDelta("CREATE TABLE $t (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		created_at datetime NOT NULL,
		phone varchar(20) NOT NULL,
		event varchar(20) NOT NULL DEFAULT 'lead',
		form varchar(80) NOT NULL DEFAULT '',
		payload longtext NOT NULL,
		status varchar(10) NOT NULL DEFAULT 'pending',
		tries int(11) NOT NULL DEFAULT 0,
		error varchar(255) NOT NULL DEFAULT '',
		PRIMARY KEY  (id),
		KEY status (status),
		KEY phone (phone)
	) $charset;");
	update_option('mzcrm_db', MZCRM_VERSION);
}

add_action('plugins_loaded', function () {
	if (get_option('mzcrm_db') !== MZCRM_VERSION) {
		mzcrm_install_table();
	}
});

/**
 * Save a submission and send it to the CRM. With $later the visitor gets their answer first and the
 * send happens after the response is flushed, so a slow CRM never makes the form wait.
 * Returns true when the CRM accepted it (always false when deferred).
 */
function mzcrm_record(array $payload, $later = false) {
	global $wpdb;
	$wpdb->insert(mzcrm_table(), array(
		'created_at' => current_time('mysql'),
		'phone'      => $payload['phone'],
		'event'      => isset($payload['event']) ? $payload['event'] : 'lead',
		'form'       => isset($payload['form']) ? mb_substr($payload['form'], 0, 80) : '',
		'payload'    => wp_json_encode($payload, JSON_UNESCAPED_UNICODE),
	));
	$id = (int) $wpdb->insert_id;
	if ($later) {
		add_action('shutdown', function () use ($id) {
			if (function_exists('fastcgi_finish_request')) {
				fastcgi_finish_request();
			} elseif (function_exists('litespeed_finish_request')) {
				litespeed_finish_request();
			}
			mzcrm_send_row($id);
		});
		return false;
	}
	return mzcrm_send_row($id);
}

function mzcrm_send_row($id) {
	global $wpdb;
	$t = mzcrm_table();
	$row = $wpdb->get_row($wpdb->prepare("SELECT * FROM $t WHERE id = %d", $id));
	if (!$row || $row->status === 'sent') {
		return (bool) $row;
	}
	$o = mzcrm_opt();
	if (!$o['crm_url'] || !$o['crm_key']) {
		$wpdb->update($t, array('error' => 'آدرس یا کلید CRM تنظیم نشده'), array('id' => $id));
		return false;
	}
	$res = wp_remote_post($o['crm_url'], array(
		'timeout' => 8,
		'headers' => array('Content-Type' => 'application/json', 'X-CRM-Key' => $o['crm_key']),
		'body'    => $row->payload,
	));
	$code = is_wp_error($res) ? 0 : (int) wp_remote_retrieve_response_code($res);
	if ($code >= 200 && $code < 300) {
		$wpdb->update($t, array('status' => 'sent', 'tries' => $row->tries + 1, 'error' => ''), array('id' => $id));
		return true;
	}
	$err = is_wp_error($res) ? $res->get_error_message() : ('HTTP ' . $code . ' ' . mb_substr(wp_remote_retrieve_body($res), 0, 200));
	// 400 = the CRM rejected the data itself (bad phone); retrying will not help.
	$status = $code === 400 ? 'rejected' : 'pending';
	$wpdb->update($t, array('status' => $status, 'tries' => $row->tries + 1, 'error' => mb_substr($err, 0, 255)), array('id' => $id));
	return false;
}

add_action('mzcrm_retry', 'mzcrm_retry_pending');

function mzcrm_retry_pending() {
	global $wpdb;
	$t = mzcrm_table();
	$ids = $wpdb->get_col("SELECT id FROM $t WHERE status = 'pending' AND tries < 48 ORDER BY id LIMIT 100");
	foreach ($ids as $id) {
		mzcrm_send_row((int) $id);
	}
}

/**
 * The host's DNS resolver sometimes times out. Our CRM and app run on one known server, so their
 * hostnames are pinned to its IP (setting «IP سرور»); TLS still checks the real hostname.
 */
add_action('http_api_curl', function ($handle, $args, $url) {
	$ip = trim((string) mzcrm_opt('server_ip'));
	if (!$ip || !filter_var($ip, FILTER_VALIDATE_IP) || !defined('CURLOPT_RESOLVE')) {
		return;
	}
	$host = wp_parse_url($url, PHP_URL_HOST);
	$ours = array_filter(array(wp_parse_url(mzcrm_opt('crm_url'), PHP_URL_HOST), wp_parse_url(mzcrm_opt('app_url') ?: 'https://moshavere.momtazisho.ir', PHP_URL_HOST)));
	if ($host && in_array($host, $ours, true)) {
		$port = wp_parse_url($url, PHP_URL_PORT) ?: (strpos($url, 'https') === 0 ? 443 : 80);
		curl_setopt($handle, CURLOPT_RESOLVE, array($host . ':' . $port . ':' . $ip));
	}
}, 10, 3);

add_filter('cron_schedules', function ($s) {
	$s['mzcrm_15min'] = array('interval' => 15 * MINUTE_IN_SECONDS, 'display' => 'هر ۱۵ دقیقه');
	return $s;
});
add_action('init', function () {
	$next = wp_get_scheduled_event('mzcrm_retry');
	if (!$next || $next->schedule !== 'mzcrm_15min') {
		wp_clear_scheduled_hook('mzcrm_retry');
		wp_schedule_event(time() + 120, 'mzcrm_15min', 'mzcrm_retry');
	}
});
