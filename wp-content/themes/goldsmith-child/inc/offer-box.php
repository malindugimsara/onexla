<?php
/**
 * Evoro product-page offer box: the deals this product counts toward, right under the price
 * and instalment line. Empty (no markup) until something fills the evoro_product_offers filter,
 * which the offers engine does in Part 3.
 */

function evoro_offer_box_html( WC_Product $product ): string {
	/**
	 * Plain-text offer lines for this product, e.g. "Add any bottom and save 15%".
	 *
	 * @param string[]   $lines
	 * @param WC_Product $product
	 */
	$lines = (array) apply_filters( 'evoro_product_offers', [], $product );
	$lines = array_values( array_filter( array_map( fn( $l ) => trim( (string) $l ), $lines ), 'strlen' ) );
	if ( ! $lines ) {
		return '';
	}
	$items = implode( '', array_map( fn( $l ) => '<li>' . esc_html( $l ) . '</li>', $lines ) );
	return '<div class="evoro-offer-box"><ul>' . $items . '</ul></div>';
}

/**
 * Right after the single price template, after the instalment line (priority 10).
 * Like the instalment line, it follows the price template because Goldsmith moves the price per layout.
 */
function evoro_offer_box_after_single_price( string $template_name ): void {
	static $done = [];
	global $product;
	if ( 'single-product/price.php' !== $template_name || ! $product instanceof WC_Product || isset( $done[ $product->get_id() ] ) ) {
		return;
	}
	$done[ $product->get_id() ] = true;
	echo evoro_offer_box_html( $product ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above
}
add_action( 'woocommerce_after_template_part', 'evoro_offer_box_after_single_price', 11, 1 );
