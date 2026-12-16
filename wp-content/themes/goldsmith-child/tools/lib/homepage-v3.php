<?php
/**
 * Homepage v3 (docs/superpowers/specs/2026-11-24-evoro-homepage-v3-design.md) as a change to an existing Home
 * document, keeping the client's other Elementor edits. Used by tools/setup-homepage-v3.php; fresh installs get the
 * same structure from evoro_homepage_sections() (tools/lib/homepage.php).
 */
require_once __DIR__ . '/homepage-v2.php'; // elementor.php, homepage.php and evoro_home_v2_has_class()

const EVORO_HOME_TITLE_SECTIONS = [ 'evoro-home-4-new', 'evoro-home-6-best', 'evoro-home-8-reviews', 'evoro-home-9-newsletter' ];

/** Apply $fn to every widget under $els; a widget for which $fn returns null is removed. */
function evoro_home_v3_map_widgets( array $els, callable $fn ): array {
	$out = [];
	foreach ( $els as $el ) {
		if ( 'widget' === ( $el['elType'] ?? '' ) ) {
			$el = $fn( $el );
			if ( null === $el ) {
				continue;
			}
		} elseif ( ! empty( $el['elements'] ) ) {
			$el['elements'] = evoro_home_v3_map_widgets( $el['elements'], $fn );
		}
		$out[] = $el;
	}
	return $out;
}

/**
 * No "Shop by Category" title; bold sans h2 titles in the four sections; 48px above the New Arrivals button;
 * the review quotes become one Testimonials Carousel on an ivory band.
 * Everything else stays, in order. Running it twice changes nothing more.
 */
function evoro_homepage_v3( array $data ): array {
	foreach ( $data as $i => $sec ) {
		$els = (array) ( $sec['elements'] ?? [] );
		if ( evoro_home_v2_has_class( $sec, 'evoro-home-3-categories' ) ) {
			$els = evoro_home_v3_map_widgets( $els, fn( $w ) => 'heading' === $w['widgetType'] ? null : $w );
		}
		foreach ( EVORO_HOME_TITLE_SECTIONS as $class ) {
			if ( evoro_home_v2_has_class( $sec, $class ) ) {
				$els = evoro_home_v3_map_widgets( $els, function ( array $w ): array {
					if ( 'heading' === $w['widgetType'] && 'h2' === ( $w['settings']['header_size'] ?? 'h2' ) ) {
						$w['settings'] = array_merge( (array) $w['settings'], evoro_home_title_settings() );
					}
					return $w;
				} );
			}
		}
		if ( evoro_home_v2_has_class( $sec, 'evoro-home-8-reviews' ) ) {
			$data[ $i ]['settings'] = array_merge( (array) ( $sec['settings'] ?? [] ), evoro_home_reviews_band() );
			$widgets = [];
			evoro_home_v3_map_widgets( $els, function ( array $w ) use ( &$widgets ): array {
				$widgets[] = $w['widgetType'];
				return $w;
			} );
			// The quotes section becomes one carousel; a section that already is one (the client's edits) stays.
			if ( evoro_home_v2_has_class( $sec, 'evoro-reviews' ) && [ 'goldsmith-testimonials' ] !== $widgets ) {
				$els = evoro_home_reviews_section()['elements'];
			}
		}
		if ( evoro_home_v2_has_class( $sec, 'evoro-home-4-new' ) ) {
			$els = evoro_home_v3_map_widgets( $els, function ( array $w ): array {
				if ( 'button' === $w['widgetType'] ) {
					$w['settings']['_margin'] = evoro_home_button_margin();
				}
				return $w;
			} );
		}
		$data[ $i ]['elements'] = $els;
	}
	return $data;
}
