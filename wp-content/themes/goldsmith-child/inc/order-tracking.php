<?php
/**
 * Order tracking: the Order Tracking page holds [evoro_order_tracking], a form (order number + the email or phone
 * used at checkout) that shows the order's status, progress, updates (notes to the customer, e.g. a courier
 * tracking number) and items. No addresses are shown. A truck icon after the cart in the header links to the page;
 * the footer's Customer Care column already does. Page set up by tools/setup-order-tracking.php.
 */

const EVORO_TRACK_PAGE_PATH    = 'order-tracking';
const EVORO_TRACK_MAX_FAILS    = 8;   // wrong guesses per visitor ...
const EVORO_TRACK_FAIL_WINDOW  = 900; // ... in 15 minutes

function evoro_order_tracking_url(): string {
	$page = get_page_by_path( EVORO_TRACK_PAGE_PATH );
	return $page ? (string) get_permalink( $page ) : home_url( '/' . EVORO_TRACK_PAGE_PATH . '/' );
}

/** A phone number's last 9 digits (Sri Lankan numbers: 077…, +9477…, 9477… all match), or '' when too short. */
function evoro_track_phone_key( string $phone ): string {
	$digits = preg_replace( '/\D+/', '', $phone );
	return strlen( (string) $digits ) >= 9 ? substr( (string) $digits, -9 ) : '';
}

/** The order with this number whose billing email or phone matches $contact, or null. */
function evoro_track_find_order( string $number, string $contact ): ?WC_Order {
	$number  = ltrim( trim( $number ), '#' );
	$contact = trim( $contact );
	if ( '' === $number || '' === $contact ) {
		return null;
	}
	/** Order number → order ID (a sequential order numbers plugin can map its numbers here). */
	$id    = absint( apply_filters( 'evoro_order_tracking_order_id', ctype_digit( $number ) ? (int) $number : 0, $number ) );
	$order = $id ? wc_get_order( $id ) : null;
	if ( ! $order instanceof WC_Order || $order instanceof WC_Order_Refund || (string) $order->get_order_number() !== $number
		|| in_array( $order->get_status(), [ 'checkout-draft', 'trash' ], true ) ) {
		return null;
	}
	if ( str_contains( $contact, '@' ) ) {
		$match = '' !== $order->get_billing_email() && 0 === strcasecmp( $order->get_billing_email(), $contact );
	} else {
		$key   = evoro_track_phone_key( $contact );
		$match = '' !== $key && $key === evoro_track_phone_key( $order->get_billing_phone() );
	}
	return $match ? $order : null;
}

function evoro_track_fail_key(): string {
	return 'evoro_track_fails_' . md5( (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ) );
}

/** @return array{0: int, 1: string} the step reached (0 = no progress bar) and a sentence about the status. */
function evoro_track_status_info( WC_Order $order ): array {
	$map = [
		'pending'    => [ 1, 'We have your order and are waiting for the payment to come through.' ],
		'on-hold'    => [ 1, 'We have your order and will confirm it shortly.' ],
		'processing' => [ 2, 'Your order is confirmed and we are getting it ready.' ],
		'completed'  => [ 3, 'Your order is on its way to you.' ],
		'cancelled'  => [ 0, 'This order was cancelled.' ],
		'refunded'   => [ 0, 'This order was refunded.' ],
		'failed'     => [ 0, 'The payment for this order did not go through.' ],
	];
	/** @param array{0: int, 1: string} $info  @param WC_Order $order */
	return apply_filters( 'evoro_order_tracking_status_info', $map[ $order->get_status() ] ?? [ 0, '' ], $order );
}

function evoro_track_result_html( WC_Order $order ): string {
	[ $step, $sentence ] = evoro_track_status_info( $order );
	$created = $order->get_date_created();
	$out     = '<section class="evoro-track__result" aria-labelledby="evoro-track-result-title">'
		. '<div class="evoro-track__head">'
		. '<h2 id="evoro-track-result-title">Order #' . esc_html( $order->get_order_number() ) . '</h2>'
		. '<span class="evoro-track__status evoro-track__status--' . esc_attr( $order->get_status() ) . '">' . esc_html( wc_get_order_status_name( $order->get_status() ) ) . '</span>'
		. '</div>'
		. ( $created ? '<p class="evoro-track__date">Placed on ' . esc_html( wc_format_datetime( $created ) ) . '</p>' : '' )
		. ( '' !== $sentence ? '<p class="evoro-track__sentence">' . esc_html( $sentence ) . '</p>' : '' );

	if ( $step > 0 ) {
		$out .= '<ol class="evoro-track__steps">';
		foreach ( [ 'Order placed', 'Preparing', 'Dispatched' ] as $i => $label ) {
			$state = $i + 1 < $step ? 'is-done' : ( $i + 1 === $step ? 'is-current' : '' );
			$out  .= '<li class="' . $state . '"' . ( 'is-current' === $state ? ' aria-current="step"' : '' ) . '><span class="evoro-track__dot" aria-hidden="true"></span>' . esc_html( $label ) . '</li>';
		}
		$out .= '</ol>';
	}

	$notes = $order->get_customer_order_notes();
	if ( $notes ) {
		$out .= '<h3>Updates</h3><ul class="evoro-track__notes">';
		foreach ( $notes as $note ) {
			$out .= '<li><time>' . esc_html( wc_format_datetime( wc_string_to_datetime( $note->comment_date ) ) ) . '</time>'
				. wp_kses_post( wpautop( wptexturize( make_clickable( $note->comment_content ) ) ) ) . '</li>';
		}
		$out .= '</ul>';
	}

	$out .= '<h3>Items</h3><ul class="evoro-track__items">';
	foreach ( $order->get_items() as $item ) {
		$meta = wc_display_item_meta( $item, [ 'echo' => false, 'before' => '', 'after' => '', 'separator' => ', ', 'label_before' => '', 'label_after' => ': ' ] );
		$out .= '<li><span class="evoro-track__item-name">' . esc_html( $item->get_name() ) . ' <span class="evoro-track__qty">× ' . esc_html( (string) $item->get_quantity() ) . '</span>'
			. ( $meta ? '<small>' . wp_kses_post( $meta ) . '</small>' : '' ) . '</span>'
			. '<span>' . wp_kses_post( $order->get_formatted_line_subtotal( $item ) ) . '</span></li>';
	}
	$out .= '</ul><p class="evoro-track__total"><span>Total</span><span>' . wp_kses_post( $order->get_formatted_order_total() ) . '</span></p>';
	return $out . '</section>';
}

function evoro_order_tracking_shortcode(): string {
	if ( ! function_exists( 'wc_get_order' ) ) {
		return '';
	}
	$number  = '';
	$contact = '';
	$message = '';
	$result  = '';
	if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) && isset( $_POST['evoro_track_number'] ) ) {
		$number  = sanitize_text_field( wp_unslash( (string) $_POST['evoro_track_number'] ) );
		$contact = sanitize_text_field( wp_unslash( (string) ( $_POST['evoro_track_contact'] ?? '' ) ) );
		$fails   = (int) get_transient( evoro_track_fail_key() );
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( (string) ( $_POST['evoro_track_nonce'] ?? '' ) ) ), 'evoro_track_order' ) ) {
			$message = 'Your session timed out. Please try again.';
		} elseif ( $fails >= EVORO_TRACK_MAX_FAILS ) {
			$message = 'Too many attempts. Please wait 15 minutes and try again.';
		} elseif ( '' === $number || '' === $contact ) {
			$message = 'Please enter your order number and the email or phone number you used at checkout.';
		} else {
			$order = evoro_track_find_order( $number, $contact );
			if ( $order ) {
				$result = evoro_track_result_html( $order );
			} else {
				set_transient( evoro_track_fail_key(), $fails + 1, EVORO_TRACK_FAIL_WINDOW );
				$message = 'We couldn\'t find an order with those details. Check the order number in your confirmation email, and use the email or phone number you gave at checkout.';
			}
		}
	}

	return '<div class="evoro-track">'
		. '<h2 class="evoro-track__title">Wondering where your order is?</h2>'
		. '<p class="evoro-track__intro">Enter your order number and the email or phone number you used at checkout.</p>'
		. '<form class="evoro-track__form" method="post" action="' . esc_url( evoro_order_tracking_url() ) . '">'
		. '<label for="evoro-track-number">Order number</label>'
		. '<input type="text" id="evoro-track-number" name="evoro_track_number" inputmode="numeric" autocomplete="off" required placeholder="e.g. 10452" value="' . esc_attr( $number ) . '">'
		. '<label for="evoro-track-contact">Email or phone number</label>'
		. '<input type="text" id="evoro-track-contact" name="evoro_track_contact" autocomplete="email" required placeholder="you@example.com or 077 123 4567" value="' . esc_attr( $contact ) . '">'
		. wp_nonce_field( 'evoro_track_order', 'evoro_track_nonce', false, false )
		. '<button type="submit" class="evoro-btn evoro-track__btn">Track my order</button>'
		. '</form>'
		. ( '' !== $message ? '<p class="evoro-track__message" role="alert">' . esc_html( $message ) . '</p>' : '' )
		. $result
		. '</div>';
}
add_shortcode( 'evoro_order_tracking', 'evoro_order_tracking_shortcode' );

/* ---------------------------------------------------------------------------------------------
 * Header: a truck icon after the cart (desktop and phones)
 * ------------------------------------------------------------------------------------------- */

function evoro_track_header_button_html(): string {
	return '<div class="top-action-btn evoro-track-btn"><a href="' . esc_url( evoro_order_tracking_url() ) . '" aria-label="Track your order" title="Track your order">'
		. '<svg class="evoro-track-icon" viewBox="1.6 5.6 19.6 14.6" width="24" height="18" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round">'
		. '<path d="M2.5 6.5h11v9.5h-11z"/><path d="M13.5 9.5h4l3 3.2v3.3h-7"/><circle cx="6.5" cy="17.5" r="1.8"/><circle cx="17" cy="17.5" r="1.8"/></svg>'
		. '</a></div>';
}

/** $html with the tracking button right after the cart button (or at the end of the buttons when there is no cart). */
function evoro_insert_after_cart( string $html, string $button ): string {
	$cart = strpos( $html, 'goldsmith-cart-count' );
	$svg  = false !== $cart ? strpos( $html, '</svg>', $cart ) : false;
	$end  = false !== $svg ? strpos( $html, '</div>', $svg ) : false;
	if ( false === $end ) {
		return evoro_inject_before_last( $html, '</div>', $button );
	}
	return substr( $html, 0, $end + 6 ) . $button . substr( $html, $end + 6 );
}

add_filter( 'goldsmith_header_buttons_html', fn( $html ) => '' === (string) $html ? $html : evoro_insert_after_cart( (string) $html, evoro_track_header_button_html() ) );

/** Phones: Goldsmith echoes the phone header's buttons directly, so buffer that header and add the button there. */
add_action( 'goldsmith_theme_mobile_header', fn() => ob_start(), 9 );
add_action( 'goldsmith_theme_mobile_header', function (): void {
	$html = (string) ob_get_clean();
	$at   = strpos( $html, 'goldsmith-header-mobile-top-actions' );
	if ( false === $at ) {
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput -- Goldsmith markup
		return;
	}
	echo substr( $html, 0, $at ) . evoro_insert_after_cart( substr( $html, $at ), evoro_track_header_button_html() ); // phpcs:ignore WordPress.Security.EscapeOutput
}, 11 );
