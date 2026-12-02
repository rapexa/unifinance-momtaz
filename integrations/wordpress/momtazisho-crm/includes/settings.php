<?php
/**
 * Admin: «تنظیمات ← ممتازی‌شو CRM» (connection, form texts, popup, links) and a list of the last
 * submissions with their delivery status.
 */

if (!defined('ABSPATH')) {
	exit;
}

add_action('admin_menu', function () {
	add_options_page('ممتازی‌شو CRM', 'ممتازی‌شو CRM', 'manage_options', 'mzcrm', 'mzcrm_settings_page');
});

add_filter('plugin_action_links_' . plugin_basename(MZCRM_FILE), function ($links) {
	array_unshift($links, '<a href="' . esc_url(admin_url('options-general.php?page=mzcrm')) . '">تنظیمات</a>');
	return $links;
});

add_action('admin_init', function () {
	register_setting('mzcrm', MZCRM_OPT, array('sanitize_callback' => 'mzcrm_sanitize'));
});

function mzcrm_sanitize($in) {
	$old = mzcrm_opt();
	$out = mzcrm_defaults();
	$in = (array) $in;
	$out['crm_url'] = esc_url_raw(trim(isset($in['crm_url']) ? $in['crm_url'] : ''));
	$out['app_url'] = esc_url_raw(trim(isset($in['app_url']) && $in['app_url'] ? $in['app_url'] : 'https://moshavere.momtazisho.ir'));
	$ip = isset($in['server_ip']) ? trim(sanitize_text_field($in['server_ip'])) : '';
	$out['server_ip'] = filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '';
	// The key field is left empty on the form; an empty value keeps the saved key.
	$key = isset($in['crm_key']) ? trim(sanitize_text_field($in['crm_key'])) : '';
	$out['crm_key'] = $key !== '' ? $key : $old['crm_key'];
	$out['color'] = sanitize_hex_color(isset($in['color']) ? $in['color'] : '') ?: '#0b7d72';
	foreach (array('form_title', 'form_text', 'form_button', 'thanks', 'popup_title', 'popup_text', 'popup_button', 'popup_exclude') as $k) {
		$out[$k] = isset($in[$k]) ? sanitize_text_field($in[$k]) : '';
	}
	$out['popup_image'] = esc_url_raw(isset($in['popup_image']) ? $in['popup_image'] : '');
	$out['popup_on'] = empty($in['popup_on']) ? 0 : 1;
	$out['woo_on'] = empty($in['woo_on']) ? 0 : 1;
	$out['popup_delay'] = max(0, min(600, (int) (isset($in['popup_delay']) ? $in['popup_delay'] : 15)));
	$out['popup_days'] = max(1, min(90, (int) (isset($in['popup_days']) ? $in['popup_days'] : 3)));
	foreach (array_keys($out['links']) as $k) {
		$out['links'][$k] = esc_url_raw(isset($in['links'][$k]) ? trim($in['links'][$k]) : '');
	}
	return $out;
}

function mzcrm_status_label($s) {
	$map = array('sent' => 'رسید', 'pending' => 'در صف ارسال', 'rejected' => 'رد شد');
	return isset($map[$s]) ? $map[$s] : $s;
}

function mzcrm_settings_page() {
	if (!current_user_can('manage_options')) {
		return;
	}
	global $wpdb;
	$t = mzcrm_table();
	$notice = '';
	if (isset($_POST['mzcrm_action']) && check_admin_referer('mzcrm_tools')) {
		$action = sanitize_key(wp_unslash($_POST['mzcrm_action']));
		if ($action === 'retry') {
			mzcrm_retry_pending();
			$notice = 'درخواست‌های در صف دوباره فرستاده شدند.';
		} elseif ($action === 'test') {
			$o = mzcrm_opt();
			$res = wp_remote_post($o['crm_url'], array('timeout' => 8, 'headers' => array('Content-Type' => 'application/json', 'X-CRM-Key' => $o['crm_key']), 'body' => '{"phone":""}'));
			$code = is_wp_error($res) ? 0 : (int) wp_remote_retrieve_response_code($res);
			// An empty phone is rejected with 400 only after the key was accepted.
			$notice = $code === 400 ? 'اتصال برقرار است ✅' : ($code === 401 ? 'کلید اتصال اشتباه است ❌' : 'اتصال برقرار نشد ❌ ' . (is_wp_error($res) ? $res->get_error_message() : 'HTTP ' . $code));
			$app = wp_remote_get(rtrim($o['app_url'] ?: 'https://moshavere.momtazisho.ir', '/') . '/api/v1/packages', array('timeout' => 10));
			$acode = is_wp_error($app) ? 0 : (int) wp_remote_retrieve_response_code($app);
			$notice .= ' — اپ مشاوره: ' . ($acode === 200 ? 'وصل است ✅' : 'وصل نشد ❌ ' . (is_wp_error($app) ? $app->get_error_message() : 'HTTP ' . $acode));
			global $wpdb;
			$wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_mzcrm_app_%' OR option_name LIKE '_transient_timeout_mzcrm_app_%'");
		}
	}
	$o = mzcrm_opt();
	$rows = $wpdb->get_results("SELECT * FROM $t ORDER BY id DESC LIMIT 100");
	$pending = (int) $wpdb->get_var("SELECT COUNT(*) FROM $t WHERE status = 'pending'");
	$name = MZCRM_OPT;
	$f = function ($k, $label, $help = '') use ($o, $name) {
		echo '<tr><th scope="row"><label for="mz-' . esc_attr($k) . '">' . esc_html($label) . '</label></th><td><input class="regular-text" id="mz-' . esc_attr($k) . '" name="' . esc_attr($name . '[' . $k . ']') . '" value="' . esc_attr($o[$k]) . '">';
		if ($help) {
			echo '<p class="description">' . esc_html($help) . '</p>';
		}
		echo '</td></tr>';
	};
	?>
	<div class="wrap" dir="rtl">
		<h1>ممتازی‌شو CRM</h1>
		<?php if ($notice) : ?><div class="notice notice-info"><p><?php echo esc_html($notice); ?></p></div><?php endif; ?>

		<div class="card" style="max-width:820px">
			<h2>نحوه استفاده</h2>
			<ol style="line-height:2">
				<li>فرم را در هر صفحه با کد کوتاه <code>[momtazisho_lead_form]</code> بگذارید (در المنتور: ویجت «کد کوتاه»).</li>
				<li>برای لینک اینستاگرام و تلگرام: یک برگه بسازید و قالب آن را «ممتازی‌شو: صفحه دریافت مشاوره (بدون منو)» بگذارید.</li>
				<li>منبع را به آخر لینک اضافه کنید تا در گزارش‌ها جدا شود، مثلاً <code>?src=instagram</code> یا <code>?src=telegram&amp;campaign=yalda</code>.</li>
				<li>درخواست‌ها و قیف فروش در سیستم مالی، منوی «قیف فروش» دیده می‌شوند.</li>
			</ol>
		</div>

		<form method="post" action="options.php">
			<?php settings_fields('mzcrm'); ?>
			<h2>اتصال به سیستم مالی</h2>
			<table class="form-table" role="presentation">
				<?php $f('crm_url', 'آدرس CRM', 'از سیستم مالی ← قیف فروش ← تنظیمات ← اتصال سایت وردپرس'); ?>
				<?php $f('app_url', 'آدرس اپ مشاوره', 'طرح‌ها، متخصص‌ها و ویدئوها از اینجا خوانده می‌شوند'); ?>
				<?php $f('server_ip', 'IP سرور سیستم مالی و اپ', 'برای دور زدن کندی DNS هاست؛ اگر سرور عوض شد اینجا را هم عوض کنید یا خالی بگذارید'); ?>
				<tr><th scope="row"><label for="mz-key">کلید اتصال</label></th><td>
					<input class="regular-text" id="mz-key" type="password" autocomplete="new-password" name="<?php echo esc_attr($name); ?>[crm_key]" value="" placeholder="<?php echo defined('MZCRM_KEY') ? 'از فایل سرور خوانده می‌شود (mz-crm-key.php)' : ($o['crm_key'] ? 'ذخیره شده — برای تغییر، کلید تازه را بنویسید' : 'کلید را اینجا بچسبانید'); ?>" <?php disabled(defined('MZCRM_KEY')); ?>>
				</td></tr>
				<tr><th scope="row">خریدهای ووکامرس</th><td><label><input type="checkbox" name="<?php echo esc_attr($name); ?>[woo_on]" value="1" <?php checked($o['woo_on'], 1); ?>> سفارش پرداخت‌شده به «خرید موفق» در CRM برود</label></td></tr>
			</table>

			<h2>فرم دریافت مشاوره</h2>
			<table class="form-table" role="presentation">
				<?php
				$f('form_title', 'عنوان');
				$f('form_text', 'توضیح');
				$f('form_button', 'متن دکمه');
				$f('thanks', 'پیام بعد از ثبت');
				$f('color', 'رنگ دکمه', 'کد رنگ، مثلاً #0b7d72');
				?>
			</table>

			<h2>پاپ‌آپ</h2>
			<table class="form-table" role="presentation">
				<tr><th scope="row">نمایش پاپ‌آپ</th><td><label><input type="checkbox" name="<?php echo esc_attr($name); ?>[popup_on]" value="1" <?php checked($o['popup_on'], 1); ?>> روشن</label></td></tr>
				<?php
				$f('popup_delay', 'چند ثانیه بعد از ورود');
				$f('popup_days', 'اگر بست، تا چند روز دوباره نیاید');
				$f('popup_title', 'عنوان');
				$f('popup_text', 'متن');
				$f('popup_button', 'متن دکمه');
				$f('popup_image', 'آدرس تصویر (اختیاری)', 'اندازه پیشنهادی ۱۲۰۰×۶۰۰. از رسانه‌ها آدرس فایل را کپی کنید.');
				$f('popup_exclude', 'برگه‌هایی که پاپ‌آپ نیاید', 'نامک برگه‌ها، با ویرگول جدا شود');
				?>
				<tr><th scope="row"></th><td><p class="description">به کسی که شماره‌اش را ثبت کرده، پاپ‌آپ دیگر نشان داده نمی‌شود.</p></td></tr>
			</table>

			<h2>لینک‌ها (در صفحه دریافت مشاوره)</h2>
			<table class="form-table" role="presentation">
				<?php foreach (array('instagram' => 'اینستاگرام', 'telegram' => 'تلگرام', 'app' => 'اپ ممتازی‌شو', 'rismaan' => 'ریسمان') as $k => $label) : ?>
					<tr><th scope="row"><label for="mz-l-<?php echo esc_attr($k); ?>"><?php echo esc_html($label); ?></label></th>
						<td><input class="regular-text" dir="ltr" id="mz-l-<?php echo esc_attr($k); ?>" name="<?php echo esc_attr($name . '[links][' . $k . ']'); ?>" value="<?php echo esc_attr($o['links'][$k]); ?>"></td></tr>
				<?php endforeach; ?>
			</table>
			<?php submit_button('ذخیره تنظیمات'); ?>
		</form>

		<h2>آخرین درخواست‌ها</h2>
		<form method="post" style="margin-bottom:10px">
			<?php wp_nonce_field('mzcrm_tools'); ?>
			<button class="button" name="mzcrm_action" value="test">آزمایش اتصال</button>
			<button class="button" name="mzcrm_action" value="retry">ارسال دوباره صف (<?php echo (int) $pending; ?>)</button>
		</form>
		<table class="widefat striped">
			<thead><tr><th>زمان</th><th>شماره</th><th>فرم</th><th>نوع</th><th>وضعیت</th><th>خطا</th></tr></thead>
			<tbody>
			<?php if (!$rows) : ?><tr><td colspan="6">هنوز درخواستی ثبت نشده.</td></tr><?php endif; ?>
			<?php foreach ($rows as $r) : ?>
				<tr>
					<td><?php echo esc_html(date_i18n('Y/m/d H:i', strtotime($r->created_at))); ?></td>
					<td dir="ltr"><?php echo esc_html($r->phone); ?></td>
					<td><?php echo esc_html($r->form); ?></td>
					<td><?php echo $r->event === 'purchase' ? 'خرید' : 'درخواست'; ?></td>
					<td><?php echo esc_html(mzcrm_status_label($r->status)); ?></td>
					<td><?php echo esc_html($r->error); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php
}
