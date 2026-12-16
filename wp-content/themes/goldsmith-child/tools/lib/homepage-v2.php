<?php
/**
 * Homepage v2 (docs/superpowers/specs/2026-11-21-evoro-homepage-v2-design.md) as a change to an existing Home
 * document, so the client's other Elementor edits are kept. Used by tools/setup-homepage-v2.php; fresh installs
 * get the same structure from evoro_homepage_sections() (tools/lib/homepage.php).
 */
require_once __DIR__ . '/elementor.php';
require_once __DIR__ . '/homepage.php';

// The gallery joined this list on 2026-12-02 (removed from the homepage), so re-running v2 never brings it back.
const EVORO_HOME_V2_REMOVED = [ 'evoro-home-2-offer', 'evoro-home-5-collection', 'evoro-home-7-why', 'evoro-home-gallery' ];

function evoro_home_v2_has_class( array $el, string $class ): bool {
	return in_array( $class, preg_split( '/\s+/', trim( (string) ( $el['settings']['css_classes'] ?? '' ) ) ), true );
}

/** Set the category slider's cards per row in every goldsmith-woo-category-grid widget, keeping its other settings. */
function evoro_home_v2_category_counts( array $els ): array {
	foreach ( $els as $i => $el ) {
		if ( 'goldsmith-woo-category-grid' === ( $el['widgetType'] ?? '' ) ) {
			$els[ $i ]['settings'] = EVORO_HOME_CATEGORY_COUNTS + (array) ( $el['settings'] ?? [] );
		}
		if ( ! empty( $el['elements'] ) ) {
			$els[ $i ]['elements'] = evoro_home_v2_category_counts( $el['elements'] );
		}
	}
	return $els;
}

/**
 * Drop the offer band, collection, why and gallery sections; 5 category cards per row. Everything else stays,
 * in order. Running it twice changes nothing more.
 */
function evoro_homepage_v2( array $data ): array {
	return evoro_home_v2_category_counts( evoro_homepage_without( $data, EVORO_HOME_V2_REMOVED ) );
}

/** $data without the top-level sections that carry any of $classes; the rest stays, in order. */
function evoro_homepage_without( array $data, array $classes ): array {
	return array_values( array_filter( $data, function ( $el ) use ( $classes ): bool {
		foreach ( $classes as $class ) {
			if ( evoro_home_v2_has_class( (array) $el, $class ) ) {
				return false;
			}
		}
		return true;
	} ) );
}
