<?php
/**
 * Shop pages (Shop, New In, every category: 2026-12-02): no filter sidebar; the homepage's round category cards
 * across the top (the current category marked); product cards at the homepage's size (5 a row on wide screens,
 * 4 on laptops, 3 on tablets, 2 on phones). Goldsmith's own layout filters do the work; styling in brand.css.
 */

/** The categories in the strip, in order: the homepage's six ONEXLA categories. */
const EVORO_SHOP_CATEGORY_SLUGS = [ 'hetxa-erp', 'pos-terminals', 'receipt-printers', 'barcode-scanners', 'cash-drawers', 'pos-bundles' ];

/** No sidebar (price, size and colour filters) on any shop page. */
add_filter( 'goldsmith_shop_layout', fn() => 'no-sidebar' );

/**
 * The product grid's columns, whatever column switch is in the address: 2 on phones, 3 on tablets, 4 from 992px;
 * brand.css makes it 5 from 1281px, matching the homepage's carousels.
 */
add_filter( 'goldsmith_product_column', fn() => 'row-cols-2 row-cols-md-3 row-cols-lg-4' );

/** @return WP_Term[] the strip's categories that exist, in order. */
function evoro_shop_category_terms(): array {
	/** @param string[] $slugs */
	$slugs = (array) apply_filters( 'evoro_shop_category_slugs', EVORO_SHOP_CATEGORY_SLUGS );
	$terms = [];
	foreach ( $slugs as $slug ) {
		$term = get_term_by( 'slug', (string) $slug, 'product_cat' );
		if ( $term instanceof WP_Term ) {
			$terms[] = $term;
		}
	}
	return $terms;
}

/** The strip on shop pages: each card opens its category page; the current category (or its parent) marked. */
function evoro_shop_categories_html(): string {
	$current = is_product_category() ? get_queried_object() : null;
	return evoro_category_strip_html(
		fn( WP_Term $term ) => $current instanceof WP_Term && ( $current->term_id === $term->term_id || term_is_ancestor_of( $term, $current, 'product_cat' ) ),
		function ( WP_Term $term ): string {
			$url = get_term_link( $term );
			return is_wp_error( $url ) ? '' : $url;
		}
	);
}

/**
 * The homepage's round category cards (same markup, so the same styles), for the shop pages and each offer page.
 * $is_current( WP_Term ): bool marks a card; $link( WP_Term ): string gives its address. $terms: the cards to
 * show (default: all of the strip's categories).
 *
 * @param WP_Term[]|null $terms
 */
function evoro_category_strip_html( callable $is_current, callable $link, string $label = 'Shop by category', ?array $terms = null ): string {
	$terms = $terms ?? evoro_shop_category_terms();
	if ( ! $terms ) {
		return '';
	}
	$out = '<nav class="evoro-shop-cats evoro-home-3-categories" aria-label="' . esc_attr( $label ) . '"><ul class="evoro-shop-cats__list">';
	foreach ( $terms as $term ) {
		$current = (bool) $is_current( $term );
		$thumb   = absint( get_term_meta( $term->term_id, 'thumbnail_id', true ) );
		$image   = $thumb ? wp_get_attachment_image( $thumb, 'medium', false, [ 'class' => 'goldsmith-category-item-image', 'alt' => '', 'loading' => 'lazy' ] ) : '';
		$out    .= '<li class="goldsmith-category-item' . ( $current ? ' is-current' : '' ) . '"><div class="goldsmith-category-item-inner">'
			. '<a class="goldsmith-category-link" href="' . esc_url( (string) $link( $term ) ) . '"' . ( $current ? ' aria-current="page"' : '' ) . '>'
			. '<div class="goldsmith-category-thumb">' . $image . '</div>'
			. '<div class="goldsmith-category-content"><h6 class="goldsmith-category-title">' . esc_html( $term->name ) . '</h6></div>'
			. '</a></div></li>';
	}
	return $out . '</ul></nav>';
}

/** Above the products (before Goldsmith's category banner, filters bar and sort). */
add_action( 'goldsmith_shop_before_loop', function (): void {
	echo evoro_shop_categories_html(); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above
}, 5 );
