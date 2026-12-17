<?php
/**
 * Evoro Clothing child theme for Goldsmith.
 *
 * This file only loads the parts in inc/, in a fixed order. Keep logic out of here.
 * The parent theme and its addon plugin are never edited: everything Evoro-specific lives here.
 */

function goldsmith_child_enqueue_styles() {
	wp_enqueue_style(
		'goldsmith-child-style',
		get_stylesheet_directory_uri() . '/style.css',
		false,
		wp_get_theme()->get( 'Version' )
	);
}
add_action( 'wp_enqueue_scripts', 'goldsmith_child_enqueue_styles' );

foreach ( [ 'store', 'brand', 'badges', 'instalments', 'colours', 'product-card', 'product-options', 'product-page', 'offer-box', 'offers', 'offer-page', 'offers-page', 'header', 'hero', 'home-gallery', 'home-departments', 'onexla-sections', 'order-tracking', 'cart-panel', 'cart-page', 'checkout', 'shop-page', 'home-popups', 'page-skeleton' ] as $evoro_part ) {
	require_once __DIR__ . '/inc/' . $evoro_part . '.php';
}
unset( $evoro_part );

define( 'EVORO_CHILD_LOADED', true );
