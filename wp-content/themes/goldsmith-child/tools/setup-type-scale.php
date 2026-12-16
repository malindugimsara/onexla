<?php
/**
 * Bayleee-style type scale for the serif headings Evoro's pages already have, set in Elementor's own
 * widget settings so the client can still change them in Elementor. Applies once (later edits by the
 * client are kept); --force re-applies.
 * Run: php tools/setup-type-scale.php   (from the child theme folder)
 */
require __DIR__ . '/bootstrap.php';
evoro_tool_boot();
evoro_apply_once( 'setup-type-scale' );
require __DIR__ . '/lib/type-scale.php';

$docs = [
	(int) get_option( 'page_on_front' ) => [ 'h1' => [ 'size' => 52, 'mobile' => 34 ], 'h2' => [ 'size' => 44, 'mobile' => 30 ] ],
];
// Content pages: the page title (h1) and their in-page section headings (h2, kept at 34px), matching tools/lib/pages.php.
foreach ( [ 'About Us', 'Contact', 'FAQ' ] as $title ) {
	$found = get_posts( [ 'post_type' => 'page', 'title' => $title, 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids' ] );
	if ( $found ) {
		$docs[ (int) $found[0] ] = [ 'h1' => [ 'size' => 44, 'mobile' => 30 ], 'h2' => [ 'size' => 34, 'mobile' => 30 ] ];
	}
}

foreach ( $docs as $post_id => $map ) {
	$raw  = get_post_meta( $post_id, '_elementor_data', true );
	$data = is_string( $raw ) ? json_decode( $raw, true ) : $raw;
	if ( ! $post_id || ! is_array( $data ) ) {
		fwrite( STDERR, "No Elementor data for post {$post_id}\n" );
		exit( 1 );
	}
	update_post_meta( $post_id, '_elementor_data', wp_slash( wp_json_encode( evoro_scale_button_widgets( evoro_scale_heading_widgets( $data, $map ), 13 ) ) ) );
	evoro_log( 'Scaled headings and buttons: ' . get_the_title( $post_id ) . " ({$post_id})" );
}

if ( class_exists( '\Elementor\Plugin' ) ) {
	\Elementor\Plugin::$instance->files_manager->clear_cache();
	evoro_log( 'Elementor CSS cache cleared' );
}

evoro_mark_applied( 'setup-type-scale' );
evoro_log( 'Done' );
