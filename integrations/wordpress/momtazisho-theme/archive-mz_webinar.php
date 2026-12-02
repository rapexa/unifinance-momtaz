<?php if (!defined('ABSPATH')) { exit; } get_header(); $up = mzcrm_upcoming_webinars(12); $past = get_posts(array('post_type' => 'mz_webinar', 'posts_per_page' => 9, 'meta_key' => '_mz_date', 'orderby' => 'meta_value', 'order' => 'DESC', 'meta_query' => array(array('key' => '_mz_date', 'value' => wp_date('Y-m-d\TH:i'), 'compare' => '<')))); ?>
<section class="page-hero"><div class="wrap"><?php mzt_breadcrumb(); ?><h1>وبینارهای ممتازی‌شو</h1><p class="muted">ثبت‌نام با شماره موبایل؛ لینک ورود و یادآوری برات فرستاده می‌شه.</p></div></section>
<section class="section" style="padding-top:20px"><div class="wrap">
	<?php if ($up) : ?>
		<div class="grid grid-3">
			<?php foreach ($up as $w) : $ts = strtotime(mzcrm_meta($w->ID, 'date')); ?>
				<a class="card media-card reveal" href="<?php echo esc_url(get_permalink($w)); ?>">
					<div class="thumb poster"><?php echo get_the_post_thumbnail($w, 'mz-webinar', array('loading' => 'lazy', 'alt' => '')); // phpcs:ignore ?><span class="tag badge brand"><?php echo esc_html(wp_date('j F — H:i', $ts)); ?></span></div>
					<div class="media-body"><h3><?php echo esc_html(get_the_title($w)); ?></h3><div class="meta"><span><?php echo esc_html(mzcrm_meta($w->ID, 'teacher')); ?></span><span><?php echo (int) mzcrm_meta($w->ID, 'price') > 0 ? esc_html(mzt_fa(mzcrm_toman(mzcrm_meta($w->ID, 'price')))) : 'رایگان'; ?></span></div></div>
				</a>
			<?php endforeach; ?>
		</div>
	<?php else : ?><p class="empty">وبینار تازه‌ای برنامه‌ریزی نشده. شماره‌ات رو در صفحه «دریافت مشاوره» بذار تا خبرت کنیم.</p><?php endif; ?>
	<?php if ($past) : ?>
		<div style="margin-top:44px"><?php mzt_head('', 'فیلم وبینارهای قبلی'); ?></div>
		<div class="grid grid-3">
			<?php foreach ($past as $w) : ?><a class="card media-card" href="<?php echo esc_url(get_permalink($w)); ?>"><div class="thumb"><?php echo get_the_post_thumbnail($w, 'mz-article', array('loading' => 'lazy', 'alt' => '')); // phpcs:ignore ?><?php if (mzcrm_meta($w->ID, 'recording')) : ?><span class="play"><?php echo mzt_icon('play'); // phpcs:ignore ?></span><?php endif; ?></div><div class="media-body"><h3><?php echo esc_html(get_the_title($w)); ?></h3></div></a><?php endforeach; ?>
		</div>
	<?php endif; ?>
</div></section>
<?php get_footer();
