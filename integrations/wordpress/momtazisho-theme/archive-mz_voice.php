<?php
if (!defined('ABSPATH')) { exit; }
get_header();
$terms = get_terms(array('taxonomy' => 'mz_problem', 'hide_empty' => true));
$current = isset($_GET['problem']) ? sanitize_title(wp_unslash($_GET['problem'])) : '';
$args = array('posts_per_page' => 24);
if ($current) {
	$args['tax_query'] = array(array('taxonomy' => 'mz_problem', 'field' => 'slug', 'terms' => $current));
}
$voices = mzcrm_voices($args);
?>
<section class="page-hero"><div class="wrap"><?php mzt_breadcrumb(); ?><h1>صدای واقعی دانش‌آموزان</h1><p class="muted">مشکل خودت رو انتخاب کن و تجربه کسی که از همین‌جا شروع کرد رو بشنو.</p>
	<div class="chips" style="margin-top:12px">
		<a class="chip <?php echo $current ? '' : 'is-active'; ?>" href="<?php echo esc_url(get_post_type_archive_link('mz_voice')); ?>">همه</a>
		<?php foreach ((array) $terms as $t) : ?><a class="chip <?php echo $current === $t->slug ? 'is-active' : ''; ?>" href="<?php echo esc_url(add_query_arg('problem', $t->slug, get_post_type_archive_link('mz_voice'))); ?>"><?php echo esc_html($t->name); ?></a><?php endforeach; ?>
	</div>
</div></section>
<section class="section" style="padding-top:20px"><div class="wrap">
	<?php if ($voices) : ?>
		<div class="grid grid-3">
			<?php foreach ($voices as $v) : ?>
				<article class="card voice reveal">
					<div class="voice-head"><span class="ico"><?php echo mzt_icon('mic'); // phpcs:ignore ?></span><div><h3><?php echo esc_html(get_the_title($v)); ?></h3><div class="meta"><span><?php echo esc_html(mzcrm_meta($v->ID, 'grade')); ?></span><span><?php echo esc_html(mzcrm_meta($v->ID, 'year')); ?></span></div></div></div>
					<?php if (mzcrm_meta($v->ID, 'before') || mzcrm_meta($v->ID, 'after')) : ?><div class="voice-change"><span><?php echo esc_html(mzcrm_meta($v->ID, 'before')); ?></span><b aria-hidden="true">←</b><span><?php echo esc_html(mzcrm_meta($v->ID, 'after')); ?></span></div><?php endif; ?>
					<?php echo mzt_voice_player(mzcrm_meta($v->ID, 'audio'), get_the_title($v)) . mzt_voice_extras($v); // phpcs:ignore ?>
				</article>
			<?php endforeach; ?>
		</div>
	<?php else : ?><p class="empty">هنوز ویسی برای این دسته منتشر نشده.</p><?php endif; ?>
</div></section>
<?php get_footer();
