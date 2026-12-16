<?php
/**
 * Removes the photo gallery section (class evoro-home-gallery) from the live Home document (2026-12-02).
 * Every other section and Elementor edit stays. Running it again changes nothing.
 * Run: php tools/setup-homepage-no-gallery.php   (from the child theme folder)
 */
require __DIR__ . '/bootstrap.php';
evoro_tool_boot();
require_once __DIR__ . '/lib/homepage-v2.php';

$home = (int) get_option( 'page_on_front' );
$raw  = get_post_meta( $home, '_elementor_data', true );
$data = is_string( $raw ) ? json_decode( $raw, true ) : $raw;
if ( ! $home || ! is_array( $data ) ) {
	fwrite( STDERR, "No Elementor data for the front page ({$home})\n" );
	exit( 1 );
}
$out = evoro_homepage_without( $data, [ 'evoro-home-gallery' ] );
if ( count( $out ) === count( $data ) ) {
	evoro_log( 'No gallery section on ' . get_the_title( $home ) . ', nothing changed' );
	exit( 0 );
}
update_post_meta( $home, '_elementor_data', wp_slash( wp_json_encode( $out ) ) );
evoro_log( 'Gallery section removed from ' . get_the_title( $home ) . " ({$home})" );

if ( class_exists( '\Elementor\Plugin' ) ) {
	\Elementor\Plugin::$instance->files_manager->clear_cache();
	evoro_log( 'Elementor CSS cache cleared' );
}
evoro_log( 'Done' );
