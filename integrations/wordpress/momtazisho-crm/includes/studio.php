<?php
/**
 * «استودیو محتوا» at /studio: a phone-first page, like an app, where Momtaz and the team publish
 * articles, videos, top ranks and voice notes without the WordPress dashboard. Only signed-in users
 * who can edit posts get in; everything else (archives, single pages, home sections) is the theme's.
 */

if (!defined('ABSPATH')) {
	exit;
}

add_action('init', function () {
	add_rewrite_rule('^studio/?$', 'index.php?mz_studio=1', 'top');
});

add_filter('query_vars', function ($v) {
	$v[] = 'mz_studio';
	return $v;
});

// A shortcut in the top bar for anyone who can use it.
add_action('admin_bar_menu', function ($bar) {
	if (current_user_can('edit_posts')) {
		$bar->add_node(array('id' => 'mz-studio', 'title' => 'استودیو محتوا', 'href' => home_url('/studio/')));
	}
}, 80);

/** What can be published here, in the order the tiles appear. */
function mzs_types() {
	return array(
		'post'     => array('label' => 'مقاله', 'title' => 'عنوان مقاله', 'image' => 'عکس کاور', 'icon' => 'doc', 'tone' => '#2450a9', 'hint' => 'نوشته آموزشی برای مجله سایت'),
		'mz_video' => array('label' => 'ویدیو', 'title' => 'عنوان ویدیو', 'image' => 'عکس کاور (اختیاری)', 'icon' => 'video', 'tone' => '#e5484d', 'hint' => 'فیلم کوتاه، نکته مطالعه، انگیزشی'),
		'mz_rank'  => array('label' => 'رتبه برتر', 'title' => 'نام دانش‌آموز', 'image' => 'عکس یا کارنامه', 'icon' => 'star', 'tone' => '#f5a524', 'hint' => 'رتبه، قبولی و تجربه‌اش'),
		'mz_voice' => array('label' => 'ویس رضایت', 'title' => 'نام دانش‌آموز', 'image' => 'عکس کارنامه یا پیام رضایت (اختیاری)', 'icon' => 'mic', 'tone' => '#178a64', 'hint' => 'ضبط همین‌جا یا فایل صوتی'),
	);
}

/**
 * Extra fields per type, shown under title and image. Meta keys are the ones the theme already reads
 * (see mzcrm_fields_for); «excerpt» and «content» are the post's own excerpt and body.
 * type: text | area | body | media (file or link) | check
 */
function mzs_fields($type) {
	$f = array(
		'post'     => array(
			'content' => array('متن مقاله', 'body', 'هر پاراگراف را با یک خط خالی جدا کن. برای تیتر، خط را با ## شروع کن. برای پررنگ: **متن**'),
		),
		'mz_video' => array(
			'video'    => array('ویدیو', 'media', 'فایل را از گوشی انتخاب کن، یا لینک آپارات را بگذار.', 'video/*'),
			'content'  => array('توضیح زیر ویدیو (اختیاری)', 'area', ''),
			'featured' => array('در صفحه اول سایت هم نشان بده', 'check', ''),
		),
		'mz_rank'  => array(
			'rank'     => array('رتبه', 'text', 'مثلاً ۱۲ کشوری'),
			'year'     => array('سال کنکور', 'text', 'مثلاً ۱۴۰۴'),
			'field'    => array('رشته', 'text', 'تجربی / ریاضی / انسانی'),
			'uni'      => array('قبولی', 'text', 'مثلاً پزشکی تهران'),
			'excerpt'  => array('یک جمله درباره‌اش', 'text', 'زیر نامش نشان داده می‌شود'),
			'video'    => array('فیلم مصاحبه (اختیاری)', 'media', 'فایل یا لینک آپارات', 'video/*'),
			'hours'    => array('میانگین ساعت مطالعه روزانه', 'text', ''),
			'methods'  => array('روش مطالعه دروس', 'area', 'هر درس در یک خط، مثلاً «زیست: …»'),
			'mistake'  => array('بزرگ‌ترین اشتباهش', 'area', ''),
			'advice'   => array('توصیه‌اش به داوطلب‌ها', 'area', ''),
			'featured' => array('در صفحه اول سایت هم نشان بده', 'check', ''),
		),
		'mz_voice' => array(
			'audio'    => array('ویس', 'audio', ''),
			'grade'    => array('پایه و رشته', 'text', 'مثلاً دوازدهم تجربی'),
			'year'     => array('سال', 'text', 'مثلاً ۱۴۰۴'),
			'before'   => array('قبل از مشاوره', 'text', 'مثلاً «روزی ۲ ساعت مطالعه، بی‌نظم»'),
			'after'    => array('بعد از مشاوره', 'text', 'مثلاً «۸ ساعت مطالعه منظم»'),
			'excerpt'  => array('متن رضایت (اختیاری)', 'area', ''),
			'consent'  => array('صاحب ویس اجازه انتشار داده', 'check', 'بدون این تیک ویس در سایت نشان داده نمی‌شود.'),
			'featured' => array('در صفحه اول سایت هم نشان بده', 'check', ''),
		),
	);
	return isset($f[$type]) ? $f[$type] : array();
}

function mzs_url($args = array()) {
	return add_query_arg($args, home_url('/studio/'));
}

add_action('template_redirect', function () {
	if (!get_query_var('mz_studio')) {
		return;
	}
	nocache_headers();
	header('X-Robots-Tag: noindex, nofollow');
	if (!is_user_logged_in()) {
		auth_redirect(); // sends to the login page and back here
	}
	if (!current_user_can('edit_posts')) {
		wp_die('برای استفاده از استودیو، باید با حساب مدیر یا نویسنده سایت وارد شوید.', 'استودیو محتوا', array('response' => 403));
	}
	if ($_SERVER['REQUEST_METHOD'] === 'POST') { // phpcs:ignore
		mzs_handle_post();
		exit;
	}
	mzs_render();
	exit;
});

/** Saves a form or moves an item to the trash, then goes back with a message. */
function mzs_handle_post() {
	// A file bigger than PHP's post_max_size empties the whole request, nonce included.
	if (empty($_POST) && !empty($_SERVER['CONTENT_LENGTH'])) { // phpcs:ignore
		wp_die('فایل از حداکثر حجم مجاز سرور (' . esc_html(size_format(wp_max_upload_size())) . ') بزرگ‌تر است. برای ویدیوهای بزرگ، لینک آپارات بگذارید.', 'استودیو محتوا', array('response' => 413, 'back_link' => true));
	}
	if (!isset($_POST['mzs_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['mzs_nonce'])), 'mzs')) {
		wp_die('صفحه منقضی شده؛ برگردید و دوباره امتحان کنید.', 'استودیو محتوا', array('response' => 400, 'back_link' => true));
	}
	$do = isset($_POST['do']) ? sanitize_key($_POST['do']) : '';
	$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;

	if ($do === 'trash') {
		if ($id && current_user_can('delete_post', $id) && isset(mzs_types()[get_post_type($id)])) {
			wp_trash_post($id);
			wp_safe_redirect(mzs_url(array('msg' => 'trashed')));
		} else {
			wp_safe_redirect(mzs_url());
		}
		return;
	}

	$type = isset($_POST['type']) ? sanitize_key($_POST['type']) : '';
	$types = mzs_types();
	if (!isset($types[$type])) {
		wp_safe_redirect(mzs_url());
		return;
	}
	if ($id && (get_post_type($id) !== $type || !current_user_can('edit_post', $id))) {
		wp_die('اجازه ویرایش این مورد را ندارید.', 'استودیو محتوا', array('response' => 403));
	}
	$title = isset($_POST['title']) ? sanitize_text_field(wp_unslash($_POST['title'])) : '';
	if ($title === '') {
		wp_safe_redirect(mzs_url(array('v' => 'edit', 'type' => $type, 'id' => $id, 'msg' => 'notitle')));
		return;
	}
	$publish = isset($_POST['publish']) && $_POST['publish'] === '1';
	$status = $publish ? (current_user_can('publish_posts') ? 'publish' : 'pending') : 'draft';
	$data = array('post_type' => $type, 'post_title' => $title, 'post_status' => $status);
	$fields = mzs_fields($type);
	$body_locked = $id && has_blocks(get_post_field('post_content', $id));
	foreach ($fields as $k => $d) {
		if ($k === 'excerpt') {
			$data['post_excerpt'] = sanitize_textarea_field(wp_unslash(isset($_POST['f_excerpt']) ? $_POST['f_excerpt'] : ''));
		} elseif ($k === 'content' && !$body_locked) {
			$raw = (string) wp_unslash(isset($_POST['f_content']) ? $_POST['f_content'] : '');
			$data['post_content'] = $d[1] === 'body' ? mzs_text_to_html($raw) : wp_kses_post($raw);
		}
	}
	if ($id) {
		$data['ID'] = $id;
		$res = wp_update_post(wp_slash($data), true);
	} else {
		$res = wp_insert_post(wp_slash($data), true);
	}
	if (is_wp_error($res)) {
		wp_die(esc_html($res->get_error_message()), 'استودیو محتوا', array('back_link' => true));
	}
	$id = (int) $res;
	$errors = array();

	foreach ($fields as $k => $d) {
		if ($k === 'excerpt' || $k === 'content') {
			continue;
		}
		$kind = $d[1];
		if ($kind === 'check') {
			update_post_meta($id, '_mz_' . $k, empty($_POST['f_' . $k]) ? '' : '1');
		} elseif ($kind === 'media' || $kind === 'audio') {
			$url = isset($_POST['f_' . $k]) ? esc_url_raw(trim(wp_unslash($_POST['f_' . $k]))) : '';
			if (!empty($_FILES['u_' . $k]['name'])) {
				$up = mzs_upload('u_' . $k, $id, $kind === 'audio' ? 'audio' : 'video');
				if (is_wp_error($up)) {
					$errors[] = $up->get_error_message();
				} else {
					$url = wp_get_attachment_url($up);
				}
			}
			update_post_meta($id, '_mz_' . $k, $url);
		} elseif ($kind === 'area') {
			update_post_meta($id, '_mz_' . $k, sanitize_textarea_field(wp_unslash(isset($_POST['f_' . $k]) ? $_POST['f_' . $k] : '')));
		} else {
			update_post_meta($id, '_mz_' . $k, sanitize_text_field(wp_unslash(isset($_POST['f_' . $k]) ? $_POST['f_' . $k] : '')));
		}
	}

	if (!empty($_FILES['u_image']['name'])) {
		$img = mzs_upload('u_image', $id, 'image');
		if (is_wp_error($img)) {
			$errors[] = $img->get_error_message();
		} else {
			set_post_thumbnail($id, $img);
		}
	} elseif (!empty($_POST['drop_image'])) {
		delete_post_thumbnail($id);
	}

	$terms = isset($_POST['problems']) ? array_map('intval', (array) $_POST['problems']) : array();
	if (is_object_in_taxonomy($type, 'mz_problem')) {
		wp_set_object_terms($id, $terms, 'mz_problem');
	}
	if ($type === 'post') {
		$cat = isset($_POST['cat']) ? (int) $_POST['cat'] : 0;
		if ($cat) {
			wp_set_post_categories($id, array($cat));
		}
	}

	$args = array('v' => 'edit', 'type' => $type, 'id' => $id, 'msg' => $status === 'publish' ? 'published' : ($status === 'pending' ? 'pending' : 'saved'));
	if ($errors) {
		$args['msg'] = 'uploadfail';
		set_transient('mzs_err_' . get_current_user_id(), implode(' — ', $errors), 300);
	}
	wp_safe_redirect(mzs_url($args));
}

/**
 * Uploads one file to the media library. Phone recordings and videos often come as .webm/.m4a/.mp4
 * whose detected type (audio vs video) differs from what the extension says; for this upload only,
 * any audio/video file with a known media extension is accepted as what it really is.
 */
function mzs_upload($field, $post_id, $kind) {
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$f = $_FILES[$field]; // phpcs:ignore
	if (!empty($f['error'])) {
		return new WP_Error('upload', $f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE
			? 'فایل از حداکثر حجم مجاز سرور بزرگ‌تر است (' . size_format(wp_max_upload_size()) . '). برای ویدیوهای بزرگ لینک آپارات بگذارید.'
			: 'آپلود فایل کامل نشد؛ دوباره امتحان کنید.');
	}
	$allowed = array(
		'image' => array('jpg', 'jpeg', 'png', 'webp', 'gif', 'heic'),
		'video' => array('mp4', 'm4v', 'mov', 'webm', '3gp'),
		'audio' => array('mp3', 'm4a', 'aac', 'ogg', 'oga', 'opus', 'wav', 'webm', 'mp4', 'amr', '3gp'),
	);
	$ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
	if (!in_array($ext, $allowed[$kind], true)) {
		return new WP_Error('upload', 'این نوع فایل پذیرفته نیست (' . $ext . ').');
	}
	$media_mimes = array(
		'webm' => 'video/webm', 'm4a' => 'audio/mp4', 'aac' => 'audio/aac', 'ogg' => 'audio/ogg', 'oga' => 'audio/ogg',
		'opus' => 'audio/ogg', 'wav' => 'audio/wav', 'mp3' => 'audio/mpeg', 'mp4' => 'video/mp4', 'm4v' => 'video/mp4',
		'mov' => 'video/quicktime', '3gp' => 'video/3gpp', 'amr' => 'audio/amr',
	);
	$fix = function ($data, $file, $filename) use ($media_mimes) {
		$e = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
		if (empty($data['type']) && isset($media_mimes[$e]) && function_exists('finfo_open')) {
			$fi = finfo_open(FILEINFO_MIME_TYPE);
			$real = $fi ? (string) finfo_file($fi, $file) : '';
			if (preg_match('~^(audio|video)/~', $real)) {
				$data = array('ext' => $e, 'type' => $real, 'proper_filename' => false);
			}
		}
		return $data;
	};
	$mimes = function ($m) use ($media_mimes) {
		foreach ($media_mimes as $e => $t) {
			$m[$e] = isset($m[$e]) ? $m[$e] : $t;
		}
		$m['amr'] = 'audio/amr';
		return $m;
	};
	add_filter('wp_check_filetype_and_ext', $fix, 99, 3);
	add_filter('upload_mimes', $mimes, 99);
	$id = media_handle_upload($field, $post_id);
	remove_filter('wp_check_filetype_and_ext', $fix, 99);
	remove_filter('upload_mimes', $mimes, 99);
	if (is_wp_error($id)) {
		return new WP_Error('upload', 'آپلود نشد: ' . $id->get_error_message());
	}
	return $id;
}

/** The studio's plain-text body: blank line = new paragraph, «## » = heading, **x** = bold. */
function mzs_text_to_html($text) {
	$text = str_replace("\r\n", "\n", trim($text));
	$out = array();
	foreach (preg_split("/\n{2,}/", $text) as $block) {
		$block = trim($block);
		if ($block === '') {
			continue;
		}
		$lines = explode("\n", $block);
		$para = array();
		foreach ($lines as $line) {
			if (preg_match('/^#{2,3}\s*(.+)$/u', trim($line), $m)) {
				if ($para) {
					$out[] = '<p>' . implode("<br>\n", $para) . '</p>';
					$para = array();
				}
				$out[] = '<h2>' . esc_html($m[1]) . '</h2>';
			} else {
				$para[] = esc_html($line);
			}
		}
		if ($para) {
			$out[] = '<p>' . implode("<br>\n", $para) . '</p>';
		}
	}
	$html = implode("\n\n", $out);
	return preg_replace('/\*\*(.+?)\*\*/u', '<strong>$1</strong>', $html);
}

/** The reverse, so an article written here opens as the same plain text. */
function mzs_html_to_text($html) {
	$t = preg_replace('~<h[23][^>]*>(.*?)</h[23]>~su', "## $1\n\n", $html);
	$t = preg_replace('~<strong>(.*?)</strong>~su', '**$1**', $t);
	$t = preg_replace('~<br\s*/?>\s*~i', "\n", $t);
	$t = preg_replace('~</p>\s*~i', "\n\n", $t);
	$t = preg_replace('~<p[^>]*>~i', '', $t);
	$t = html_entity_decode(wp_strip_all_tags($t, false), ENT_QUOTES, 'UTF-8');
	return trim(preg_replace("/\n{3,}/", "\n\n", str_replace("\r", '', $t)));
}

/** «۱۴ آذر» for a Unix time, in Tehran time (the site's dates show Gregorian months otherwise). */
function mzs_jdate($ts) {
	list($gy, $gm, $gd) = array_map('intval', explode('-', wp_date('Y-m-d', $ts)));
	$g_d_m = array(0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334);
	$gy2 = $gm > 2 ? $gy + 1 : $gy;
	$days = 355666 + 365 * $gy + intdiv($gy2 + 3, 4) - intdiv($gy2 + 99, 100) + intdiv($gy2 + 399, 400) + $gd + $g_d_m[$gm - 1];
	$jy = -1595 + 33 * intdiv($days, 12053);
	$days %= 12053;
	$jy += 4 * intdiv($days, 1461);
	$days %= 1461;
	if ($days > 365) {
		$jy += intdiv($days - 1, 365);
		$days = ($days - 1) % 365;
	}
	$jm = $days < 186 ? 1 + intdiv($days, 31) : 7 + intdiv($days - 186, 30);
	$jd = 1 + ($days < 186 ? $days % 31 : ($days - 186) % 30);
	$months = array('فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور', 'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند');
	return strtr($jd . ' ' . $months[$jm - 1], array('0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹'));
}

function mzs_icon($n) {
	$p = array(
		'doc'   => '<path d="M7 3h7l5 5v13H7z"/><path d="M14 3v5h5M10 13h6M10 17h6"/>',
		'video' => '<rect x="3" y="6" width="13" height="12" rx="2"/><path d="m16 10 5-3v10l-5-3"/>',
		'star'  => '<path d="m12 3 2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9L12 3Z"/>',
		'mic'   => '<rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3"/>',
		'back'  => '<path d="m9 6 6 6-6 6"/>',
		'next'  => '<path d="m15 6-6 6 6 6"/>',
		'eye'   => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>',
		'trash' => '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/>',
		'home'  => '<path d="M3 11 12 4l9 7M5 10v10h14V10"/>',
		'plus'  => '<path d="M12 5v14M5 12h14"/>',
		'stop'  => '<rect x="6" y="6" width="12" height="12" rx="2"/>',
		'gear'  => '<circle cx="12" cy="12" r="3"/><path d="M19 12a7 7 0 0 0-.1-1.2l2-1.6-2-3.4-2.4 1a7 7 0 0 0-2-1.2L14 3h-4l-.5 2.6a7 7 0 0 0-2 1.2l-2.4-1-2 3.4 2 1.6A7 7 0 0 0 5 12c0 .4 0 .8.1 1.2l-2 1.6 2 3.4 2.4-1a7 7 0 0 0 2 1.2L10 21h4l.5-2.6a7 7 0 0 0 2-1.2l2.4 1 2-3.4-2-1.6c.1-.4.1-.8.1-1.2Z"/>',
	);
	return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . (isset($p[$n]) ? $p[$n] : '') . '</svg>';
}

function mzs_render() {
	$v = isset($_GET['v']) ? sanitize_key($_GET['v']) : ''; // phpcs:ignore
	$type = isset($_GET['type']) ? sanitize_key($_GET['type']) : ''; // phpcs:ignore
	$id = isset($_GET['id']) ? (int) $_GET['id'] : 0; // phpcs:ignore
	$types = mzs_types();
	if ($v === 'edit' && $id) {
		$type = get_post_type($id);
		if (!isset($types[$type]) || !current_user_can('edit_post', $id)) {
			$v = '';
		}
	}
	if ($v === 'edit' && !isset($types[$type])) {
		$v = '';
	}
	$font = get_template_directory_uri() . '/assets/fonts/vazirmatn-arabic.woff2';
	$icon = get_site_icon_url(192);
	?><!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#0b1f4d">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="استودیو ممتازی‌شو">
<?php if ($icon) : ?><link rel="apple-touch-icon" href="<?php echo esc_url($icon); ?>"><link rel="icon" href="<?php echo esc_url($icon); ?>"><?php endif; ?>
<title>استودیو محتوا — <?php bloginfo('name'); ?></title>
<style>
@font-face { font-family: "Vazirmatn"; font-weight: 100 900; font-display: swap; src: url("<?php echo esc_url($font); ?>") format("woff2"); }
:root { --navy:#0b1f4d; --brand:#178a64; --ink:#0f1f2e; --muted:#5a6b7b; --line:#e2eaee; --canvas:#f3f6fa; --card:#fff; --rose:#e5484d; }
* { box-sizing: border-box; }
body { margin:0; font-family:"Vazirmatn",system-ui,sans-serif; background:var(--canvas); color:var(--ink); font-size:16px; line-height:1.8; -webkit-font-smoothing:antialiased; padding-bottom:calc(110px + env(safe-area-inset-bottom)); }
a { color:inherit; text-decoration:none; }
svg { width:22px; height:22px; flex:none; }
.top { position:sticky; top:0; z-index:5; background:var(--navy); color:#fff; padding:calc(12px + env(safe-area-inset-top)) 16px 12px; display:flex; align-items:center; gap:12px; }
.top h1 { font-size:17px; margin:0; font-weight:800; flex:1; }
.top a { display:inline-flex; align-items:center; justify-content:center; width:44px; height:44px; border-radius:12px; background:rgba(255,255,255,.1); }
.wrap { max-width:640px; margin:0 auto; padding:16px; }
.hello { color:var(--muted); margin:4px 2px 14px; font-size:15px; }
.tiles { display:grid; grid-template-columns:1fr 1fr; gap:12px; }
.tile { background:var(--card); border-radius:20px; padding:16px; min-height:132px; display:flex; flex-direction:column; gap:8px; box-shadow:0 1px 2px rgba(15,31,46,.05),0 6px 18px rgba(15,31,46,.06); transition:transform .15s; }
.tile:active { transform:scale(.97); }
.tile .ic { width:46px; height:46px; border-radius:14px; display:grid; place-items:center; color:#fff; }
.tile b { font-size:17px; } .tile span { font-size:13px; color:var(--muted); line-height:1.6; }
h2.sec { font-size:16px; margin:26px 2px 10px; }
.list { background:var(--card); border-radius:18px; overflow:hidden; box-shadow:0 1px 2px rgba(15,31,46,.05); }
.row { display:flex; align-items:center; gap:10px; padding:12px 14px; border-bottom:1px solid var(--line); min-height:64px; }
.row:last-child { border-bottom:0; }
.row .dot { width:38px; height:38px; border-radius:12px; display:grid; place-items:center; color:#fff; flex:none; }
.row .dot svg { width:19px; height:19px; }
.row .t { flex:1; min-width:0; }
.row .t b { display:block; font-size:15px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; font-weight:700; }
.row .t small { color:var(--muted); font-size:12.5px; }
.badge { font-size:11.5px; padding:1px 8px; border-radius:99px; background:#fff4dc; color:#8a5a00; margin-inline-start:6px; }
.empty { padding:24px; text-align:center; color:var(--muted); }
.msg { border-radius:14px; padding:12px 14px; margin-bottom:14px; font-size:14.5px; background:#e3f4ec; color:#0a4d37; }
.msg.err { background:#fde8e8; color:#8a1c1f; }
.msg a { text-decoration:underline; font-weight:700; }
form .card { background:var(--card); border-radius:18px; padding:16px; margin-bottom:12px; box-shadow:0 1px 2px rgba(15,31,46,.05); }
label.l { display:block; font-weight:700; font-size:14.5px; margin:0 0 6px; }
.help { color:var(--muted); font-size:12.5px; margin:6px 2px 0; line-height:1.6; }
.f { margin-bottom:16px; } .f:last-child { margin-bottom:0; }
input[type=text], input[type=url], textarea, select { width:100%; border:1.5px solid var(--line); border-radius:12px; padding:11px 12px; font:inherit; font-size:16px; background:#fbfdfe; color:var(--ink); }
input:focus, textarea:focus, select:focus { outline:none; border-color:var(--brand); background:#fff; }
textarea { min-height:110px; resize:vertical; line-height:1.9; }
textarea.body { min-height:340px; }
.pick { display:flex; align-items:center; gap:10px; border:1.5px dashed #c5d3dc; border-radius:14px; padding:12px; cursor:pointer; min-height:56px; background:#fbfdfe; }
.pick input { position:absolute; opacity:0; width:1px; height:1px; }
.pick .nm { flex:1; font-size:14px; color:var(--muted); overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.pick b { background:var(--navy); color:#fff; border-radius:10px; padding:6px 12px; font-size:13.5px; font-weight:700; white-space:nowrap; }
.thumb { width:100%; max-height:220px; object-fit:cover; border-radius:12px; margin-bottom:8px; display:block; }
.or { text-align:center; color:var(--muted); font-size:12.5px; margin:8px 0; }
.chk { display:flex; gap:10px; align-items:flex-start; font-size:15px; padding:4px 0; cursor:pointer; }
.chk input { width:22px; height:22px; margin-top:4px; accent-color:var(--brand); flex:none; }
.chips { display:flex; flex-wrap:wrap; gap:8px; }
.chips label { position:relative; }
.chips input { position:absolute; opacity:0; }
.chips span { display:inline-block; border:1.5px solid var(--line); border-radius:99px; padding:6px 14px; font-size:14px; cursor:pointer; background:#fff; }
.chips input:checked + span { background:var(--brand); border-color:var(--brand); color:#fff; }
.chips input:focus-visible + span { outline:3px solid #9fd8c1; }
.rec { display:flex; gap:10px; align-items:center; }
.rec button { display:inline-flex; align-items:center; gap:8px; border:0; border-radius:14px; padding:12px 18px; font:inherit; font-weight:800; color:#fff; background:var(--rose); min-height:52px; cursor:pointer; }
.rec button.on { background:var(--navy); }
.rec time { font-variant-numeric:tabular-nums; font-weight:700; color:var(--muted); }
audio, video { width:100%; margin-top:10px; border-radius:12px; }
.bar { position:fixed; bottom:0; inset-inline:0; background:rgba(255,255,255,.96); backdrop-filter:blur(8px); border-top:1px solid var(--line); padding:12px 16px calc(12px + env(safe-area-inset-bottom)); display:flex; gap:10px; z-index:6; }
.bar .in { max-width:640px; margin:0 auto; display:flex; gap:10px; width:100%; }
.btn { flex:1; border:0; border-radius:14px; min-height:52px; font:inherit; font-size:16px; font-weight:800; cursor:pointer; display:inline-flex; align-items:center; justify-content:center; gap:8px; }
.btn.pri { background:var(--brand); color:#fff; flex:1.6; }
.btn.sec { background:#e9eef3; color:var(--ink); }
.btn:disabled { opacity:.5; }
.danger { display:flex; align-items:center; justify-content:center; gap:8px; width:100%; margin-top:6px; border:0; background:none; color:var(--rose); font:inherit; font-weight:700; padding:12px; cursor:pointer; }
.links { display:flex; gap:8px; margin-top:6px; }
.links a { flex:1; display:flex; align-items:center; justify-content:center; gap:6px; background:var(--card); border-radius:14px; padding:12px; font-size:14px; font-weight:700; color:var(--navy); box-shadow:0 1px 2px rgba(15,31,46,.05); }
.links svg { width:18px; height:18px; }
.over { position:fixed; inset:0; background:rgba(11,31,77,.72); display:none; align-items:center; justify-content:center; z-index:9; color:#fff; padding:24px; text-align:center; }
.over.on { display:flex; }
.over .box { width:100%; max-width:320px; }
.over .pr { height:10px; background:rgba(255,255,255,.2); border-radius:99px; overflow:hidden; margin:14px 0 8px; }
.over .pr i { display:block; height:100%; width:0; background:#4ade80; transition:width .2s; }
@media (prefers-reduced-motion: reduce) { * { transition:none !important; } }
</style>
</head>
<body>
<?php
	if ($v === 'edit') {
		mzs_render_form($type, $id);
	} else {
		mzs_render_home();
	}
	?>
<div class="over" id="over" role="status" aria-live="polite"><div class="box"><b id="over-t">در حال ذخیره…</b><div class="pr"><i id="over-p"></i></div><small id="over-n">لطفاً صفحه را نبندید</small></div></div>
</body>
</html>
	<?php
}

function mzs_flash() {
	$m = isset($_GET['msg']) ? sanitize_key($_GET['msg']) : ''; // phpcs:ignore
	$map = array(
		'published' => 'منتشر شد و در سایت دیده می‌شود.',
		'saved'     => 'به صورت پیش‌نویس ذخیره شد؛ هنوز در سایت نیست.',
		'pending'   => 'ذخیره شد و منتظر تأیید مدیر است.',
		'trashed'   => 'به سطل زباله رفت. از پیشخوان وردپرس قابل برگرداندن است.',
		'notitle'   => 'عنوان را بنویسید.',
	);
	if ($m === 'uploadfail') {
		$e = get_transient('mzs_err_' . get_current_user_id());
		delete_transient('mzs_err_' . get_current_user_id());
		echo '<div class="msg err" role="alert">بقیه چیزها ذخیره شد، ولی فایل آپلود نشد: ' . esc_html((string) $e) . '</div>';
	} elseif (isset($map[$m])) {
		echo '<div class="msg' . ($m === 'notitle' ? ' err' : '') . '" role="status">' . esc_html($map[$m]) . '</div>';
	}
}

function mzs_render_home() {
	$types = mzs_types();
	$u = wp_get_current_user();
	$recent = get_posts(array(
		'post_type'      => array_keys($types),
		'post_status'    => array('publish', 'draft', 'pending', 'future'),
		'posts_per_page' => 25,
		'orderby'        => 'modified',
		'perm'           => 'editable',
	));
	?>
	<header class="top"><h1>استودیو محتوا</h1><a href="<?php echo esc_url(home_url('/')); ?>" aria-label="رفتن به سایت"><?php echo mzs_icon('home'); // phpcs:ignore ?></a></header>
	<main class="wrap">
		<?php mzs_flash(); ?>
		<p class="hello">سلام <?php echo esc_html($u->display_name); ?>؛ چی می‌خوای منتشر کنی؟</p>
		<div class="tiles">
			<?php foreach ($types as $k => $t) : ?>
				<a class="tile" href="<?php echo esc_url(mzs_url(array('v' => 'edit', 'type' => $k))); ?>">
					<span class="ic" style="background:<?php echo esc_attr($t['tone']); ?>"><?php echo mzs_icon($t['icon']); // phpcs:ignore ?></span>
					<b><?php echo esc_html($t['label']); ?> جدید</b>
					<span><?php echo esc_html($t['hint']); ?></span>
				</a>
			<?php endforeach; ?>
		</div>
		<h2 class="sec">آخرین‌ها</h2>
		<div class="list">
			<?php if (!$recent) : ?><div class="empty">هنوز چیزی منتشر نکردی.</div><?php endif; ?>
			<?php foreach ($recent as $p) : $t = $types[$p->post_type]; ?>
				<a class="row" href="<?php echo esc_url(mzs_url(array('v' => 'edit', 'id' => $p->ID))); ?>">
					<span class="dot" style="background:<?php echo esc_attr($t['tone']); ?>"><?php echo mzs_icon($t['icon']); // phpcs:ignore ?></span>
					<span class="t"><b><?php echo esc_html(get_the_title($p) ?: '(بدون عنوان)'); ?></b>
						<small><?php echo esc_html($t['label'] . ' · ' . mzs_jdate(strtotime($p->post_modified_gmt . ' UTC'))); ?></small>
						<?php if ($p->post_status !== 'publish') : ?><span class="badge"><?php echo $p->post_status === 'pending' ? 'منتظر تأیید' : 'پیش‌نویس'; ?></span><?php endif; ?>
						<?php if ($p->post_type === 'mz_voice' && !mzcrm_meta($p->ID, 'consent')) : ?><span class="badge">بدون اجازه انتشار</span><?php endif; ?>
					</span>
					<?php echo mzs_icon('next'); // phpcs:ignore ?>
				</a>
			<?php endforeach; ?>
		</div>
		<div class="links">
			<a href="<?php echo esc_url(admin_url()); ?>"><?php echo mzs_icon('gear'); // phpcs:ignore ?> پیشخوان کامل</a>
			<a href="<?php echo esc_url(home_url('/')); ?>"><?php echo mzs_icon('eye'); // phpcs:ignore ?> دیدن سایت</a>
		</div>
	</main>
	<?php
}

function mzs_render_form($type, $id) {
	$t = mzs_types()[$type];
	$p = $id ? get_post($id) : null;
	$fields = mzs_fields($type);
	$locked = $p && has_blocks($p->post_content);
	$max = size_format(wp_max_upload_size());
	?>
	<header class="top"><a href="<?php echo esc_url(mzs_url()); ?>" aria-label="بازگشت"><?php echo mzs_icon('back'); // phpcs:ignore ?></a><h1><?php echo esc_html(($p ? 'ویرایش ' : '') . $t['label'] . ($p ? '' : ' جدید')); ?></h1>
		<?php if ($p && $p->post_status === 'publish') : ?><a href="<?php echo esc_url(get_permalink($p)); ?>" aria-label="دیدن در سایت"><?php echo mzs_icon('eye'); // phpcs:ignore ?></a><?php endif; ?>
	</header>
	<main class="wrap">
		<?php mzs_flash(); ?>
		<?php if ($p && $p->post_status === 'publish') : ?><div class="msg">در سایت: <a href="<?php echo esc_url(get_permalink($p)); ?>">دیدن صفحه</a></div><?php endif; ?>
		<form id="mzs-form" method="post" enctype="multipart/form-data" action="<?php echo esc_url(mzs_url()); ?>">
			<?php wp_nonce_field('mzs', 'mzs_nonce'); ?>
			<input type="hidden" name="type" value="<?php echo esc_attr($type); ?>">
			<input type="hidden" name="id" value="<?php echo (int) $id; ?>">
			<input type="hidden" name="publish" id="mzs-publish" value="1">
			<div class="card">
				<div class="f"><label class="l" for="title"><?php echo esc_html($t['title']); ?></label>
					<input type="text" id="title" name="title" required value="<?php echo esc_attr($p ? $p->post_title : ''); ?>"></div>
				<div class="f"><label class="l" for="u_image"><?php echo esc_html($t['image']); ?></label>
					<?php if ($p && has_post_thumbnail($p)) : ?><img class="thumb" src="<?php echo esc_url(get_the_post_thumbnail_url($p, 'medium_large')); ?>" alt=""><?php endif; ?>
					<label class="pick"><input type="file" id="u_image" name="u_image" accept="image/*"><span class="nm"><?php echo $p && has_post_thumbnail($p) ? 'برای عوض کردن، عکس تازه انتخاب کن' : 'عکسی انتخاب نشده'; ?></span><b>انتخاب عکس</b></label>
					<?php if ($p && has_post_thumbnail($p) && $type !== 'post') : ?><label class="chk"><input type="checkbox" name="drop_image" value="1"> عکس را بردار</label><?php endif; ?>
				</div>
			</div>
			<div class="card">
				<?php foreach ($fields as $k => $d) :
					$label = $d[0];
					$kind = $d[1];
					$help = $d[2];
					$val = '';
					if ($p) {
						$val = $k === 'excerpt' ? $p->post_excerpt : ($k === 'content' ? $p->post_content : mzcrm_meta($p->ID, $k));
					}
					?>
					<div class="f">
					<?php if ($kind === 'check') : ?>
						<label class="chk"><input type="checkbox" name="f_<?php echo esc_attr($k); ?>" value="1" <?php checked($val, '1'); ?>> <span><?php echo esc_html($label); ?></span></label>
					<?php elseif ($kind === 'body') : ?>
						<label class="l" for="f_content"><?php echo esc_html($label); ?></label>
						<?php if ($locked) : ?>
							<p class="help">متن این مطلب با ویرایشگر کامل وردپرس ساخته شده؛ برای تغییر متن <a href="<?php echo esc_url(get_edit_post_link($p->ID, 'raw')); ?>" style="text-decoration:underline">از پیشخوان ویرایش کن</a>. بقیه موارد همین‌جا ذخیره می‌شود.</p>
						<?php else : ?>
							<textarea class="body" id="f_content" name="f_content" placeholder="متن مقاله را اینجا بنویس یا بچسبان…"><?php echo esc_textarea($p ? mzs_html_to_text($val) : ''); ?></textarea>
						<?php endif; ?>
					<?php elseif ($kind === 'area') : ?>
						<label class="l" for="f_<?php echo esc_attr($k); ?>"><?php echo esc_html($label); ?></label>
						<textarea id="f_<?php echo esc_attr($k); ?>" name="f_<?php echo esc_attr($k); ?>"><?php echo esc_textarea($k === 'content' ? wp_strip_all_tags((string) $val) : $val); ?></textarea>
					<?php elseif ($kind === 'media') : ?>
						<label class="l" for="u_<?php echo esc_attr($k); ?>"><?php echo esc_html($label); ?></label>
						<?php if ($val && !preg_match('~aparat\.com~', $val)) : ?><video controls preload="metadata" playsinline src="<?php echo esc_url($val); ?>"></video><?php endif; ?>
						<label class="pick"><input type="file" id="u_<?php echo esc_attr($k); ?>" name="u_<?php echo esc_attr($k); ?>" accept="<?php echo esc_attr($d[3]); ?>"><span class="nm"><?php echo $val ? 'برای عوض کردن، فایل تازه انتخاب کن' : 'فایلی انتخاب نشده'; ?></span><b>انتخاب فایل</b></label>
						<div class="or">یا لینک (آپارات یا فایل)</div>
						<input type="url" dir="ltr" name="f_<?php echo esc_attr($k); ?>" value="<?php echo esc_attr($val); ?>" placeholder="https://www.aparat.com/v/…">
						<p class="help"><?php echo esc_html($help . ' حداکثر حجم فایل: ' . $max . '.'); ?></p>
					<?php elseif ($kind === 'audio') : ?>
						<label class="l"><?php echo esc_html($label); ?></label>
						<?php if ($val) : ?><audio controls preload="none" src="<?php echo esc_url($val); ?>"></audio><?php endif; ?>
						<div class="rec" id="rec" hidden><button type="button" id="rec-b"><?php echo mzs_icon('mic'); // phpcs:ignore ?><span>ضبط ویس</span></button><time id="rec-t">۰:۰۰</time></div>
						<audio id="rec-a" controls hidden></audio>
						<div class="or">یا فایل صوتی (از تلگرام، واتساپ یا ضبط گوشی)</div>
						<label class="pick"><input type="file" id="u_audio" name="u_audio" accept="audio/*,.ogg,.opus,.m4a,.amr"><span class="nm"><?php echo $val ? 'برای عوض کردن، فایل تازه انتخاب کن' : 'فایلی انتخاب نشده'; ?></span><b>انتخاب فایل</b></label>
						<input type="hidden" name="f_audio" value="<?php echo esc_attr($val); ?>">
					<?php else : ?>
						<label class="l" for="f_<?php echo esc_attr($k); ?>"><?php echo esc_html($label); ?></label>
						<input type="text" id="f_<?php echo esc_attr($k); ?>" name="f_<?php echo esc_attr($k); ?>" value="<?php echo esc_attr($val); ?>">
					<?php endif; ?>
					<?php if ($help && $kind !== 'media') : ?><p class="help"><?php echo esc_html($help); ?></p><?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>
			<?php
			$cats = $type === 'post' ? get_categories(array('hide_empty' => false)) : array();
			$probs = is_object_in_taxonomy($type, 'mz_problem') ? get_terms(array('taxonomy' => 'mz_problem', 'hide_empty' => false)) : array();
			if ($cats || $probs) :
				?>
				<div class="card">
					<?php if ($cats) : $cur = $p ? wp_get_post_categories($p->ID) : array((int) get_option('default_category')); ?>
						<div class="f"><label class="l" for="cat">دسته</label><select id="cat" name="cat">
							<?php foreach ($cats as $c) : ?><option value="<?php echo (int) $c->term_id; ?>" <?php selected(in_array($c->term_id, $cur, true)); ?>><?php echo esc_html($c->name); ?></option><?php endforeach; ?>
						</select></div>
					<?php endif; ?>
					<?php if ($probs && !is_wp_error($probs)) : $cur = $p ? wp_get_object_terms($p->ID, 'mz_problem', array('fields' => 'ids')) : array(); ?>
						<div class="f"><span class="l">درباره کدام مشکل دانش‌آموز است؟ (اختیاری)</span><div class="chips">
							<?php foreach ($probs as $tm) : ?><label><input type="checkbox" name="problems[]" value="<?php echo (int) $tm->term_id; ?>" <?php checked(in_array($tm->term_id, (array) $cur, true)); ?>><span><?php echo esc_html($tm->name); ?></span></label><?php endforeach; ?>
						</div><p class="help">کمک می‌کند این مطلب کنار مطالب هم‌موضوع نشان داده شود.</p></div>
					<?php endif; ?>
				</div>
			<?php endif; ?>
			<div class="bar"><div class="in">
				<button type="submit" class="btn sec" data-publish="0">پیش‌نویس</button>
				<button type="submit" class="btn pri" data-publish="1"><?php echo $p && $p->post_status === 'publish' ? 'ذخیره تغییرات' : 'انتشار در سایت'; ?></button>
			</div></div>
		</form>
		<?php if ($p) : ?>
			<form method="post" action="<?php echo esc_url(mzs_url()); ?>" onsubmit="return confirm('این مورد به سطل زباله برود؟');">
				<?php wp_nonce_field('mzs', 'mzs_nonce'); ?>
				<input type="hidden" name="do" value="trash"><input type="hidden" name="id" value="<?php echo (int) $p->ID; ?>">
				<button class="danger" type="submit"><?php echo mzs_icon('trash'); // phpcs:ignore ?> حذف</button>
			</form>
		<?php endif; ?>
	</main>
	<script>
	(function () {
		var form = document.getElementById('mzs-form');
		var fa = function (n) { return String(n).replace(/\d/g, function (d) { return '۰۱۲۳۴۵۶۷۸۹'[d]; }); };
		// Show the chosen file's name, and a preview for images.
		form.querySelectorAll('.pick input[type=file]').forEach(function (inp) {
			inp.addEventListener('change', function () {
				var nm = inp.parentNode.querySelector('.nm');
				if (inp.files[0]) { nm.textContent = inp.files[0].name; nm.style.color = '#0f1f2e'; }
			});
		});
		form.querySelectorAll('button[data-publish]').forEach(function (b) {
			b.addEventListener('click', function () { document.getElementById('mzs-publish').value = b.dataset.publish; });
		});

		// Voice recording in the browser (where the phone allows it).
		var blob = null, ext = 'webm';
		var box = document.getElementById('rec');
		if (box && window.MediaRecorder && navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
			box.hidden = false;
			var btn = document.getElementById('rec-b'), tm = document.getElementById('rec-t'), au = document.getElementById('rec-a');
			var rec = null, chunks = [], t0 = 0, tick = null, stream = null;
			btn.addEventListener('click', function () {
				if (rec && rec.state === 'recording') { rec.stop(); return; }
				navigator.mediaDevices.getUserMedia({ audio: true }).then(function (s) {
					stream = s;
					var mime = ['audio/mp4', 'audio/webm;codecs=opus', 'audio/webm', 'audio/ogg'].filter(function (m) { return MediaRecorder.isTypeSupported(m); })[0] || '';
					rec = mime ? new MediaRecorder(s, { mimeType: mime }) : new MediaRecorder(s);
					ext = /mp4/.test(rec.mimeType) ? 'm4a' : (/ogg/.test(rec.mimeType) ? 'ogg' : 'webm');
					chunks = [];
					rec.ondataavailable = function (e) { if (e.data.size) chunks.push(e.data); };
					rec.onstop = function () {
						clearInterval(tick);
						stream.getTracks().forEach(function (tr) { tr.stop(); });
						blob = new Blob(chunks, { type: rec.mimeType || 'audio/webm' });
						au.src = URL.createObjectURL(blob); au.hidden = false;
						btn.classList.remove('on'); btn.querySelector('span').textContent = 'ضبط دوباره';
					};
					rec.start(1000);
					t0 = Date.now();
					tick = setInterval(function () { var s = Math.floor((Date.now() - t0) / 1000); tm.textContent = fa(Math.floor(s / 60) + ':' + ('0' + s % 60).slice(-2)); }, 500);
					btn.classList.add('on'); btn.querySelector('span').textContent = 'پایان ضبط';
				}).catch(function () { alert('اجازه میکروفون داده نشد. می‌توانید فایل صوتی را انتخاب کنید.'); });
			});
		}

		// Send with a progress bar (videos from a phone can be large); the server answers with a redirect.
		form.addEventListener('submit', function (e) {
			if (!form.querySelector('#title').value.trim()) { return; }
			e.preventDefault();
			var fd = new FormData(form);
			var file = form.querySelector('#u_audio');
			if (blob && !(file && file.files.length)) { fd.set('u_audio', blob, 'voice.' + ext); }
			var over = document.getElementById('over'), bar = document.getElementById('over-p'), txt = document.getElementById('over-t');
			over.classList.add('on');
			form.querySelectorAll('.bar button').forEach(function (b) { b.disabled = true; });
			var x = new XMLHttpRequest();
			x.open('POST', form.action);
			x.upload.onprogress = function (ev) {
				if (ev.lengthComputable) { var p = Math.round(ev.loaded / ev.total * 100); bar.style.width = p + '%'; txt.textContent = 'در حال آپلود… ' + fa(p) + '٪'; if (p >= 100) { txt.textContent = 'در حال ذخیره…'; } }
			};
			x.onload = function () {
				if (x.status >= 400) {
					over.classList.remove('on');
					form.querySelectorAll('.bar button').forEach(function (b) { b.disabled = false; });
					var d = document.createElement('div'); d.innerHTML = x.responseText;
					var m = d.querySelector('.wp-die-message, p');
					alert(m ? m.textContent.trim() : 'ذخیره نشد؛ دوباره امتحان کنید.');
					return;
				}
				location.href = x.responseURL || form.action;
			};
			x.onerror = function () {
				over.classList.remove('on');
				form.querySelectorAll('.bar button').forEach(function (b) { b.disabled = false; });
				alert('ارسال نشد؛ اینترنت را بررسی کنید و دوباره بزنید.');
			};
			x.send(fd);
		});
	})();
	</script>
	<?php
}
