<?php
/**
 * Type-scale helper for Elementor documents (no WordPress calls, so tests can load it directly).
 * Spec: docs/superpowers/specs/2026-11-14-evoro-header-v2-design.md ("Type scale").
 */

/**
 * Set the size of serif (Cormorant Garamond) heading widgets by tag, and their weight to 500.
 * Other widgets, sans headings (e.g. the Montserrat offer title) and tags not in $map are left alone.
 *
 * @param array                                         $elements Elementor element tree.
 * @param array<string, array{size: int, mobile: int}> $map      Keyed by header_size ('h1', 'h2', ...).
 */
function evoro_scale_heading_widgets( array $elements, array $map ): array {
	foreach ( $elements as $i => $el ) {
		if ( ( $el['widgetType'] ?? '' ) === 'heading' ) {
			$s   = $el['settings'] ?? [];
			$tag = $s['header_size'] ?? 'h2';
			if ( isset( $map[ $tag ] ) && ( $s['typography_font_family'] ?? '' ) === 'Cormorant Garamond' ) {
				$s['typography_typography']       = 'custom';
				$s['typography_font_size']        = [ 'unit' => 'px', 'size' => (int) $map[ $tag ]['size'] ];
				$s['typography_font_size_mobile'] = [ 'unit' => 'px', 'size' => (int) $map[ $tag ]['mobile'] ];
				$s['typography_font_weight']      = '500';
				$elements[ $i ]['settings']       = $s;
			}
		}
		if ( ! empty( $el['elements'] ) && is_array( $el['elements'] ) ) {
			$elements[ $i ]['elements'] = evoro_scale_heading_widgets( $el['elements'], $map );
		}
	}
	return $elements;
}

/** Set the text size of Montserrat button widgets (the type scale's 13px buttons); everything else is left alone. */
function evoro_scale_button_widgets( array $elements, int $size ): array {
	foreach ( $elements as $i => $el ) {
		if ( ( $el['widgetType'] ?? '' ) === 'button' && ( $el['settings']['typography_font_family'] ?? '' ) === 'Montserrat' ) {
			$elements[ $i ]['settings']['typography_font_size'] = [ 'unit' => 'px', 'size' => $size ];
		}
		if ( ! empty( $el['elements'] ) && is_array( $el['elements'] ) ) {
			$elements[ $i ]['elements'] = evoro_scale_button_widgets( $el['elements'], $size );
		}
	}
	return $elements;
}
