<?php
/**
 * Product page setup: Goldsmith gallery thumbnails under the photo, Size and Colour as tags, stock tracking
 * with a low-stock warning, and demo stock on the sample products. Used by tools/setup-product-page.php.
 * Design: docs/superpowers/specs/2026-11-25-evoro-product-photos-and-options-design.md.
 */

/** Goldsmith (Redux) options: thumbnails in a row under the main photo; the gallery column 5 of 12. */
function evoro_product_page_theme_options(): array {
	return [ 'product_gallery_thumb_position' => 'bottom', 'product_thumbs_column_width' => '5' ];
}

/** WooCommerce options: track stock; always show the count ("8 in stock"), low stock at 3 or fewer ("Only 2 left"). */
function evoro_product_page_woo_options(): array {
	return [ 'woocommerce_manage_stock' => 'yes', 'woocommerce_stock_format' => '', 'woocommerce_notify_low_stock_amount' => '3' ];
}

/** Sets a product attribute's type (select, button, color, image), keeping its name, slug, order and archives. */
function evoro_set_attribute_type( string $slug, string $type ): bool {
	$id = wc_attribute_taxonomy_id_by_name( $slug );
	$a  = $id ? wc_get_attribute( $id ) : null;
	if ( ! $a ) {
		return false;
	}
	$r = wc_update_attribute( $id, [ 'name' => $a->name, 'slug' => wc_sanitize_taxonomy_name( preg_replace( '/^pa_/', '', $a->slug ) ), 'type' => $type, 'order_by' => $a->order_by, 'has_archives' => $a->has_archives ] );
	delete_transient( 'wc_attribute_taxonomies' );
	return ! is_wp_error( $r );
}

/** Managed stock of $qty on a product or variation, no backorders. */
function evoro_set_managed_stock( WC_Product $p, int $qty ): void {
	$p->set_manage_stock( true );
	$p->set_stock_quantity( $qty );
	$p->set_backorders( 'no' );
	$p->save();
}

/**
 * Demo stock on the products marked _evoro_sample only: 10 of everything; on Wrap Crop Top (EVR-SAMPLE-01)
 * S/Navy has 2 (the low-stock warning) and M/Ivory 0 (a greyed tag). Returns how many products changed.
 * Wrap Crop Top is a Women product, so since 2026-12-07 those are UK 8 and UK 10 (tools/setup-women-uk-sizes.php).
 */
function evoro_seed_sample_stock(): int {
	$ids     = get_posts( [ 'post_type' => 'product', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => '_evoro_sample', 'meta_value' => '1' ] );
	$special = [ 's|navy' => 2, 'm|ivory' => 0, 'uk-8|navy' => 2, 'uk-10|ivory' => 0 ];
	foreach ( $ids as $id ) {
		$p = wc_get_product( $id );
		if ( ! $p ) {
			continue;
		}
		if ( $p->is_type( 'variable' ) ) {
			foreach ( $p->get_children() as $child ) {
				$v   = wc_get_product( $child );
				$a   = $v->get_attributes();
				$key = ( $a['pa_size'] ?? '' ) . '|' . ( $a['pa_colour'] ?? '' );
				evoro_set_managed_stock( $v, 'EVR-SAMPLE-01' === $p->get_sku() ? ( $special[ $key ] ?? 10 ) : 10 );
			}
			WC_Product_Variable::sync( $id );
		} else {
			evoro_set_managed_stock( $p, 10 );
		}
		wc_delete_product_transients( $id );
	}
	return count( $ids );
}
