<?php
/**
 * Product page layout (2026-12-02):
 *  - Photos: every photo (main first, then the gallery) in a 2-column grid, no thumbnail strip; a click opens the
 *    lightbox. Phones: a one-photo slider with dots. A colour with its own photo swaps the first photo
 *    (assets/js/product-options.js).
 *  - The short description is not printed under the price: it opens the Product information section instead.
 *  - Right column, after Add to cart: SKU and Category, then Product information (the description), Size guide and
 *    Delivery information (Goldsmith's Size guide and Delivery templates) as fold-out sections; Goldsmith's popup
 *    buttons for those go.
 *  - Under the page: only the Reviews and Q & A tabs.
 */

/* ---------------------------------------------------------------------------------------------
 * Photos
 * ------------------------------------------------------------------------------------------- */

add_filter( 'goldsmith_product_thumbs_layout', fn() => 'grid' );

/** @return int[] the photos in order: the main photo, then the gallery (images only, no repeats). */
function evoro_product_photo_ids( WC_Product $product ): array {
	$ids = array_merge( [ (int) $product->get_image_id() ], array_map( 'intval', $product->get_gallery_image_ids() ) );
	return array_values( array_unique( array_filter( $ids, fn( $id ) => $id && wp_attachment_is_image( $id ) ) ) );
}

function evoro_product_gallery_html( WC_Product $product ): string {
	$ids = evoro_product_photo_ids( $product );
	if ( ! $ids ) {
		return '<div class="evoro-pgallery evoro-pgallery--empty">' . wc_placeholder_img( 'woocommerce_single' ) . '</div>';
	}
	$name = wp_strip_all_tags( $product->get_name() );
	$out  = '<div class="evoro-pgallery" data-count="' . count( $ids ) . '">';
	foreach ( $ids as $i => $id ) {
		$alt  = trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) );
		$alt  = '' !== $alt ? $alt : $name . ( $i ? ' – photo ' . ( $i + 1 ) : '' );
		$out .= '<a class="evoro-pgallery__item' . ( 0 === $i ? ' evoro-pgallery__item--first' : '' ) . '" href="' . esc_url( (string) wp_get_attachment_image_url( $id, 'full' ) ) . '" data-fancybox="evoro-gallery" aria-label="' . esc_attr( 'Open photo ' . ( $i + 1 ) . ' of ' . count( $ids ) ) . '">'
			. wp_get_attachment_image( $id, 'woocommerce_single', false, [
				'class'   => 'evoro-pgallery__img',
				'alt'     => $alt,
				'sizes'   => '(max-width: 767px) 85vw, (max-width: 1199px) 30vw, 380px',
				'loading' => $i < 2 ? 'eager' : 'lazy',
			] )
			. '</a>';
	}
	return $out . '</div>';
}

/** Goldsmith's grid gallery is pluggable (function_exists); the child theme loads first, so this one is used. */
function goldsmith_product_gallery_grid() {
	global $product;
	if ( $product instanceof WC_Product ) {
		echo evoro_product_gallery_html( $product ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above
	}
}

/** The lightbox script (Goldsmith's fancybox) for the photo grid. */
add_action( 'wp_enqueue_scripts', function (): void {
	if ( function_exists( 'is_product' ) && is_product() ) {
		wp_enqueue_script( 'fancybox' );
		wp_enqueue_style( 'fancybox' );
	}
}, 20 );

/* ---------------------------------------------------------------------------------------------
 * Right column: fold-out sections after Add to cart
 * ------------------------------------------------------------------------------------------- */

/** Goldsmith's popup-buttons row is pluggable: keep only its estimated delivery line. */
function goldsmith_product_popup_details() {
	if ( function_exists( 'goldsmith_product_estimated_delivery' ) ) {
		ob_start();
		goldsmith_product_estimated_delivery();
		$html = trim( (string) ob_get_clean() );
		if ( '' !== $html ) {
			echo '<div class="goldsmith-summary-item goldsmith-product-popup-details">' . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- Goldsmith markup
		}
	}
}
add_action( 'woocommerce_single_product_summary', 'goldsmith_product_popup_details', 35 );

/** An Elementor template's content ('' when there is none). */
function evoro_elementor_template_html( int $id ): string {
	if ( ! $id || 'publish' !== get_post_status( $id ) || ! class_exists( '\Elementor\Plugin' ) ) {
		return '';
	}
	return (string) \Elementor\Plugin::instance()->frontend->get_builder_content_for_display( $id, true );
}

/** The product's warranty/spec guide template (Goldsmith's template slot). */
function evoro_product_size_guide_id( WC_Product $product ): int {
	$own = absint( get_post_meta( $product->get_id(), 'goldsmith_product_size_guide', true ) );
	if ( $own ) {
		return $own;
	}
	return absint( function_exists( 'goldsmith_settings' ) ? goldsmith_settings( 'single_shop_size_guide_template', 0 ) : 0 );
}

/** @return array<int, array{id: string, title: string, html: string}> the sections that have content. */
function evoro_product_info_sections( WC_Product $product ): array {
	// The short description first (it no longer shows under the price), then the full description
	$about = trim( trim( (string) $product->get_short_description() ) . "\n\n" . trim( (string) $product->get_description() ) );
	$guide = evoro_product_size_guide_id( $product );
	$deliv = absint( function_exists( 'goldsmith_settings' ) ? goldsmith_settings( 'single_shop_delivery_template', 0 ) : 0 );
	$all   = [
		[ 'id' => 'info', 'title' => 'Product specifications & overview', 'html' => '' !== $about ? (string) apply_filters( 'the_content', $about ) : '' ],
		[ 'id' => 'size', 'title' => 'Warranty & technical support', 'html' => evoro_elementor_template_html( $guide ) ],
		[ 'id' => 'delivery', 'title' => 'Delivery & installation', 'html' => evoro_elementor_template_html( $deliv ) ],
	];
	return array_values( array_filter( $all, fn( $s ) => '' !== trim( wp_strip_all_tags( $s['html'], true ) ) || str_contains( $s['html'], '<table' ) ) );
}

function evoro_product_info_html( WC_Product $product ): string {
	$sections = evoro_product_info_sections( $product );
	if ( ! $sections ) {
		return '';
	}
	$out = '<div class="goldsmith-summary-item evoro-pinfo">';
	foreach ( $sections as $i => $s ) {
		// One open at a time: the shared name groups them (product-options.js does the same for older browsers)
		$out .= '<details name="evoro-pinfo" class="evoro-pinfo__item evoro-pinfo__item--' . esc_attr( $s['id'] ) . '"' . ( 0 === $i && 'info' === $s['id'] ? ' open' : '' ) . '>'
			. '<summary>' . esc_html( $s['title'] ) . '<svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><path d="m6 9 6 6 6-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></summary>'
			. '<div class="evoro-pinfo__body">' . $s['html'] . '</div>'
			. '</details>';
	}
	return $out . '</div>';
}

add_action( 'woocommerce_single_product_summary', function (): void {
	global $product;
	if ( $product instanceof WC_Product ) {
		$demo_url = add_query_arg( 'product', rawurlencode( $product->get_name() ), home_url( '/contact/' ) ) . '#demo';
		$is_erp   = has_term( 'hetxa-erp', 'product_cat', $product->get_id() );
		$label    = $is_erp ? 'Book a Free HETXA ERP Live Demo' : 'Request Bulk Quote / Technical Demo';
		echo '<div class="goldsmith-summary-item onexla-product-demo">'
			. '<a class="onexla-demo-cta" href="' . esc_url( $demo_url ) . '">' . esc_html( $label ) . ' &rarr;</a>'
			. '</div>';
	}
}, 32 );

add_action( 'woocommerce_single_product_summary', function (): void {
	global $product;
	if ( $product instanceof WC_Product ) {
		echo evoro_product_info_html( $product ); // phpcs:ignore WordPress.Security.EscapeOutput -- the description and templates are the shop's own content
	}
}, 36 );

/**
 * No "Ordered: 0 · Items available: 10" bar: the stock line above Add to cart already gives the count for the picked
 * size and colour (inc/product-options.php). Goldsmith's bar is pluggable; the child theme loads first.
 */
function goldsmith_product_stock_progress_bar() {}

/**
 * No short description under the price: it is in Product information (WooCommerce prints it at 20).
 * SKU and Category (2026-12-07): right after Add to cart, above the estimated delivery line (35) and the fold-out
 * sections with Delivery information (36), instead of under them (WooCommerce prints them at 40).
 */
add_action( 'woocommerce_before_single_product', function (): void {
	remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_excerpt', 20 );
	if ( remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_meta', 40 ) ) {
		add_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_meta', 34 );
	}
} );

/* ---------------------------------------------------------------------------------------------
 * Under the page: only Reviews and Q & A
 * ------------------------------------------------------------------------------------------- */

add_filter( 'woocommerce_product_tabs', function ( $tabs ) {
	unset( $tabs['description'], $tabs['additional_information'] );
	return $tabs;
}, 98 );
