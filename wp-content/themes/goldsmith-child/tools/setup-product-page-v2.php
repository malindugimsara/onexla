<?php
/**
 * Product page v2 (2026-12-02): no social share icons (Goldsmith option single_shop_share_visibility) and no
 * compare feature anywhere: the WPC Smart Compare plugin is deactivated (its buttons and popup; reactivate it on
 * Plugins to bring it back) and Goldsmith's own compare module is switched off (option disable_goldsmith_wc_compare:
 * the button beside the wishlist heart and the phone panel's compare icon).
 * The rest of product page v2 (photo grid, colour dots, stock counts, fold-out sections) is code in
 * inc/product-page.php and inc/product-options.php. Running it again changes nothing.
 * Run: php tools/setup-product-page-v2.php   (from the child theme folder)
 */
require __DIR__ . '/bootstrap.php';
evoro_tool_boot();

evoro_set_goldsmith( [ 'single_shop_share_visibility' => '0' ] );
evoro_log( 'Share icons: off' );

require_once ABSPATH . 'wp-admin/includes/plugin.php';
$compare = 'woo-smart-compare/wpc-smart-compare.php';
if ( is_plugin_active( $compare ) ) {
	deactivate_plugins( $compare );
	evoro_log( 'Compare (WPC Smart Compare): deactivated' );
} else {
	evoro_log( 'Compare (WPC Smart Compare): already inactive' );
}
update_option( 'disable_goldsmith_wc_compare', 1 );
evoro_log( 'Compare (Goldsmith module): off' );
evoro_log( 'Done' );
