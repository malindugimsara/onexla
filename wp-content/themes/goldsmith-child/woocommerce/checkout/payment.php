<?php
/**
 * Evoro checkout payment methods: the live gateways, then whichever of Card, Koko and Mintpay is not live yet, greyed
 * out as "Coming soon" (inc/checkout.php). The Pay Now button is not here: it closes the form, after the billing
 * address (woocommerce/checkout/form-checkout.php). WooCommerce redraws this block whenever the totals change.
 *
 * @package Evoro
 * @version 10.9.0
 */

defined( 'ABSPATH' ) || exit;

if ( ! wp_doing_ajax() ) {
	do_action( 'woocommerce_review_order_before_payment' );
}
?>
<div id="payment" class="woocommerce-checkout-payment">
	<?php if ( WC()->cart && WC()->cart->needs_payment() ) : ?>
		<ul class="wc_payment_methods payment_methods methods">
			<?php
			if ( ! empty( $available_gateways ) ) {
				foreach ( $available_gateways as $gateway ) {
					wc_get_template( 'checkout/payment-method.php', [ 'gateway' => $gateway ] );
				}
			} else {
				echo '<li class="woocommerce-notice woocommerce-notice--info woocommerce-info">' . esc_html( apply_filters( 'woocommerce_no_available_payment_methods_message', __( 'Sorry, it seems that there are no available payment methods. Please contact us if you require assistance or wish to make alternate arrangements.', 'woocommerce' ) ) ) . '</li>';
			}
			echo evoro_checkout_soon_methods_html( array_keys( (array) $available_gateways ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in inc/checkout.php
			?>
		</ul>
	<?php endif; ?>
</div>
<?php
if ( ! wp_doing_ajax() ) {
	do_action( 'woocommerce_review_order_after_payment' );
}
