<?php if (!defined('ABSPATH')) { exit; } get_header(); ?>
<section class="section"><div class="wrap" style="max-width:640px;text-align:center">
	<span class="kicker">۴۰۴</span>
	<h1>این صفحه پیدا نشد</h1>
	<p class="muted">شاید آدرس عوض شده. از اینجا ادامه بده:</p>
	<div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap">
		<a class="btn btn-primary" href="<?php echo esc_url(home_url('/')); ?>">صفحه اصلی</a>
		<a class="btn btn-light" href="<?php echo esc_url(mzt_consult_url()); ?>">دریافت مشاوره</a>
	</div>
</div></section>
<?php get_footer();
