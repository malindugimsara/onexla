<?php
/**
 * Evoro checkout: details on the left (Contact, Delivery, Shipping method, Payment method, Billing address, Pay Now),
 * the order and its totals on the right. Fields and helpers: inc/checkout.php.
 * Replaces Goldsmith's woocommerce/checkout/form-checkout.php (its multistep option is not used).
 *
 * @package Evoro
 * @version 9.4.0
 */

defined( 'ABSPATH' ) || exit;

if ( ! $checkout->is_registration_enabled() && $checkout->is_registration_required() && ! is_user_logged_in() ) {
	echo esc_html( apply_filters( 'woocommerce_checkout_must_be_logged_in_message', __( 'You must be logged in to checkout.', 'woocommerce' ) ) );
	return;
}

$evoro_section = static function ( string $n, string $title, string $body, string $extra_class = '' ): string {
	return '<section class="evoro-checkout__section ' . esc_attr( $extra_class ) . '">'
		. '<h2 class="evoro-checkout__title"><span class="evoro-checkout__step" aria-hidden="true">' . esc_html( $n ) . '</span>' . esc_html( $title ) . '</h2>'
		. $body . '</section>';
};
?>
<div class="evoro-checkout-top"><?php do_action( 'woocommerce_before_checkout_form', $checkout ); ?></div>

<form name="checkout" method="post" class="checkout woocommerce-checkout evoro-checkout" action="<?php echo esc_url( wc_get_checkout_url() ); ?>" enctype="multipart/form-data" aria-label="<?php esc_attr_e( 'Checkout', 'woocommerce' ); ?>" novalidate="novalidate">
	<div class="evoro-checkout__grid">
		<div class="evoro-checkout__details" id="customer_details">
			<?php do_action( 'woocommerce_checkout_before_customer_details' ); ?>

			<?php
			ob_start();
			do_action( 'woocommerce_before_checkout_billing_form', $checkout );
			echo '<div class="evoro-checkout__fields">' . evoro_checkout_section_fields_html( $checkout, 'contact' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- woocommerce_form_field()
			do_action( 'woocommerce_after_checkout_billing_form', $checkout );
			echo $evoro_section( '1', 'Contact information', (string) ob_get_clean(), 'woocommerce-billing-fields evoro-checkout__section--contact' ); // phpcs:ignore WordPress.Security.EscapeOutput

			ob_start();
			echo '<div id="ship-to-different-address" hidden><input id="ship-to-different-address-checkbox" class="woocommerce-form__input woocommerce-form__input-checkbox input-checkbox" type="checkbox" name="ship_to_different_address" value="1" checked></div>';
			echo '<div class="shipping_address">';
			do_action( 'woocommerce_before_checkout_shipping_form', $checkout );
			echo '<div class="evoro-checkout__fields woocommerce-shipping-fields__field-wrapper">' . evoro_checkout_section_fields_html( $checkout, 'delivery' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
			do_action( 'woocommerce_after_checkout_shipping_form', $checkout );
			echo '</div>';
			echo $evoro_section( '2', 'Delivery', (string) ob_get_clean(), 'woocommerce-shipping-fields evoro-checkout__section--delivery' ); // phpcs:ignore WordPress.Security.EscapeOutput

			echo $evoro_section( '3', 'Shipping method', evoro_checkout_shipping_html(), 'evoro-checkout__section--shipping' ); // phpcs:ignore WordPress.Security.EscapeOutput

			ob_start();
			woocommerce_checkout_payment(); // our woocommerce/checkout/payment.php: the methods only
			echo $evoro_section( '4', 'Payment method', (string) ob_get_clean(), 'evoro-checkout__section--payment' ); // phpcs:ignore WordPress.Security.EscapeOutput

			ob_start();
			?>
			<p class="evoro-checkout__note evoro-billing-note">Your delivery address is used as the billing address.</p>
			<p class="form-row evoro-billing-same">
				<label class="woocommerce-form__label woocommerce-form__label-for-checkbox checkbox">
					<input type="checkbox" class="woocommerce-form__input woocommerce-form__input-checkbox input-checkbox" name="evoro_billing_different" id="evoro_billing_different" value="1" aria-controls="evoro-billing-fields" <?php checked( ! empty( $_POST['evoro_billing_different'] ) ); // phpcs:ignore WordPress.Security.NonceVerification ?>>
					<span>Add another billing address</span>
				</label>
			</p>
			<div class="evoro-billing-fields evoro-checkout__fields" id="evoro-billing-fields">
				<?php echo evoro_checkout_section_fields_html( $checkout, 'billing' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</div>
			<?php
			echo $evoro_section( '5', 'Billing address', (string) ob_get_clean(), 'evoro-checkout__section--billing' ); // phpcs:ignore WordPress.Security.EscapeOutput
			?>

			<?php do_action( 'woocommerce_checkout_after_customer_details' ); ?>

			<div class="form-row place-order evoro-place-order">
				<noscript>
					<?php esc_html_e( 'Since your browser does not support JavaScript, or it is disabled, please ensure you click the Update Totals button before placing your order. You may be charged more than the amount stated above if you fail to do so.', 'woocommerce' ); ?>
					<br/><button type="submit" class="button alt" name="woocommerce_checkout_update_totals" value="<?php esc_attr_e( 'Update totals', 'woocommerce' ); ?>"><?php esc_html_e( 'Update totals', 'woocommerce' ); ?></button>
				</noscript>
				<?php wc_get_template( 'checkout/terms.php' ); ?>
				<?php do_action( 'woocommerce_review_order_before_submit' ); ?>
				<?php
				$evoro_button  = apply_filters( 'woocommerce_order_button_text', __( 'Place order', 'woocommerce' ) ); // the default ("Pay Now")
				$evoro_showing = evoro_checkout_button_text(); // the selected method's words (Cash on delivery: "Place order")
				echo apply_filters( 'woocommerce_order_button_html', '<button type="submit" class="button alt evoro-pay-now" name="woocommerce_checkout_place_order" id="place_order" value="' . esc_attr( $evoro_showing ) . '" data-value="' . esc_attr( $evoro_button ) . '">' . esc_html( $evoro_showing ) . '</button>' ); // phpcs:ignore WordPress.Security.EscapeOutput
				?>
				<?php do_action( 'woocommerce_review_order_after_submit' ); ?>
				<?php wp_nonce_field( 'woocommerce-process_checkout', 'woocommerce-process-checkout-nonce' ); ?>
			</div>
		</div>

		<aside class="evoro-checkout__summary" aria-labelledby="order_review_heading">
			<div class="evoro-checkout__summary-inner">
				<?php do_action( 'woocommerce_checkout_before_order_review_heading' ); ?>
				<h2 class="evoro-checkout__summary-title" id="order_review_heading"><?php esc_html_e( 'Your order', 'woocommerce' ); ?></h2>
				<?php do_action( 'woocommerce_checkout_before_order_review' ); ?>
				<div id="order_review" class="woocommerce-checkout-review-order">
					<?php woocommerce_order_review(); ?>
				</div>
				<?php do_action( 'woocommerce_checkout_after_order_review' ); ?>
				<?php echo evoro_checkout_coupon_html(); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in inc/checkout.php ?>
			</div>
		</aside>
	</div>
</form>

<?php do_action( 'woocommerce_after_checkout_form', $checkout ); ?>
