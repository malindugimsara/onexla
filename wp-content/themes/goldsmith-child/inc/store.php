<?php
/**
 * Evoro store rules: currency display.
 * See docs/superpowers/specs/2026-11-14-evoro-new-look-design.md ("Store setup").
 */

/** Show LKR as "Rs" instead of WooCommerce's default "රු". */
function evoro_currency_symbol( string $symbol, string $currency ): string {
	return 'LKR' === $currency ? 'Rs' : $symbol;
}
add_filter( 'woocommerce_currency_symbol', 'evoro_currency_symbol', 10, 2 );

/* ---------- "New" rule: one definition for the NEW badge, New In and New Arrivals ---------- */
const EVORO_NEW_DAYS = 30;

/** True when the product was created within the last EVORO_NEW_DAYS days of $now (default: now). */
function evoro_is_new( WC_Product $product, ?int $now = null ): bool {
	$created = $product->get_date_created();
	if ( ! $created ) {
		return false;
	}
	$now = $now ?? time();
	$age = $now - $created->getTimestamp();
	return $age >= 0 && $age <= EVORO_NEW_DAYS * DAY_IN_SECONDS;
}

/* ---------- "New In": the shop filtered to products created in the last EVORO_NEW_DAYS days ---------- */
function evoro_new_in_url(): string {
	return add_query_arg( [ 'evoro_new' => '1', 'orderby' => 'date' ], wc_get_page_permalink( 'shop' ) );
}

add_filter( 'query_vars', function ( array $vars ): array {
	$vars[] = 'evoro_new';
	return $vars;
} );

function evoro_new_in_query( WP_Query $q ): void {
	if ( is_admin() || ! $q->is_main_query() || '1' !== (string) $q->get( 'evoro_new' ) ) {
		return;
	}
	if ( ! ( $q->is_post_type_archive( 'product' ) || $q->is_tax( get_object_taxonomies( 'product' ) ) || (int) $q->get( 'page_id' ) === wc_get_page_id( 'shop' ) ) ) {
		return;
	}
	$q->set( 'date_query', [ [ 'after' => gmdate( 'Y-m-d H:i:s', time() - EVORO_NEW_DAYS * DAY_IN_SECONDS ), 'column' => 'post_date_gmt', 'inclusive' => true ] ] );
}
add_action( 'pre_get_posts', 'evoro_new_in_query' );
