<?php
/**
 * Product page options: Size and Colour as tags (Goldsmith's "button" swatches, set by
 * tools/setup-product-page.php) with colour dots, sold-out combinations greyed out, and keyboard support
 * (assets/js/product-options.js); stock shows only a low-stock warning, and the quantity stops at the stock.
 * Design: docs/superpowers/specs/2026-11-25-evoro-product-photos-and-options-design.md.
 */

/** A sold-out size/colour combination can't be picked: WooCommerce never marks it enabled, so its tag greys out. */
function evoro_variation_is_active( bool $active, WC_Product_Variation $variation ): bool {
	return $active && $variation->is_in_stock();
}
add_filter( 'woocommerce_variation_is_active', 'evoro_variation_is_active', 10, 2 );

/** Always send every combination's availability with the page, so greying works for large size × colour grids. */
add_filter( 'woocommerce_ajax_variation_threshold', fn( $n ) => max( (int) $n, 100 ) );

/**
 * Colour tags get their dot (the term's evoro_colour_hex): after Goldsmith's swatches (priority 199) have
 * drawn the tags, a dot span goes in at the start of each colour tag that has a colour.
 */
function evoro_colour_tag_dots( string $html, array $args ): string {
	if ( 'pa_colour' !== ( $args['attribute'] ?? '' ) || ! taxonomy_exists( 'pa_colour' ) ) {
		return $html;
	}
	foreach ( (array) ( $args['options'] ?? [] ) as $slug ) {
		$term = get_term_by( 'slug', (string) $slug, 'pa_colour' );
		$hex  = $term instanceof WP_Term ? evoro_colour_hex( $term ) : '';
		if ( '' === $hex ) {
			continue;
		}
		$needle = 'data-term="' . esc_attr( (string) $slug ) . '">';
		$html   = str_replace( $needle, $needle . '<span class="evoro-tag__dot" style="--evoro-colour:' . esc_attr( $hex ) . '" aria-hidden="true"></span>', $html );
	}
	return $html;
}
add_filter( 'woocommerce_dropdown_variation_attribute_options_html', 'evoro_colour_tag_dots', 200, 2 );

/**
 * Stock text: the count for the product, or for the picked size and colour (each variation has its own stock,
 * set on Products → edit → Variations): "8 in stock"; at or below the low-stock level (WooCommerce → Settings →
 * Products → Inventory, 3) "Only 2 left". Out of stock and unmanaged stock are unchanged.
 */
function evoro_availability_text( string $text, WC_Product $product ): string {
	if ( ! $product->managing_stock() || ! $product->is_in_stock() || $product->backorders_allowed() ) {
		return $text; // backorders: more can be ordered than the count, so WooCommerce's own text stays
	}
	$qty = (int) $product->get_stock_quantity();
	return $qty <= wc_get_low_stock_amount( $product ) ? sprintf( 'Only %d left', $qty ) : sprintf( '%d in stock', $qty );
}

/** The stock line's class: low stock gets its own, so "Only 2 left" stands out from "8 in stock". */
function evoro_availability_class( string $class, WC_Product $product ): string {
	if ( 'in-stock' === $class && $product->managing_stock() && ! $product->backorders_allowed()
		&& (int) $product->get_stock_quantity() <= wc_get_low_stock_amount( $product ) ) {
		$class .= ' evoro-stock-low';
	}
	return $class;
}
add_filter( 'woocommerce_get_availability_class', 'evoro_availability_class', 10, 2 );
add_filter( 'woocommerce_get_availability_text', 'evoro_availability_text', 10, 2 );

function evoro_enqueue_product_options_script(): void {
	$file = get_stylesheet_directory() . '/assets/js/product-options.js';
	if ( is_product() && file_exists( $file ) ) {
		wp_enqueue_script( 'evoro-product-options', get_stylesheet_directory_uri() . '/assets/js/product-options.js', [ 'jquery' ], (string) filemtime( $file ), true );
	}
}
add_action( 'wp_enqueue_scripts', 'evoro_enqueue_product_options_script' );
