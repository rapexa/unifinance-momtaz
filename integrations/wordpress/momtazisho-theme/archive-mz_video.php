<?php
/** «ویدیوها»: every video posted from the studio or the dashboard, filterable by the student's problem. */
if (!defined('ABSPATH')) { exit; }
get_header();
$terms = get_terms(array('taxonomy' => 'mz_problem', 'hide_empty' => true, 'object_ids' => get_posts(array('post_type' => 'mz_video', 'fields' => 'ids', 'posts_per_page' => 200))));
$current = isset($_GET['problem']) ? sanitize_title(wp_unslash($_GET['problem'])) : ''; // phpcs:ignore
global $wp_query;
$q = $wp_query; // 24 a page and the «problem» filter are set in functions.php (pre_get_posts)
?>
<section class="page-hero"><div class="wrap"><?php mzt_breadcrumb(); ?><h1>ویدیوهای ممتازی‌شو</h1><p class="muted">نکته‌های مطالعه، انگیزه و تجربه رتبه‌ها؛ کوتاه و کاربردی.</p>
	<?php if ($terms && !is_wp_error($terms)) : ?>
	<div class="chips" style="margin-top:12px">
		<a class="chip <?php echo $current ? '' : 'is-active'; ?>" href="<?php echo esc_url(get_post_type_archive_link('mz_video')); ?>">همه</a>
		<?php foreach ($terms as $t) : ?><a class="chip <?php echo $current === $t->slug ? 'is-active' : ''; ?>" href="<?php echo esc_url(add_query_arg('problem', $t->slug, get_post_type_archive_link('mz_video'))); ?>"><?php echo esc_html($t->name); ?></a><?php endforeach; ?>
	</div>
	<?php endif; ?>
</div></section>
<section class="section" style="padding-top:20px"><div class="wrap">
	<?php if ($q->have_posts()) : ?>
		<div class="grid grid-3">
			<?php foreach ($q->posts as $v) : ?>
				<a class="card media-card reveal" href="<?php echo esc_url(get_permalink($v)); ?>"><?php echo mzt_video_thumb($v); // phpcs:ignore ?><div class="media-body"><h3><?php echo esc_html(get_the_title($v)); ?></h3></div></a>
			<?php endforeach; ?>
		</div>
		<?php if ($q->max_num_pages > 1) : ?><div class="pager"><?php echo paginate_links(array('total' => $q->max_num_pages, 'current' => max(1, get_query_var('paged')), 'add_args' => $current ? array('problem' => $current) : false)); // phpcs:ignore ?></div><?php endif; ?>
	<?php else : ?><p class="empty">هنوز ویدیویی منتشر نشده.</p><?php endif; ?>
</div></section>
<?php get_footer();
