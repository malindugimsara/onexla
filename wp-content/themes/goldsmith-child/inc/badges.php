<?php
/**
 * Evoro product badges: at most one badge per card.
 * Priority: deal (Part 3, via the evoro_deal_badge filter) > custom (Goldsmith's per-product
 * goldsmith_custom_badge field) > sale (-N%) > NEW (evoro_is_new()).
 */

/**
 * @return array{type: 'deal'|'custom'|'sale'|'new', label: string}|null
 */
function evoro_badge_for_product( WC_Product $product ): ?array {
	/**
	 * Offer badge text for this product, e.g. "BUY 2 · SAVE 10%". Filled by the offers engine (Part 3).
	 *
	 * @param string|null $label
	 * @param WC_Product  $product
	 */
	$deal = apply_filters( 'evoro_deal_badge', null, $product );
	if ( is_string( $deal ) && '' !== trim( $deal ) ) {
		return [ 'type' => 'deal', 'label' => trim( $deal ) ];
	}

	$custom = (string) get_post_meta( $product->get_id(), 'goldsmith_custom_badge', true );
	if ( '' !== trim( $custom ) ) {
		return [ 'type' => 'custom', 'label' => trim( $custom ) ];
	}

	$percent = evoro_sale_percent( $product );
	if ( $percent > 0 ) {
		return [ 'type' => 'sale', 'label' => '-' . $percent . '%' ];
	}

	if ( evoro_is_new( $product ) ) {
		return [ 'type' => 'new', 'label' => 'NEW' ];
	}
	return null;
}

/** Largest rounded discount percentage of the product (or across its variations); 0 when not on sale. */
function evoro_sale_percent( WC_Product $product ): int {
	if ( ! $product->is_on_sale() ) {
		return 0;
	}
	$pairs = [];
	if ( $product->is_type( 'variable' ) ) {
		$prices = $product->get_variation_prices( true );
		foreach ( $prices['regular_price'] as $id => $regular ) {
			$pairs[] = [ (float) $regular, (float) ( $prices['sale_price'][ $id ] ?? $regular ) ];
		}
	} else {
		$pairs[] = [ (float) $product->get_regular_price(), (float) $product->get_sale_price() ];
	}
	$best = 0;
	foreach ( $pairs as [ $regular, $sale ] ) {
		if ( $regular > 0 && $sale > 0 && $sale < $regular ) {
			$best = max( $best, (int) round( 100 - $sale / $regular * 100 ) );
		}
	}
	return $best;
}

function evoro_badge_html( WC_Product $product ): string {
	$badge = evoro_badge_for_product( $product );
	if ( ! $badge ) {
		return '';
	}
	return sprintf(
		'<span class="goldsmith-label evoro-badge evoro-badge--%s">%s</span>',
		esc_attr( $badge['type'] ),
		esc_html( $badge['label'] )
	);
}

/*
 * Goldsmith's badge functions are pluggable (wrapped in function_exists) and the child theme loads
 * first, so these definitions replace them everywhere: shop loop, product page and Elementor widgets.
 */

/** Replaces Goldsmith's "Sale!" / custom badge with Evoro's single badge. */
function goldsmith_product_badge( $echo = true ) {
	global $product;
	if ( ! $product instanceof WC_Product ) {
		return $echo ? null : '';
	}
	$html = evoro_badge_html( $product );
	if ( $echo ) {
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in evoro_badge_html()
		return null;
	}
	return $html;
}

/** Goldsmith's separate "-N%" label is folded into the single badge above, so it outputs nothing. */
function goldsmith_product_discount( $echo = true ) {
	return $echo ? null : '';
}
