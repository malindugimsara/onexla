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
 * Under the page: remove default Reviews form & replace with ONEXLA Enterprise Assurance block
 * ------------------------------------------------------------------------------------------- */

add_filter( 'woocommerce_product_tabs', function ( $tabs ) {
	unset( $tabs['description'], $tabs['additional_information'], $tabs['reviews'] );
	return $tabs;
}, 98 );

/** Disable native WooCommerce product review comments/form across single product pages. */
add_filter( 'comments_open', function ( bool $open, int $post_id ): bool {
	return 'product' === get_post_type( $post_id ) ? false : $open;
}, 99, 2 );

/** Render ONEXLA Enterprise Assurance, Warranty & Direct Specialist CTA block. */
function onexla_product_assurance_html( WC_Product $product ): string {
	$name     = wp_strip_all_tags( $product->get_name() );
	$demo_url = add_query_arg( 'product', rawurlencode( $name ), home_url( '/contact/' ) ) . '#demo';

	$check_svg = '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>';
	$shield_svg = '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>';
	$card_svg = '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>';
	$headset_svg = '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 18v-6a9 9 0 0 1 18 0v6"/><path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"/></svg>';

	return '<section class="onexla-passure" aria-label="ONEXLA Enterprise Assurance">'
		. '<div class="onexla-passure__banner">'
		. '<div class="onexla-passure__copy">'
		. '<span class="onexla-hero__badge">ONEXLA Solutions Desk</span>'
		. '<h3 class="onexla-passure__title">Need Setup Advice, Bulk Pricing or a Live Demo?</h3>'
		. '<p class="onexla-passure__sub">Speak directly with our Sri Lankan POS &amp; HETXA ERP specialists about <strong>' . esc_html( $name ) . '</strong> — multi-branch rollout options, live stock confirmation, and on-site installation.</p>'
		. '</div>'
		. '<div class="onexla-passure__actions">'
		. '<a class="onexla-hero__btn onexla-hero__btn--primary" href="' . esc_url( $demo_url ) . '">Book Free Demo / Quote &rarr;</a>'
		. '</div>'
		. '</div>'
		. '<div class="onexla-passure__grid">'
		. '<div class="onexla-passure__card"><span class="onexla-passure__icon">' . $check_svg . '</span><h4>Free Setup &amp; Training</h4><p>Pre-configured POS hardware, HETXA ERP onboarding, and hands-on cashier training across Sri Lanka.</p></div>'
		. '<div class="onexla-passure__card"><span class="onexla-passure__icon">' . $shield_svg . '</span><h4>Certified Warranty</h4><p>1-year warranty on all brand-new POS gear &amp; 6-month warranty on certified refurbished units.</p></div>'
		. '<div class="onexla-passure__card"><span class="onexla-passure__icon">' . $card_svg . '</span><h4>3&times; Flexible Instalments</h4><p>Split into 3 monthly instalments via Mintpay &amp; Koko, or pay with Visa, Mastercard &amp; PayHere.</p></div>'
		. '<div class="onexla-passure__card"><span class="onexla-passure__icon">' . $headset_svg . '</span><h4>Local Piliyandala Support</h4><p>Walk-in showroom &amp; service desk at 140/1 Moratuwa Rd, Piliyandala · Hotline 0112 617 664.</p></div>'
		. '</div>'
		. '</section>';
}

/**
 * Render ONEXLA Enterprise Assurance once per single product page (replaces Reviews tab & comments form).
 */
function onexla_render_product_assurance_once(): void {
	static $rendered = false;
	if ( $rendered ) {
		return;
	}
	global $product;
	if ( $product instanceof WC_Product ) {
		$rendered = true;
		echo onexla_product_assurance_html( $product ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above
	}
}
add_action( 'woocommerce_after_single_product_summary', 'onexla_render_product_assurance_once', 12 );

/**
 * Replaces Goldsmith's pluggable goldsmith_wc_move_product_reviews() output (which rendered comments_template()).
 */
function goldsmith_wc_move_product_reviews(): void {
	onexla_render_product_assurance_once();
}
