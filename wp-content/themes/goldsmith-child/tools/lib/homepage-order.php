<?php
/**
 * Homepage order (2026-12-07): hero, categories, New Arrivals, Hot Offers, Trending (was Best Sellers), Men's,
 * Women's and Unisex collections, reviews, newsletter. Used by tools/setup-homepage-order.php on the live Home
 * document; evoro_homepage_sections() builds a new Home in this order already.
 */
require_once __DIR__ . '/homepage-departments.php'; // homepage-v2.php (evoro_home_v2_has_class), homepage.php, elementor.php

/** Each known section's place; a section of the client's own keeps its place after the section before it. */
const EVORO_HOME_ORDER = [
	'evoro-home-1-hero'        => 1,
	'evoro-home-3-categories'  => 3,
	'evoro-home-4-new'         => 4,
	'evoro-home-5-offers'      => 5,
	'evoro-home-6-best'        => 6,
	'evoro-home-dept-men'      => 7,
	'evoro-home-dept-women'    => 8,
	'evoro-home-dept-unisex'   => 9,
	'evoro-home-8-reviews'     => 10,
	'evoro-home-9-newsletter'  => 11,
];

/** A top-level section's place in EVORO_HOME_ORDER, or null for a section Evoro does not know. */
function evoro_home_order_rank( array $el ): ?int {
	foreach ( EVORO_HOME_ORDER as $class => $rank ) {
		if ( evoro_home_v2_has_class( $el, $class ) ) {
			return $rank;
		}
	}
	return null;
}

/** Rename every heading in the Best Sellers section to "Trending" (its slider stays). */
function evoro_home_trending_titles( array $els ): array {
	foreach ( $els as $i => $el ) {
		if ( 'heading' === ( $el['widgetType'] ?? '' ) && preg_match( '/Best\b.*Sellers/i', wp_strip_all_tags( (string) ( $el['settings']['title'] ?? '' ) ) ) ) {
			$els[ $i ]['settings']['title'] = '<em class="evoro-accent">Trending</em>';
		}
		if ( ! empty( $el['elements'] ) ) {
			$els[ $i ]['elements'] = evoro_home_trending_titles( $el['elements'] );
		}
	}
	return $els;
}

/** The department banners' sides in the new order: Men left, Women right, Unisex left. */
function evoro_home_department_sides( array $els ): array {
	foreach ( $els as $i => $el ) {
		$code = (string) ( $el['settings']['shortcode'] ?? '' );
		if ( 'shortcode' === ( $el['widgetType'] ?? '' ) && preg_match( '/\[evoro_home_department\s+dept="(\w+)"/', $code, $m ) && isset( EVORO_HOME_DEPT_SIDES[ $m[1] ] ) ) {
			$els[ $i ]['settings']['shortcode'] = '[evoro_home_department dept="' . $m[1] . '" side="' . EVORO_HOME_DEPT_SIDES[ $m[1] ] . '"]';
		}
		if ( ! empty( $el['elements'] ) ) {
			$els[ $i ]['elements'] = evoro_home_department_sides( $el['elements'] );
		}
	}
	return $els;
}

/**
 * $data in the 2026-12-07 order: Hot Offers added after New Arrivals when missing, Best Sellers titled Trending,
 * the departments as Men, Women, Unisex with their banner sides, and the sections sorted by EVORO_HOME_ORDER.
 * Every section's own settings and edits stay. Running it again changes nothing more.
 */
function evoro_homepage_in_order( array $data ): array {
	if ( ! array_filter( $data, fn( $el ) => evoro_home_v2_has_class( (array) $el, 'evoro-home-5-offers' ) ) ) {
		$data[] = evoro_home_offers_section(); // sorted into place below
	}

	// Groups: a known section with the client's own sections that follow it (a leading group for any before the first)
	$groups = [ [ 'rank' => 0, 'els' => [] ] ];
	foreach ( $data as $el ) {
		$rank = evoro_home_order_rank( (array) $el );
		if ( null === $rank ) {
			$groups[ count( $groups ) - 1 ]['els'][] = $el;
		} else {
			$groups[] = [ 'rank' => $rank, 'els' => [ $el ] ];
		}
	}
	$order = array_keys( $groups );
	usort( $order, fn( $a, $b ) => [ $groups[ $a ]['rank'], $a ] <=> [ $groups[ $b ]['rank'], $b ] ); // stable: same rank keeps its order
	$out = [];
	foreach ( $order as $g ) {
		$out = array_merge( $out, $groups[ $g ]['els'] );
	}

	return evoro_home_department_sides( evoro_home_trending_titles( $out ) );
}
