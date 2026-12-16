<?php
/**
 * Renames the footer's "New In" link to "New Arrivals" in the live "Evoro Footer" document (2026-12-07), to
 * match the header menu. Only that link's text changes; every other Elementor edit stays. Running it again
 * changes nothing.
 * Run: php tools/setup-footer-new-arrivals.php   (from the child theme folder)
 */
require __DIR__ . '/bootstrap.php';
evoro_tool_boot();

$found  = get_posts( [ 'post_type' => 'elementor_library', 'title' => 'Evoro Footer', 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids' ] );
$footer = (int) ( $found[0] ?? 0 );
$raw    = $footer ? get_post_meta( $footer, '_elementor_data', true ) : '';
$data   = is_string( $raw ) ? json_decode( $raw, true ) : $raw;
if ( ! $footer || ! is_array( $data ) ) {
	fwrite( STDERR, "No Elementor data for the Evoro Footer template\n" );
	exit( 1 );
}

/** Renames icon-list items whose text is "New In"; $count gets how many changed. */
function evoro_footer_rename_new_in( array $elements, int &$count ): array {
	foreach ( $elements as &$el ) {
		if ( 'icon-list' === ( $el['widgetType'] ?? '' ) ) {
			foreach ( $el['settings']['icon_list'] ?? [] as $i => $item ) {
				if ( 'New In' === trim( (string) ( $item['text'] ?? '' ) ) ) {
					$el['settings']['icon_list'][ $i ]['text'] = 'New Arrivals';
					++$count;
				}
			}
		}
		if ( ! empty( $el['elements'] ) ) {
			$el['elements'] = evoro_footer_rename_new_in( $el['elements'], $count );
		}
	}
	return $elements;
}

$count = 0;
$out   = evoro_footer_rename_new_in( $data, $count );
if ( ! $count ) {
	evoro_log( "No \"New In\" link in the Evoro Footer ({$footer}), nothing changed" );
	exit( 0 );
}
update_post_meta( $footer, '_elementor_data', wp_slash( wp_json_encode( $out ) ) );
evoro_log( "Footer link renamed to New Arrivals in Evoro Footer ({$footer})" );

if ( class_exists( '\Elementor\Plugin' ) ) {
	\Elementor\Plugin::$instance->files_manager->clear_cache();
	evoro_log( 'Elementor CSS cache cleared' );
}
evoro_log( 'Done' );
