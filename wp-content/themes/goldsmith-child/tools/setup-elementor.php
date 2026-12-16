<?php
/**
 * Elementor documents for the Evoro look. Safe to run repeatedly (documents are found by title).
 * Run: php tools/setup-elementor.php   (from the child theme folder)
 */
require __DIR__ . '/bootstrap.php';
evoro_tool_boot();
evoro_apply_once( 'elementor' );
require __DIR__ . '/lib/elementor.php';


$offers_url = home_url( '/offers/' );

/* The message bar above the header replaced the Elementor top bar: inc/header.php, tools/setup-header.php. */

/* ---------- Homepage ---------- */
require __DIR__ . '/lib/homepage.php';
$home_id = evoro_build_homepage( $offers_url );
evoro_log( "Home: {$home_id} (front page)" );

/* ---------- Product page popups: size guide, delivery & returns (Goldsmith templates 24 / 125) ---------- */
$opt      = get_option( 'goldsmith' );
$sizes    = [ [ 'XS', 32, 25, 35 ], [ 'S', 34, 27, 37 ], [ 'M', 36, 29, 39 ], [ 'L', 38, 31, 41 ], [ 'XL', 40, 33, 43 ], [ 'XXL', 42, 35, 45 ] ];
$rows     = implode( '', array_map( fn( $r ) => "<tr><td>{$r[0]}</td><td>{$r[1]}</td><td>{$r[2]}</td><td>{$r[3]}</td></tr>", $sizes ) );
$size_doc = [ evoro_el_section( [ 'css_classes' => 'evoro-size-guide', 'padding' => evoro_h_pad( 8, 8, 0 ) ], [ [ 'widgets' => [
	evoro_h_heading( 'Size <em class="evoro-accent">Guide</em>', 32, '#1B2236', 'left', 'h3' ),
	evoro_el_widget( 'text-editor', array_merge( [
		'editor'     => '<table class="evoro-size-table"><thead><tr><th>Size</th><th>Chest (in)</th><th>Waist (in)</th><th>Hip (in)</th></tr></thead><tbody>' . $rows . '</tbody></table>'
			. '<p class="evoro-note">Body measurements in inches. Between sizes? Choose the larger size for a relaxed fit.</p>'
			. '<p class="evoro-note"><strong>placeholder</strong> measurements, to be replaced with the Evoro size chart.</p>',
		'text_color' => '#1B2236',
	], evoro_el_typo( 'Montserrat', 13, '400' ) ) ),
] ] ] ) ];
$delivery_doc = [ evoro_el_section( [ 'css_classes' => 'evoro-delivery', 'padding' => evoro_h_pad( 8, 8, 0 ) ], [ [ 'widgets' => [
	evoro_h_heading( 'Delivery &amp; <em class="evoro-accent">Returns</em>', 32, '#1B2236', 'left', 'h3' ),
	evoro_el_widget( 'text-editor', array_merge( [
		'editor'     => '<h4>Delivery</h4><ul><li>Island-wide delivery: Colombo and suburbs in 1–2 working days, other areas in 2–4 working days.</li><li><strong>Free delivery on orders over Rs 10,000.</strong> Below that a flat delivery fee applies at checkout.</li><li>Cash on delivery and card / instalment payments available.</li></ul>'
			. '<h4>Returns &amp; exchanges</h4><ul><li>Exchange or return unworn items with tags within 7 days of delivery.</li><li>Sale items can be exchanged for size only.</li><li>Contact us on WhatsApp or email with your order number to start a return.</li></ul>'
			. '<p class="evoro-note"><strong>Placeholder</strong> terms, to be replaced with Evoro\'s real delivery and returns policy.</p>',
		'text_color' => '#1B2236',
	], evoro_el_typo( 'Montserrat', 13, '400' ) ) ),
] ] ] ) ];
foreach ( [ 'single_shop_size_guide_template' => [ 'Evoro Size Guide', $size_doc ], 'single_shop_delivery_template' => [ 'Evoro Delivery & Returns', $delivery_doc ] ] as $key => [ $title, $doc ] ) {
	$id = evoro_upsert_elementor_doc( $title, 'section', $doc );
	$old = (int) ( $opt[ $key ] ?? 0 );
	evoro_set_goldsmith( [ $key => (string) $id ] );
	if ( $old && $old !== $id && get_post( $old ) && ! get_post_meta( $old, '_evoro_managed', true ) ) {
		wp_delete_post( $old, true ); // the demo jewelry template
	}
	evoro_log( "{$title}: {$id}" );
}

/* ---------- Offers page (plain WordPress page, not Elementor: offers are managed in the dashboard) ---------- */
$offers = get_page_by_path( 'offers' );
$offers_id = $offers ? $offers->ID : 0;
$offers_id = wp_insert_post( [
	'ID'           => $offers_id,
	'post_type'    => 'page',
	'post_status'  => 'publish',
	'post_title'   => 'Offers',
	'post_name'    => 'offers',
	'post_content' => '[evoro_offers]',
], true );
if ( is_wp_error( $offers_id ) ) {
	fwrite( STDERR, 'Offers page: ' . $offers_id->get_error_message() . "\n" );
	exit( 1 );
}
update_post_meta( $offers_id, '_evoro_managed', 1 );
delete_post_meta( $offers_id, '_elementor_edit_mode' );
evoro_log( "Offers page: {$offers_id}" );

/* ---------- Wishlist page: Goldsmith's own wishlist (the demo page used an uninstalled plugin's [woosw_list]) ---------- */
$wishlist = get_posts( [ 'post_type' => 'page', 'title' => 'Wishlist', 'numberposts' => 1 ] );
if ( $wishlist ) {
	wp_update_post( [ 'ID' => $wishlist[0]->ID, 'post_content' => '[goldsmith_wishlist]' ] );
	update_post_meta( $wishlist[0]->ID, '_evoro_managed', 1 );
	delete_post_meta( $wishlist[0]->ID, '_elementor_edit_mode' );
	evoro_set_goldsmith( [ 'wishlist_page_id' => (string) $wishlist[0]->ID ] );
	evoro_log( "Wishlist page: {$wishlist[0]->ID}" );
}

/* ---------- Footer ---------- */
require __DIR__ . '/lib/footer.php';
$footer_id = evoro_build_footer();
evoro_log( "Footer: {$footer_id}" );

/* ---------- Content pages: About Us, Contact, FAQ ---------- */
require __DIR__ . '/lib/pages.php';
evoro_build_content_pages();

/* Mobile side-menu copyright (demo: "Made with passion by Ninetheme") */
evoro_set_goldsmith( [ 'sidebar_menu_copyright' => '<p>© 2026 Evoro Clothing</p>' ] );

evoro_mark_applied( 'elementor' );
