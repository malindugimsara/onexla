<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Initialize conflict-detection flag.
global $koko_conflicting_plugins;
$koko_conflicting_plugins = array();

$darazbnpl_active_plugins = get_option( 'active_plugins', array() );
if ( is_array( $darazbnpl_active_plugins ) && in_array( 'woo-discount-rules/woo-discount-rules.php', apply_filters( 'active_plugins', $darazbnpl_active_plugins ), true ) ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core WP filter, not our hook.
	$koko_conflicting_plugins = array( 'woo-discount-rules' );
}

// Filterable Koko base URL.
if ( ! defined( 'KOKO_BASE_URL' ) ) {
	define( 'KOKO_BASE_URL', apply_filters( 'koko_base_url', 'https://paykoko.com/' ) );
}

// Enqueue frontend assets.
add_action( 'wp_enqueue_scripts', function () {
	wp_register_style( 'paykoko-style', plugins_url( '/assets/css/my_style.css', __FILE__ ), array(), '3.0.4' );
	wp_enqueue_style( 'paykoko-style' );

	wp_register_script( 'paykoko-script', plugins_url( 'assets/js/my_script.js', __FILE__ ), array( 'jquery' ), '3.0.4', true );
	wp_enqueue_script( 'paykoko-script' );
} );

// ─────────────────────────────────────────────────────────────────────────────
// Price calculation helpers
// ─────────────────────────────────────────────────────────────────────────────

function koko_calculate_simple_product_installment( $product ) {
	if ( 'simple' !== $product->get_type() ) {
		return;
	}
	$price = koko_calculate_simple_product_installment_with_wdr( $product );
	$price = floatval( $price );
	if ( 0 === $price ) {
		return number_format( 0, 2, '.', ',' );
	}
	return number_format( $price / 3, 2, '.', ',' );
}

function koko_calculate_simple_product_installment_with_wdr( $product ) {
	$price = $product->get_price();

	global $koko_conflicting_plugins;
	if ( ! in_array( 'woo-discount-rules', $koko_conflicting_plugins, true ) ) {
		return $price;
	}

	$wdr = apply_filters( // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Third-party plugin hook from Woo Discount Rules, not our hook to prefix.
		'advanced_woo_discount_rules_get_product_discount_price_from_custom_price',
		$price, $product, 1, 0, 'discounted_price', true, false
	);
	return ( false === $wdr ) ? $price : $wdr;
}

function koko_calculate_variable_product_installment( $product ) {
	if ( 'variable' !== $product->get_type() ) {
		return;
	}
	list( $min_price, $max_price ) = koko_calculate_variable_product_installment_with_wdr( $product );

	if ( $min_price === $max_price ) {
		return number_format( $min_price / 3, 2, '.', ',' );
	}

	$currency_symbol = get_woocommerce_currency_symbol();
	return sprintf(
		'%s - %s%s',
		number_format( $min_price / 3, 2, '.', ',' ),
		esc_html( $currency_symbol ),
		number_format( $max_price / 3, 2, '.', ',' )
	);
}

function koko_calculate_variable_product_installment_with_wdr( $product ) {
	$min_price = $product->get_variation_price( 'min' );
	$max_price = $product->get_variation_price( 'max' );

	global $koko_conflicting_plugins;
	if ( ! in_array( 'woo-discount-rules', $koko_conflicting_plugins, true ) ) {
		return array( $min_price, $max_price );
	}

	$wdr_min = apply_filters( // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Third-party plugin hook from Woo Discount Rules, not our hook to prefix.
		'advanced_woo_discount_rules_get_product_discount_price_from_custom_price',
		$min_price, $product, 1, $min_price, 'all', true, false
	);
	if ( false !== $wdr_min ) {
		$min_price = $wdr_min['discounted_price'];
	}

	$wdr_max = apply_filters( // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Third-party plugin hook from Woo Discount Rules, not our hook to prefix.
		'advanced_woo_discount_rules_get_product_discount_price_from_custom_price',
		$max_price, $product, 1, $max_price, 'all', true, false
	);
	if ( false !== $wdr_max ) {
		$max_price = $wdr_max['discounted_price'];
	}

	return array( $min_price, $max_price );
}

function koko_calculate_variant_installment_with_wdr( $variant, $product ) {
	if ( 'variable' !== $product->get_type() ) {
		return 0;
	}
	$price = floatval( $variant['display_price'] );

	global $koko_conflicting_plugins;
	if ( ! in_array( 'woo-discount-rules', $koko_conflicting_plugins, true ) ) {
		return $price;
	}

	$wdr = apply_filters( // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Third-party plugin hook from Woo Discount Rules, not our hook to prefix.
		'advanced_woo_discount_rules_get_product_discount_price_from_custom_price',
		$price, $variant, 1, 0, 'discounted_price', true, false
	);
	return ( false === $wdr ) ? $price : $wdr;
}

// ─────────────────────────────────────────────────────────────────────────────
// HTML helpers — identical visual output to original
// ─────────────────────────────────────────────────────────────────────────────

/**
 * Build "or 3 X <b>LKR 99.99</b> with " sentence.
 * Values come from WooCommerce internals (numeric price, currency symbol) — safe to escape.
 */
function koko_create_sentence( $price, $currency_symbol, $wording ) {
	return sprintf(
		' or 3 %s <b>%s%s</b> with ',
		esc_html( $wording ),
		esc_html( $currency_symbol ),
		esc_html( $price )
	);
}

/**
 * Build Koko logo + (optionally) info icon HTML.
 *
 * Matches original output structure exactly:
 *  - Logo: <img class="koko-logo"> (JS click handler opens paykoko.com)
 *  - Info: <img class="koko-info" data-price="..."> (JS click opens customer-education page)
 *  - Both are bundled local assets — no external CDN dependency
 *
 * @param string $logo_height  CSS height for logo image.
 * @param bool   $with_info    Whether to include the info icon.
 * @param string $price        Installment price string (used in data-price).
 * @param string $icon_height  CSS height for info icon.
 * @return string              Safe HTML string.
 */
function koko_get_logo_html( $logo_height = '14px', $with_info = false, $price = '', $icon_height = '12px' ) {
	$logo_url = esc_url( plugins_url( 'assets/img/daraz-koko.png', __FILE__ ) );
	$info_url = esc_url( plugins_url( 'assets/img/koko-info.svg', __FILE__ ) );

	$out = '<img style="display:inline-flex;position:relative;cursor:pointer;height:' . esc_attr( $logo_height ) . ';vertical-align:middle;width:auto;" class="koko-logo" src="' . $logo_url . '" alt="' . esc_attr__( 'Koko', 'paykoko-bnpl-payment-gateway' ) . '">';

	if ( $with_info ) {
		$safe_price = esc_attr( $price );
		$out .= '<img data-price="' . $safe_price . '" style="display:inline-flex;position:relative;cursor:pointer;height:' . esc_attr( $icon_height ) . ';vertical-align:middle;width:12px;" class="koko-info" src="' . $info_url . '" alt="' . esc_attr__( 'Koko info', 'paykoko-bnpl-payment-gateway' ) . '">';
	}

	return $out;
}

// ─────────────────────────────────────────────────────────────────────────────
// Display hooks
// ─────────────────────────────────────────────────────────────────────────────

/**
 * Show installment price when a variation is selected (variation price_html).
 * Matches original: appended div with font-size 15px, line-height 30px.
 */
add_filter( 'woocommerce_available_variation', 'koko_get_variable_product_installment', 10, 3 );
function koko_get_variable_product_installment( $variation_data, $product, $variation ) {
	$font_size       = '15px';
	$wording         = 'X';
	$css_class       = 'koko-product-price-installment-in-variation';
	$logo_height     = '19px';
	$icon_height     = '12px';
	$currency_symbol = get_woocommerce_currency_symbol();

	$price    = koko_calculate_variant_installment_with_wdr( $variation_data, $product );
	$price    = number_format( floatval( $price ) / 3, 2, '.', ',' );
	$sentence = koko_create_sentence( $price, $currency_symbol, $wording );
	$logo     = koko_get_logo_html( $logo_height, true, $price, $icon_height );

	if ( ! empty( $variation_data['price_html'] ) ) {
		$variation_data['price_html'] .=
			'<div style="font-size:' . esc_attr( $font_size ) . ';color:#8e8e8e;line-height:30px;font-weight:500" class="' . esc_attr( $css_class ) . '">'
			. $sentence . $logo
			. '</div><br>';
	}

	return $variation_data;
}

/**
 * Append installment breakdown to product price HTML.
 * Matches original: font-size 13px on listings, 18px on single product page.
 */
add_filter( 'woocommerce_get_price_html', 'koko_display_price_breakdown', 10, 2 );
function koko_display_price_breakdown( $default_price, $product ) {

	if ( is_admin() && ! wp_doing_ajax() ) {
		return $default_price;
	}

	$css_class   = 'product-price-installments-not-in-variation';
	$logo_height = '14px';
	$font_size   = '13px';
	$wording     = 'X';
	$icon_height = '12px';

	$currency_symbol = get_woocommerce_currency_symbol();

	$global_product = wc_get_product();
	if ( is_object( $global_product ) ) {
		$product = $global_product;
	}

	$display = apply_filters( 'koko_price_breakdown_display', 1, $product );
	if ( 1 !== $display ) {
		return $default_price;
	}

	if ( is_object( $product ) ) {
		$product_type = strtolower( substr( get_class( $product ), strrpos( get_class( $product ), '_' ) + 1 ) );
	} else {
		$product_type = '';
	}

	global $woocommerce_loop;

	// Single product page (not inside a loop).
	if ( is_product() && isset( $woocommerce_loop['name'] ) && '' === $woocommerce_loop['name'] ) {
		$css_class   = 'product-price-installments-not-in-variation-single';
		$wording     = 'X';
		$font_size   = '18px';
		$logo_height = '19px';
		$icon_height = '12px';
	}

	switch ( $product_type ) {
		case 'variable':
			$price    = koko_calculate_variable_product_installment( $product );
			$sentence = koko_create_sentence( $price, $currency_symbol, $wording );
			$logo     = koko_get_logo_html( $logo_height, false );
			break;

		case 'simple':
			$price    = koko_calculate_simple_product_installment( $product );
			$sentence = koko_create_sentence( $price, $currency_symbol, $wording );
			$logo     = koko_get_logo_html( $logo_height, true, $price, $icon_height );
			break;

		default:
			return $default_price;
	}

	// Show breakdown on: product listings, simple product pages, variable with single price point.
	if ( ! is_product() || 'simple' === $product_type || ( $product->get_variation_price( 'min' ) === $product->get_variation_price( 'max' ) ) ) {
		return $default_price
			. '<br><div style="font-size:' . esc_attr( $font_size ) . ';color:#8e8e8e;line-height:20px;" class="' . esc_attr( $css_class ) . '">'
			. $sentence . $logo
			. '</div>';
	}

	return $default_price;
}

/**
 * Display cart total instalment breakdown above payment section at checkout.
 * Matches original: font-size 14px, logo at 19px height.
 */
add_action( 'woocommerce_review_order_before_payment', 'koko_display_price_breakdown_in_checkout_page' );
function koko_display_price_breakdown_in_checkout_page() {
	$cart = WC()->cart;
	if ( ! $cart || $cart->is_empty() ) {
		return;
	}

	$css_class   = 'koko-checkout-price-installment';
	$font_size   = '14px';
	$logo_height = '19px';
	$logo        = koko_get_logo_html( $logo_height );
	$currency    = get_woocommerce_currency_symbol();
	$total       = number_format( $cart->get_total( 'raw' ) / 3, 2, '.', ',' );

	// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- logo built from bundled plugins_url(), fully safe.
	echo '<div style="padding:10px 0;font-size:' . esc_attr( $font_size ) . ';color:#8e8e8e;line-height:20px;" class="' . esc_attr( $css_class ) . '">'
		. esc_html__( 'Pay in 3 installments of', 'paykoko-bnpl-payment-gateway' ) . ' '
		. esc_html( $currency ) . esc_html( $total ) . ' '
		. esc_html__( 'with', 'paykoko-bnpl-payment-gateway' ) . ' '
		. $logo // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $logo is built from bundled plugins_url() assets only, fully safe.
		. '</div>';
}

/**
 * Return instalment HTML for a product — used by the shortcode and direct calls.
 */
function koko_display_price_breakdown_only_with_product( $product ) {
	$css_class   = 'product-price-installments-not-in-variation';
	$logo_height = '14px';
	$font_size   = '13px';
	$wording     = 'X';

	$currency_symbol = get_woocommerce_currency_symbol();

	$wc_product = wc_get_product();
	if ( null !== $wc_product && false !== $wc_product ) {
		$product = $wc_product;
	}

	$display = apply_filters( 'koko_price_breakdown_display', 1, $product );
	if ( 1 !== $display ) {
		return '';
	}

	if ( null !== $product ) {
		$product_type = strtolower( substr( get_class( $product ), strrpos( get_class( $product ), '_' ) + 1 ) );
	} else {
		$product_type = '';
	}

	global $woocommerce_loop;

	if ( is_product() && isset( $woocommerce_loop['name'] ) && '' === $woocommerce_loop['name'] ) {
		$css_class   = 'product-price-installments-not-in-variation-single';
		$wording     = 'or 3 X';
		$font_size   = '14px';
		$logo_height = '19px';
	}

	$logo = koko_get_logo_html( $logo_height );

	switch ( $product_type ) {
		case 'variable':
			$price    = koko_calculate_variable_product_installment( $product );
			$sentence = koko_create_sentence( $price, $currency_symbol, $wording );
			break;
		case 'simple':
			$price    = koko_calculate_simple_product_installment( $product );
			$sentence = koko_create_sentence( $price, $currency_symbol, $wording );
			break;
		default:
			return '';
	}

	return '<div style="font-size:' . esc_attr( $font_size ) . ';color:#8e8e8e;line-height:20px;" class="' . esc_attr( $css_class ) . '">'
		. $sentence . $logo
		. '</div>';
}

/**
 * Shortcode: [koko_price_breakdown id="123"]
 */
add_shortcode( 'koko_price_breakdown', 'koko_woo_product_price_shortcode' );
function koko_woo_product_price_shortcode( $atts ) {
	$atts    = shortcode_atts( array( 'id' => null ), $atts, 'koko_price_breakdown' );
	$product = null;

	if ( $atts['id'] ) {
		$product = wc_get_product( absint( $atts['id'] ) );
	} else {
		global $product;
	}

	if ( ! $product ) {
		return esc_html__( 'Product not found.', 'paykoko-bnpl-payment-gateway' );
	}

	return koko_display_price_breakdown_only_with_product( $product );
}
