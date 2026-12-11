<?php if (!defined('ABSPATH')) { exit; } ?><!DOCTYPE html>
<html <?php language_attributes(); ?> dir="rtl">
<head>
	<meta charset="<?php bloginfo('charset'); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link screen-reader-text" href="#main">رفتن به محتوا</a>

<header class="site-header" data-header>
	<div class="wrap">
		<button type="button" class="icon-btn menu-toggle" data-drawer-open aria-controls="drawer" aria-expanded="false" aria-label="باز کردن منو"><?php echo mzt_icon('menu'); // phpcs:ignore ?></button>
		<a class="brand" href="<?php echo esc_url(home_url('/')); ?>" rel="home">
			<?php if (has_custom_logo()) {
				$logo = wp_get_attachment_image(get_theme_mod('custom_logo'), 'full', false, array('alt' => get_bloginfo('name')));
				echo $logo; // phpcs:ignore
			} elseif (get_site_icon_url()) { ?>
				<img src="<?php echo esc_url(get_site_icon_url(96)); ?>" alt="" width="42" height="42" style="border-radius:12px">
			<?php } else { ?>
				<span class="brand-mark" aria-hidden="true">م</span>
			<?php } ?>
			<span><?php bloginfo('name'); ?></span>
		</a>
		<nav class="main-nav" aria-label="منوی اصلی">
			<?php
			if (has_nav_menu('primary')) {
				wp_nav_menu(array('theme_location' => 'primary', 'container' => false, 'depth' => 1));
			} else {
				echo '<ul>';
				foreach (mzt_default_menu() as $label => $url) {
					echo '<li><a href="' . esc_url($url) . '">' . esc_html($label) . '</a></li>';
				}
				echo '</ul>';
			}
			?>
		</nav>
		<div class="header-actions">
			<?php if (mzt_mod('phone')) : ?><a class="header-phone" href="tel:<?php echo esc_attr(preg_replace('/\D/', '', mzt_mod('phone'))); ?>" dir="ltr"><?php echo mzt_icon('phone'); // phpcs:ignore ?><?php echo esc_html(mzt_fa(mzt_mod('phone'))); ?></a><?php endif; ?>
			<a class="btn btn-light btn-sm hide-mobile" href="<?php echo esc_url(mzt_app('')); ?>"><?php echo mzt_icon('user'); // phpcs:ignore ?>ورود به اپ</a>
			<a class="btn btn-primary btn-sm" href="<?php echo esc_url(mzt_consult_url()); ?>"><?php echo mzt_icon('phone'); // phpcs:ignore ?><span>دریافت مشاوره</span></a>
		</div>
	</div>
</header>

<div class="drawer" id="drawer" data-drawer aria-hidden="true">
	<div class="drawer-backdrop" data-drawer-close></div>
	<div class="drawer-panel" role="dialog" aria-modal="true" aria-label="منو">
		<div style="display:flex;justify-content:space-between;align-items:center">
			<strong><?php bloginfo('name'); ?></strong>
			<button type="button" class="icon-btn" data-drawer-close aria-label="بستن منو"><?php echo mzt_icon('close'); // phpcs:ignore ?></button>
		</div>
		<?php
		if (has_nav_menu('primary')) {
			wp_nav_menu(array('theme_location' => 'primary', 'container' => false, 'depth' => 2));
		} else {
			echo '<ul>';
			foreach (mzt_default_menu() as $label => $url) {
				echo '<li><a href="' . esc_url($url) . '">' . esc_html($label) . '</a></li>';
			}
			echo '</ul>';
		}
		?>
		<a class="btn btn-primary btn-block" href="<?php echo esc_url(mzt_consult_url()); ?>">دریافت مشاوره رایگان</a>
		<a class="btn btn-light btn-block" href="<?php echo esc_url(mzt_app('')); ?>">ورود به اپ ممتازی‌شو</a>
	</div>
</div>

<main id="main">
