<?php
/**
 * Bare consultation page for bio and story links: no theme header, menu or footer, one form.
 * The page's own content (if any) is shown under the form.
 */

if (!defined('ABSPATH')) {
	exit;
}
$o = mzcrm_opt();
$links = array_filter((array) $o['links']);
$labels = array('instagram' => 'اینستاگرام', 'telegram' => 'تلگرام', 'app' => 'اپ ممتازی‌شو', 'rismaan' => 'ریسمان');
?><!DOCTYPE html>
<html <?php language_attributes(); ?> dir="rtl">
<head>
	<meta charset="<?php bloginfo('charset'); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class('mzcrm-landing-body'); ?>>
<?php wp_body_open(); ?>
<main class="mzcrm-landing">
	<header class="mzcrm-brand">
		<?php if (has_custom_logo()) : ?>
			<?php the_custom_logo(); ?>
		<?php elseif (get_site_icon_url()) : ?>
			<img src="<?php echo esc_url(get_site_icon_url(128)); ?>" alt="<?php bloginfo('name'); ?>" width="64" height="64">
		<?php endif; ?>
		<span><?php bloginfo('name'); ?></span>
	</header>

	<?php
	while (have_posts()) :
		the_post();
		$preset = mzcrm_form_preset();
		if ($preset) {
			echo do_shortcode(sprintf(
				'[momtazisho_lead_form form="%s" fields="%s"%s%s%s]',
				esc_attr($preset['form']),
				esc_attr($preset['fields']),
				$preset['title'] ? ' title="' . esc_attr($preset['title']) . '"' : '',
				$preset['text'] ? ' text="' . esc_attr($preset['text']) . '"' : '',
				$preset['button'] ? ' button="' . esc_attr($preset['button']) . '"' : ''
			));
		} else {
			// A campaign page (any page with this template other than the main /moshavere) speaks with its
			// own voice: its title is the headline, its excerpt the line under it, its featured image the banner.
			$campaign = get_post_field('post_name') !== 'moshavere';
			if ($campaign && has_post_thumbnail()) {
				echo '<figure class="mzcrm-banner">' . get_the_post_thumbnail(null, 'large', array('alt' => '', 'fetchpriority' => 'high')) . '</figure>'; // phpcs:ignore
			}
			$attrs = 'form="' . esc_attr(get_the_title()) . '" fields="grade,field,province,calltime,audience"';
			if ($campaign) {
				$attrs .= ' title="' . esc_attr(get_the_title()) . '"';
				if (has_excerpt()) {
					$attrs .= ' text="' . esc_attr(get_the_excerpt()) . '"';
				}
			}
			echo do_shortcode('[momtazisho_lead_form ' . $attrs . ']');
		}
		$content = trim(get_the_content());
		if ($content !== '' && strpos($content, '[momtazisho_lead_form') === false) :
			?>
			<section class="mzcrm-more"><?php the_content(); ?></section>
			<?php
		endif;
	endwhile;
	?>

	<ul class="mzcrm-trust">
		<li>بدون نیاز به ثبت‌نام و ساخت حساب</li>
		<li>تماس از طرف کارشناس مشاوره ممتازی‌شو</li>
		<li>شماره‌ات فقط برای همین تماس استفاده می‌شود</li>
	</ul>

	<?php if ($links) : ?>
		<nav class="mzcrm-links" aria-label="ممتازی‌شو در شبکه‌ها">
			<?php foreach ($links as $k => $url) : ?>
				<a href="<?php echo esc_url($url); ?>" target="_blank" rel="noopener"><?php echo esc_html(isset($labels[$k]) ? $labels[$k] : $k); ?></a>
			<?php endforeach; ?>
		</nav>
	<?php endif; ?>
	<a class="mzcrm-home" href="<?php echo esc_url(home_url('/')); ?>">ورود به سایت ممتازی‌شو</a>
</main>
<?php wp_footer(); ?>
</body>
</html>
