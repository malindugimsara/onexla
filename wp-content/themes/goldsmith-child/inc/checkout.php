<?php
/**
 * Checkout (2026-12-02): two columns (templates in woocommerce/checkout/ of this theme).
 * Left, in order: Contact (email, contact number) · Delivery (first and last name, address, country, city, postal
 * code, two contact numbers) · Shipping method (Courier Shipping) · Payment method (Cash on delivery; Card, Koko
 * and Mintpay shown greyed out as "Coming soon" until their gateway is live, then hidden) · Billing address (the delivery
 * address unless "Add another billing address" is ticked) · the button (Place order for Cash on delivery, else Pay Now).
 * Right: the order and its totals, then the coupon box.
 * Right: the order (photos, size and colour, quantities) and its totals.
 */

/**
 * Payment options shown greyed out until their WooCommerce gateway is live. 'gateways': a placeholder hides as soon
 * as an available gateway's id contains one of these words (PayHere plugin: payhere; official Paykoko plugin: darazbnpl;
 * Mintpay plugin: mintpay), so turning a gateway on in WooCommerce → Settings → Payments is all it takes.
 */
const EVORO_CHECKOUT_SOON = [
	'card'    => [ 'title' => 'Card (Visa / Mastercard)', 'logos' => [ 'visa' => 'Visa', 'mastercard' => 'Mastercard' ], 'gateways' => [ 'payhere' ] ],
	'koko'    => [ 'title' => 'Koko – pay in 3', 'logos' => [ 'koko' => 'Koko' ], 'gateways' => [ 'koko', 'darazbnpl' ] ],
	'mintpay' => [ 'title' => 'Mintpay – pay in 3', 'logos' => [ 'mintpay' => 'Mintpay' ], 'gateways' => [ 'mintpay' ] ],
];

/* ---------------------------------------------------------------------------------------------
 * Fields
 * ------------------------------------------------------------------------------------------- */

/** The checkout's fields: only the ones the layout uses, with Evoro's labels. */
function evoro_checkout_fields( array $fields ): array {
	foreach ( [ 'billing', 'shipping' ] as $group ) {
		foreach ( [ 'company', 'address_2', 'state' ] as $drop ) {
			unset( $fields[ $group ][ $group . '_' . $drop ] );
		}
		if ( isset( $fields[ $group ][ $group . '_address_1' ] ) ) {
			$fields[ $group ][ $group . '_address_1' ]['label']       = 'Address';
			$fields[ $group ][ $group . '_address_1' ]['placeholder'] = 'House number and street';
		}
		if ( isset( $fields[ $group ][ $group . '_postcode' ] ) ) {
			$fields[ $group ][ $group . '_postcode' ]['label'] = 'Postal code';
		}
	}
	// Contact
	if ( isset( $fields['billing']['billing_email'] ) ) {
		$fields['billing']['billing_email']['label'] = 'Email';
	}
	if ( isset( $fields['billing']['billing_phone'] ) ) {
		$fields['billing']['billing_phone']['label']    = 'Contact number';
		$fields['billing']['billing_phone']['required'] = true;
	}
	// Delivery: two numbers for the courier, the first required
	$fields['shipping']['shipping_phone'] = array_merge( (array) ( $fields['shipping']['shipping_phone'] ?? [] ), [
		'type'         => 'tel',
		'label'        => 'Contact number 1',
		'required'     => true,
		'class'        => [ 'form-row-first' ],
		'validate'     => [ 'phone' ],
		'autocomplete' => 'tel',
		'priority'     => 110,
	] );
	$fields['shipping']['shipping_phone_2'] = [
		'type'         => 'tel',
		'label'        => 'Contact number 2',
		'required'     => false,
		'class'        => [ 'form-row-last' ],
		'validate'     => [ 'phone' ],
		'autocomplete' => 'tel',
		'priority'     => 111,
	];
	unset( $fields['order']['order_comments'] );
	// Pairs side by side: City | Postal code (both addresses), Email | Contact number
	foreach ( [ 'billing', 'shipping' ] as $group ) {
		foreach ( [ 'city' => 'form-row-first', 'postcode' => 'form-row-last', 'address_1' => 'form-row-wide', 'country' => 'form-row-wide' ] as $k => $class ) {
			if ( isset( $fields[ $group ][ $group . '_' . $k ] ) ) {
				$fields[ $group ][ $group . '_' . $k ]['class'] = array_merge( array_diff( (array) ( $fields[ $group ][ $group . '_' . $k ]['class'] ?? [] ), [ 'form-row-first', 'form-row-last', 'form-row-wide' ] ), [ $class ] );
			}
		}
	}
	foreach ( [ 'billing_email' => 'form-row-first', 'billing_phone' => 'form-row-last' ] as $k => $class ) {
		if ( isset( $fields['billing'][ $k ] ) ) {
			$fields['billing'][ $k ]['class'] = array_merge( array_diff( (array) ( $fields['billing'][ $k ]['class'] ?? [] ), [ 'form-row-first', 'form-row-last', 'form-row-wide' ] ), [ $class ] );
		}
	}
	return $fields;
}
add_filter( 'woocommerce_checkout_fields', 'evoro_checkout_fields', 1000 );
add_filter( 'woocommerce_enable_order_notes_field', '__return_false' );

/**
 * WooCommerce's address script relabels the address fields from its country data after the page loads ("Street
 * address", "Town / City", "Postcode / ZIP", "Phone"): give it Evoro's labels, and none for the phone, so the
 * contact number labels above stay.
 */
const EVORO_ADDRESS_LAYOUT = [ // label, order (priority) and width; the script follows these, not its own defaults
	'first_name' => [ null, 10, 'form-row-first' ],
	'last_name'  => [ null, 20, 'form-row-last' ],
	'address_1'  => [ 'Address', 40, 'form-row-wide' ],
	'country'    => [ null, 50, 'form-row-wide' ],
	'city'       => [ 'City', 70, 'form-row-first' ],
	'postcode'   => [ 'Postal code', 90, 'form-row-last' ],
];
add_filter( 'woocommerce_get_country_locale_default', function ( $locale ) {
	foreach ( EVORO_ADDRESS_LAYOUT as $k => [ $label, $priority, $class ] ) {
		if ( $label ) {
			$locale[ $k ]['label'] = $label;
		}
		$locale[ $k ]['priority'] = $priority;
		$locale[ $k ]['class']    = [ $class ];
	}
	unset( $locale['phone']['label'], $locale['phone']['class'], $locale['phone']['priority'] ); // the contact numbers keep theirs
	return $locale;
} );
add_filter( 'woocommerce_get_country_locale', function ( $locales ) {
	foreach ( (array) $locales as $country => $fields ) { // a country's own priorities would undo the order above
		foreach ( array_keys( EVORO_ADDRESS_LAYOUT ) as $k ) {
			unset( $locales[ $country ][ $k ]['priority'], $locales[ $country ][ $k ]['class'] );
		}
	}
	return $locales;
} );
add_filter( 'woocommerce_default_address_fields', function ( $fields ) {
	foreach ( EVORO_ADDRESS_LAYOUT as $k => [ $label, $priority, $class ] ) {
		if ( isset( $fields[ $k ] ) ) {
			if ( $label ) {
				$fields[ $k ]['label'] = $label;
			}
			$fields[ $k ]['priority'] = $priority;
			$fields[ $k ]['class']    = [ $class ];
		}
	}
	return $fields;
} );

/** The keys shown in each section, in order (any field the filter above removed is skipped). */
const EVORO_CHECKOUT_SECTIONS = [
	'contact'  => [ 'billing' => [ 'billing_email', 'billing_phone' ] ],
	'delivery' => [ 'shipping' => [ 'shipping_first_name', 'shipping_last_name', 'shipping_address_1', 'shipping_country', 'shipping_city', 'shipping_postcode', 'shipping_phone', 'shipping_phone_2' ] ],
	'billing'  => [ 'billing' => [ 'billing_first_name', 'billing_last_name', 'billing_address_1', 'billing_country', 'billing_city', 'billing_postcode' ] ],
];

function evoro_checkout_section_fields_html( WC_Checkout $checkout, string $section ): string {
	$all = $checkout->get_checkout_fields();
	ob_start();
	foreach ( EVORO_CHECKOUT_SECTIONS[ $section ] as $group => $keys ) {
		foreach ( $keys as $key ) {
			if ( isset( $all[ $group ][ $key ] ) ) {
				woocommerce_form_field( $key, $all[ $group ][ $key ], $checkout->get_value( $key ) );
			}
		}
	}
	return (string) ob_get_clean();
}

/** The delivery address is always the shipping address (the form always sends ship_to_different_address). */
add_filter( 'woocommerce_ship_to_different_address_checked', '__return_true' );

/**
 * Billing: unless "Add another billing address" is ticked (it is not by default), the delivery name and address are
 * copied into billing before WooCommerce validates and saves the order; ticked, the billing fields are required.
 */
function evoro_checkout_billing_from_delivery( array $data ): array {
	if ( ! empty( $_POST['evoro_billing_different'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- WooCommerce checks the checkout nonce
		return $data;
	}
	foreach ( [ 'first_name', 'last_name', 'address_1', 'country', 'city', 'postcode' ] as $k ) {
		$data[ 'billing_' . $k ] = $data[ 'shipping_' . $k ] ?? '';
	}
	return $data;
}
add_filter( 'woocommerce_checkout_posted_data', 'evoro_checkout_billing_from_delivery' );

/* ---------------------------------------------------------------------------------------------
 * Shipping method: Courier Shipping
 * ------------------------------------------------------------------------------------------- */

/** The courier options for the cart (radio buttons when there is a choice), refreshed with the order totals. */
function evoro_checkout_shipping_html(): string {
	$out = '<div class="evoro-shipping-methods">';
	if ( ! WC()->cart || ! WC()->cart->needs_shipping() ) {
		return $out . '<p class="evoro-checkout__note">No delivery needed for this order.</p></div>';
	}
	$packages = WC()->shipping()->get_packages();
	$chosen   = WC()->session ? (array) WC()->session->get( 'chosen_shipping_methods' ) : [];
	$days     = function_exists( 'goldsmith_settings' ) ? [ (int) goldsmith_settings( 'single_shop_min_estimated_delivery', 3 ), (int) goldsmith_settings( 'single_shop_max_estimated_delivery', 7 ) ] : [ 3, 7 ];
	$when     = sprintf( 'Delivered in %d–%d working days', max( 1, $days[0] ), max( $days[0], $days[1] ) );
	$any      = false;
	foreach ( $packages as $i => $package ) {
		$rates = (array) ( $package['rates'] ?? [] );
		if ( ! $rates ) {
			continue;
		}
		$any     = true;
		$current = $chosen[ $i ] ?? key( $rates );
		$out    .= '<ul class="evoro-ship-list">';
		foreach ( $rates as $rate ) {
			$id    = esc_attr( $rate->get_id() );
			$cost  = (float) $rate->get_cost() + array_sum( (array) $rate->get_taxes() );
			$price = $cost > 0 ? wc_price( $cost ) : 'Free';
			$input = count( $rates ) > 1
				? '<input type="radio" name="shipping_method[' . (int) $i . ']" data-index="' . (int) $i . '" id="shipping_method_' . (int) $i . '_' . sanitize_title( $rate->get_id() ) . '" value="' . $id . '" class="shipping_method"' . checked( $rate->get_id(), $current, false ) . '>'
				: '<input type="hidden" name="shipping_method[' . (int) $i . ']" data-index="' . (int) $i . '" id="shipping_method_' . (int) $i . '" value="' . $id . '" class="shipping_method">';
			$name  = count( $rates ) > 1 ? 'Courier Shipping – ' . $rate->get_label() : 'Courier Shipping';
			$out  .= '<li class="evoro-ship' . ( $rate->get_id() === $current ? ' is-chosen' : '' ) . '">' . $input
				. '<label for="shipping_method_' . (int) $i . ( count( $rates ) > 1 ? '_' . sanitize_title( $rate->get_id() ) : '' ) . '">'
				. '<span class="evoro-ship__icon" aria-hidden="true"><svg viewBox="1.6 5.6 19.6 14.6" width="26" height="20" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"><path d="M2.5 6.5h11v9.5h-11z"/><path d="M13.5 9.5h4l3 3.2v3.3h-7"/><circle cx="6.5" cy="17.5" r="1.8"/><circle cx="17" cy="17.5" r="1.8"/></svg></span>'
				. '<span class="evoro-ship__text"><strong>' . esc_html( $name ) . '</strong><small>' . esc_html( $when ) . '</small></span>'
				. '<span class="evoro-ship__price">' . wp_kses_post( $price ) . '</span>'
				. '</label></li>';
		}
		$out .= '</ul>';
	}
	if ( ! $any ) {
		$out .= '<p class="evoro-checkout__note">Enter your delivery address to see the delivery options.</p>';
	}
	return $out . '</div>';
}

/** One delivery option: call it "Courier Shipping" everywhere (checkout, the order, emails), whatever its setting is named. */
add_filter( 'woocommerce_package_rates', function ( $rates ) {
	if ( 1 === count( (array) $rates ) ) {
		foreach ( $rates as $rate ) {
			$rate->set_label( 'Courier Shipping' );
		}
	}
	return $rates;
}, 100 );

/** Refresh the courier section whenever WooCommerce refreshes the order totals (address or cart changes). */
add_filter( 'woocommerce_update_order_review_fragments', function ( $fragments ) {
	$fragments['.evoro-shipping-methods'] = evoro_checkout_shipping_html();
	return $fragments;
} );

/** The delivery line in the order summary: "Courier Shipping" and its price, no radio buttons (they are on the left). */
function evoro_checkout_shipping_total_html(): string {
	$cost = 0.0;
	foreach ( WC()->shipping()->get_packages() as $i => $package ) {
		$chosen = WC()->session ? ( (array) WC()->session->get( 'chosen_shipping_methods' ) )[ $i ] ?? '' : '';
		$rate   = $package['rates'][ $chosen ] ?? reset( $package['rates'] );
		if ( $rate ) {
			$cost += (float) $rate->get_cost() + array_sum( (array) $rate->get_taxes() );
		}
	}
	return $cost > 0 ? wc_price( $cost ) : 'Free';
}

/* ---------------------------------------------------------------------------------------------
 * Payment and the button
 * ------------------------------------------------------------------------------------------- */

/**
 * The greyed-out payment options (not selectable): Card, Koko, Mintpay, each "Coming soon", leaving out any whose
 * gateway is live. $live: the available gateways' ids (default: WooCommerce's available gateways).
 */
function evoro_checkout_soon_methods_html( ?array $live = null ): string {
	if ( null === $live ) {
		$live = WC()->payment_gateways() ? array_keys( (array) WC()->payment_gateways()->get_available_payment_gateways() ) : [];
	}
	$live = array_map( 'strtolower', array_map( 'strval', $live ) );
	$out  = '';
	foreach ( EVORO_CHECKOUT_SOON as $id => $m ) {
		foreach ( $m['gateways'] as $word ) {
			foreach ( $live as $gateway ) {
				if ( str_contains( $gateway, $word ) ) {
					continue 3; // its real gateway is live
				}
			}
		}
		$logos = '';
		foreach ( $m['logos'] as $file => $name ) {
			$path = '/assets/img/payments/' . $file . '.png';
			if ( file_exists( get_stylesheet_directory() . $path ) ) {
				$logos .= '<img src="' . esc_url( get_stylesheet_directory_uri() . $path ) . '" alt="' . esc_attr( $name ) . '" width="40" height="26">';
			}
		}
		$out .= '<li class="wc_payment_method evoro-pm-soon evoro-pm-soon--' . esc_attr( $id ) . '" aria-disabled="true">'
			. '<input type="radio" id="evoro_pm_' . esc_attr( $id ) . '" disabled>'
			. '<label for="evoro_pm_' . esc_attr( $id ) . '"><span class="evoro-pm__title">' . esc_html( $m['title'] ) . '</span>'
			. '<span class="evoro-pm__soon">Coming soon</span>'
			. ( '' !== $logos ? '<span class="evoro-pm__logos">' . $logos . '</span>' : '' ) . '</label></li>';
	}
	return $out;
}

/**
 * The button: "Pay Now" for online payments, "Place order" for Cash on delivery (nothing is paid now). WooCommerce
 * swaps the button's words to the chosen gateway's order_button_text as the customer picks a method.
 */
add_filter( 'woocommerce_order_button_text', fn() => 'Pay Now' );
add_filter( 'woocommerce_available_payment_gateways', function ( $gateways ) {
	if ( isset( $gateways['cod'] ) && is_object( $gateways['cod'] ) ) {
		$gateways['cod']->order_button_text = 'Place order';
	}
	return $gateways;
} );

/** The button's words when the page first loads: those of the method that starts selected. */
function evoro_checkout_button_text(): string {
	$gateways = WC()->payment_gateways() ? WC()->payment_gateways()->get_available_payment_gateways() : [];
	$chosen   = WC()->session ? (string) WC()->session->get( 'chosen_payment_method' ) : '';
	$gateway  = $gateways[ $chosen ] ?? ( $gateways ? reset( $gateways ) : null );
	return $gateway && ! empty( $gateway->order_button_text ) ? (string) $gateway->order_button_text : (string) apply_filters( 'woocommerce_order_button_text', 'Pay Now' );
}

/** The coupon box under the order's totals (a field and a button: forms cannot sit inside the checkout form). */
function evoro_checkout_coupon_html(): string {
	if ( ! wc_coupons_enabled() ) {
		return '';
	}
	return '<div class="evoro-coupon" id="evoro-coupon">'
		. '<label class="evoro-coupon__label" for="evoro_coupon_code">Have a coupon?</label>'
		. '<div class="evoro-coupon__row">'
		. '<input type="text" class="input-text" id="evoro_coupon_code" placeholder="Coupon code" autocomplete="off" aria-describedby="evoro-coupon-message">'
		. '<button type="button" class="evoro-coupon__apply">Apply</button>'
		. '</div>'
		. '<div class="evoro-coupon__message" id="evoro-coupon-message" role="status" aria-live="polite"></div>'
		. '</div>';
}
/** The coupon box replaces WooCommerce's "Have a coupon? Click here" bar above the form. */
add_action( 'init', function (): void {
	remove_action( 'woocommerce_before_checkout_form', 'woocommerce_checkout_coupon_form', 10 );
} );

/* ---------------------------------------------------------------------------------------------
 * The billing toggle and the second contact number on the order
 * ------------------------------------------------------------------------------------------- */

add_action( 'wp_enqueue_scripts', function (): void {
	if ( function_exists( 'is_checkout' ) && is_checkout() && ! is_order_received_page() ) {
		$file = get_stylesheet_directory() . '/assets/js/checkout.js';
		wp_enqueue_script( 'evoro-checkout', get_stylesheet_directory_uri() . '/assets/js/checkout.js', [ 'jquery', 'wc-checkout' ], (string) filemtime( $file ), true );
	}
} );

/** Dashboard → order: the delivery's second contact number under the shipping address. */
add_action( 'woocommerce_admin_order_data_after_shipping_address', function ( $order ): void {
	$second = $order instanceof WC_Order ? (string) $order->get_meta( '_shipping_phone_2' ) : '';
	if ( '' !== $second ) {
		echo '<p><strong>Contact number 2:</strong> <a href="tel:' . esc_attr( $second ) . '">' . esc_html( $second ) . '</a></p>';
	}
} );
