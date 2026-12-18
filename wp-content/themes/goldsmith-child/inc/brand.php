<?php
/**
 * Evoro brand: self-hosted fonts and the brand stylesheet.
 * Palette and typography rules: docs/superpowers/specs/2026-11-14-evoro-new-look-design.md.
 */

/**
 * Goldsmith's Google Fonts loader (Jost + Manrope) is pluggable; returning '' stops the request.
 * Our fonts are self-hosted in assets/fonts and declared in brand.css.
 */
function goldsmith_fonts_url() {
	return '';
}

function evoro_enqueue_brand(): void {
	$file = get_stylesheet_directory() . '/assets/css/brand.css';
	wp_enqueue_style(
		'evoro-brand',
		get_stylesheet_directory_uri() . '/assets/css/brand.css',
		[ 'goldsmith-main-style' ],
		(string) filemtime( $file )
	);

	$fb_file = get_stylesheet_directory() . '/assets/js/onexla-feedback.js';
	if ( file_exists( $fb_file ) ) {
		wp_enqueue_script(
			'onexla-feedback',
			get_stylesheet_directory_uri() . '/assets/js/onexla-feedback.js',
			[ 'jquery' ],
			(string) filemtime( $fb_file ),
			true
		);
		$wish_page = get_page_by_path( 'wishlist' );
		wp_localize_script( 'onexla-feedback', 'onexlaFeedback', [
			'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
			'shopUrl'     => function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' ),
			'cartUrl'     => function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/cart/' ),
			'wishlistUrl' => $wish_page ? (string) get_permalink( $wish_page ) : home_url( '/wishlist/' ),
		] );
	}

	$scroll_file = get_stylesheet_directory() . '/assets/js/onexla-scroll.js';
	if ( file_exists( $scroll_file ) ) {
		wp_enqueue_script(
			'onexla-scroll',
			get_stylesheet_directory_uri() . '/assets/js/onexla-scroll.js',
			[],
			(string) filemtime( $scroll_file ),
			true
		);
	}
}
// Priority 20: after Goldsmith registers its own styles at the default priority.
add_action( 'wp_enqueue_scripts', 'evoro_enqueue_brand', 20 );

/** Preload our primary variable font so text doesn't flash in a fallback face. */
function evoro_preload_fonts(): void {
	$base = get_stylesheet_directory_uri() . '/assets/fonts/';
	foreach ( [ 'montserrat.woff2' ] as $font ) {
		printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( $base . $font ) );
	}
}
add_action( 'wp_head', 'evoro_preload_fonts', 1 );
