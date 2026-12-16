<?php
/**
 * Homepage v3 (docs/superpowers/specs/2026-11-24-evoro-homepage-v3-design.md) on the live Home document:
 * no "Shop by Category" title, bold sans section titles, space above "View all new in", and the reviews as a
 * card slider. Other Elementor edits are kept. Applies once; --force re-applies (same result: idempotent).
 * Run: php tools/setup-homepage-v3.php   (from the child theme folder)
 */
require __DIR__ . '/bootstrap.php';
evoro_tool_boot();
evoro_apply_once( 'setup-homepage-v3' );
require_once __DIR__ . '/lib/homepage-v3.php';

$home = (int) get_option( 'page_on_front' );
$raw  = get_post_meta( $home, '_elementor_data', true );
$data = is_string( $raw ) ? json_decode( $raw, true ) : $raw;
if ( ! $home || ! is_array( $data ) ) {
	fwrite( STDERR, "No Elementor data for the front page ({$home})\n" );
	exit( 1 );
}
update_post_meta( $home, '_elementor_data', wp_slash( wp_json_encode( evoro_homepage_v3( $data ) ) ) );
evoro_log( 'Homepage v3 applied to ' . get_the_title( $home ) . " ({$home})" );

if ( class_exists( '\Elementor\Plugin' ) ) {
	\Elementor\Plugin::$instance->files_manager->clear_cache();
	evoro_log( 'Elementor CSS cache cleared' );
}

evoro_mark_applied( 'setup-homepage-v3' );
evoro_log( 'Done' );
