<?php
/**
 * Homepage gallery: 4 to 6 photos in a screen-tall section after New Arrivals. On wide screens they are strips
 * that widen one at a time (and on hover); on phones a fading slideshow that swipes (assets/js/home-gallery.js).
 * Only photos: no links, no labels. Edited in Customize → Homepage gallery. The Elementor homepage holds
 * [evoro_home_gallery] (tools/setup-homepage-v2.php).
 * Design: docs/superpowers/specs/2026-11-26-evoro-home-gallery-panels-design.md.
 */

const EVORO_GALLERY_MOD_PREFIX = 'evoro_gallery_';
const EVORO_GALLERY_MIN        = 4;
const EVORO_GALLERY_MAX        = 6;

/** @return int[] the pickers' photos in order: images only (deleted or non-image ones skipped), at most 6. */
function evoro_home_gallery_ids(): array {
	$ids = [];
	for ( $n = 1; $n <= EVORO_GALLERY_MAX; $n++ ) {
		$id = absint( get_theme_mod( EVORO_GALLERY_MOD_PREFIX . 'image_' . $n, 0 ) );
		if ( $id && wp_attachment_is_image( $id ) ) {
			$ids[] = $id;
		}
	}
	return $ids;
}

/** The section, or '' with fewer than 4 photos. The first strip starts active. */
function evoro_home_gallery_html( array $ids ): string {
	$ids = array_slice( array_values( $ids ), 0, EVORO_GALLERY_MAX );
	if ( count( $ids ) < EVORO_GALLERY_MIN ) {
		return '';
	}
	$out = '<section class="evoro-gallery" aria-label="Gallery" data-count="' . count( $ids ) . '">';
	foreach ( $ids as $i => $id ) {
		$alt  = trim( (string) get_post_meta( (int) $id, '_wp_attachment_image_alt', true ) );
		$out .= '<div class="evoro-gallery__panel' . ( 0 === $i ? ' is-active' : '' ) . '">'
			. wp_get_attachment_image( (int) $id, 'large', false, [ 'class' => 'evoro-gallery__img', 'alt' => $alt, 'sizes' => '(max-width: 767px) 100vw, 60vw', 'loading' => 'lazy' ] )
			. '</div>';
	}
	return $out . '<div class="evoro-gallery__dots" aria-hidden="true">' . str_repeat( '<span></span>', count( $ids ) ) . '</div></section>';
}

function evoro_home_gallery_shortcode(): string {
	$html = evoro_home_gallery_html( evoro_home_gallery_ids() );
	$file = get_stylesheet_directory() . '/assets/js/home-gallery.js';
	if ( '' !== $html && file_exists( $file ) ) {
		wp_enqueue_script( 'evoro-home-gallery', get_stylesheet_directory_uri() . '/assets/js/home-gallery.js', [], (string) filemtime( $file ), true );
	}
	return $html;
}
add_shortcode( 'evoro_home_gallery', 'evoro_home_gallery_shortcode' );

/** The homepage's category slider arrows (assets/js/home-categories.js); front page only. */
function evoro_enqueue_home_categories_script(): void {
	$file = get_stylesheet_directory() . '/assets/js/home-categories.js';
	if ( is_front_page() && file_exists( $file ) ) {
		wp_enqueue_script( 'evoro-home-categories', get_stylesheet_directory_uri() . '/assets/js/home-categories.js', [ 'jquery' ], (string) filemtime( $file ), true );
	}
}
add_action( 'wp_enqueue_scripts', 'evoro_enqueue_home_categories_script' );

/** The homepage reviews carousel stays still for reduced motion (assets/js/home-reviews.js); front page only. */
function evoro_enqueue_home_reviews_script(): void {
	$file = get_stylesheet_directory() . '/assets/js/home-reviews.js';
	if ( is_front_page() && file_exists( $file ) ) {
		wp_enqueue_script( 'evoro-home-reviews', get_stylesheet_directory_uri() . '/assets/js/home-reviews.js', [ 'jquery' ], (string) filemtime( $file ), true );
	}
}
add_action( 'wp_enqueue_scripts', 'evoro_enqueue_home_reviews_script' );

/** Customize → Homepage gallery: six photo pickers (4 to 6 used). */
function evoro_home_gallery_customizer( WP_Customize_Manager $wp_customize ): void {
	$wp_customize->add_section( 'evoro_home_gallery', [ 'title' => 'Homepage gallery', 'priority' => 32, 'description' => 'Add 4 to 6 photos. Tall (portrait) photos work best, at least 1200px tall. With fewer than 4 photos the section is hidden.' ] );
	for ( $n = 1; $n <= EVORO_GALLERY_MAX; $n++ ) {
		$id = EVORO_GALLERY_MOD_PREFIX . 'image_' . $n;
		$wp_customize->add_setting( $id, [ 'type' => 'theme_mod', 'default' => 0, 'sanitize_callback' => 'absint', 'transport' => 'refresh' ] );
		$wp_customize->add_control( new WP_Customize_Media_Control( $wp_customize, $id, [ 'section' => 'evoro_home_gallery', 'mime_type' => 'image', 'label' => 'Photo ' . $n ] ) );
	}
}
add_action( 'customize_register', 'evoro_home_gallery_customizer' );
