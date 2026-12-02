<?php
/** Webinar page: poster, details, phone sign-up (goes to the CRM as «وبینار: …»), recording once held. */
if (!defined('ABSPATH')) { exit; }
get_header();
while (have_posts()) :
	the_post();
	$id = get_the_ID();
	$ts = strtotime(mzcrm_meta($id, 'date'));
	$held = $ts && $ts < time();
	$cap = (int) mzcrm_meta($id, 'capacity');
	$reg = (int) get_post_meta($id, '_mz_registered', true);
	$full = $cap && $reg >= $cap;
	?>
	<section class="page-hero"><div class="wrap"><?php mzt_breadcrumb(); ?><h1><?php the_title(); ?></h1>
		<div class="meta"><?php if ($ts) : ?><span><?php echo mzt_icon('calendar'); // phpcs:ignore ?> <?php echo esc_html(wp_date('l j F Y — ساعت H:i', $ts)); ?></span><?php endif; ?><?php if (mzcrm_meta($id, 'teacher')) : ?><span>مدرس: <?php echo esc_html(mzcrm_meta($id, 'teacher')); ?></span><?php endif; ?><span><?php echo (int) mzcrm_meta($id, 'price') > 0 ? esc_html(mzt_fa(mzcrm_toman(mzcrm_meta($id, 'price')))) : 'رایگان'; ?></span><?php if ($cap) : ?><span>ظرفیت: <?php echo esc_html(mzt_fa(max(0, $cap - $reg))); ?> نفر باقی‌مانده</span><?php endif; ?></div>
	</div></section>
	<div class="wrap article-layout">
		<div class="grid">
			<?php if ($held && mzcrm_meta($id, 'recording')) : ?><div class="video-frame"><video controls preload="metadata" playsinline src="<?php echo esc_url(mzcrm_meta($id, 'recording')); ?>"></video></div><?php endif; ?>
			<div class="prose"><?php the_content(); ?></div>
		</div>
		<aside class="article-aside grid">
			<?php if (has_post_thumbnail()) : ?><div class="card"><?php the_post_thumbnail('mz-webinar', array('alt' => '')); ?></div><?php endif; ?>
			<div class="card aside-card">
				<?php if ($held) : ?>
					<h3 style="font-size:1.05rem">این وبینار برگزار شده</h3>
					<p class="muted">برای خبردار شدن از وبینارهای بعدی شماره‌ات رو بذار.</p>
					<?php echo do_shortcode('[momtazisho_lead_form title="" text="" form="خبرنامه وبینار" fields="" button="خبرم کن"]'); ?>
				<?php elseif ($full) : ?>
					<h3 style="font-size:1.05rem">ظرفیت تکمیل شد</h3>
					<?php echo do_shortcode('[momtazisho_lead_form title="" text="شماره‌ات رو بذار تا اگر جا باز شد یا وبینار تکرار شد خبرت کنیم." form="لیست انتظار وبینار" fields="" button="ثبت در لیست انتظار"]'); ?>
				<?php else : ?>
					<h3 style="font-size:1.05rem">ثبت‌نام در وبینار</h3>
					<?php echo do_shortcode('[momtazisho_lead_form title="" text="" fields="grade,audience" button="ثبت‌نام" webinar="' . (int) $id . '"]'); ?>
				<?php endif; ?>
			</div>
		</aside>
	</div>
	<?php
endwhile;
get_footer();
