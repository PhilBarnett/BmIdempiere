<?php
/**
 * Repair the staging Alpha curtain rehearsal's WooCommerce item metadata.
 * Run through WP-CLI: wp eval-file repair-staging-curtain-9258.php
 * Run with "apply" after reviewing the preview to save the metadata.
 */

if (!defined('WP_CLI') || !WP_CLI) {
    exit;
}

$action = $args[0] ?? 'preview';
if (!in_array($action, ['preview', 'apply'], true)) {
    WP_CLI::error('Use preview or apply.');
}
if (wp_parse_url(home_url(), PHP_URL_HOST) !== 'staging-online.blindmotion.com.au') {
    WP_CLI::error('This repair runs only on staging-online.blindmotion.com.au.');
}

$order = wc_get_order(9258);
if (!$order || !$order->has_status('on-hold') || $order->get_date_paid()
    || $order->get_created_via() !== 'bm-curtain-checkout-qa'
    || $order->get_payment_method() !== 'bm_curtain_qa'
    || $order->get_meta('_bm_curtain_qa_no_fulfilment', true) !== 'yes'
    || count($order->get_items('line_item')) !== 1) {
    WP_CLI::error('Order #9258 is not the expected unpaid staging rehearsal.');
}

$item = $order->get_item(3790);
if (!($item instanceof WC_Order_Item_Product) || $item->get_product_id() !== 9171
    || (int) $item->get_quantity() !== 1) {
    WP_CLI::error('Order #9258 does not contain the expected single curtain item.');
}

$fixture = [
    'Room / Location' => ['9810a96b54d79', 'Room / Location', 'QA Alpha hardware - do not fulfil'],
    'Curtain type' => ['de9a14efa7384', 'Curtain Configuration', 'Single Sheer Curtain'],
    'Width (mm)' => ['d2642c11afeef', 'Finished Track Width (mm)', '2400'],
    'Drop (mm)' => ['e4ce7162e0fe5', 'Curtain Drop (mm)', '2350'],
    'Heading' => ['ce4ef1711247d', 'Heading Style', 'S-Wave'],
    'Stack Direction' => ['7d9ace48b263b', 'Stack Direction', 'Centre Opening'],
    'Mounting' => ['1ec58999a2604', 'Track Mounting', 'Ceiling / Top Fix'],
    'Operation' => ['641aed8f41e6e', 'Curtain Operation', 'Alpha Motorised Operation'],
    'Sheer fabric' => ['92db9fc815954', 'Sheer Fabric Collection', 'Horizon'],
    'Sheer colour' => ['ea844299aebb5', 'Horizon Colours', 'Navy'],
    'Power' => ['ef1a29da83cfc', 'Alpha Motor Power', 'Alpha 240V Hardwired Motor'],
    'Motor position' => ['33607f4f3c30c', 'Motor Position (viewed from room)', 'Motor on Left'],
    'Control' => ['3ed2a4e248836', 'Curtain Control', 'Alpha Remote Control'],
    'Floor Clearance (mm)' => ['bm_curtain_floor_clearance', 'Floor Clearance (mm)', '10'],
];

$fields = [];
foreach ($fixture as $key => [$id, $label, $expected]) {
    $values = $item->get_meta($key, false);
    if (count($values) !== 1 || (string) $values[0]->get_data()['value'] !== $expected) {
        WP_CLI::error("Expected one matching saved selection for {$key}.");
    }
    $fields[$id] = ['id' => $id, 'label' => $label, 'value' => $expected];
}

$payload = [['fields' => $fields]];
$existing = $item->get_meta('_wapf_meta', false);
if (count($existing) === 1 && $existing[0]->get_data()['value'] === $payload) {
    WP_CLI::success('Order #9258 already has the expected ERP metadata.');
    return;
}
if ($existing) {
    WP_CLI::error('Order #9258 already has different WAPF metadata. Review it before replacing it.');
}

if ($action === 'preview') {
    WP_CLI::log(wp_json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    WP_CLI::success('Preview only. No order data changed.');
    return;
}

// Add only this item metadata row. Leave prices, status and order notes alone.
$item->add_meta_data('_wapf_meta', $payload, true);
$item->save_meta_data();
$saved = new WC_Order_Item_Product(3790);
if ($saved->get_meta('_wapf_meta', true) !== $payload) {
    WP_CLI::error('The saved metadata could not be verified.');
}

WP_CLI::success('Verified structured ERP metadata on staging order #9258, item 3790.');
