<?php
/**
 * Homepage hero slider (docs/superpowers/specs/2026-11-14-evoro-hero-slider-design.md): replaces the
 * homepage's baked-text banner sections with the [evoro_hero] section and sets the default photo.
 * Applies once; --force re-applies (the client's slide photos and text in the Customizer are kept).
 * Run: php tools/setup-hero.php   (from the child theme folder)
 */
require __DIR__ . '/bootstrap.php';
evoro_tool_boot();
evoro_apply_once( 'setup-hero' );
require_once __DIR__ . '/lib/hero.php';

$photo = evoro_hero_placeholder_id();
update_option( 'evoro_hero_fallback_id', $photo, false );
if ( null === get_theme_mod( 'evoro_hero_slide_1', null ) ) {
	set_theme_mod( 'evoro_hero_slide_1', $photo );
}
evoro_log( "Default hero photo: {$photo}" );

$home = (int) get_option( 'page_on_front' );
$raw  = get_post_meta( $home, '_elementor_data', true );
$data = is_string( $raw ) ? json_decode( $raw, true ) : $raw;
if ( ! $home || ! is_array( $data ) ) {
	fwrite( STDERR, "No Elementor data for the front page ({$home})\n" );
	exit( 1 );
}
$json = wp_json_encode( evoro_replace_hero_sections( $data, evoro_hero_section() ) );
if ( ! str_contains( $json, '[evoro_hero]' ) ) {
	fwrite( STDERR, "The front page has no hero section to replace\n" );
	exit( 1 );
}
update_post_meta( $home, '_elementor_data', wp_slash( $json ) );
evoro_log( 'Hero section set on ' . get_the_title( $home ) . " ({$home})" );

if ( class_exists( '\Elementor\Plugin' ) ) {
	\Elementor\Plugin::$instance->files_manager->clear_cache();
	evoro_log( 'Elementor CSS cache cleared' );
}

evoro_mark_applied( 'setup-hero' );
evoro_log( 'Done' );
