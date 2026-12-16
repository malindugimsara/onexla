<?php
/**
 * Product pages all alike (2026-12-03): every sample product gets Size and Colour pickers.
 *  - The sample products (_evoro_sample) that are still "simple" (their sizes and colours only listed as information)
 *    become variable products: one variation per size × colour, the product's own price and sale price, stock 10
 *    each, no backorders.
 *  - The leftover "Test" product (not a sample: no SKU, sizes, colours or stock) goes to the Trash (restorable for
 *    30 days from Products → Trash).
 * Running it again changes nothing.
 * Run: php tools/setup-sample-variations.php   (from the child theme folder)
 */
require __DIR__ . '/bootstrap.php';
evoro_tool_boot();

const EVORO_SAMPLE_VARIATION_STOCK = 10;

$ids = get_posts( [ 'post_type' => 'product', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => '_evoro_sample', 'meta_value' => '1' ] );
foreach ( $ids as $id ) {
	$simple = wc_get_product( $id );
	if ( ! $simple || ! $simple->is_type( 'simple' ) ) {
		continue;
	}
	$sizes   = wc_get_product_terms( $id, 'pa_size', [ 'fields' => 'all' ] );
	$colours = wc_get_product_terms( $id, 'pa_colour', [ 'fields' => 'all' ] );
	if ( ! $sizes || ! $colours ) {
		evoro_log( "{$simple->get_name()} ({$id}): no sizes or colours to make options from, left as it is" );
		continue;
	}
	$regular = $simple->get_regular_price();
	$sale    = $simple->get_sale_price();

	// The product becomes variable; its attributes now make the variations
	wp_set_object_terms( $id, 'variable', 'product_type' );
	wc_delete_product_transients( $id );
	$product    = new WC_Product_Variable( $id );
	$attributes = [];
	foreach ( [ 'pa_size' => $sizes, 'pa_colour' => $colours ] as $tax => $terms ) {
		$a = new WC_Product_Attribute();
		$a->set_id( wc_attribute_taxonomy_id_by_name( $tax ) );
		$a->set_name( $tax );
		$a->set_options( wp_list_pluck( $terms, 'term_id' ) );
		$a->set_position( 'pa_size' === $tax ? 0 : 1 );
		$a->set_visible( true );
		$a->set_variation( true );
		$attributes[] = $a;
	}
	$product->set_attributes( $attributes );
	$product->set_manage_stock( false ); // stock lives on each size × colour
	$product->set_stock_quantity( null );
	$product->save();

	$made = 0;
	foreach ( $sizes as $size ) {
		foreach ( $colours as $colour ) {
			$v = new WC_Product_Variation();
			$v->set_parent_id( $id );
			$v->set_attributes( [ 'pa_size' => $size->slug, 'pa_colour' => $colour->slug ] );
			$v->set_regular_price( $regular );
			if ( '' !== (string) $sale ) {
				$v->set_sale_price( $sale );
			}
			$v->set_manage_stock( true );
			$v->set_stock_quantity( EVORO_SAMPLE_VARIATION_STOCK );
			$v->set_backorders( 'no' );
			$v->set_status( 'publish' );
			$v->save();
			$made++;
		}
	}
	WC_Product_Variable::sync( $id );
	wc_delete_product_transients( $id );
	evoro_log( "{$simple->get_name()} ({$id}): now {$made} options (" . count( $sizes ) . ' sizes × ' . count( $colours ) . ' colours), ' . EVORO_SAMPLE_VARIATION_STOCK . ' in stock each' );
}

// The leftover "Test" product: only one that is not a sample and has no SKU
foreach ( get_posts( [ 'post_type' => 'product', 'post_status' => [ 'publish', 'draft', 'private' ], 'title' => 'Test', 'numberposts' => -1 ] ) as $post ) {
	$p = wc_get_product( $post->ID );
	if ( $p && ! get_post_meta( $post->ID, '_evoro_sample', true ) && '' === (string) $p->get_sku() ) {
		wp_trash_post( $post->ID );
		evoro_log( "Test ({$post->ID}): moved to the Trash" );
	}
}

evoro_log( 'Done' );
