<?php
/**
 * Cart slide panel (Goldsmith's side panel, opened by the header cart and wishlist icons): a "My Cart" title
 * (or "My Wishlist" when the wishlist is showing) instead of the cart and wishlist icons in its header.
 * The icons' markup stays, hidden: Goldsmith's script uses them to switch between the cart and the wishlist.
 * Layout (brand.css): the panel is the screen's height; the items scroll and the subtotal and buttons stay at
 * the bottom.
 *
 * Goldsmith's goldsmith_side_panel_cart_content() is pluggable (function_exists) and the child theme loads first,
 * so this definition replaces it; it is Goldsmith's own markup plus the title.
 */

function goldsmith_side_panel_cart_content() {
	if ( '1' == goldsmith_settings( 'woo_catalog_mode', '0' ) || '1' == goldsmith_settings( 'disable_minicart', '0' ) ) { // phpcs:ignore Universal.Operators.StrictComparisons -- Goldsmith's own check
		return;
	}
	$auto_open = '1' == goldsmith_settings( 'disable_right_panel_auto', '0' ) ? ' disable-auto-open' : ''; // phpcs:ignore Universal.Operators.StrictComparisons
	$count     = WC()->cart->get_cart_contents_count();
	?>
	<div class="goldsmith-side-panel evoro-cart-panel<?php echo esc_attr( $auto_open ); ?>" data-cart-count="<?php echo esc_html( $count ); ?>">
		<div class="panel-header">
			<div class="goldsmith-panel-close goldsmith-panel-close-button" role="button" tabindex="0" aria-label="Close"></div>
			<h2 class="evoro-panel-title"><span class="evoro-panel-title--cart">My Cart</span><span class="evoro-panel-title--wishlist">My Wishlist</span></h2>
			<div class="panel-header-actions" aria-hidden="true">
				<div class="panel-header-cart panel-header-btn" data-name="cart">
					<span class="goldsmith-cart-count goldsmith-wc-count"><?php echo esc_html( $count ); ?></span>
					<?php echo goldsmith_svg_lists( 'bag', 'goldsmith-svg-icon' ); // phpcs:ignore WordPress.Security.EscapeOutput -- Goldsmith's SVG ?>
					<span class="goldsmith-cart-total"></span>
				</div>
				<?php do_action( 'goldsmith_side_panel_header_after_cart' ); ?>
			</div>
		</div>
		<?php do_action( 'goldsmith_side_panel_after_header' ); ?>
		<div class="panel-content">
			<div class="cart-area panel-content-item active" data-name="cart">
				<div class="cart-content">
					<?php get_template_part( 'woocommerce/minicart/minicart' ); ?>
				</div>
			</div>
			<?php do_action( 'goldsmith_side_panel_content_after_cart' ); ?>
		</div>
	</div>
	<?php
}
add_action( 'goldsmith_before_wp_footer', 'goldsmith_side_panel_cart_content' );
