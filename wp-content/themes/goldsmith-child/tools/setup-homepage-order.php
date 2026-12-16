<?php
/**
 * Puts the live Home document in the 2026-12-07 order (tools/lib/homepage-order.php): hero, categories, New Arrivals,
 * Hot Offers (added), Trending (was Best Sellers), Men's, Women's and Unisex collections, reviews, newsletter.
 * Every section's own settings and Elementor edits stay. Running it again changes nothing.
 * Run: php tools/setup-homepage-order.php   (from the child theme folder)
 */
require __DIR__ . '/bootstrap.php';
evoro_tool_boot();
require_once __DIR__ . '/lib/homepage-order.php';

$home = (int) get_option( 'page_on_front' );
$raw  = get_post_meta( $home, '_elementor_data', true );
$data = is_string( $raw ) ? json_decode( $raw, true ) : $raw;
if ( ! $home || ! is_array( $data ) ) {
	fwrite( STDERR, "No Elementor data for the front page ({$home})\n" );
	exit( 1 );
}
$out = evoro_homepage_in_order( $data );
if ( wp_json_encode( $out ) === wp_json_encode( $data ) ) {
	evoro_log( get_the_title( $home ) . ' is already in order, nothing changed' );
	exit( 0 );
}
update_post_meta( $home, '_elementor_data', wp_slash( wp_json_encode( $out ) ) );
evoro_log( 'Homepage order set on ' . get_the_title( $home ) . " ({$home}): New Arrivals, Hot Offers, Trending, Men, Women, Unisex" );

if ( class_exists( '\Elementor\Plugin' ) ) {
	\Elementor\Plugin::$instance->files_manager->clear_cache();
	evoro_log( 'Elementor CSS cache cleared' );
}
evoro_log( 'Done' );
