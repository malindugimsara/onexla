<?php
/**
 * The homepage hero as an Elementor section: one full-width section holding the [evoro_hero] shortcode
 * (rendered by inc/hero.php). Used by tools/lib/homepage.php (fresh installs) and tools/setup-hero.php.
 */
require_once __DIR__ . '/elementor.php';
require_once __DIR__ . '/homepage.php';

function evoro_hero_section(): array {
	return evoro_h_section( 'evoro-home-1-hero', [ [ 'widgets' => [ evoro_el_widget( 'shortcode', [ 'shortcode' => '[evoro_hero]' ] ) ] ] ],
		[ 'layout' => 'full_width', 'gap' => 'no', 'padding' => evoro_h_pad( 0, 0, 0 ) ] );
}

/** Drop every top-level hero section and put $section where the first one was; unchanged when there is none. */
function evoro_replace_hero_sections( array $data, array $section ): array {
	$out   = [];
	$found = false;
	foreach ( $data as $el ) {
		if ( str_contains( (string) ( $el['settings']['css_classes'] ?? '' ), 'evoro-home-1-hero' ) ) {
			if ( ! $found ) {
				$out[] = $section;
				$found = true;
			}
			continue;
		}
		$out[] = $el;
	}
	return $out;
}

/** The default slide: the arches-and-model part of the banner, without the words drawn into its left half. */
function evoro_hero_placeholder_id(): int {
	return evoro_hero_attachment( 'evoro-hero-slide-1', 1500, 250 * 1024, [ 1250, 0, 1502, 1536 ] );
}
