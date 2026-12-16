<?php
/**
 * Evoro checkout order summary (right column): each item with its photo (and a quantity badge), name, size and colour
 * and line total; then Subtotal, discounts, Delivery (Courier Shipping, its price), fees, tax and Total.
 * The delivery options themselves are on the left (inc/checkout.php). WooCommerce redraws this block whenever the
 * totals change (it looks for .woocommerce-checkout-review-order-table).
 *
 * @package Evoro
 * @version 11.2.2
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="shop_table woocommerce-checkout-review-order-table evoro-review">
	<ul class="evoro-review__items">
		<?php
		do_action( 'woocommerce_review_order_before_cart_contents' );

		foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
			$_product = apply_filters( 'woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key );
			if ( ! $_product || ! $_product->exists() || $cart_item['quantity'] <= 0 || ! apply_filters( 'woocommerce_checkout_cart_item_visible', true, $cart_item, $cart_item_key ) ) {
				continue;
			}
			$parent = $_product instanceof WC_Product_Variation ? wc_get_product( $_product->get_parent_id() ) : null;
			$name   = $parent ? $parent->get_name() : $_product->get_name();
			?>
			<li class="evoro-review__item <?php echo esc_attr( apply_filters( 'woocommerce_cart_item_class', 'cart_item', $cart_item, $cart_item_key ) ); ?>">
				<span class="evoro-review__photo">
					<?php echo $_product->get_image( 'woocommerce_thumbnail', [ 'alt' => '' ] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<span class="evoro-review__qty" aria-label="<?php echo esc_attr( sprintf( 'Quantity %d', $cart_item['quantity'] ) ); ?>"><?php echo esc_html( (string) $cart_item['quantity'] ); ?></span>
				</span>
				<span class="evoro-review__info">
					<span class="evoro-review__name"><?php echo wp_kses_post( apply_filters( 'woocommerce_cart_item_name', esc_html( $name ), $cart_item, $cart_item_key ) ); ?></span>
					<?php echo wc_get_formatted_cart_item_data( $cart_item ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				</span>
				<span class="evoro-review__total"><?php echo apply_filters( 'woocommerce_cart_item_subtotal', WC()->cart->get_product_subtotal( $_product, $cart_item['quantity'] ), $cart_item, $cart_item_key ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
			</li>
			<?php
		}

		do_action( 'woocommerce_review_order_after_cart_contents' );
		?>
	</ul>

	<dl class="evoro-review__totals">
		<div class="evoro-review__row cart-subtotal"><dt><?php esc_html_e( 'Subtotal', 'woocommerce' ); ?></dt><dd><?php wc_cart_totals_subtotal_html(); ?></dd></div>

		<?php foreach ( WC()->cart->get_coupons() as $code => $coupon ) : ?>
			<div class="evoro-review__row cart-discount coupon-<?php echo esc_attr( sanitize_title( $code ) ); ?>"><dt><?php wc_cart_totals_coupon_label( $coupon ); ?></dt><dd><?php wc_cart_totals_coupon_html( $coupon ); ?></dd></div>
		<?php endforeach; ?>

		<?php if ( WC()->cart->needs_shipping() && WC()->cart->show_shipping() ) : ?>
			<?php do_action( 'woocommerce_review_order_before_shipping' ); ?>
			<div class="evoro-review__row shipping"><dt>Delivery <small>Courier Shipping</small></dt><dd><?php echo wp_kses_post( evoro_checkout_shipping_total_html() ); ?></dd></div>
			<?php do_action( 'woocommerce_review_order_after_shipping' ); ?>
		<?php endif; ?>

		<?php foreach ( WC()->cart->get_fees() as $fee ) : ?>
			<div class="evoro-review__row fee"><dt><?php echo esc_html( $fee->name ); ?></dt><dd><?php wc_cart_totals_fee_html( $fee ); ?></dd></div>
		<?php endforeach; ?>

		<?php if ( wc_tax_enabled() && ! WC()->cart->display_prices_including_tax() ) : ?>
			<?php if ( 'itemized' === get_option( 'woocommerce_tax_total_display' ) ) : ?>
				<?php foreach ( WC()->cart->get_tax_totals() as $code => $tax ) : ?>
					<div class="evoro-review__row tax-rate tax-rate-<?php echo esc_attr( sanitize_title( $code ) ); ?>"><dt><?php echo esc_html( $tax->label ); ?></dt><dd><?php echo wp_kses_post( $tax->formatted_amount ); ?></dd></div>
				<?php endforeach; ?>
			<?php else : ?>
				<div class="evoro-review__row tax-total"><dt><?php echo esc_html( WC()->countries->tax_or_vat() ); ?></dt><dd><?php wc_cart_totals_taxes_total_html(); ?></dd></div>
			<?php endif; ?>
		<?php endif; ?>

		<?php do_action( 'woocommerce_review_order_before_order_total' ); ?>
		<div class="evoro-review__row order-total"><dt><?php esc_html_e( 'Total', 'woocommerce' ); ?></dt><dd><?php wc_cart_totals_order_total_html(); ?></dd></div>
		<?php do_action( 'woocommerce_review_order_after_order_total' ); ?>
	</dl>
</div>
