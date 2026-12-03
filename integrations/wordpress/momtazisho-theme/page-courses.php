<?php
/**
 * /courses: the video courses and live classes students can buy in the app, read live from the app
 * (moshavere.momtazisho.ir/api/v1/public/courses). Buying happens in the app.
 */
if (!defined('ABSPATH')) {
	exit;
}
get_header();
$courses = function_exists('mzcrm_app_get') ? array_values(array_filter((array) mzcrm_app_get('public/courses'), 'is_array')) : array();

/** 5400 seconds → «۱ ساعت و ۳۰ دقیقه». */
if (!function_exists('mzt_duration')) :
function mzt_duration($sec) {
	$m = (int) round($sec / 60);
	if ($m < 60) {
		return mzt_fa($m . ' دقیقه');
	}
	$h = intdiv($m, 60);
	$m %= 60;
	return mzt_fa($h . ' ساعت' . ($m ? ' و ' . $m . ' دقیقه' : ''));
}
endif;
?>
<section class="page-hero"><div class="wrap"><?php mzt_breadcrumb(); ?><h1>دوره‌های آموزشی ممتازی‌شو</h1><p class="muted">دوره‌های ویدئویی قدم‌به‌قدم و کلاس‌های آنلاین زنده؛ خرید و دیدن جلسه‌ها داخل اپ ممتازی‌شو.</p></div></section>
<section class="section" style="padding-top:20px"><div class="wrap">
	<?php if ($courses) : ?>
		<div class="grid grid-3">
			<?php foreach ($courses as $c) :
				$live = isset($c['kind']) && $c['kind'] === 'live';
				$price = (int) $c['price'] + (int) $c['vat'];
				$cover = function_exists('mzcrm_app_media') ? mzcrm_app_media(isset($c['cover']) ? $c['cover'] : '') : '';
				?>
				<a class="card media-card tilt reveal" href="<?php echo esc_url(mzt_app('courses/' . (int) $c['id'])); ?>">
					<div class="thumb">
						<?php if ($cover) : ?><img src="<?php echo esc_url($cover); ?>" alt="" loading="lazy" width="640" height="360"><?php endif; ?>
						<span class="tag badge <?php echo $live ? 'navy' : 'brand'; ?>"><?php echo $live ? 'کلاس آنلاین زنده' : 'دوره ویدئویی'; ?></span>
						<?php if (!$live) : ?><span class="play"><?php echo mzt_icon('play'); // phpcs:ignore ?></span><?php endif; ?>
					</div>
					<div class="media-body">
						<h3><?php echo esc_html($c['title']); ?></h3>
						<?php if (!empty($c['summary'])) : ?><p class="muted" style="margin:6px 0 0;font-size:.9rem"><?php echo esc_html(wp_trim_words($c['summary'], 22, '…')); ?></p><?php endif; ?>
						<div class="meta">
							<?php if (!empty($c['teacher'])) : ?><span><?php echo esc_html($c['teacher']); ?></span><?php endif; ?>
							<?php if ($live && !empty($c['schedule'])) : ?><span><?php echo esc_html(mzt_fa($c['schedule'])); ?></span><?php endif; ?>
							<?php if (!$live && !empty($c['lessons'])) : ?><span><?php echo esc_html(mzt_fa((int) $c['lessons'] . ' جلسه')); ?><?php echo !empty($c['totalSec']) ? ' · ' . esc_html(mzt_duration((int) $c['totalSec'])) : ''; ?></span><?php endif; ?>
							<span><?php echo $price > 0 ? esc_html(mzt_fa(mzcrm_toman($price))) : 'رایگان'; ?></span>
						</div>
						<?php if ($live && !empty($c['full'])) : ?>
							<span class="badge" style="margin-top:10px">ظرفیت تکمیل</span>
						<?php elseif ($live && (int) $c['capacity'] > 0) : ?>
							<span class="badge brand" style="margin-top:10px"><?php echo esc_html(mzt_fa(max(0, (int) $c['capacity'] - (int) $c['registered']) . ' جای خالی')); ?></span>
						<?php endif; ?>
					</div>
				</a>
			<?php endforeach; ?>
		</div>
	<?php else : ?>
		<p class="empty">دوره‌های تازه به‌زودی اینجا قرار می‌گیرند. تا آن موقع <a href="<?php echo esc_url(mzt_app('videos')); ?>">ویدئوهای رایگان اپ</a> را ببین.</p>
	<?php endif; ?>
	<div style="margin-top:44px"><?php mzt_cta('نمی‌دونی کدوم دوره به کارت میاد؟', 'شماره‌ات رو بذار؛ مشاور ممتازی‌شو بر اساس پایه و هدفت بهترین مسیر رو پیشنهاد می‌ده.', 'صفحه دوره‌ها'); ?></div>
</div></section>
<?php
get_footer();
