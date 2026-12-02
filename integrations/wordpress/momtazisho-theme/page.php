<?php
/** Plain page (also used by Elementor-built pages, which then fill the content area). */
if (!defined('ABSPATH')) {
	exit;
}
get_header();
while (have_posts()) :
	the_post();
	$elementor = class_exists('\Elementor\Plugin') && \Elementor\Plugin::$instance->documents->get(get_the_ID()) && \Elementor\Plugin::$instance->documents->get(get_the_ID())->is_built_with_elementor();
	if ($elementor) {
		the_content();
		continue;
	}
	?>
	<section class="page-hero"><div class="wrap" style="max-width:960px"><?php mzt_breadcrumb(); ?><h1><?php the_title(); ?></h1></div></section>
	<div class="wrap" style="max-width:960px;padding-bottom:64px"><div class="prose"><?php the_content(); ?></div></div>
	<?php
endwhile;
get_footer();
