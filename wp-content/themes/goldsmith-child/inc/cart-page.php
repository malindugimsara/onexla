<?php
/**
 * Cart page (2026-12-02), on Goldsmith's own cart templates (no template copies; styling in brand.css):
 *  - above the items: "Your bag (3 items)" and a Continue shopping link;
 *  - each item shows its size and colour (WooCommerce's item data, styled as one line);
 *  - the totals box is the "Order summary", the shipping row reads "Delivery", and under the checkout button
 *    a secure-checkout note with the payment logos (the footer's);
 *  - under it all, "You may also like": 5 products from the cart's categories (2026-12-07).
 * No instalment lines on the cart or checkout (product cards and product pages only: inc/instalments.php).
 */

/** "Your bag (N items)" and Continue shopping, above the items. */
function evoro_cart_heading_html(): string {
	$count = WC()->cart ? (int) WC()->cart->get_cart_contents_count() : 0;
	$shop  = (string) apply_filters( 'woocommerce_return_to_shop_redirect', wc_get_page_permalink( 'shop' ) );
	return '<div class="evoro-cart-head">'
		. '<h2 class="evoro-cart-head__title">Your cart <span class="evoro-cart-head__count">(' . esc_html( sprintf( _n( '%d item', '%d items', $count, 'onexla' ), $count ) ) . ')</span></h2>'
		. '<a class="evoro-cart-head__continue" href="' . esc_url( $shop ) . '">'
		. '<svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><path d="M20 12H5m6-6-6 6 6 6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>'
		. 'Continue shopping</a>'
		. '</div>';
}
add_action( 'woocommerce_before_cart_table', function (): void {
	echo evoro_cart_heading_html(); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above
} );

/** Under the checkout button: a secure-checkout note and the payment logos. */
function evoro_cart_trust_html(): string {
	$logos = '';
	foreach ( [ 'visa' => 'Visa', 'mastercard' => 'Mastercard', 'koko' => 'Koko', 'mintpay' => 'Mintpay', 'payhere' => 'PayHere' ] as $file => $name ) {
		$path = '/assets/img/payments/' . $file . '.png';
		if ( file_exists( get_stylesheet_directory() . $path ) ) {
			$logos .= '<img src="' . esc_url( get_stylesheet_directory_uri() . $path ) . '" alt="' . esc_attr( $name ) . '" width="44" height="28" loading="lazy">';
		}
	}
	return '<div class="evoro-cart-trust">'
		. '<p class="evoro-cart-trust__note"><svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><path d="M7 10V7a5 5 0 0 1 10 0v3M5.5 10h13v10h-13z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/></svg>Secure checkout</p>'
		. ( '' !== $logos ? '<div class="evoro-cart-trust__logos" aria-label="We accept">' . $logos . '</div>' : '' )
		. '</div>';
}
add_action( 'woocommerce_after_cart_totals', function (): void {
	echo evoro_cart_trust_html(); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above
} );

/** Words: "Order summary" for the totals box; "Delivery" for the shipping row (WooCommerce calls it "Shipment"). */
add_filter( 'gettext_goldsmith', function ( $text, $original ) {
	if ( 'Cart totals' === $original && function_exists( 'is_cart' ) && is_cart() ) {
		return 'Order summary';
	}
	return $text;
}, 10, 2 );
add_filter( 'woocommerce_shipping_package_name', function ( $name ) {
	return function_exists( 'is_cart' ) && ( is_cart() || is_checkout() ) ? 'Delivery' : $name;
} );

/**
 * Size and colour under the name, not in it: the cart shows the product's own name ("Wrap Crop Top", linked to the
 * product page) and WooCommerce then lists the variation's attributes as item data ("Size: S  Colour: Ivory").
 */
add_filter( 'woocommerce_cart_item_name', function ( $name, $item ) {
	$product = $item['data'] ?? null;
	if ( ! is_cart() || ! $product instanceof WC_Product_Variation ) {
		return $name;
	}
	$parent = wc_get_product( $product->get_parent_id() );
	return $parent ? esc_html( $parent->get_name() ) : $name;
}, 10, 2 );
add_filter( 'woocommerce_is_attribute_in_product_name', function ( $in_name ) {
	return function_exists( 'is_cart' ) && ( is_cart() || is_checkout() ) ? false : $in_name; // the checkout summary too
} );

/**
 * No "Change address" delivery calculator in the cart (2026-12-07): delivery is free everywhere we deliver (one
 * zone, Sri Lanka), so an address changes nothing here; checkout asks for it. The Delivery row ("Free") stays.
 */
add_filter( 'woocommerce_shipping_show_shipping_calculator', '__return_false' );

/** Item photos: the shop's 3:4 card image instead of Goldsmith's 80px square crop (styled to 96px wide). */
add_filter( 'goldsmith_cart_item_img_size', fn() => 'woocommerce_thumbnail' );

/* ---------- "You may also like" under the cart (2026-12-07) ---------- */

/** How many suggestions: one row of cards on a desktop. */
const EVORO_CART_SUGGESTIONS = 5;

/**
 * The cart's categories: each item's own most specific categories (Tops rather than Women when it is in both),
 * from the product itself for a size or colour of a product.
 *
 * @return int[] product_cat term ids
 */
function evoro_cart_category_ids( array $cart_items ): array {
	$cats = [];
	foreach ( $cart_items as $item ) {
		$product = wc_get_product( (int) ( $item['product_id'] ?? 0 ) );
		if ( ! $product ) {
			continue;
		}
		$own = array_map( 'intval', $product->get_category_ids() );
		foreach ( $own as $id ) {
			$is_parent = false;
			foreach ( $own as $other ) {
				if ( $other !== $id && term_is_ancestor_of( $id, $other, 'product_cat' ) ) {
					$is_parent = true;
					break;
				}
			}
			if ( ! $is_parent ) {
				$cats[] = $id;
			}
		}
	}
	return array_values( array_unique( $cats ) );
}

/**
 * Suggestions for the cart: products from the cart's categories (newest first) that are not in the cart, on show
 * in the catalogue and in stock. Too few there: the rest from those categories' parents (Women for Tops).
 *
 * @return int[] product ids
 */
function evoro_cart_suggestion_ids( array $cart_items, int $limit = EVORO_CART_SUGGESTIONS ): array {
	$cats = evoro_cart_category_ids( $cart_items );
	if ( ! $cats ) {
		return [];
	}
	$parents = [];
	foreach ( $cats as $id ) {
		$parents = array_merge( $parents, get_ancestors( $id, 'product_cat', 'taxonomy' ) );
	}
	$found   = [];
	$exclude = array_map( fn( $item ) => (int) ( $item['product_id'] ?? 0 ), $cart_items );
	foreach ( [ $cats, array_diff( array_unique( $parents ), $cats ) ] as $round ) {
		$slugs = array_values( array_filter( array_map( fn( $id ) => ( $t = get_term( (int) $id, 'product_cat' ) ) instanceof WP_Term ? $t->slug : '', $round ) ) );
		if ( ! $slugs || count( $found ) >= $limit ) {
			continue;
		}
		$found = array_merge( $found, array_map( 'intval', wc_get_products( [
			'category'     => $slugs,
			'exclude'      => array_merge( $exclude, $found ),
			'status'       => 'publish',
			'visibility'   => 'catalog',
			'stock_status' => 'instock',
			'orderby'      => 'date',
			'order'        => 'DESC',
			'limit'        => $limit - count( $found ),
			'return'       => 'ids',
		] ) ) );
	}
	return $found;
}

/**
 * WooCommerce's cross-sells (shown under the cart and the order summary) become the category suggestions; any
 * cross-sells set on a product by hand come first.
 */
add_filter( 'woocommerce_cart_crosssell_ids', function ( $ids, $cart ) {
	$items = $cart instanceof WC_Cart ? $cart->get_cart() : [];
	$ids   = array_map( 'intval', (array) $ids );
	$more  = $items ? evoro_cart_suggestion_ids( $items, EVORO_CART_SUGGESTIONS + count( $ids ) ) : [];
	return array_slice( array_values( array_unique( array_merge( $ids, $more ) ) ), 0, EVORO_CART_SUGGESTIONS );
}, 10, 2 );

/**
 * Up to 5, in that order, under the heading "You may also like": a full-width section of its own after the whole
 * cart (the items and the order summary), not inside the cart's columns.
 */
function evoro_cart_suggestions_display(): void {
	ob_start();
	woocommerce_cross_sell_display( EVORO_CART_SUGGESTIONS, EVORO_CART_SUGGESTIONS, 'none', 'ASC' );
	$html = trim( (string) ob_get_clean() );
	if ( '' !== $html ) {
		echo '<section class="evoro-cart-suggestions" aria-label="You may also like">' . $html . '</section>'; // phpcs:ignore WordPress.Security.EscapeOutput -- WooCommerce's product cards
	}
}
add_action( 'woocommerce_before_cart', function (): void {
	remove_action( 'woocommerce_cart_collaterals', 'woocommerce_cross_sell_display' );
} );
add_action( 'woocommerce_after_cart', 'evoro_cart_suggestions_display' );
add_filter( 'woocommerce_product_cross_sells_products_heading', fn() => 'You may also like' );
