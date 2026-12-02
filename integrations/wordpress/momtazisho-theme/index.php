<?php
/** Blog, category, tag, search and any other archive. */
if (!defined('ABSPATH')) {
	exit;
}
get_header();
$title = is_search() ? 'نتیجه جستجو: ' . get_search_query() : (is_home() ? 'مجله آموزشی ممتازی‌شو' : wp_strip_all_tags(get_the_archive_title()));
?>
<section class="page-hero">
	<div class="wrap">
		<?php mzt_breadcrumb(); ?>
		<h1><?php echo esc_html($title); ?></h1>
		<?php if (is_home() || is_category()) : ?>
			<div class="chips" style="margin-top:12px">
				<?php foreach (get_categories(array('hide_empty' => true, 'number' => 12)) as $c) : ?>
					<a class="chip <?php echo is_category($c->term_id) ? 'is-active' : ''; ?>" href="<?php echo esc_url(get_category_link($c)); ?>"><?php echo esc_html($c->name); ?></a>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
		<form role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>" style="margin-top:14px;display:flex;gap:8px;max-width:520px">
			<label class="sr-only" for="s">جستجو</label>
			<input id="s" name="s" value="<?php echo esc_attr(get_search_query()); ?>" placeholder="جستجو در مطالب…" style="flex:1;min-height:48px;border:1.5px solid var(--line);border-radius:14px;padding:0 14px;font-size:16px">
			<button class="btn btn-primary" type="submit" aria-label="جستجو"><?php echo mzt_icon('search'); // phpcs:ignore ?></button>
		</form>
	</div>
</section>
<section class="section" style="padding-top:24px">
	<div class="wrap">
		<?php if (have_posts()) : ?>
			<div class="grid grid-3">
				<?php while (have_posts()) : the_post(); ?>
					<a class="card media-card reveal" href="<?php the_permalink(); ?>">
						<div class="thumb"><?php the_post_thumbnail('mz-article', array('loading' => 'lazy', 'alt' => '')); ?></div>
						<div class="media-body">
							<h3><?php the_title(); ?></h3>
							<p><?php echo esc_html(get_the_excerpt()); ?></p>
							<div class="meta"><span><?php echo esc_html(get_the_date()); ?></span><span><?php echo esc_html(mzt_fa(mzt_reading_time())); ?> دقیقه</span></div>
						</div>
					</a>
				<?php endwhile; ?>
			</div>
			<div class="pagination"><?php echo paginate_links(array('prev_text' => 'قبلی', 'next_text' => 'بعدی')); // phpcs:ignore ?></div>
		<?php else : ?>
			<p class="empty">مطلبی پیدا نشد.</p>
		<?php endif; ?>
	</div>
</section>
<?php get_footer();
