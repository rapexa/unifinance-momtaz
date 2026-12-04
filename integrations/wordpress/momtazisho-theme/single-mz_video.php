<?php
/** One video: the player, its description, related videos and a consultation offer. */
if (!defined('ABSPATH')) { exit; }
get_header();
while (have_posts()) :
	the_post();
	$id = get_the_ID();
	$url = mzcrm_meta($id, 'video');
	$probs = wp_get_post_terms($id, 'mz_problem', array('fields' => 'ids'));
	$more = get_posts(array('post_type' => 'mz_video', 'posts_per_page' => 3, 'post__not_in' => array($id), 'tax_query' => $probs ? array(array('taxonomy' => 'mz_problem', 'terms' => $probs)) : array())); // phpcs:ignore
	if (!$more) {
		$more = get_posts(array('post_type' => 'mz_video', 'posts_per_page' => 3, 'post__not_in' => array($id)));
	}
	?>
	<section class="page-hero"><div class="wrap" style="max-width:900px"><?php mzt_breadcrumb(); ?><h1><?php the_title(); ?></h1></div></section>
	<div class="wrap" style="max-width:900px;padding-bottom:56px">
		<?php echo mzcrm_video_embed($url, get_the_title(), has_post_thumbnail() ? get_the_post_thumbnail_url($id, 'mz-course') : ''); // phpcs:ignore ?>
		<div class="prose" style="margin-top:22px">
			<?php the_content(); ?>
			<?php mzt_cta('برای برنامه‌ات کمک می‌خوای؟', 'شماره‌ات رو بذار تا مشاور ممتازی‌شو باهات تماس بگیره و یک برنامه شروع رایگان بچینه.', 'ویدیو: ' . get_the_title()); ?>
		</div>
		<?php if ($more) : ?>
			<div style="margin-top:40px"><?php mzt_head('', 'ویدیوهای دیگر', '', get_post_type_archive_link('mz_video')); ?></div>
			<div class="grid grid-3">
				<?php foreach ($more as $v) : ?><a class="card media-card" href="<?php echo esc_url(get_permalink($v)); ?>"><?php echo mzt_video_thumb($v); // phpcs:ignore ?><div class="media-body"><h3><?php echo esc_html(get_the_title($v)); ?></h3></div></a><?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>
	<?php
endwhile;
get_footer();
