<?php
/** Magazine: blog, category, tag and search, with topic chips, search and a reading-length filter. */
if (!defined('ABSPATH')) {
	exit;
}
get_header();
$len = mzt_current_length();
$cat_id = is_category() ? (int) get_queried_object_id() : 0;
$blog = get_option('page_for_posts') ? get_permalink(get_option('page_for_posts')) : home_url('/?post_type=post');
$base = $cat_id ? get_category_link($cat_id) : $blog;
$total = (int) wp_count_posts('post')->publish;
if (is_search()) {
	$title = 'نتیجه جستجو: ' . get_search_query();
	$lead = '';
} elseif ($cat_id) {
	$title = single_cat_title('', false);
	$lead = wp_strip_all_tags(category_description($cat_id));
} elseif (is_home()) {
	$title = 'هر چی برای مسیر کنکور <mark>لازم داری</mark>';
	$lead = 'روش مطالعه، برنامه‌ریزی، تمرکز، انتخاب رشته و آرامش روزهای کنکور؛ از زبان مشاورها و روانشناس‌های ممتازی‌شو.';
} else {
	$title = wp_strip_all_tags(get_the_archive_title());
	$lead = '';
}
?>
<section class="mag-hero">
	<div class="wrap">
		<span class="pill"><?php echo mzt_icon('book'); // phpcs:ignore ?>مجله ممتازی‌شو</span>
		<h1><?php echo wp_kses($title, array('mark' => array())); ?></h1>
		<?php if ($lead) : ?><p><?php echo esc_html($lead); ?></p><?php endif; ?>
	</div>
</section>

<div class="wrap">
	<div class="card mag-tools">
		<?php if (!is_search()) : ?>
			<nav class="mag-cats" aria-label="موضوع‌ها">
				<a class="chip <?php echo $cat_id ? '' : 'is-active'; ?>" href="<?php echo esc_url(add_query_arg('len', $len ?: false, $blog)); ?>">همه مطالب <small><?php echo esc_html(mzt_fa($total)); ?></small></a>
				<?php foreach (get_categories(array('hide_empty' => true, 'number' => 14, 'orderby' => 'count', 'order' => 'DESC')) as $c) : ?>
					<a class="chip <?php echo $cat_id === (int) $c->term_id ? 'is-active' : ''; ?>" href="<?php echo esc_url(add_query_arg('len', $len ?: false, get_category_link($c))); ?>"><?php echo esc_html($c->name); ?> <small><?php echo esc_html(mzt_fa($c->count)); ?></small></a>
				<?php endforeach; ?>
			</nav>
		<?php endif; ?>
		<form class="mag-search" role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>">
			<label class="sr-only" for="s">جستجو در مجله</label>
			<input id="s" name="s" type="search" value="<?php echo esc_attr(get_search_query()); ?>" placeholder="دنبال چی می‌گردی؟ مثلاً تمرکز، زیست، برنامه‌ریزی…">
			<input type="hidden" name="post_type" value="post">
			<button class="btn btn-primary" type="submit" aria-label="جستجو"><?php echo mzt_icon('search'); // phpcs:ignore ?><span class="hide-mobile">جستجو</span></button>
		</form>
		<div class="mag-len" role="group" aria-label="زمان مطالعه">
			<span>زمان مطالعه:</span>
			<?php
			$here = is_search() ? add_query_arg(array('s' => get_search_query(), 'post_type' => 'post'), home_url('/')) : $base;
			echo '<a class="chip ' . ($len ? '' : 'is-active') . '" href="' . esc_url(remove_query_arg('len', $here)) . '">همه</a>';
			foreach (mzt_lengths() as $k => $b) {
				echo '<a class="chip ' . ($len === $k ? 'is-active' : '') . '" href="' . esc_url(add_query_arg('len', $k, $here)) . '">' . esc_html($b[0]) . '</a>';
			}
			?>
		</div>
	</div>
</div>

<section class="section" style="padding-top:28px">
	<div class="wrap">
		<?php if (have_posts()) : ?>
			<div class="grid grid-3 stagger">
				<?php while (have_posts()) : the_post(); $pc = get_the_category(); ?>
					<a class="card media-card post-card" href="<?php the_permalink(); ?>">
						<div class="thumb"><?php the_post_thumbnail('mz-article', array('loading' => 'lazy', 'alt' => '')); ?></div>
						<div class="media-body">
							<?php if ($pc) : ?><span class="cat"><?php echo esc_html($pc[0]->name); ?></span><?php endif; ?>
							<h3><?php the_title(); ?></h3>
							<p><?php echo esc_html(get_the_excerpt()); ?></p>
							<div class="meta"><span><?php echo mzt_icon('clock'); // phpcs:ignore ?><?php echo esc_html(mzt_fa(mzt_reading_time())); ?> دقیقه مطالعه</span><span><?php echo esc_html(get_the_date()); ?></span></div>
						</div>
					</a>
				<?php endwhile; ?>
			</div>
			<div class="pagination"><?php echo paginate_links(array('prev_text' => 'قبلی', 'next_text' => 'بعدی')); // phpcs:ignore ?></div>
		<?php else : ?>
			<p class="empty">مطلبی با این فیلتر پیدا نشد. <a href="<?php echo esc_url($blog); ?>">همه مطالب</a></p>
		<?php endif; ?>
	</div>
</section>
<?php get_footer();
