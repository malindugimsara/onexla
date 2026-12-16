<?php
/**
 * Homepage v2 (docs/superpowers/specs/2026-11-21-evoro-homepage-v2-design.md) on the live Home document:
 * removes the offer band, collection and why sections, adds the two-photo gallery after New Arrivals, and
 * shows 5 category cards per row. Other Elementor edits are kept. Seeds the gallery photos if none are set.
 * Applies once; --force re-applies (same result: the change is idempotent).
 * Run: php tools/setup-homepage-v2.php   (from the child theme folder)
 */
require __DIR__ . '/bootstrap.php';
evoro_tool_boot();
evoro_apply_once( 'setup-homepage-v2' );
require_once __DIR__ . '/lib/homepage-v2.php';

$home = (int) get_option( 'page_on_front' );
$raw  = get_post_meta( $home, '_elementor_data', true );
$data = is_string( $raw ) ? json_decode( $raw, true ) : $raw;
if ( ! $home || ! is_array( $data ) ) {
	fwrite( STDERR, "No Elementor data for the front page ({$home})\n" );
	exit( 1 );
}
update_post_meta( $home, '_elementor_data', wp_slash( wp_json_encode( evoro_homepage_v2( $data ) ) ) );
evoro_log( 'Homepage v2 applied to ' . get_the_title( $home ) . " ({$home})" );

$had = null !== get_theme_mod( 'evoro_gallery_image_1', null ) || null !== get_theme_mod( 'evoro_gallery_image_2', null );
evoro_seed_home_gallery();
evoro_log( $had ? 'Homepage gallery kept (already set)' : 'Homepage gallery seeded: ' . get_theme_mod( 'evoro_gallery_image_1' ) . ', ' . get_theme_mod( 'evoro_gallery_image_2' ) );

if ( class_exists( '\Elementor\Plugin' ) ) {
	\Elementor\Plugin::$instance->files_manager->clear_cache();
	evoro_log( 'Elementor CSS cache cleared' );
}

evoro_mark_applied( 'setup-homepage-v2' );
evoro_log( 'Done' );
