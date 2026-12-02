<?php if (!defined('ABSPATH')) { exit; } get_header(); ?>
<section class="page-hero"><div class="wrap"><?php mzt_breadcrumb(); ?><h1>باشگاه رتبه‌های برتر</h1><p class="muted">مصاحبه، روش مطالعه و تجربه رتبه‌های برتر ممتازی‌شو.</p></div></section>
<section class="section" style="padding-top:20px"><div class="wrap">
	<?php if (have_posts()) : ?>
		<div class="grid grid-4">
			<?php while (have_posts()) : the_post(); ?>
				<a class="card media-card rank-card reveal" href="<?php the_permalink(); ?>">
					<div class="thumb"><?php the_post_thumbnail('mz-square', array('loading' => 'lazy', 'alt' => '')); ?>
						<?php if (mzcrm_meta(get_the_ID(), 'video')) : ?><span class="play"><?php echo mzt_icon('play'); // phpcs:ignore ?></span><?php endif; ?>
						<div class="rank-badge"><b><?php the_title(); ?></b><span>رتبه <?php echo esc_html(mzcrm_meta(get_the_ID(), 'rank')); ?> · <?php echo esc_html(mzcrm_meta(get_the_ID(), 'field')); ?> <?php echo esc_html(mzcrm_meta(get_the_ID(), 'year')); ?></span></div>
					</div>
				</a>
			<?php endwhile; ?>
		</div>
		<div class="pagination"><?php echo paginate_links(); // phpcs:ignore ?></div>
	<?php else : ?><p class="empty">به‌زودی…</p><?php endif; ?>
</div></section>
<?php get_footer();
