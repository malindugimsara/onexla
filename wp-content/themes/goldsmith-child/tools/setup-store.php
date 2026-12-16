<?php
/**
 * Store setup for the local Evoro build. Safe to run repeatedly.
 *
 * - LKR currency settings
 * - removes the Goldsmith jewelry demo (products, categories, posts, unused pages)
 * - creates clothing categories, size/colour attributes and 12 sample products
 *
 * Run: php tools/setup-store.php   (from the child theme folder)
 * Sample products carry meta _evoro_sample = 1 so they can be removed at launch.
 */
require __DIR__ . '/bootstrap.php';
evoro_tool_boot();
evoro_apply_once( 'store' );
require_once ABSPATH . 'wp-admin/includes/image.php';

// The jewelry-demo cleanup deletes content, so it runs exactly once (repeat only with --force-cleanup).
$evoro_cleanup = ! get_option( 'evoro_demo_cleanup_done' ) || evoro_has_arg( '--force-cleanup' );

const EVORO_BANNER = 'sources/hero banner-main.jpeg';

/* ---------- 1. Currency ---------- */
update_option( 'woocommerce_currency', 'LKR' );
update_option( 'woocommerce_currency_pos', 'left_space' );
update_option( 'woocommerce_price_num_decimals', '0' );
update_option( 'woocommerce_price_thousand_sep', ',' );
update_option( 'woocommerce_price_decimal_sep', '.' );
evoro_log( 'Currency: LKR, Rs, 0 decimals' );

/* ---------- 1a. Sri Lankan store: base country, selling/shipping to Sri Lanka, cash on delivery ---------- */
update_option( 'woocommerce_default_country', 'LK' );
update_option( 'woocommerce_allowed_countries', 'specific' );
update_option( 'woocommerce_specific_allowed_countries', [ 'LK' ] );
update_option( 'woocommerce_ship_to_countries', '' ); // ship to all countries you sell to
update_option( 'woocommerce_default_customer_address', 'base' );
$cod = (array) get_option( 'woocommerce_cod_settings', [] );
update_option( 'woocommerce_cod_settings', array_merge( $cod, [
	'enabled'      => 'yes',
	'title'        => 'Cash on delivery',
	'description'  => 'Pay in cash when your order is delivered.',
	'instructions' => 'Please keep the exact amount ready for the rider.',
] ) );
evoro_log( 'Store: Sri Lanka, cash on delivery enabled' );

/* ---------- 1b. Pretty permalinks (/shop/, /product/…/) ---------- */
// From the CLI WordPress cannot detect mod_rewrite, so tell it (XAMPP's Apache has it enabled),
// otherwise .htaccess is never written. Rules are flushed every run so .htaccess is always present.
require_once ABSPATH . 'wp-admin/includes/misc.php';
add_filter( 'got_rewrite', '__return_true' );
global $wp_rewrite;
$wp_rewrite->set_permalink_structure( '/%postname%/' );
$wp_rewrite->flush_rules( true ); // true = also write .htaccess
evoro_log( 'Permalinks: /%postname%/' );

/* ---------- 2. Remove demo products, posts, pages (one-time) ---------- */
if ( $evoro_cleanup ) {
$demo_products = get_posts( [ 'post_type' => 'product', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => '_evoro_sample', 'meta_compare' => 'NOT EXISTS' ] );
foreach ( $demo_products as $id ) {
	$p = wc_get_product( $id );
	if ( $p ) {
		foreach ( $p->get_children() as $child ) {
			wp_delete_post( $child, true );
		}
	}
	wp_delete_post( $id, true );
}
evoro_log( 'Deleted demo products: ' . count( $demo_products ) );

$posts = get_posts( [ 'post_type' => 'post', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ] );
foreach ( $posts as $id ) {
	wp_delete_post( $id, true );
}
evoro_log( 'Deleted demo posts: ' . count( $posts ) );

$keep_ids = array_filter( array_map( 'intval', [
	get_option( 'woocommerce_shop_page_id' ),
	get_option( 'woocommerce_cart_page_id' ),
	get_option( 'woocommerce_checkout_page_id' ),
	get_option( 'woocommerce_myaccount_page_id' ),
	get_option( 'woocommerce_refund_returns_page_id' ),
	get_option( 'wp_page_for_privacy_policy' ),
	get_option( 'page_on_front' ), // replaced and removed in the homepage step
] ) );
// Pages our own setup scripts create carry _evoro_managed = 1 and are always kept.
$keep_titles = [ 'Wishlist', 'Order Tracking', 'Contact', 'About Us', 'FAQ' ];
$deleted     = 0;
foreach ( get_posts( [ 'post_type' => 'page', 'post_status' => 'any', 'numberposts' => -1 ] ) as $page ) {
	if ( in_array( $page->ID, $keep_ids, true ) || in_array( $page->post_title, $keep_titles, true ) || get_post_meta( $page->ID, '_evoro_managed', true ) ) {
		continue;
	}
	wp_delete_post( $page->ID, true );
	$deleted++;
}
evoro_log( "Deleted demo pages: {$deleted}" );
} else {
	evoro_log( 'Demo cleanup already done, skipped (use --force-cleanup to repeat).' );
}

// Safety net: the first cleanup run on the demo import lost the Checkout page (cause not reproducible).
// Make sure WooCommerce's core pages exist and are published; recreate any that are missing.
foreach ( [ 'shop', 'cart', 'checkout', 'myaccount' ] as $wc_page ) {
	$pid = (int) get_option( "woocommerce_{$wc_page}_page_id" );
	if ( ! $pid || 'publish' !== get_post_status( $pid ) ) {
		delete_option( "woocommerce_{$wc_page}_page_id" );
		WC_Install::create_pages();
		evoro_log( "Recreated WooCommerce page: {$wc_page}" );
	}
}

/* ---------- 3. Categories ---------- */
function evoro_ensure_cat( string $name, string $slug, int $parent = 0 ): int {
	$term = get_term_by( 'slug', $slug, 'product_cat' );
	if ( $term ) {
		// The jewelry demo reused some slugs (e.g. "Nose Rings" had slug "women"): always reset name + parent.
		if ( (int) $term->parent !== $parent || $term->name !== $name ) {
			wp_update_term( $term->term_id, 'product_cat', [ 'parent' => $parent, 'name' => $name, 'description' => '' ] );
		}
		return (int) $term->term_id;
	}
	$res = wp_insert_term( $name, 'product_cat', [ 'slug' => $slug, 'parent' => $parent ] );
	if ( is_wp_error( $res ) ) {
		fwrite( STDERR, "Category {$slug}: " . $res->get_error_message() . "\n" );
		exit( 1 );
	}
	return (int) $res['term_id'];
}

$cats  = [];
$tree  = [
	'women'  => [ 'Women', [ 'women-tops' => 'Tops', 'women-dresses' => 'Dresses', 'women-skirts' => 'Skirts', 'women-pants' => 'Pants', 'women-kurtas-sets' => 'Kurtas & Sets' ] ],
	'men'    => [ 'Men', [ 'men-shirts' => 'Shirts', 'men-t-shirts' => 'T-Shirts', 'men-trousers' => 'Trousers' ] ],
	'unisex' => [ 'Unisex', [] ],
];
foreach ( $tree as $slug => [ $name, $children ] ) {
	$cats[ $slug ] = evoro_ensure_cat( $name, $slug );
	foreach ( $children as $child_slug => $child_name ) {
		$cats[ $child_slug ] = evoro_ensure_cat( $child_name, $child_slug, $cats[ $slug ] );
	}
}
$default_cat = (int) get_option( 'default_product_cat' );
if ( $evoro_cleanup ) { // demo categories outside the Evoro tree; later client categories are left alone
	foreach ( get_terms( [ 'taxonomy' => 'product_cat', 'hide_empty' => false ] ) as $term ) {
		if ( ! in_array( (int) $term->term_id, $cats, true ) && (int) $term->term_id !== $default_cat ) {
			wp_delete_term( $term->term_id, 'product_cat' );
		}
	}
}
// Category images left over from the demo (e.g. a ring icon on the reused "women" term) are cleared.
foreach ( $cats as $term_id ) {
	$thumb = (int) get_term_meta( $term_id, 'thumbnail_id', true );
	if ( $thumb && 0 !== strpos( (string) get_the_title( $thumb ), 'evoro-' ) ) {
		delete_term_meta( $term_id, 'thumbnail_id' );
	}
}
evoro_log( 'Categories ready: ' . implode( ', ', array_keys( $cats ) ) );

/* ---------- 4. Attributes ---------- */
function evoro_ensure_attribute( string $name, string $slug, array $terms ): void {
	if ( ! wc_attribute_taxonomy_id_by_name( $slug ) ) {
		wc_create_attribute( [ 'name' => $name, 'slug' => $slug, 'type' => 'select', 'order_by' => 'menu_order' ] );
	}
	$tax = wc_attribute_taxonomy_name( $slug );
	if ( ! taxonomy_exists( $tax ) ) {
		register_taxonomy( $tax, 'product', [ 'hierarchical' => false ] );
	}
	foreach ( array_values( $terms ) as $i => $term_name ) {
		$t  = term_exists( $term_name, $tax );
		$id = $t ? (int) $t['term_id'] : (int) wp_insert_term( $term_name, $tax )['term_id'];
		update_term_meta( $id, 'order', $i );
	}
}
evoro_ensure_attribute( 'Size', 'size', [ 'XS', 'S', 'M', 'L', 'XL', 'XXL' ] );
evoro_ensure_attribute( 'Colour', 'colour', [ 'Navy', 'Ivory', 'Sand', 'Black', 'White' ] );
// The jewelry demo's own attributes (color, pattern, sizes) are not used by Evoro.
foreach ( $evoro_cleanup ? wc_get_attribute_taxonomies() : [] as $attr ) {
	if ( ! in_array( $attr->attribute_name, [ 'size', 'colour' ], true ) ) {
		wc_delete_attribute( (int) $attr->attribute_id );
	}
}
delete_transient( 'wc_attribute_taxonomies' );
evoro_log( 'Attributes ready: pa_size, pa_colour' );

/* ---------- 4b. Shop sidebar filters: price, size, colour ---------- */
update_option( 'widget_woocommerce_layered_nav', [
	1             => [ 'title' => 'Size', 'attribute' => 'size', 'display_type' => 'list', 'query_type' => 'or' ],
	2             => [ 'title' => 'Colour', 'attribute' => 'colour', 'display_type' => 'list', 'query_type' => 'or' ],
	'_multiwidget' => 1,
] );
$price_widget = get_option( 'widget_woocommerce_price_filter', [] );
$price_widget[1] = [ 'title' => 'Price' ];
$price_widget['_multiwidget'] = 1;
update_option( 'widget_woocommerce_price_filter', $price_widget );
$sidebars = get_option( 'sidebars_widgets', [] );
$sidebars['shop-page-sidebar'] = [ 'woocommerce_price_filter-1', 'woocommerce_layered_nav-1', 'woocommerce_layered_nav-2' ];
update_option( 'sidebars_widgets', $sidebars );
evoro_log( 'Shop filters: price, size, colour' );

/* ---------- 5. Sample images (crops of the hero banner) ---------- */
function evoro_sample_image( int $n ): int {
	$title    = sprintf( 'evoro-sample-%02d', $n );
	$existing = get_posts( [ 'post_type' => 'attachment', 'title' => $title, 'fields' => 'ids', 'numberposts' => 1, 'post_status' => 'inherit' ] );
	if ( $existing ) {
		return (int) $existing[0];
	}
	$src = imagecreatefromjpeg( ABSPATH . EVORO_BANNER );
	$w   = imagesx( $src );
	$h   = imagesy( $src );
	// Portrait 3:4 crops around the model, varying zoom and offset so cards look different.
	$zoom   = [ 1.0, 0.8, 0.65, 0.9, 0.7, 0.85 ][ $n % 6 ];
	$ch     = (int) ( $h * $zoom );
	$cw     = (int) ( $ch * 3 / 4 );
	$cx     = (int) min( $w - $cw, max( $w * 0.55, $w * 0.74 - $cw / 2 + ( ( $n % 3 ) - 1 ) * $w * 0.03 ) );
	$cy     = (int) min( $h - $ch, ( $h - $ch ) * [ 0.2, 0.0, 0.35, 0.6, 0.1, 0.5 ][ $n % 6 ] );
	$dst    = imagecreatetruecolor( 900, 1200 );
	imagecopyresampled( $dst, $src, 0, 0, $cx, $cy, 900, 1200, $cw, $ch );
	$upload = wp_upload_dir();
	$file   = trailingslashit( $upload['path'] ) . $title . '.webp';
	imagewebp( $dst, $file, 80 );
	$id = wp_insert_attachment( [ 'post_title' => $title, 'post_mime_type' => 'image/webp', 'post_status' => 'inherit' ], $file );
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $file ) );
	return (int) $id;
}

/* ---------- 6. Sample products ---------- */
// [name, category slug, regular, sale|null, variable?]
$samples = [
	[ 'Wrap Crop Top', 'women-tops', 3490, null, true ],
	[ 'Linen Maxi Skirt', 'women-skirts', 4290, 3590, true ],
	[ 'Fusion Kurta', 'women-kurtas-sets', 5190, null, false ],
	[ 'Button Down Midi Dress', 'women-dresses', 5490, 4390, true ],
	[ 'Wide Leg Linen Pants', 'women-pants', 3990, null, false ],
	[ 'Ruched V-Neck Top', 'women-tops', 2890, null, false ],
	[ 'Tiered Maxi Dress', 'women-dresses', 6990, null, false ],
	[ 'Ease Fit Linen Shirt', 'men-shirts', 4490, null, true ],
	[ 'Retro Route Shirt', 'men-shirts', 3690, 2890, false ],
	[ 'Essential Crew T-Shirt', 'men-t-shirts', 1990, null, true ],
	[ 'Tapered Chino Trousers', 'men-trousers', 4990, null, false ],
	[ 'Waffle Oversized Tee', 'unisex', 2490, 1990, false ],
];
$sizes   = [ 'S', 'M', 'L', 'XL' ];
$colours = [ 'Navy', 'Ivory' ];
$created = 0;

foreach ( $samples as $i => [ $name, $cat, $regular, $sale, $is_variable ] ) {
	$sku = sprintf( 'EVR-SAMPLE-%02d', $i + 1 );
	if ( wc_get_product_id_by_sku( $sku ) ) {
		continue;
	}
	$p = $is_variable ? new WC_Product_Variable() : new WC_Product_Simple();
	$p->set_name( $name );
	$p->set_sku( $sku );
	$p->set_status( 'publish' );
	$p->set_category_ids( [ $cats[ $cat ] ] );
	$p->set_short_description( 'Sample product for the Evoro build. Replace with real products at launch.' );
	$p->set_image_id( evoro_sample_image( $i + 1 ) );
	$p->set_gallery_image_ids( [ evoro_sample_image( $i + 7 ) ] );
	// Spread creation dates so some are "new" (≤ 30 days) and some are not.
	$p->set_date_created( time() - ( $i * 6 ) * DAY_IN_SECONDS );

	if ( ! $is_variable ) {
		$p->set_regular_price( (string) $regular );
		if ( $sale ) {
			$p->set_sale_price( (string) $sale );
		}
	}

	$attrs = [];
	foreach ( [ 'pa_size' => $sizes, 'pa_colour' => $colours ] as $tax => $values ) {
		$a = new WC_Product_Attribute();
		$a->set_id( wc_attribute_taxonomy_id_by_name( $tax ) );
		$a->set_name( $tax );
		$a->set_options( array_map( fn( $v ) => (int) get_term_by( 'name', $v, $tax )->term_id, $values ) );
		$a->set_visible( true );
		$a->set_variation( $is_variable );
		$attrs[] = $a;
	}
	$p->set_attributes( $attrs );
	$id = $p->save();
	update_post_meta( $id, '_evoro_sample', 1 );

	if ( $is_variable ) {
		foreach ( $sizes as $size ) {
			foreach ( $colours as $colour ) {
				$v = new WC_Product_Variation();
				$v->set_parent_id( $id );
				$v->set_attributes( [
					'pa_size'   => get_term_by( 'name', $size, 'pa_size' )->slug,
					'pa_colour' => get_term_by( 'name', $colour, 'pa_colour' )->slug,
				] );
				$v->set_regular_price( (string) $regular );
				if ( $sale ) {
					$v->set_sale_price( (string) $sale );
				}
				$v->set_stock_status( 'instock' );
				$v->save();
			}
		}
		WC_Product_Variable::sync( $id );
	}
	$created++;
}
wc_delete_product_transients();
evoro_log( "Sample products created: {$created}" );

if ( $evoro_cleanup ) {
	update_option( 'evoro_demo_cleanup_done', gmdate( 'Y-m-d H:i' ) . ' UTC', false );
}
evoro_mark_applied( 'store' );
