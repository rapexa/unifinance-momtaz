<?php
/**
 * A paid WooCommerce order moves the buyer's CRM file to «خرید موفق» with the plan and amount.
 */

if (!defined('ABSPATH')) {
	exit;
}

add_action('woocommerce_order_status_processing', 'mzcrm_order_paid', 20, 1);
add_action('woocommerce_order_status_completed', 'mzcrm_order_paid', 20, 1);

function mzcrm_order_paid($order_id) {
	if (!mzcrm_opt('woo_on') || !function_exists('wc_get_order')) {
		return;
	}
	$order = wc_get_order($order_id);
	if (!$order || $order->get_meta('_mzcrm_sent')) {
		return;
	}
	$phone = mzcrm_mobile($order->get_billing_phone());
	if (!$phone) {
		return;
	}
	$items = array();
	foreach ($order->get_items() as $item) {
		$items[] = $item->get_name() . ($item->get_quantity() > 1 ? ' ×' . $item->get_quantity() : '');
	}
	$total = (float) $order->get_total();
	$currency = $order->get_currency();
	// Iranian stores price in rial (IRR) or toman (IRT / IRHT = thousand toman).
	if ($currency === 'IRR') {
		$toman = (int) round($total / 10);
	} elseif ($currency === 'IRHT') {
		$toman = (int) round($total * 1000);
	} else {
		$toman = (int) round($total);
	}
	mzcrm_record(array(
		'event'        => 'purchase',
		'phone'        => $phone,
		'name'         => trim($order->get_billing_first_name() . ' ' . $order->get_billing_last_name()),
		'province'     => '',
		'city'         => $order->get_billing_city(),
		'plan'         => mb_substr(implode('، ', $items), 0, 150),
		'amount_toman' => $toman,
		'order_id'     => (string) $order->get_order_number(),
		'form'         => 'فروشگاه سایت',
		'source'       => 'site',
	));
	$order->update_meta_data('_mzcrm_sent', current_time('mysql'));
	$order->save();
}
