<?php
/** Article: reading time, table of contents, a consultation box, a voice from a student with the same problem, related posts. */
if (!defined('ABSPATH')) {
	exit;
}
get_header();
while (have_posts()) :
	the_post();
	$problems = taxonomy_exists('mz_problem') ? wp_get_post_terms(get_the_ID(), 'mz_problem', array('fields' => 'ids')) : array();
	?>
	<section class="page-hero">
		<div class="wrap" style="max-width:1000px">
			<?php mzt_breadcrumb(); ?>
			<h1><?php the_title(); ?></h1>
			<div class="meta"><span><?php echo esc_html(get_the_date()); ?></span><span><?php echo esc_html(mzt_fa(mzt_reading_time())); ?> دقیقه مطالعه</span><span><?php the_author(); ?></span></div>
		</div>
	</section>
	<div class="wrap article-layout">
		<article>
			<?php if (has_post_thumbnail()) : ?><div class="card" style="margin-bottom:18px"><?php the_post_thumbnail('mz-article', array('alt' => '', 'fetchpriority' => 'high')); ?></div><?php endif; ?>
			<div class="prose" data-toc-source>
				<?php the_content(); ?>
				<?php mzt_cta(); ?>
			</div>
		</article>
		<?php if (function_exists('mzcrm_count_view') && get_post_type() === 'post') : ?>
		<script>(function(){try{var k='mzv<?php echo (int) get_the_ID(); ?>';if(sessionStorage.getItem(k))return;sessionStorage.setItem(k,'1');}catch(e){}var u=<?php echo wp_json_encode(rest_url('momtazisho/v1/view/' . get_the_ID())); ?>;setTimeout(function(){if(navigator.sendBeacon){navigator.sendBeacon(u);}else{fetch(u,{method:'POST',keepalive:true});}},4000);})();</script>
		<?php endif; ?>
		<aside class="article-aside grid">
			<div class="card aside-card"><h3 style="font-size:1rem">فهرست مطالب</h3><nav class="toc" data-toc aria-label="فهرست مطالب"></nav></div>
			<?php
			if ($problems && function_exists('mzcrm_voices')) {
				$v = mzcrm_voices(array('posts_per_page' => 1, 'tax_query' => array(array('taxonomy' => 'mz_problem', 'terms' => $problems))));
				if ($v) {
					$v = $v[0];
					echo '<div class="card voice"><span class="kicker">' . mzt_icon('mic') . ' تجربه دانش‌آموزی با همین مشکل</span><h3>' . esc_html(get_the_title($v)) . '</h3>'; // phpcs:ignore
					echo mzt_voice_player(mzcrm_meta($v->ID, 'audio'), get_the_title($v)) . '</div>'; // phpcs:ignore
				}
			}
			?>
			<div class="card aside-card" style="background:linear-gradient(160deg,var(--brand),var(--navy));color:#fff">
				<h3 style="color:#fff;font-size:1.05rem">مشاوره رایگان اولیه</h3>
				<p style="color:rgba(255,255,255,.85);font-size:.92rem">یک مشاور ممتازی‌شو باهات تماس می‌گیره.</p>
				<a class="btn btn-block" style="background:#fff;color:var(--brand-ink)" href="<?php echo esc_url(mzt_consult_url()); ?>">درخواست تماس</a>
			</div>
		</aside>
	</div>
	<?php
	$related = get_posts(array('posts_per_page' => 3, 'post__not_in' => array(get_the_ID()), 'category__in' => wp_get_post_categories(get_the_ID())));
	if ($related) : ?>
		<section class="section" style="padding-top:0"><div class="wrap">
			<?php mzt_head('', 'مطالب مرتبط'); ?>
			<div class="grid grid-3">
				<?php foreach ($related as $p) : ?>
					<a class="card media-card" href="<?php echo esc_url(get_permalink($p)); ?>"><div class="thumb"><?php echo get_the_post_thumbnail($p, 'mz-article', array('loading' => 'lazy', 'alt' => '')); // phpcs:ignore ?></div><div class="media-body"><h3><?php echo esc_html(get_the_title($p)); ?></h3></div></a>
				<?php endforeach; ?>
			</div>
		</div></section>
	<?php endif;
endwhile;
get_footer();
