<?php
/**
 * Exports the database-held parts of the Evoro look into the child theme, so they live in git:
 *   exports/redux-goldsmith.json          Goldsmith (Redux) theme options
 *   exports/elementor/{slug}.json         Evoro's Elementor documents
 * Run after any Elementor or theme-options change: php tools/export.php   (from the child theme folder)
 * These are backups and a change history; the site itself goes live by moving the whole database.
 */
require __DIR__ . '/bootstrap.php';
evoro_tool_boot();

$dir = dirname( __DIR__ ) . '/exports';
wp_mkdir_p( $dir . '/elementor' );
$json = fn( $data ) => wp_json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "\n";

file_put_contents( $dir . '/redux-goldsmith.json', $json( get_option( 'goldsmith', [] ) ) );
evoro_log( 'exports/redux-goldsmith.json' );

$docs = [
	[ 'page', 'Home' ], [ 'page', 'About Us' ], [ 'page', 'Contact' ], [ 'page', 'FAQ' ],
	[ 'elementor_library', 'Evoro Footer' ],
	[ 'elementor_library', 'Evoro Size Guide' ], [ 'elementor_library', 'Evoro Delivery & Returns' ],
];
foreach ( $docs as [ $type, $title ] ) {
	$found = get_posts( [ 'post_type' => $type, 'title' => $title, 'post_status' => 'any', 'numberposts' => 1 ] );
	if ( ! $found ) {
		fwrite( STDERR, "Missing {$type} '{$title}'\n" );
		exit( 1 );
	}
	$post = $found[0];
	$slug = sanitize_title( str_replace( '&', '', $title ) );
	file_put_contents( "{$dir}/elementor/{$slug}.json", $json( [
		'title'                    => $post->post_title,
		'type'                     => $type,
		'template_type'            => get_post_meta( $post->ID, '_elementor_template_type', true ),
		'_elementor_data'          => json_decode( (string) get_post_meta( $post->ID, '_elementor_data', true ), true ),
		'_elementor_page_settings' => get_post_meta( $post->ID, '_elementor_page_settings', true ) ?: new stdClass(),
	] ) );
	evoro_log( "exports/elementor/{$slug}.json" );
}
