<?php
/**
 * Women's UK sizes (2026-12-07):
 *  1. The Size attribute gets UK 6 to UK 16 (after XS to XXL, which men's and unisex products keep).
 *  2. Every product in Women (sub-categories included) still on letter sizes moves to UK sizes: the product's
 *     sizes, each variation's size and the default size, S → UK 8, M → UK 10, L → UK 12, XL → UK 14 (XS → UK 6,
 *     XXL → UK 16). Prices, stock and colours stay.
 *  3. The "Evoro Women's Size Guide (UK)" Elementor template (bust, waist, hip in inches), created once and never
 *     overwritten; inc/product-page.php shows it on every Women product that has no size guide of its own.
 * Running it again changes nothing.
 * Run: php tools/setup-women-uk-sizes.php   (from the child theme folder)
 */
require __DIR__ . '/bootstrap.php';
evoro_tool_boot();
require_once __DIR__ . '/lib/elementor.php';
require_once __DIR__ . '/lib/homepage.php';

const EVORO_UK_SIZE_MAP = [ 'XS' => 'UK 6', 'S' => 'UK 8', 'M' => 'UK 10', 'L' => 'UK 12', 'XL' => 'UK 14', 'XXL' => 'UK 16' ];

/** Standard UK women's body measurements in inches: size, bust, waist, hip. */
const EVORO_UK_SIZE_CHART = [
	[ 'UK 6', '31', '24', '34' ],
	[ 'UK 8', '32', '25', '35' ],
	[ 'UK 10', '34', '27', '37' ],
	[ 'UK 12', '36', '29', '39' ],
	[ 'UK 14', '38', '31', '41' ],
	[ 'UK 16', '40', '33', '43' ],
];

$tax = 'pa_size';
if ( ! taxonomy_exists( $tax ) ) {
	fwrite( STDERR, "No Size attribute (run setup-store.php first)\n" );
	exit( 1 );
}

/* ---------- 1. UK size terms, after the letter sizes ---------- */
$uk = [];
foreach ( array_values( EVORO_UK_SIZE_MAP ) as $i => $name ) {
	$t  = term_exists( $name, $tax );
	$id = $t ? (int) $t['term_id'] : (int) wp_insert_term( $name, $tax )['term_id'];
	update_term_meta( $id, 'order', 10 + $i );
	$uk[ $name ] = get_term( $id, $tax );
}
evoro_log( 'Size terms ready: ' . implode( ', ', array_keys( $uk ) ) );

/* ---------- 2. Women's products: letter sizes → UK sizes ---------- */
$letter_to_uk = []; // letter slug => UK term
foreach ( EVORO_UK_SIZE_MAP as $letter => $name ) {
	$term = get_term_by( 'name', $letter, $tax );
	if ( $term ) {
		$letter_to_uk[ $term->slug ] = $uk[ $name ];
	}
}
$women = wc_get_products( [ 'category' => [ 'women' ], 'status' => [ 'publish', 'draft', 'pending', 'private' ], 'limit' => -1 ] );
foreach ( $women as $product ) {
	$attrs = $product->get_attributes();
	$attr  = $attrs[ $tax ] ?? null;
	if ( ! $attr instanceof WC_Product_Attribute ) {
		continue;
	}
	$changed = false;
	$options = array_map( function ( $term_id ) use ( $tax, $letter_to_uk, &$changed ) {
		$term = get_term( (int) $term_id, $tax );
		if ( $term && isset( $letter_to_uk[ $term->slug ] ) ) {
			$changed = true;
			return (int) $letter_to_uk[ $term->slug ]->term_id;
		}
		return (int) $term_id;
	}, $attr->get_options() );
	if ( ! $changed ) {
		continue;
	}
	$attr->set_options( array_values( array_unique( $options ) ) );
	$attrs[ $tax ] = $attr;
	$product->set_attributes( $attrs );
	$defaults = $product->get_default_attributes();
	if ( isset( $defaults[ $tax ], $letter_to_uk[ $defaults[ $tax ] ] ) ) {
		$defaults[ $tax ] = $letter_to_uk[ $defaults[ $tax ] ]->slug;
		$product->set_default_attributes( $defaults );
	}
	$product->save();
	wp_set_object_terms( $product->get_id(), array_map( 'intval', $attr->get_options() ), $tax );

	$moved = 0;
	foreach ( $product->is_type( 'variable' ) ? $product->get_children() : [] as $vid ) {
		$v = wc_get_product( $vid );
		$a = $v ? $v->get_attributes() : [];
		if ( isset( $a[ $tax ], $letter_to_uk[ $a[ $tax ] ] ) ) {
			$a[ $tax ] = $letter_to_uk[ $a[ $tax ] ]->slug;
			$v->set_attributes( $a );
			$v->save();
			$moved++;
		}
	}
	if ( $product->is_type( 'variable' ) ) {
		WC_Product_Variable::sync( $product->get_id() );
	}
	wc_delete_product_transients( $product->get_id() );
	evoro_log( $product->get_name() . ': ' . implode( ', ', wc_get_product_terms( $product->get_id(), $tax, [ 'fields' => 'names' ] ) ) . " ({$moved} variations)" );
}

/* ---------- 3. The women's UK size chart (created once; later edits in Elementor are kept) ---------- */
$title = "Evoro Women's Size Guide (UK)";
$found = get_posts( [ 'post_type' => 'elementor_library', 'title' => $title, 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids' ] );
if ( $found ) {
	$guide = (int) $found[0];
	evoro_log( "{$title}: {$guide} (kept as it is)" );
} else {
	$rows  = implode( '', array_map( fn( $r ) => "<tr><td>{$r[0]}</td><td>{$r[1]}</td><td>{$r[2]}</td><td>{$r[3]}</td></tr>", EVORO_UK_SIZE_CHART ) );
	$guide = evoro_upsert_elementor_doc( $title, 'section', [ evoro_el_section( [ 'css_classes' => 'evoro-size-guide', 'padding' => evoro_h_pad( 8, 8, 0 ) ], [ [ 'widgets' => [
		evoro_h_heading( 'Size <em class="evoro-accent">Guide</em> (UK)', 32, '#1B2236', 'left', 'h3' ),
		evoro_el_widget( 'text-editor', array_merge( [
			'editor'     => '<table class="evoro-size-table"><thead><tr><th>Size</th><th>Bust (in)</th><th>Waist (in)</th><th>Hip (in)</th></tr></thead><tbody>' . $rows . '</tbody></table>'
				. '<p class="evoro-note">UK sizes. Body measurements in inches. Between sizes? Choose the larger size for a relaxed fit.</p>',
			'text_color' => '#1B2236',
		], evoro_el_typo( 'Montserrat', 13, '400' ) ) ),
	] ] ] ) ] );
	evoro_log( "{$title}: {$guide} (created)" );
}
update_option( 'evoro_women_size_guide', $guide, false );

if ( class_exists( '\Elementor\Plugin' ) ) {
	\Elementor\Plugin::$instance->files_manager->clear_cache();
}
evoro_log( 'Done' );
