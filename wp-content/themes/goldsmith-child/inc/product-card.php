<?php
/**
 * Evoro product card, used by every product grid and carousel: shop, categories, Elementor product widgets
 * and [products]. Order: 3:4 photo, wishlist heart, one badge, then a panel with the name, price,
 * instalment line and colour dots. No add-to-cart, compare, quick view or rating.
 * Design: docs/superpowers/specs/2026-11-21-evoro-product-cards-design.md.
 *
 * Goldsmith's goldsmith_loop_product_type2() is pluggable (function_exists) and the child theme loads
 * first, so this definition replaces it (shop product type 2, the site's setting).
 */

/**
 * The card photo: Goldsmith's uncropped 450px thumbnail in a link that is not a second tab stop, followed by
 * up to 5 gallery photos that assets/js/product-card.js fades through on hover (6 photos in all).
 */
function evoro_card_media_html( WC_Product $product ): string {
	$alts  = evoro_card_alt_images_html( $product );
	$count = substr_count( $alts, 'class="evoro-card__alt"' );
	return '<a class="evoro-card__link" href="' . esc_url( get_permalink( $product->get_id() ) ) . '" tabindex="-1" aria-hidden="true"'
		. ( $count ? ' data-evoro-photos="' . ( 1 + $count ) . '"' : '' ) . '>'
		. $product->get_image( 'woocommerce_thumbnail', [ 'class' => 'evoro-card__img' ] )
		. $alts
		. '</a>';
}

/** @return int[] the product's gallery photos for the card, in order: images only, at most $max. */
function evoro_card_gallery_ids( WC_Product $product, int $max = 5 ): array {
	$ids = array_values( array_filter( array_map( 'absint', $product->get_gallery_image_ids() ), 'wp_attachment_is_image' ) );
	return array_slice( $ids, 0, max( 0, $max ) );
}

/**
 * The hover photos: same size as the main photo, but with src/srcset held in data-* so nothing downloads
 * until the first hover (and never on phones).
 */
function evoro_card_alt_images_html( WC_Product $product ): string {
	$out = '';
	foreach ( evoro_card_gallery_ids( $product ) as $id ) {
		$src = wp_get_attachment_image_url( $id, 'woocommerce_thumbnail' );
		if ( ! $src ) {
			continue;
		}
		$srcset = (string) wp_get_attachment_image_srcset( $id, 'woocommerce_thumbnail' );
		$sizes  = (string) wp_get_attachment_image_sizes( $id, 'woocommerce_thumbnail' );
		$out   .= '<img class="evoro-card__alt" alt="" data-src="' . esc_url( $src ) . '"'
			. ( '' !== $srcset ? ' data-srcset="' . esc_attr( $srcset ) . '"' : '' )
			. ( '' !== $sizes ? ' sizes="' . esc_attr( $sizes ) . '"' : '' )
			. ' decoding="async">';
	}
	return $out;
}

/**
 * @return array<int, array{name: string, slug: string, in_stock: bool}> the product's sizes (pa_size, in the
 * attribute's own order). A size is in stock when an in-stock variation has it (or takes any size).
 */
function evoro_card_sizes( WC_Product $product ): array {
	if ( ! taxonomy_exists( 'pa_size' ) ) {
		return [];
	}
	$terms = array_filter( (array) wc_get_product_terms( $product->get_id(), 'pa_size', [ 'fields' => 'all' ] ), fn( $t ) => $t instanceof WP_Term );
	if ( ! $terms ) {
		return [];
	}
	$stocked = null; // null: every size (not a variable product)
	if ( $product->is_type( 'variable' ) ) {
		$stocked  = [];
		$children = $product->get_children();
		_prime_post_caches( $children ); // one query for all the variations, not one each
		foreach ( $children as $id ) {
			$variation = wc_get_product( $id );
			if ( ! $variation || ! $variation->is_in_stock() || ! $variation->variation_is_visible() ) {
				continue;
			}
			$slug = (string) ( $variation->get_attributes()['pa_size'] ?? '' ); // '' = any size
			$stocked[ '' === $slug ? '*' : $slug ] = true;
		}
	}
	return array_values( array_map(
		fn( WP_Term $t ) => [
			'name'     => $t->name,
			'slug'     => $t->slug,
			'in_stock' => null === $stocked || isset( $stocked['*'] ) || isset( $stocked[ $t->slug ] ),
		],
		$terms
	) );
}

/**
 * The size bar that slides up over the foot of the photo on hover (or keyboard focus): each in-stock size links
 * to the product page with that size already picked; sold-out sizes are greyed and struck through. '' when the
 * product has no sizes or is sold out.
 */
function evoro_card_sizes_html( WC_Product $product ): string {
	$sizes = $product->is_in_stock() ? evoro_card_sizes( $product ) : [];
	if ( ! $sizes ) {
		return '';
	}
	$url   = get_permalink( $product->get_id() );
	$items = '';
	foreach ( $sizes as $s ) {
		$items .= '<li>' . ( $s['in_stock']
			? '<a class="evoro-card__size" href="' . esc_url( $product->is_type( 'variable' ) ? add_query_arg( 'attribute_pa_size', $s['slug'], $url ) : $url ) . '" aria-label="' . esc_attr( $product->get_name() . ', size ' . $s['name'] ) . '">' . esc_html( $s['name'] ) . '</a>'
			: '<span class="evoro-card__size is-soldout" aria-label="' . esc_attr( 'Size ' . $s['name'] . ', sold out' ) . '">' . esc_html( $s['name'] ) . '</span>' )
			. '</li>';
	}
	return '<div class="evoro-card__sizes"><ul class="evoro-card__size-list" aria-label="Sizes">' . $items . '</ul></div>';
}

/** The dashboard note when the card can't show all of a product's photos ('' when it can). */
function evoro_card_photo_note( WC_Product $product ): string {
	return count( $product->get_gallery_image_ids() ) > 5 ? 'Cards show the first 6 photos.' : '';
}

/** Product edit screen: the note above, as a notice. */
function evoro_card_photo_notice(): void {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || 'product' !== $screen->id || empty( $_GET['post'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- display only
		return;
	}
	$product = wc_get_product( absint( $_GET['post'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$note    = $product ? evoro_card_photo_note( $product ) : '';
	if ( '' !== $note ) {
		echo '<div class="notice notice-info"><p>' . esc_html( $note ) . '</p></div>';
	}
}
add_action( 'admin_notices', 'evoro_card_photo_notice' );

/**
 * Goldsmith's wishlist heart is a bare <div>; on the card it becomes a keyboard button with a name
 * (Enter/Space press it: assets/js/product-card.js). Goldsmith's click handler and data-id are kept.
 */
function evoro_card_wishlist_html(): string {
	$html = (string) goldsmith_wishlist_button();
	return preg_replace( '#^\s*<div class="goldsmith-wishlist-btn#', '<div role="button" tabindex="0" aria-label="Add to wishlist" class="goldsmith-wishlist-btn', $html, 1 ) ?? $html;
}

function evoro_enqueue_product_card_script(): void {
	$file = get_stylesheet_directory() . '/assets/js/product-card.js';
	wp_enqueue_script( 'evoro-product-card', get_stylesheet_directory_uri() . '/assets/js/product-card.js', [], (string) filemtime( $file ), true );
}
add_action( 'wp_enqueue_scripts', 'evoro_enqueue_product_card_script' );

function goldsmith_loop_product_type2() {
	global $product;
	if ( ! $product instanceof WC_Product ) {
		return;
	}
	$url   = get_permalink( $product->get_id() );
	$terms = get_the_terms( $product->get_id(), 'product_cat' );
	$cat   = ( is_array( $terms ) && $terms ) ? $terms[0]->name : 'ONEXLA';
	$short = trim( wp_strip_all_tags( (string) $product->get_short_description() ) );

	echo '<div class="woocommerce goldsmith-product-type-2 goldsmith-product-loop-inner evoro-card onexla-card" data-id="' . esc_attr( $product->get_id() ) . '">';
	echo '<div class="goldsmith-product-thumb-wrapper evoro-card__media">';
	echo evoro_card_media_html( $product ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above
	echo evoro_card_sizes_html( $product ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above
	goldsmith_loop_product_nostock();
	echo '</div>';
	echo evoro_card_wishlist_html(); // phpcs:ignore WordPress.Security.EscapeOutput -- Goldsmith's markup
	echo '<div class="goldsmith-product-labels">';
	goldsmith_product_badge();
	echo '</div>';
	echo '<div class="evoro-card__body">';
	echo '<span class="onexla-card__cat">' . esc_html( $cat ) . '</span>';
	echo '<h6 class="goldsmith-product-name"><a href="' . esc_url( $url ) . '">' . esc_html( $product->get_name() ) . '</a></h6>';
	if ( '' !== $short ) {
		echo '<p class="onexla-card__desc">' . esc_html( $short ) . '</p>';
	}
	echo '<div class="onexla-card__bottom">';
	woocommerce_template_loop_price();
	echo '</div>';
	echo evoro_colour_dots_html( $product ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in inc/colours.php
	echo '</div>';
	echo '</div>';
}
