<?php
/** One top student: interview video, facts, study method per subject, mistakes, advice, and a lead offer. */
if (!defined('ABSPATH')) {
	exit;
}
get_header();
while (have_posts()) :
	the_post();
	$id = get_the_ID();
	$video = mzcrm_meta($id, 'video');
	?>
	<section class="page-hero"><div class="wrap" style="max-width:1000px">
		<?php mzt_breadcrumb(); ?>
		<h1><?php the_title(); ?></h1>
		<p class="muted"><?php echo esc_html(get_the_excerpt()); ?></p>
	</div></section>
	<div class="wrap" style="max-width:1000px;padding-bottom:56px">
		<div class="facts">
			<?php foreach (array('rank' => 'رتبه', 'field' => 'رشته', 'year' => 'سال', 'uni' => 'قبولی', 'hours' => 'ساعت مطالعه روزانه') as $k => $l) : if (mzcrm_meta($id, $k)) : ?>
				<div><span><?php echo esc_html($l); ?></span><b><?php echo esc_html(mzcrm_meta($id, $k)); ?></b></div>
			<?php endif; endforeach; ?>
		</div>
		<?php if ($video) : ?>
			<div class="video-frame" style="margin-bottom:22px">
				<?php if (preg_match('~aparat\.com/v/([A-Za-z0-9]+)~', $video, $m)) : ?>
					<iframe src="https://www.aparat.com/video/video/embed/videohash/<?php echo esc_attr($m[1]); ?>/vt/frame" title="<?php the_title_attribute(); ?>" allowfullscreen loading="lazy"></iframe>
				<?php else : ?>
					<video controls preload="metadata" playsinline <?php if (has_post_thumbnail()) { echo 'poster="' . esc_url(get_the_post_thumbnail_url($id, 'mz-course')) . '"'; } ?> src="<?php echo esc_url($video); ?>"></video>
				<?php endif; ?>
			</div>
		<?php endif; ?>
		<div class="prose">
			<?php if (trim(get_the_content())) : ?><h2>متن مصاحبه</h2><?php the_content(); ?><?php endif; ?>
			<?php if (mzcrm_meta($id, 'methods')) : ?>
				<h2>روش مطالعه دروس</h2>
				<div class="method">
					<?php foreach (array_filter(array_map('trim', explode("\n", mzcrm_meta($id, 'methods')))) as $line) :
						$parts = explode(':', $line, 2); ?>
						<div><?php if (count($parts) === 2) : ?><b><?php echo esc_html(trim($parts[0])); ?>:</b> <?php echo esc_html(trim($parts[1])); ?><?php else : echo esc_html($line); endif; ?></div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
			<?php if (mzcrm_meta($id, 'mistake')) : ?><h2>بزرگ‌ترین اشتباه دوران کنکور</h2><blockquote><?php echo esc_html(mzcrm_meta($id, 'mistake')); ?></blockquote><?php endif; ?>
			<?php if (mzcrm_meta($id, 'advice')) : ?><h2>توصیه به تو</h2><p><?php echo nl2br(esc_html(mzcrm_meta($id, 'advice'))); // phpcs:ignore ?></p><?php endif; ?>
			<?php
			if (mzcrm_meta($id, 'pdf')) {
				mzt_cta('برنامه هفتگی و خلاصه تجربیات ' . get_the_title() . ' رو بگیر', 'شماره‌ات رو بذار؛ لینک دانلود فایل PDF همین‌جا نمایش داده می‌شه و مشاور ما هم برای برنامه‌ریزی کنارته.', 'PDF رتبه برتر: ' . get_the_title());
				echo '<p class="muted" data-unlock hidden><a class="btn btn-light" href="' . esc_url(mzcrm_meta($id, 'pdf')) . '" download>' . mzt_icon('download') . ' دانلود PDF</a></p>'; // phpcs:ignore
			} else {
				mzt_cta('تو هم می‌تونی؛ با برنامه درست', 'شماره‌ات رو بذار تا مشاور ممتازی‌شو یک برنامه شروع رایگان برات بچینه.', 'رتبه برتر: ' . get_the_title());
			}
			?>
		</div>
	</div>
	<?php
endwhile;
get_footer();
