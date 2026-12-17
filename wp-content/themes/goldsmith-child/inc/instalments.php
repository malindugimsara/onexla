<?php
/**
 * Evoro instalment lines under prices on product cards and the product page, one line per provider:
 *   3 × Rs 1,163 or 6% Cashback with [Mintpay logo]
 *   or 3 × Rs 1,163 with [Koko logo]
 * The cashback percent is set in Customize → Instalments (0 hides it). Display only. Part 2 (payments) decides
 * the providers via the evoro_instalment_providers filter, or replaces this with the official widgets.
 */

const EVORO_INSTALMENT_PARTS   = 3;
const ONEXLA_BNPL_SURCHARGE    = 0.10; // +10% added to total price before dividing into 3 instalments for Koko & Mintpay
const EVORO_MINTPAY_CASHBACK   = 'evoro_mintpay_cashback';
const EVORO_MINTPAY_CASHBACK_D = 0;

function evoro_instalment_amount( float $price, int $parts = EVORO_INSTALMENT_PARTS ): int {
	$with_fee = $price * ( 1 + ONEXLA_BNPL_SURCHARGE );
	return (int) round( $with_fee / max( 1, $parts ) );
}

/** A provider's cashback percent (0 = none): Mintpay's comes from the Customizer. */
function evoro_instalment_cashback( string $provider ): float {
	$percent = 'mintpay' === sanitize_title( $provider ) ? (float) get_theme_mod( EVORO_MINTPAY_CASHBACK, EVORO_MINTPAY_CASHBACK_D ) : 0.0;
	/**
	 * @param float  $percent
	 * @param string $provider
	 */
	return max( 0.0, min( 100.0, (float) apply_filters( 'evoro_instalment_cashback', $percent, $provider ) ) );
}

function evoro_instalment_html( WC_Product $product ): string {
	if ( ! $product->is_in_stock() ) { // nothing to pay in instalments for
		return '';
	}
	$price = $product->is_type( 'variable' )
		? (float) $product->get_variation_price( 'min', true )
		: (float) $product->get_price();
	if ( $price <= 0 ) {
		return '';
	}

	/**
	 * Instalment providers, one line each, in this order. Part 2 sets these to the gateways that are live.
	 *
	 * @param string[]   $providers
	 * @param WC_Product $product
	 */
	$providers = array_values( array_filter( (array) apply_filters( 'evoro_instalment_providers', [ 'Mintpay', 'Koko' ], $product ) ) );
	if ( ! $providers ) {
		return '';
	}

	$amount = wc_price( evoro_instalment_amount( $price ) );
	$rows   = '';
	foreach ( $providers as $i => $name ) {
		$cashback = evoro_instalment_cashback( (string) $name );
		$offer    = $cashback > 0
			? ' or <strong class="evoro-instalment__cashback">' . esc_html( wc_format_localized_decimal( (string) $cashback ) ) . '%</strong> Cashback'
			: '';
		$rows .= sprintf(
			"<div class=\"evoro-instalment__row\">%s%d × %s%s <span class=\"evoro-instalment__with\">with %s</span></div>\n",
			0 === $i ? '' : 'or ',
			EVORO_INSTALMENT_PARTS,
			$amount,
			$offer,
			evoro_instalment_logo_html( (string) $name )
		);
	}
	return '<div class="evoro-instalment">' . $rows . '</div>';
}

/** Customize → Instalments: Mintpay's cashback percent. */
function evoro_instalments_customizer( WP_Customize_Manager $wp_customize ): void {
	$wp_customize->add_section( 'evoro_instalments', [ 'title' => 'Instalments', 'priority' => 33, 'description' => 'The pay-in-3 lines under prices on product cards and product pages.' ] );
	$wp_customize->add_setting( EVORO_MINTPAY_CASHBACK, [
		'type'              => 'theme_mod',
		'default'           => EVORO_MINTPAY_CASHBACK_D,
		'sanitize_callback' => fn( $v ) => max( 0, min( 100, round( (float) $v, 1 ) ) ),
		'transport'         => 'refresh',
	] );
	$wp_customize->add_control( EVORO_MINTPAY_CASHBACK, [
		'section'     => 'evoro_instalments',
		'label'       => 'Mintpay cashback (%)',
		'description' => 'Shown as "or 6% Cashback with Mintpay". 0 hides it.',
		'type'        => 'number',
		'input_attrs' => [ 'min' => 0, 'max' => 100, 'step' => 0.5 ],
	] );
}
add_action( 'customize_register', 'evoro_instalments_customizer' );

/** A provider's logo (assets/img/payments/{slug}.png) as an <img>, or its escaped name when there is no file. */
function evoro_instalment_logo_html( string $provider ): string {
	$file = 'assets/img/payments/' . sanitize_title( $provider ) . '.png';
	if ( ! file_exists( get_stylesheet_directory() . '/' . $file ) ) {
		return esc_html( $provider );
	}
	return '<img class="evoro-instalment__logo" src="' . esc_url( get_stylesheet_directory_uri() . '/' . $file ) . '" alt="' . esc_attr( $provider ) . '" height="14">';
}

/**
 * Goldsmith's sticky bottom add-to-cart bar (goldsmith_product_bottom_popup_cart, on goldsmith_before_wp_footer
 * at priority 10) reuses the loop price template; the compact bar gets no instalment line.
 */
function evoro_instalment_suppressed( ?bool $set = null ): bool {
	static $suppressed = false;
	if ( null !== $set ) {
		$suppressed = $set;
	}
	return $suppressed;
}
add_action( 'goldsmith_before_wp_footer', fn() => evoro_instalment_suppressed( true ), 9 );
add_action( 'goldsmith_before_wp_footer', fn() => evoro_instalment_suppressed( false ), 11 );

/** Prevent Paykoko plugin from injecting unadjusted "OR 3 X ... WITH KOKO" text; ONEXLA prints the +10% BNPL calculation with Mintpay & Koko logos. */
add_filter( 'koko_price_breakdown_display', '__return_zero', 20 );

/** Shop cards: prominent 3-instalment amount (+10% split by 3) with Mintpay & Koko logos. */
function evoro_instalment_after_loop_price( string $template_name ): void {
	global $product;
	if ( 'loop/price.php' !== $template_name || ! $product instanceof WC_Product || evoro_instalment_suppressed() ) {
		return;
	}
	$price = $product->is_type( 'variable' ) ? (float) $product->get_variation_price( 'min', true ) : (float) $product->get_price();
	if ( $price >= 1000 && $product->is_in_stock() ) {
		$part  = wc_price( evoro_instalment_amount( $price ) );
		$logos = evoro_instalment_logo_html( 'Mintpay' ) . ' ' . evoro_instalment_logo_html( 'Koko' );
		echo '<div class="onexla-card__bnpl">'
			. '<span class="onexla-card__bnpl-amt">3 &times; ' . $part . '</span>' // phpcs:ignore WordPress.Security.EscapeOutput -- wc_price is escaped
			. '<span class="onexla-card__bnpl-logos">' . $logos . '</span>' // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in evoro_instalment_logo_html
			. '</div>';
	} else {
		echo '<div class="onexla-card__meta onexla-card__meta--stock">' . ( $product->is_in_stock() ? 'In Stock &middot; Ready to Ship' : 'Out of Stock' ) . '</div>';
	}
}
add_action( 'woocommerce_after_template_part', 'evoro_instalment_after_loop_price', 10, 1 );

/**
 * Product page: right after the single price template. Goldsmith moves the price to different
 * summary priorities per layout, so we follow the template rather than a hook priority.
 * Guarded so a product's line prints once even if a layout renders the price twice.
 */
function evoro_instalment_after_single_price( string $template_name ): void {
	static $done = [];
	global $product;
	if ( 'single-product/price.php' !== $template_name || ! $product instanceof WC_Product || isset( $done[ $product->get_id() ] ) ) {
		return;
	}
	$done[ $product->get_id() ] = true;
	echo evoro_instalment_html( $product ); // phpcs:ignore WordPress.Security.EscapeOutput
}
add_action( 'woocommerce_after_template_part', 'evoro_instalment_after_single_price', 10, 1 );
