<?php
/**
 * Product page: Goldsmith gallery thumbnails under the photo, Size and Colour as tags (attribute type
 * "button"), stock tracking with a low-stock warning at 3, and demo stock on the sample products only.
 * Applies once; --force re-applies (resets the sample products' stock).
 * Run: php tools/setup-product-page.php   (from the child theme folder)
 */
require __DIR__ . '/bootstrap.php';
evoro_tool_boot();
evoro_apply_once( 'product-page' );
require_once __DIR__ . '/lib/product-page.php';

evoro_set_goldsmith( evoro_product_page_theme_options() );
evoro_log( 'Gallery: thumbnails under the photo, column 5 of 12' );

foreach ( evoro_product_page_woo_options() as $k => $v ) {
	update_option( $k, $v );
}
evoro_log( 'Stock: tracked, low-stock warning at 3' );

foreach ( [ 'size', 'colour' ] as $slug ) {
	evoro_log( "Attribute {$slug}: " . ( evoro_set_attribute_type( $slug, 'button' ) ? 'tags' : 'MISSING' ) );
}

evoro_log( 'Sample products with stock: ' . evoro_seed_sample_stock() );
wc_delete_product_transients();

evoro_mark_applied( 'product-page' );
evoro_log( 'Done' );
