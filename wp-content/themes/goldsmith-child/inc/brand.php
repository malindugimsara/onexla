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
}
// Priority 20: after Goldsmith registers its own styles at the default priority.
add_action( 'wp_enqueue_scripts', 'evoro_enqueue_brand', 20 );

/** Preload the two most used fonts so text doesn't flash in a fallback face. */
function evoro_preload_fonts(): void {
	$base = get_stylesheet_directory_uri() . '/assets/fonts/';
	foreach ( [ 'montserrat.woff2', 'cormorant-garamond.woff2' ] as $font ) {
		printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( $base . $font ) );
	}
}
add_action( 'wp_head', 'evoro_preload_fonts', 1 );
