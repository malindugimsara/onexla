<?php
/**
 * Homepage department sections (2026-12-02): Women, Men and Unisex after New Arrivals, each a full-width
 * Elementor section holding [evoro_home_department] (inc/home-departments.php). Used by
 * tools/setup-homepage-departments.php on the live Home document and by evoro_homepage_sections() for new installs.
 */
require_once __DIR__ . '/homepage-v2.php'; // elementor.php, homepage.php and evoro_home_v2_has_class()

/**
 * $data with the department sections right after New Arrivals (or before Best Sellers, or last). A Home that
 * already has them is returned unchanged, so running it twice changes nothing more.
 */
function evoro_homepage_with_departments( array $data ): array {
	if ( array_filter( $data, fn( $el ) => evoro_home_v2_has_class( (array) $el, 'evoro-home-5-dept' ) ) ) {
		return $data;
	}
	$at = null;
	foreach ( $data as $i => $el ) {
		if ( evoro_home_v2_has_class( (array) $el, 'evoro-home-4-new' ) ) {
			$at = $i + 1;
			break;
		}
		if ( null === $at && evoro_home_v2_has_class( (array) $el, 'evoro-home-6-best' ) ) {
			$at = $i;
		}
	}
	$at = $at ?? count( $data );
	return array_merge( array_slice( $data, 0, $at ), evoro_home_department_sections(), array_slice( $data, $at ) );
}
