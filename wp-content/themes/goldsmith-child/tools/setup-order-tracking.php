<?php
/**
 * Order tracking page (inc/order-tracking.php): the Order Tracking page (/order-tracking/) becomes a plain page holding
 * [evoro_order_tracking]. It was an Elementor page with WooCommerce's own tracking form; Elementor is switched off
 * for it (its old layout stays in _elementor_data, so it can be switched back on in the editor). Creates the page
 * when it is missing. Running it again changes nothing.
 * Run: php tools/setup-order-tracking.php   (from the child theme folder)
 */
require __DIR__ . '/bootstrap.php';
evoro_tool_boot();

$content = '[evoro_order_tracking]';
$page    = get_page_by_path( 'order-tracking' );
if ( ! $page ) {
	$id = wp_insert_post( [ 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Order Tracking', 'post_name' => 'order-tracking', 'post_content' => $content ], true );
	if ( is_wp_error( $id ) ) {
		fwrite( STDERR, $id->get_error_message() . "\n" );
		exit( 1 );
	}
	update_post_meta( $id, '_evoro_managed', 1 );
	evoro_log( "Order Tracking page created ({$id})" );
	exit( 0 );
}
if ( $content === trim( $page->post_content ) && 'builder' !== get_post_meta( $page->ID, '_elementor_edit_mode', true ) ) {
	evoro_log( 'Order Tracking page already set up, nothing changed' );
	exit( 0 );
}
wp_update_post( [ 'ID' => $page->ID, 'post_content' => $content ] );
delete_post_meta( $page->ID, '_elementor_edit_mode' );
update_post_meta( $page->ID, '_evoro_managed', 1 );
evoro_log( "Order Tracking page ({$page->ID}) now shows the Evoro tracking form" );

if ( class_exists( '\Elementor\Plugin' ) ) {
	\Elementor\Plugin::$instance->files_manager->clear_cache();
}
evoro_log( 'Done' );
