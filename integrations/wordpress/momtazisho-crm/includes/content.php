<?php
/**
 * Content the team edits in wp-admin without a developer:
 * - «رتبه‌های برتر» (mz_rank): one page per top student — video, interview, study method per subject, advice.
 * - «صدای دانش‌آموزان» (mz_voice): satisfaction voice notes, grouped by the student's original problem.
 * - «وبینارها» (mz_webinar): date, time, teacher, capacity, join link, recording; sign-up goes to the CRM.
 * - «ویدیوها» (mz_video): short clips (study tips, motivation, rank interviews) as an mp4 upload or an
 *   Aparat link, listed at /videos.
 * - taxonomy «مشکل دانش‌آموز» (mz_problem) shared by voices and articles, so an article about falling
 *   scores can show the voice of a student who had the same problem.
 * Kept in the plugin so the data survives any theme change.
 */

if (!defined('ABSPATH')) {
	exit;
}

add_action('init', function () {
	$common = array('public' => true, 'show_in_rest' => true, 'menu_position' => 21, 'has_archive' => true);
	register_post_type('mz_rank', $common + array(
		'labels'    => mzcrm_labels('رتبه برتر', 'رتبه‌های برتر'),
		'menu_icon' => 'dashicons-awards',
		'supports'  => array('title', 'editor', 'thumbnail', 'excerpt'),
		'rewrite'   => array('slug' => 'top', 'with_front' => false),
	));
	register_post_type('mz_voice', $common + array(
		'labels'    => mzcrm_labels('ویس رضایت', 'صدای دانش‌آموزان'),
		'menu_icon' => 'dashicons-microphone',
		'supports'  => array('title', 'excerpt', 'thumbnail', 'page-attributes'),
		'rewrite'   => array('slug' => 'voices', 'with_front' => false),
	));
	register_post_type('mz_webinar', $common + array(
		'labels'    => mzcrm_labels('وبینار', 'وبینارها'),
		'menu_icon' => 'dashicons-video-alt2',
		'supports'  => array('title', 'editor', 'thumbnail', 'excerpt'),
		'rewrite'   => array('slug' => 'webinar', 'with_front' => false),
	));
	register_post_type('mz_video', $common + array(
		'labels'    => mzcrm_labels('ویدیو', 'ویدیوها'),
		'menu_icon' => 'dashicons-format-video',
		'supports'  => array('title', 'editor', 'thumbnail', 'excerpt'),
		'rewrite'   => array('slug' => 'videos', 'with_front' => false),
	));
	register_taxonomy('mz_problem', array('post', 'mz_voice', 'mz_rank', 'mz_video'), array(
		'labels'            => array('name' => 'مشکل دانش‌آموز', 'singular_name' => 'مشکل', 'add_new_item' => 'افزودن مشکل'),
		'hierarchical'      => true,
		'show_in_rest'      => true,
		'show_admin_column' => true,
		'rewrite'           => array('slug' => 'problem'),
	));
	register_taxonomy('mz_audience', array('post', 'mz_webinar'), array(
		'labels'            => array('name' => 'مخاطب', 'singular_name' => 'مخاطب'),
		'hierarchical'      => true,
		'show_in_rest'      => true,
		'show_admin_column' => true,
		'rewrite'           => array('slug' => 'for'),
	));
	// Standard image sizes from Momtaz's brief; WordPress crops uploads to these automatically.
	add_image_size('mz-hero-desktop', 1440, 480, true);
	add_image_size('mz-square', 1080, 1080, true);
	add_image_size('mz-article', 1200, 675, true);
	add_image_size('mz-course', 1280, 720, true);
	add_image_size('mz-webinar', 1080, 1350, true);
	add_image_size('mz-share', 1200, 630, true);
});

// Seed problem/audience terms and refresh permalinks once per content version (also after a zip update,
// which does not run the activation hook).
add_action('init', function () {
	if (get_option('mzcrm_content_ver') === '3') {
		return;
	}
	// Momtaz's Telegram and Instagram pages, unless someone already set other addresses.
	$o = get_option(MZCRM_OPT);
	if (is_array($o)) {
		$links = isset($o['links']) && is_array($o['links']) ? $o['links'] : array();
		$seed = array('instagram' => 'https://www.instagram.com/momtazi_sho', 'telegram' => 'https://t.me/momtazisho');
		$changed = false;
		foreach ($seed as $k => $url) {
			if (empty($links[$k])) {
				$links[$k] = $url;
				$changed = true;
			}
		}
		if ($changed) {
			$o['links'] = $links;
			update_option(MZCRM_OPT, $o);
		}
	}
	foreach (array('بی‌انگیزگی', 'وابستگی به گوشی', 'افت تراز', 'بی‌نظمی', 'اضطراب آزمون', 'شروع دیرهنگام', 'تمرکز', 'برنامه‌ریزی') as $t) {
		if (!term_exists($t, 'mz_problem')) {
			wp_insert_term($t, 'mz_problem');
		}
	}
	foreach (array('دانش‌آموز', 'والدین') as $t) {
		if (!term_exists($t, 'mz_audience')) {
			wp_insert_term($t, 'mz_audience');
		}
	}
	flush_rewrite_rules(false);
	update_option('mzcrm_content_ver', '3');
}, 99);

function mzcrm_labels($one, $many) {
	return array(
		'name' => $many, 'singular_name' => $one, 'add_new' => 'افزودن', 'add_new_item' => 'افزودن ' . $one,
		'edit_item' => 'ویرایش ' . $one, 'all_items' => 'همه ' . $many, 'search_items' => 'جستجو', 'menu_name' => $many,
		'not_found' => 'موردی نیست', 'featured_image' => 'تصویر', 'set_featured_image' => 'انتخاب تصویر',
	);
}

/** Field definitions per post type: key => [label, type, help]. */
function mzcrm_fields_for($type) {
	$f = array(
		'mz_rank'    => array(
			'rank'     => array('رتبه', 'text', 'مثلاً ۱۲ کشوری'),
			'year'     => array('سال کنکور', 'text', 'مثلاً ۱۴۰۴'),
			'field'    => array('رشته', 'text', 'تجربی / ریاضی / انسانی'),
			'uni'      => array('قبولی', 'text', 'مثلاً پزشکی تهران'),
			'video'    => array('فیلم مصاحبه', 'media', 'فایل mp4 یا لینک آپارات'),
			'hours'    => array('میانگین ساعت مطالعه روزانه', 'text', ''),
			'methods'  => array('روش مطالعه دروس', 'textarea', 'هر درس در یک خط: «زیست: …»'),
			'mistake'  => array('بزرگ‌ترین اشتباه دوران کنکور', 'textarea', ''),
			'advice'   => array('توصیه به داوطلب‌ها', 'textarea', ''),
			'pdf'      => array('PDF خلاصه تجربیات / برنامه هفتگی', 'media', 'با ثبت شماره دانلود می‌شود (لیدگیری)'),
			'featured' => array('نمایش در صفحه اول', 'check', ''),
		),
		'mz_voice'   => array(
			'audio'    => array('فایل ویس', 'media', 'mp3 یا m4a'),
			'grade'    => array('پایه و رشته', 'text', 'مثلاً دوازدهم تجربی'),
			'year'     => array('سال', 'text', ''),
			'before'   => array('قبل از مشاوره', 'text', 'مثلاً «روزی ۲ ساعت مطالعه و بی‌نظمی»'),
			'after'    => array('بعد از مشاوره', 'text', 'مثلاً «۸ ساعت مطالعه منظم»'),
			'consent'  => array('رضایت صاحب ویس برای انتشار گرفته شده', 'check', 'بدون این تیک، ویس نمایش داده نمی‌شود'),
			'featured' => array('نمایش در صفحه اول', 'check', ''),
		),
		'mz_video'   => array(
			'video'    => array('فایل ویدیو یا لینک آپارات', 'media', 'mp4 یا لینک صفحه ویدیو در آپارات'),
			'featured' => array('نمایش در صفحه اول', 'check', ''),
		),
		'mz_webinar' => array(
			'date'      => array('تاریخ و ساعت', 'datetime', 'به وقت تهران'),
			'teacher'   => array('مدرس', 'text', ''),
			'price'     => array('قیمت (تومان)', 'text', 'خالی یا ۰ = رایگان'),
			'capacity'  => array('ظرفیت', 'text', 'خالی = نامحدود'),
			'join'      => array('لینک ورود', 'text', 'فقط در پیامک/صفحه تشکر به ثبت‌نام‌کننده نشان داده می‌شود'),
			'recording' => array('فیلم ضبط‌شده', 'media', 'بعد از برگزاری'),
		),
	);
	return isset($f[$type]) ? $f[$type] : array();
}

/** A webinar's start as a Unix time; the stored «2026-12-05T18:00» is Tehran (site) time, not UTC. */
function mzcrm_webinar_ts($id) {
	$d = date_create_immutable_from_format('Y-m-d\TH:i', (string) mzcrm_meta($id, 'date'), wp_timezone());
	return $d ? $d->getTimestamp() : 0;
}

function mzcrm_meta($id, $key) {
	return get_post_meta($id, '_mz_' . $key, true);
}

add_action('add_meta_boxes', function () {
	foreach (array('mz_rank', 'mz_voice', 'mz_webinar', 'mz_video') as $type) {
		add_meta_box('mzcrm_fields', 'اطلاعات', 'mzcrm_meta_box', $type, 'normal', 'high');
	}
});

function mzcrm_meta_box($post) {
	wp_nonce_field('mzcrm_meta', 'mzcrm_meta_nonce');
	wp_enqueue_media();
	echo '<table class="form-table" role="presentation">';
	foreach (mzcrm_fields_for($post->post_type) as $k => $d) {
		list($label, $type, $help) = $d;
		$v = mzcrm_meta($post->ID, $k);
		$id = 'mz_' . $k;
		echo '<tr><th><label for="' . esc_attr($id) . '">' . esc_html($label) . '</label></th><td>';
		if ($type === 'textarea') {
			echo '<textarea class="large-text" rows="4" id="' . esc_attr($id) . '" name="' . esc_attr($id) . '">' . esc_textarea($v) . '</textarea>';
		} elseif ($type === 'check') {
			echo '<label><input type="checkbox" id="' . esc_attr($id) . '" name="' . esc_attr($id) . '" value="1" ' . checked($v, '1', false) . '> بله</label>';
		} elseif ($type === 'datetime') {
			echo '<input type="datetime-local" id="' . esc_attr($id) . '" name="' . esc_attr($id) . '" value="' . esc_attr($v) . '">';
		} elseif ($type === 'media') {
			echo '<input class="regular-text" dir="ltr" id="' . esc_attr($id) . '" name="' . esc_attr($id) . '" value="' . esc_attr($v) . '"> <button type="button" class="button mzcrm-pick" data-target="' . esc_attr($id) . '">انتخاب از رسانه‌ها</button>';
		} else {
			echo '<input class="regular-text" id="' . esc_attr($id) . '" name="' . esc_attr($id) . '" value="' . esc_attr($v) . '">';
		}
		if ($help) {
			echo '<p class="description">' . esc_html($help) . '</p>';
		}
		echo '</td></tr>';
	}
	echo '</table>';
	if ($post->post_type === 'mz_rank' || $post->post_type === 'mz_webinar') {
		$size = $post->post_type === 'mz_rank' ? '۱۰۸۰×۱۰۸۰ (مربع)' : '۱۰۸۰×۱۳۵۰ (پوستر عمودی)';
		echo '<p class="description">اندازه پیشنهادی تصویر شاخص: ' . esc_html($size) . '. وردپرس خودش برش می‌زند.</p>';
	}
	if ($post->post_type === 'mz_voice') {
		echo '<p class="description">«تصویر شاخص» = عکس کارنامه یا اسکرین‌شات پیام رضایت (اختیاری). «چکیده» = متن رضایت (اختیاری). ویس، متن و کارنامه هر کدام جدا هم نمایش داده می‌شوند.</p>';
	}
	?>
	<script>
	document.querySelectorAll('.mzcrm-pick').forEach(function (b) {
		b.addEventListener('click', function () {
			var f = wp.media({ title: 'انتخاب فایل', multiple: false });
			f.on('select', function () { document.getElementById(b.dataset.target).value = f.state().get('selection').first().toJSON().url; });
			f.open();
		});
	});
	</script>
	<?php
}

add_action('save_post', function ($id, $post) {
	if (!isset($_POST['mzcrm_meta_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['mzcrm_meta_nonce'])), 'mzcrm_meta')) {
		return;
	}
	if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE || !current_user_can('edit_post', $id)) {
		return;
	}
	foreach (mzcrm_fields_for($post->post_type) as $k => $d) {
		$name = 'mz_' . $k;
		$raw = isset($_POST[$name]) ? wp_unslash($_POST[$name]) : '';
		if ($d[1] === 'check') {
			$val = $raw ? '1' : '';
		} elseif ($d[1] === 'textarea') {
			$val = sanitize_textarea_field($raw);
		} elseif ($d[1] === 'media') {
			$val = esc_url_raw($raw);
		} else {
			$val = sanitize_text_field($raw);
		}
		update_post_meta($id, '_mz_' . $k, $val);
	}
}, 10, 2);

/** Voices are only ever shown with the owner's consent. */
function mzcrm_voices($args = array()) {
	return get_posts(wp_parse_args($args, array(
		'post_type'      => 'mz_voice',
		'posts_per_page' => 8,
		'orderby'        => array('menu_order' => 'ASC', 'date' => 'DESC'),
		'meta_query'     => array(array('key' => '_mz_consent', 'value' => '1')),
	)));
}

function mzcrm_upcoming_webinars($n = 3) {
	return get_posts(array(
		'post_type'      => 'mz_webinar',
		'posts_per_page' => $n,
		'meta_key'       => '_mz_date',
		'orderby'        => 'meta_value',
		'order'          => 'ASC',
		'meta_query'     => array(array('key' => '_mz_date', 'value' => wp_date('Y-m-d\TH:i'), 'compare' => '>=')),
	));
}

// Campaign landing pages use the page excerpt as the line under the headline.
add_action('init', function () {
	add_post_type_support('page', 'excerpt');
});

/**
 * Webinar reminder: every 15 minutes (on the CRM retry cron), webinars starting within two hours ask
 * the CRM to text their registrants once. The CRM finds them by the webinar's form name, sends the
 * pattern set in the finance panel, and skips anyone already reminded; no phone numbers live here.
 */
add_action('mzcrm_retry', 'mzcrm_webinar_reminders', 20);

function mzcrm_webinar_reminders() {
	$o = mzcrm_opt();
	if (!$o['crm_url'] || !$o['crm_key']) {
		return;
	}
	$due = get_posts(array(
		'post_type'      => 'mz_webinar',
		'post_status'    => 'publish',
		'posts_per_page' => 5,
		'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery
			array('key' => '_mz_date', 'value' => array(wp_date('Y-m-d\TH:i'), wp_date('Y-m-d\TH:i', time() + 2 * HOUR_IN_SECONDS)), 'compare' => 'BETWEEN'),
			array('key' => '_mz_reminded', 'compare' => 'NOT EXISTS'),
		),
	));
	$url = preg_replace('#/leads/?$#', '/webinar-reminder', $o['crm_url']);
	foreach ($due as $w) {
		$title = get_the_title($w);
		$ts = mzcrm_webinar_ts($w->ID);
		$res = wp_remote_post($url, array(
			'timeout' => 20,
			'headers' => array('Content-Type' => 'application/json', 'X-CRM-Key' => $o['crm_key']),
			'body'    => wp_json_encode(array(
				'form'  => 'وبینار: ' . mb_substr($title, 0, 70), // same name the sign-up form sends
				'title' => mb_substr($title, 0, 60),
				'at'    => $ts ? wp_date('H:i', $ts) : '',
			)),
		));
		if (is_wp_error($res) || (int) wp_remote_retrieve_response_code($res) !== 200) {
			continue; // try again on the next tick; the CRM never texts anyone twice
		}
		$j = json_decode(wp_remote_retrieve_body($res), true);
		if (is_array($j) && !empty($j['enabled'])) {
			update_post_meta($w->ID, '_mz_reminded', current_time('mysql'));
		}
	}
}

/**
 * Article views: pages are served from cache, so the article pings this route once per browser
 * session; the count is kept in _mz_views and shown as a sortable «بازدید» column in «نوشته‌ها».
 */
add_action('rest_api_init', function () {
	register_rest_route('momtazisho/v1', '/view/(?P<id>\d+)', array(
		'methods'             => 'POST',
		'callback'            => 'mzcrm_count_view',
		'permission_callback' => '__return_true', // public counter, nothing else is written
	));
});

function mzcrm_count_view(WP_REST_Request $req) {
	$id = (int) $req['id'];
	$ua = isset($_SERVER['HTTP_USER_AGENT']) ? (string) wp_unslash($_SERVER['HTTP_USER_AGENT']) : ''; // phpcs:ignore
	if (!$ua || preg_match('/bot|crawl|spider|slurp|preview|fetch|monitor|curl|wget|python|headless/i', $ua)) {
		return new WP_REST_Response(array('ok' => false), 200);
	}
	if (get_post_type($id) !== 'post' || get_post_status($id) !== 'publish') {
		return new WP_REST_Response(array('ok' => false), 404);
	}
	$n = (int) get_post_meta($id, '_mz_views', true) + 1;
	update_post_meta($id, '_mz_views', $n);
	return new WP_REST_Response(array('ok' => true), 200);
}

add_filter('manage_post_posts_columns', function ($c) {
	$c['mz_views'] = 'بازدید';
	return $c;
});
add_action('manage_post_posts_custom_column', function ($col, $id) {
	if ($col === 'mz_views') {
		echo esc_html(number_format_i18n((int) get_post_meta($id, '_mz_views', true)));
	}
}, 10, 2);
add_filter('manage_edit-post_sortable_columns', function ($c) {
	$c['mz_views'] = 'mz_views';
	return $c;
});
add_action('pre_get_posts', function ($q) {
	if (is_admin() && $q->is_main_query() && $q->get('orderby') === 'mz_views') {
		$q->set('meta_query', array( // phpcs:ignore WordPress.DB.SlowDBQuery
			'relation' => 'OR',
			'mz_v'     => array('key' => '_mz_views', 'type' => 'NUMERIC'),
			array('key' => '_mz_views', 'compare' => 'NOT EXISTS'),
		));
		$q->set('orderby', 'mz_v');
	}
});

/** A video as an Aparat embed (for Aparat links) or the browser's own player (for an uploaded file). */
function mzcrm_video_embed($url, $title = '', $poster = '') {
	if (!$url) {
		return '';
	}
	if (preg_match('~aparat\.com/v/([A-Za-z0-9]+)~', $url, $m)) {
		return '<div class="video-frame"><iframe src="https://www.aparat.com/video/video/embed/videohash/' . esc_attr($m[1]) . '/vt/frame" title="' . esc_attr($title) . '" allowfullscreen loading="lazy"></iframe></div>';
	}
	return '<div class="video-frame"><video controls preload="metadata" playsinline' . ($poster ? ' poster="' . esc_url($poster) . '"' : '') . ' src="' . esc_url($url) . '"></video></div>';
}
