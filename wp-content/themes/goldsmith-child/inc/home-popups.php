<?php
/**
 * Homepage pop-up ads (2026-12-03): up to 3 images shown one at a time over the homepage, in slot order. The first
 * opens a few seconds after the page loads; after a visitor closes one, the next opens after a set number of
 * seconds. Each can link somewhere. How often visitors see them: once per visit (default), once a day, or on every
 * homepage visit. Edited in Customize → Homepage pop-ups. Script: assets/js/home-popups.js; styles in brand.css.
 */

const EVORO_POPUP_MOD = 'evoro_popup_';
const EVORO_POPUP_MAX = 3;
const EVORO_POPUP_FREQUENCIES = [ 'session' => 'Once per visit', 'day' => 'Once a day', 'always' => 'Every homepage visit' ];

/** @return array<int, array{id: int, link: string}> the filled slots, in order. */
function evoro_home_popups(): array {
	$out = [];
	for ( $n = 1; $n <= EVORO_POPUP_MAX; $n++ ) {
		$id = absint( get_theme_mod( EVORO_POPUP_MOD . $n . '_image', 0 ) );
		if ( $id && wp_attachment_is_image( $id ) ) {
			$out[] = [ 'id' => $id, 'link' => (string) get_theme_mod( EVORO_POPUP_MOD . $n . '_link', '' ) ];
		}
	}
	return $out;
}

/** The pop-ups' markup: one hidden dialog per ad (images load only when their turn comes). */
function evoro_home_popups_html( array $popups ): string {
	if ( ! $popups ) {
		return '';
	}
	$first     = max( 0, (int) get_theme_mod( EVORO_POPUP_MOD . 'delay', 2 ) );
	$between   = max( 0, (int) get_theme_mod( EVORO_POPUP_MOD . 'gap', 10 ) );
	$frequency = (string) get_theme_mod( EVORO_POPUP_MOD . 'frequency', 'session' );
	$frequency = isset( EVORO_POPUP_FREQUENCIES[ $frequency ] ) ? $frequency : 'session';
	// A new set of ads (or new images) shows again even to visitors who closed the old ones
	$version = substr( md5( wp_json_encode( $popups ) ), 0, 8 );

	$out = '<div class="evoro-popups" hidden data-first="' . esc_attr( (string) $first ) . '" data-between="' . esc_attr( (string) $between ) . '" data-frequency="' . esc_attr( $frequency ) . '" data-version="' . esc_attr( $version ) . '">';
	foreach ( $popups as $i => $p ) {
		$src    = (string) wp_get_attachment_image_url( $p['id'], 'large' );
		$srcset = (string) wp_get_attachment_image_srcset( $p['id'], 'large' );
		$meta   = wp_get_attachment_metadata( $p['id'] );
		$alt    = trim( (string) get_post_meta( $p['id'], '_wp_attachment_image_alt', true ) );
		$img    = '<img class="evoro-popup__img" alt="' . esc_attr( '' !== $alt ? $alt : 'ONEXLA offer' ) . '" data-src="' . esc_url( $src ) . '"'
			. ( '' !== $srcset ? ' data-srcset="' . esc_attr( $srcset ) . '" sizes="(max-width: 600px) 90vw, 560px"' : '' )
			. ( ! empty( $meta['width'] ) ? ' width="' . (int) $meta['width'] . '" height="' . (int) $meta['height'] . '"' : '' ) . '>';
		$link   = '' !== trim( $p['link'] ) ? evoro_resolve_site_link( $p['link'] ) : '';
		$out   .= '<div class="evoro-popup" role="dialog" aria-modal="true" aria-label="' . esc_attr( sprintf( 'Offer %d of %d', $i + 1, count( $popups ) ) ) . '" hidden>'
			. '<div class="evoro-popup__backdrop" data-evoro-popup-close></div>'
			. '<div class="evoro-popup__box">'
			. '<button type="button" class="evoro-popup__close" data-evoro-popup-close aria-label="Close"><svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6 6 18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg></button>'
			. ( '' !== $link ? '<a class="evoro-popup__link" href="' . esc_url( $link ) . '">' . $img . '</a>' : $img )
			. '</div></div>';
	}
	return $out . '</div>';
}

add_action( 'wp_footer', function (): void {
	if ( ! is_front_page() ) {
		return;
	}
	$html = evoro_home_popups_html( evoro_home_popups() );
	if ( '' === $html ) {
		return;
	}
	echo $html; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above
	$file = get_stylesheet_directory() . '/assets/js/home-popups.js';
	wp_enqueue_script( 'evoro-home-popups', get_stylesheet_directory_uri() . '/assets/js/home-popups.js', [], (string) filemtime( $file ), true );
}, 5 );

/** Customize → Homepage pop-ups: three image + link slots, the timing, and how often. */
function evoro_home_popups_customizer( WP_Customize_Manager $wp_customize ): void {
	$wp_customize->add_section( 'evoro_home_popups', [
		'title'       => 'Homepage pop-ups',
		'priority'    => 33,
		'description' => 'Up to 3 ads shown over the homepage, one at a time in this order: the next opens a set time after the visitor closes one. Empty slots are skipped; with no images there are no pop-ups. Images about 600 × 500 or larger work well.',
	] );
	for ( $n = 1; $n <= EVORO_POPUP_MAX; $n++ ) {
		$wp_customize->add_setting( EVORO_POPUP_MOD . $n . '_image', [ 'type' => 'theme_mod', 'default' => 0, 'sanitize_callback' => 'absint', 'transport' => 'refresh' ] );
		$wp_customize->add_control( new WP_Customize_Media_Control( $wp_customize, EVORO_POPUP_MOD . $n . '_image', [
			'section'   => 'evoro_home_popups',
			'mime_type' => 'image',
			'label'     => 'Pop-up ' . $n . ' image',
		] ) );
		$wp_customize->add_setting( EVORO_POPUP_MOD . $n . '_link', [ 'type' => 'theme_mod', 'default' => '', 'sanitize_callback' => 'evoro_hero_sanitize_link', 'transport' => 'refresh' ] );
		$wp_customize->add_control( EVORO_POPUP_MOD . $n . '_link', [
			'section'     => 'evoro_home_popups',
			'type'        => 'text',
			'label'       => 'Pop-up ' . $n . ' link (optional)',
			'description' => 'Where a click on the image goes: a page on this site (e.g. /offers/) or a full https:// link.',
		] );
	}
	$wp_customize->add_setting( EVORO_POPUP_MOD . 'delay', [ 'type' => 'theme_mod', 'default' => 2, 'sanitize_callback' => 'absint', 'transport' => 'refresh' ] );
	$wp_customize->add_control( EVORO_POPUP_MOD . 'delay', [ 'section' => 'evoro_home_popups', 'type' => 'number', 'label' => 'Seconds before the first pop-up', 'input_attrs' => [ 'min' => 0, 'max' => 60 ] ] );
	$wp_customize->add_setting( EVORO_POPUP_MOD . 'gap', [ 'type' => 'theme_mod', 'default' => 10, 'sanitize_callback' => 'absint', 'transport' => 'refresh' ] );
	$wp_customize->add_control( EVORO_POPUP_MOD . 'gap', [ 'section' => 'evoro_home_popups', 'type' => 'number', 'label' => 'Seconds after closing one before the next', 'input_attrs' => [ 'min' => 0, 'max' => 600 ] ] );
	$wp_customize->add_setting( EVORO_POPUP_MOD . 'frequency', [ 'type' => 'theme_mod', 'default' => 'session', 'sanitize_callback' => fn( $v ) => isset( EVORO_POPUP_FREQUENCIES[ $v ] ) ? $v : 'session', 'transport' => 'refresh' ] );
	$wp_customize->add_control( EVORO_POPUP_MOD . 'frequency', [ 'section' => 'evoro_home_popups', 'type' => 'select', 'label' => 'How often a visitor sees them', 'choices' => EVORO_POPUP_FREQUENCIES ] );
}
add_action( 'customize_register', 'evoro_home_popups_customizer' );
