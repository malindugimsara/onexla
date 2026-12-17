<?php
/**
 * Automatically purges the ONEXLA full-page HTML cache whenever content, products, menus, or theme settings change.
 */

function onexla_purge_page_cache(): void {
	$dir = WP_CONTENT_DIR . '/cache/onexla-pages/';
	if ( ! is_dir( $dir ) ) {
		return;
	}
	foreach ( glob( $dir . '*.html' ) ?: [] as $file ) {
		@unlink( $file );
	}
}

add_action( 'save_post', 'onexla_purge_page_cache' );
add_action( 'deleted_post', 'onexla_purge_page_cache' );
add_action( 'switch_theme', 'onexla_purge_page_cache' );
add_action( 'customize_save_after', 'onexla_purge_page_cache' );
add_action( 'wp_update_nav_menu', 'onexla_purge_page_cache' );
add_action( 'woocommerce_update_product', 'onexla_purge_page_cache' );
add_action( 'woocommerce_new_product', 'onexla_purge_page_cache' );
add_action( 'edited_product_cat', 'onexla_purge_page_cache' );
add_action( 'elementor/core/files/clear_cache', 'onexla_purge_page_cache' );
add_action( 'update_option_goldsmith', 'onexla_purge_page_cache' );
