<?php
/**
 * Homepage hero: the offer banners ticked for the slider (Dashboard → Offers), each linking to its offer
 * page; when none are ticked, up to three Customizer photos. No text over either.
 * Designs: docs/superpowers/specs/2026-11-14-evoro-hero-slider-design.md, 2026-11-20-evoro-offer-pages-design.md.
 *
 * The Elementor homepage holds the [evoro_hero] shortcode (put there by tools/setup-hero.php).
 */

const EVORO_HERO_MOD_PREFIX = 'evoro_hero_';
const EVORO_HERO_CROPS      = [ 'left', 'center', 'right' ];

/** A full URL on this site as a path relative to home_url() ("/shop/"); any other URL is returned unchanged. */
function evoro_site_path( string $url ): string {
	$home = untrailingslashit( home_url() );
	if ( 0 === stripos( $url, $home ) ) {
		$rest = (string) substr( $url, strlen( $home ) );
		if ( '' === $rest || in_array( $rest[0], [ '/', '?', '#' ], true ) ) {
			return '/' . ltrim( $rest, '/' );
		}
	}
	return $url;
}

/** The button's default link: the Shop page, as a site path. */
function evoro_hero_default_link(): string {
	$url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
	return is_wp_error( $url ) ? '/shop/' : evoro_site_path( (string) $url );
}

/** Resolve a stored link for output: site paths get home_url(), http(s) is kept, anything else becomes the default. */
function evoro_hero_link( string $stored ): string {
	$stored = trim( $stored );
	if ( preg_match( '#^/(?!/)#', $stored ) ) {
		return evoro_resolve_site_link( $stored );
	}
	if ( preg_match( '#^https?://#i', $stored ) && '' !== esc_url_raw( $stored ) ) {
		return $stored;
	}
	return home_url( evoro_hero_default_link() );
}

/** Customizer sanitizer for the button link: stored as a site path when it points at this site. */
function evoro_hero_sanitize_link( $value ): string {
	$path = evoro_site_path( trim( (string) $value ) );
	if ( preg_match( '#^/(?!/)#', $path ) ) {
		return evoro_site_path( esc_url_raw( home_url( $path ) ) );
	}
	return preg_match( '#^https?://#i', $path ) ? esc_url_raw( $path ) : '';
}

function evoro_hero_sanitize_crop( $value ): string {
	return in_array( $value, EVORO_HERO_CROPS, true ) ? $value : 'right';
}

/**
 * The slides to show, in order: filled slots whose attachment is still an image. With none, the default photo.
 *
 * @return array<int, array{id: int, crop: string}>
 */
function evoro_hero_slides(): array {
	$slides = [];
	for ( $n = 1; $n <= 3; $n++ ) {
		$id = absint( get_theme_mod( EVORO_HERO_MOD_PREFIX . 'slide_' . $n, 0 ) );
		if ( $id && wp_attachment_is_image( $id ) ) {
			$slides[] = [ 'id' => $id, 'crop' => evoro_hero_sanitize_crop( get_theme_mod( EVORO_HERO_MOD_PREFIX . 'crop_' . $n, 'right' ) ) ];
		}
	}
	if ( ! $slides ) {
		$fallback = absint( get_option( 'evoro_hero_fallback_id', 0 ) );
		if ( $fallback && wp_attachment_is_image( $fallback ) ) {
			$slides[] = [ 'id' => $fallback, 'crop' => 'right' ];
		}
	}
	return apply_filters( 'evoro_hero_slides', $slides );
}

/* ---------------------------------------------------------------------------------------------
 * Offer slides (Dashboard → Offers, "Show on homepage slider")
 * ------------------------------------------------------------------------------------------- */

/** @return array{desktop: int, phone: int, url: string, label: string} */
function evoro_hero_offer_slide( array $offer ): array {
	return [ 'desktop' => (int) $offer['banner'], 'phone' => (int) $offer['banner_phone'], 'url' => (string) $offer['url'], 'label' => (string) $offer['title'] ];
}

/** @return array<int, array{desktop: int, phone: int, url: string, label: string}> */
function evoro_hero_offer_slides(): array {
	$slides = function_exists( 'evoro_slider_offers' ) ? array_map( 'evoro_hero_offer_slide', evoro_slider_offers() ) : [];
	return (array) apply_filters( 'evoro_hero_offer_slides', $slides );
}

/**
 * The hero. $layout 'banner': offer slides {desktop, phone, url, label}, each linking to its offer page.
 * $layout 'photo': the Customizer photos {id, crop, url}. Both fill one fixed frame (1920:600, square on
 * phones; brand.css). Either way the whole slide is the link and there is no text over it.
 */
function evoro_hero_html( array $slides, string $layout ): string {
	$banner      = 'banner' === $layout;
	$slides_html = '';
	$dots        = '';
	foreach ( array_values( $slides ) as $i => $s ) {
		$first = 0 === $i;
		$attrs = [ 'class' => 'evoro-hero__img', 'alt' => '', 'sizes' => '100vw' ]
			+ ( $first ? [ 'loading' => 'eager', 'fetchpriority' => 'high' ] : [ 'loading' => 'lazy', 'fetchpriority' => 'low' ] );
		if ( $banner ) {
			$class = 'evoro-hero__slide';
			$label = (string) $s['label'];
			$media = evoro_banner_picture_html( (int) $s['desktop'], (int) $s['phone'], 'evoro-hero__picture', '100vw', $attrs );
		} else {
			$class = 'evoro-hero__slide evoro-hero__slide--crop-' . evoro_hero_sanitize_crop( $s['crop'] ?? 'right' );
			$label = 'Shop the collection';
			$media = wp_get_attachment_image( (int) $s['id'], 'full', false, $attrs );
		}
		$slides_html .= '<a class="' . esc_attr( $class . ( $first ? ' is-active' : '' ) ) . '" href="' . esc_url( (string) $s['url'] ) . '" aria-label="' . esc_attr( $label ) . '"'
			. ( $first ? '' : ' tabindex="-1" aria-hidden="true"' ) . '>' . $media . '</a>';
		$dots        .= '<button type="button" class="evoro-hero__dot" aria-label="' . esc_attr( ( $banner ? 'Show offer ' : 'Show photo ' ) . ( $i + 1 ) ) . '"' . ( $first ? ' aria-current="true"' : '' ) . '></button>';
	}
	return '<section class="evoro-hero evoro-hero--' . ( $banner ? 'banner' : 'photo' ) . '" aria-label="' . ( $banner ? 'Featured offers' : 'Featured collection' ) . '" data-interval="6000"'
		. '>'
		. '<h1 class="screen-reader-text">ONEXLA — Solutions for Next-Gen Success</h1>'
		. '<div class="evoro-hero__slides">' . $slides_html . '</div>'
		. ( count( $slides ) > 1 ? '<div class="evoro-hero__dots">' . $dots . '</div>' : '' )
		. '</section>';
}

function evoro_hero_shortcode(): string {
	$file = get_stylesheet_directory() . '/assets/js/hero.js';
	if ( file_exists( $file ) ) {
		wp_enqueue_script( 'evoro-hero', get_stylesheet_directory_uri() . '/assets/js/hero.js', [], (string) filemtime( $file ), true );
	}
	$offers = evoro_hero_offer_slides();
	if ( $offers ) {
		return evoro_hero_html( $offers, 'banner' );
	}
	$url = evoro_hero_link( (string) get_theme_mod( EVORO_HERO_MOD_PREFIX . 'button_link', evoro_hero_default_link() ) );
	return evoro_hero_html( array_map( fn( $s ) => $s + [ 'url' => $url ], evoro_hero_slides() ), 'photo' );
}
add_shortcode( 'evoro_hero', 'evoro_hero_shortcode' );

/**
 * ONEXLA full-width horizontal sliding hero ([onexla_hero]):
 * Minimal editorial typography on the left + seamlessly blended showcase photo on the right,
 * sliding horizontally across 3 slides (HETXA ERP, Complete POS System, POS Supplies & Paper Rolls)
 * with edge-mounted prev/next arrows and centered bottom dots.
 */
function onexla_hero_shortcode(): string {
	$js_file = get_stylesheet_directory() . '/assets/js/onexla-hero.js';
	if ( file_exists( $js_file ) ) {
		wp_enqueue_script( 'onexla-hero', get_stylesheet_directory_uri() . '/assets/js/onexla-hero.js', [], (string) filemtime( $js_file ), true );
	}

	$img_base = get_stylesheet_directory_uri() . '/assets/img/onexla/';
	$shop     = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
	$cat_url  = function ( string $slug ) use ( $shop ): string {
		$t = get_term_link( $slug, 'product_cat' );
		return is_wp_error( $t ) ? $shop : (string) $t;
	};

	$slides = [
		[
			'theme'   => 'light',
			'eyebrow' => 'HETXA ERP SYSTEM',
			'title'   => 'Smarter business<br>starts with <span>HETXA</span>',
			'cta'     => 'Explore HETXA ERP',
			'url'     => $cat_url( 'hetxa-erp' ),
			'img'     => $img_base . 'hero-hetxa-laptop.jpg',
			'alt'     => 'HETXA ERP CRM Dashboard on Laptop and POS Billing Screen on Tablet',
		],
		[
			'theme'   => 'dark',
			'eyebrow' => 'HETXA POS SYSTEM',
			'title'   => 'Complete counter<br><span>HETXA POS</span> setup',
			'cta'     => 'Shop POS Bundles',
			'url'     => $cat_url( 'pos-bundles' ),
			'img'     => $img_base . 'hetxa-pos-real.webp',
			'alt'     => 'HETXA POS Real Dual-Screen Counter System with Printer, Scanner & Cash Drawer',
		],
		[
			'theme'   => 'emerald',
			'eyebrow' => 'POS SUPPLIES &amp; GEAR',
			'title'   => 'Thermal paper rolls<br>&amp; <span>POS accessories</span>',
			'cta'     => 'Shop Supplies',
			'url'     => $cat_url( 'pos-peripherals' ),
			'img'     => $img_base . 'hero-slide-pos-supplies.jpg',
			'alt'     => 'ONEXLA POS Supplies — Thermal Paper Rolls, Barcode Labels & Accessories',
		],
	];

	$arrow_svg   = '<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><path d="M4 12h15m-6-6 6 6-6 6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>';
	$slides_html = '';
	$dots_html   = '';

	foreach ( $slides as $i => $s ) {
		$first = 0 === $i;
		$tag   = $first ? 'h1' : 'h2';

		if ( ! empty( $s['mockups'] ) ) {
			$media_html = '<div class="onexla-hslide__mockups">'
				. '<div class="onexla-mockup onexla-mockup--back"><span class="onexla-mockup__bar"><i></i><i></i><i></i></span><img src="' . esc_url( $s['mockups'][0]['src'] ) . '" alt="' . esc_attr( $s['mockups'][0]['alt'] ) . '" loading="eager" fetchpriority="high"></div>'
				. '<div class="onexla-mockup onexla-mockup--front"><span class="onexla-mockup__bar"><i></i><i></i><i></i></span><img src="' . esc_url( $s['mockups'][1]['src'] ) . '" alt="' . esc_attr( $s['mockups'][1]['alt'] ) . '" loading="eager" fetchpriority="high"></div>'
				. '</div>';
		} else {
			$media_html = '<div class="onexla-hslide__media">'
				. '<img src="' . esc_url( $s['img'] ) . '" alt="' . esc_attr( $s['alt'] ) . '" loading="eager"' . ( $first ? ' fetchpriority="high"' : '' ) . '>'
				. '</div>';
		}

		$slides_html .= '<div class="onexla-hslide onexla-hslide--' . esc_attr( $s['theme'] ) . ( ! empty( $s['mockups'] ) ? ' onexla-hslide--mockups' : '' ) . ( $first ? ' is-active' : '' ) . '"' . ( $first ? '' : ' aria-hidden="true"' ) . '>'
			. $media_html
			. '<div class="onexla-hslide__inner">'
			. '<div class="onexla-hslide__copy">'
			. '<span class="onexla-hslide__eyebrow">' . $s['eyebrow'] . '</span>'
			. '<' . $tag . ' class="onexla-hslide__title">' . $s['title'] . '</' . $tag . '>'
			. '<a class="onexla-hslide__cta" href="' . esc_url( $s['url'] ) . '"' . ( $first ? '' : ' tabindex="-1"' ) . '>'
			. esc_html( $s['cta'] ) . ' ' . $arrow_svg
			. '</a>'
			. '</div>'
			. '</div>'
			. '</div>';

		$dots_html .= '<button type="button" class="onexla-hslider__dot' . ( $first ? ' is-active' : '' ) . '" aria-label="' . esc_attr( 'Show slide ' . ( $i + 1 ) . ': ' . wp_strip_all_tags( $s['eyebrow'] ) ) . '"' . ( $first ? ' aria-current="true"' : '' ) . '></button>';
	}

	return '<section class="onexla-hslider" data-interval="5000" role="region" aria-roledescription="carousel" aria-label="ONEXLA Featured Solutions">'
		. '<div class="onexla-hslider__viewport">'
		. '<div class="onexla-hslider__track">' . $slides_html . '</div>'
		. '</div>'
		. '<div class="onexla-hslider__dots">' . $dots_html . '</div>'
		. '</section>';
}
add_shortcode( 'onexla_hero', 'onexla_hero_shortcode' );

/** Customize → Homepage hero: the photos shown when no offer is on the slider, their phone crop, and where they link. */
function evoro_hero_customizer( WP_Customize_Manager $wp_customize ): void {
	$wp_customize->add_section( 'evoro_hero', [ 'title' => 'Homepage hero', 'priority' => 31, 'description' => 'Offers ticked "Show on homepage slider" (Dashboard → Offers) take the hero\'s place; these photos show when there are none.' ] );
	$add = function ( string $key, $default, $sanitize, array $control ) use ( $wp_customize ): void {
		$id = EVORO_HERO_MOD_PREFIX . $key;
		$wp_customize->add_setting( $id, [ 'type' => 'theme_mod', 'default' => $default, 'sanitize_callback' => $sanitize, 'transport' => 'refresh' ] );
		if ( 'media' === ( $control['type'] ?? '' ) ) {
			unset( $control['type'] );
			$wp_customize->add_control( new WP_Customize_Media_Control( $wp_customize, $id, $control + [ 'section' => 'evoro_hero', 'mime_type' => 'image' ] ) );
		} else {
			$wp_customize->add_control( $id, $control + [ 'section' => 'evoro_hero' ] );
		}
	};
	for ( $n = 1; $n <= 3; $n++ ) {
		$add( 'slide_' . $n, 0, 'absint', [
			'type'        => 'media',
			'label'       => 'Slide ' . $n . ' photo',
			'description' => 1 === $n ? 'Shown only when no offer is on the homepage slider. Wide photos, at least 1920px across.' : '',
		] );
		$add( 'crop_' . $n, 'right', 'evoro_hero_sanitize_crop', [
			'type'        => 'select',
			'label'       => 'Phone crop',
			'description' => 'Which part of slide ' . $n . ' stays on screen on phones.',
			'choices'     => [ 'left' => 'Left', 'center' => 'Centre', 'right' => 'Right' ],
		] );
	}
	$add( 'button_link', evoro_hero_default_link(), 'evoro_hero_sanitize_link', [ 'type' => 'text', 'label' => 'Slide link', 'description' => 'Where a click on the photos goes: a page on this site (e.g. /shop/) or a full https:// link.' ] );
}
add_action( 'customize_register', 'evoro_hero_customizer' );
