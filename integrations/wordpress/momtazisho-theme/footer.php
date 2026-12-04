<?php if (!defined('ABSPATH')) { exit; } ?>
</main>

<footer class="site-footer">
	<div class="wrap">
		<div class="footer-grid">
			<div>
				<h3><?php bloginfo('name'); ?></h3>
				<p><?php bloginfo('description'); ?></p>
				<?php if (mzt_mod('phone')) : ?><p>تلفن: <a href="tel:<?php echo esc_attr(preg_replace('/\D/', '', mzt_mod('phone'))); ?>" dir="ltr"><?php echo esc_html(mzt_mod('phone')); ?></a></p><?php endif; ?>
				<?php if (mzt_mod('address')) : ?><p><?php echo esc_html(mzt_mod('address')); ?></p><?php endif; ?>
				<?php echo mzt_kses_badge(mzt_mod('enamad')); // phpcs:ignore ?>
			</div>
			<div>
				<h3>خدمات</h3>
				<ul>
					<li><a href="<?php echo esc_url(mzt_consult_url()); ?>">دریافت مشاوره</a></li>
					<li><a href="<?php echo esc_url(home_url('/#plans')); ?>">طرح‌های مشاوره</a></li>
					<li><a href="<?php echo esc_url(mzt_app('specialists')); ?>">مشاوره تلفنی با متخصص</a></li>
					<li><a href="<?php echo esc_url(home_url('/courses/')); ?>">دوره‌های آموزشی</a></li>
					<li><a href="<?php echo esc_url(home_url('/parents/')); ?>">باشگاه والدین</a></li>
					<li><a href="<?php echo esc_url(home_url('/self-check/')); ?>">خودسنجی رایگان</a></li>
					<li><a href="<?php echo esc_url(home_url('/schools/')); ?>">همکاری با مدارس</a></li>
				</ul>
			</div>
			<div>
				<h3>رایگان</h3>
				<ul>
					<li><a href="<?php echo esc_url(home_url('/#tools')); ?>">ابزارهای درسی</a></li>
					<li><a href="<?php echo esc_url(get_post_type_archive_link('mz_webinar') ?: home_url('/')); ?>">وبینارها</a></li>
					<li><a href="<?php echo esc_url(get_post_type_archive_link('mz_rank') ?: home_url('/')); ?>">تجربه رتبه‌های برتر</a></li>
					<?php if (post_type_exists('mz_video')) : ?><li><a href="<?php echo esc_url(get_post_type_archive_link('mz_video')); ?>">ویدیوها</a></li><?php endif; ?>
					<li><a href="<?php echo esc_url(get_post_type_archive_link('post') ?: home_url('/blog')); ?>">مجله آموزشی</a></li>
				</ul>
			</div>
			<div>
				<h3>همراه ما باش</h3>
				<ul>
					<?php foreach (array('instagram' => 'اینستاگرام', 'telegram' => 'تلگرام', 'rismaan' => 'ریسمان') as $k => $label) : if (mzt_link($k)) : ?>
						<li><a href="<?php echo esc_url(mzt_link($k)); ?>" target="_blank" rel="noopener"><?php echo esc_html($label); ?></a></li>
					<?php endif; endforeach; ?>
					<li><a href="<?php echo esc_url(mzt_app('app')); ?>">دانلود اپ ممتازی‌شو</a></li>
				</ul>
				<?php if (has_nav_menu('footer')) { wp_nav_menu(array('theme_location' => 'footer', 'container' => false, 'depth' => 1)); } ?>
			</div>
		</div>
		<div class="footer-bottom">
			<span>© <?php echo esc_html(mzt_fa(wp_date('Y'))); ?> <?php bloginfo('name'); ?> — همه حقوق محفوظ است.</span>
			<a href="<?php echo esc_url(mzt_app('terms')); ?>">قوانین و حریم خصوصی</a>
		</div>
	</div>
</footer>

<nav class="bottom-bar" aria-label="دسترسی سریع">
	<a href="<?php echo esc_url(home_url('/')); ?>" class="<?php echo is_front_page() ? 'is-active' : ''; ?>"><?php echo mzt_icon('home'); // phpcs:ignore ?>خانه</a>
	<a href="<?php echo esc_url(home_url('/#plans')); ?>"><?php echo mzt_icon('grid'); // phpcs:ignore ?>خدمات</a>
	<a href="<?php echo esc_url(mzt_consult_url()); ?>" class="cta"><span class="dot"><?php echo mzt_icon('phone'); // phpcs:ignore ?></span><em>مشاوره</em></a>
	<a href="<?php echo esc_url(home_url('/#tools')); ?>"><?php echo mzt_icon('tools'); // phpcs:ignore ?>ابزارها</a>
	<a href="<?php echo esc_url(mzt_app('profile')); ?>"><?php echo mzt_icon('user'); // phpcs:ignore ?>حساب من</a>
</nav>

<?php wp_footer(); ?>
</body>
</html>
