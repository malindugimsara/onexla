<?php
/**
 * Helpers for building Elementor documents from the setup scripts.
 * Documents created here carry _evoro_managed = 1 (so setup-store never deletes them) and stay
 * fully editable in the Elementor editor afterwards.
 */

/** Random 7-char hex id, the format Elementor uses for element ids. */
function evoro_el_id(): string {
	return substr( bin2hex( random_bytes( 4 ) ), 0, 7 );
}

/**
 * @param array $settings Section settings (background, padding, css_classes, …).
 * @param array $columns  List of [ 'size' => int (percent), 'settings' => array, 'widgets' => array ].
 */
function evoro_el_section( array $settings, array $columns ): array {
	return [
		'id'       => evoro_el_id(),
		'elType'   => 'section',
		'settings' => $settings,
		'elements' => array_map( fn( $c ) => [
			'id'       => evoro_el_id(),
			'elType'   => 'column',
			'settings' => array_merge( [ '_column_size' => $c['size'] ?? 100, '_inline_size' => null ], $c['settings'] ?? [] ),
			'elements' => $c['widgets'] ?? [],
		], $columns ),
		'isInner'  => false,
	];
}

function evoro_el_widget( string $widget_type, array $settings ): array {
	return [
		'id'         => evoro_el_id(),
		'elType'     => 'widget',
		'settings'   => $settings,
		'elements'   => [],
		'widgetType' => $widget_type,
	];
}

/**
 * Create or update an Elementor document, found by title + post type (idempotent).
 *
 * @param string $type 'page' for a WordPress page, otherwise an elementor_library template type
 *                     ('section', 'page', 'header', 'footer', …).
 * @return int Post id.
 */
function evoro_upsert_elementor_doc( string $title, string $type, array $elements, array $meta = [], array $postarr = [] ): int {
	$post_type = 'page' === $type ? 'page' : 'elementor_library';
	$found     = get_posts( [ 'post_type' => $post_type, 'title' => $title, 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids' ] );
	$data      = array_merge( [
		'post_type'   => $post_type,
		'post_title'  => $title,
		'post_status' => 'publish',
	], $postarr );
	if ( $found ) {
		$data['ID'] = $found[0];
		$id         = wp_update_post( $data, true );
	} else {
		$id = wp_insert_post( $data, true );
	}
	if ( is_wp_error( $id ) ) {
		fwrite( STDERR, "Elementor doc {$title}: " . $id->get_error_message() . "\n" );
		exit( 1 );
	}

	$template_type = 'page' === $type ? 'wp-page' : $type;
	update_post_meta( $id, '_elementor_edit_mode', 'builder' );
	update_post_meta( $id, '_elementor_template_type', $template_type );
	update_post_meta( $id, '_elementor_version', defined( 'ELEMENTOR_VERSION' ) ? ELEMENTOR_VERSION : '3.0.0' );
	update_post_meta( $id, '_elementor_data', wp_slash( wp_json_encode( $elements ) ) );
	update_post_meta( $id, '_evoro_managed', 1 );
	foreach ( $meta as $k => $v ) {
		update_post_meta( $id, $k, $v );
	}
	if ( 'elementor_library' === $post_type ) {
		wp_set_object_terms( $id, $type, 'elementor_library_type' );
	}
	delete_post_meta( $id, '_elementor_css' );
	if ( class_exists( '\Elementor\Plugin' ) ) {
		\Elementor\Plugin::$instance->files_manager->clear_cache();
	}
	return (int) $id;
}

/** Elementor typography settings for a widget, using the brand fonts. */
function evoro_el_typo( string $family, int $size_px, string $weight = '500', array $extra = [], string $prefix = 'typography' ): array {
	return array_merge( [
		"{$prefix}_typography"  => 'custom',
		"{$prefix}_font_family" => $family,
		"{$prefix}_font_size"   => [ 'unit' => 'px', 'size' => $size_px ],
		"{$prefix}_font_weight" => $weight,
	], $extra );
}
