<?php
/**
 * Evoro colour dots: each Colour (pa_colour) term carries a dot colour (term meta evoro_colour_hex),
 * edited on Products → Attributes → Colour → (term). Product cards show the dots.
 * Design: docs/superpowers/specs/2026-11-21-evoro-product-cards-design.md.
 */

const EVORO_COLOUR_META = 'evoro_colour_hex';

/** The term's dot colour as a valid hex, or '' when none (or junk) is stored. */
function evoro_colour_hex( WP_Term $term ): string {
	return (string) sanitize_hex_color( (string) get_term_meta( $term->term_id, EVORO_COLOUR_META, true ) );
}

/** @return array<int, array{name: string, hex: string}> the product's colours, in term order. */
function evoro_product_colours( WC_Product $product ): array {
	if ( ! taxonomy_exists( 'pa_colour' ) ) {
		return [];
	}
	$terms = wc_get_product_terms( $product->get_id(), 'pa_colour', [ 'fields' => 'all' ] );
	return array_values( array_map(
		fn( WP_Term $t ) => [ 'name' => $t->name, 'hex' => evoro_colour_hex( $t ) ],
		array_filter( (array) $terms, fn( $t ) => $t instanceof WP_Term )
	) );
}

/** The card's colour row: up to $max dots, then "+N"; '' when no colour has a dot. */
function evoro_colour_dots_html( WC_Product $product, int $max = 5 ): string {
	$colours = evoro_product_colours( $product );
	$dotted  = array_values( array_filter( $colours, fn( $c ) => '' !== $c['hex'] ) );
	if ( ! $dotted ) {
		return '';
	}
	$label = 'Colours: ' . implode( ', ', array_column( $colours, 'name' ) );
	$out   = '<div class="evoro-card__colours" role="img" aria-label="' . esc_attr( $label ) . '">';
	foreach ( array_slice( $dotted, 0, $max ) as $c ) {
		$out .= '<span class="evoro-card__colour" style="--evoro-colour:' . esc_attr( $c['hex'] ) . '" title="' . esc_attr( $c['name'] ) . '"></span>';
	}
	if ( count( $dotted ) > $max ) {
		$out .= '<span class="evoro-card__colour-more">+' . ( count( $dotted ) - $max ) . '</span>';
	}
	return $out . '</div>';
}

/** Sets the dot colour of the named terms that have none yet; returns how many were set. */
function evoro_seed_colour_hexes( array $map ): int {
	$set = 0;
	foreach ( $map as $name => $hex ) {
		$term = get_term_by( 'name', (string) $name, 'pa_colour' );
		$hex  = sanitize_hex_color( (string) $hex );
		if ( $term instanceof WP_Term && $hex && '' === (string) get_term_meta( $term->term_id, EVORO_COLOUR_META, true ) ) {
			update_term_meta( $term->term_id, EVORO_COLOUR_META, $hex );
			$set++;
		}
	}
	return $set;
}

/* ---------- Dashboard: the "Dot colour" field on Colour terms ---------- */

function evoro_colour_field_html( string $value ): string {
	return wp_nonce_field( 'evoro_colour_save', 'evoro_colour_nonce', true, false )
		. '<input type="color" value="' . esc_attr( $value ?: '#ffffff' ) . '" oninput="this.nextElementSibling.value=this.value" aria-label="Pick dot colour"> '
		. '<input type="text" name="evoro_colour_hex" id="evoro_colour_hex" value="' . esc_attr( $value ) . '" placeholder="#1B2236" maxlength="7" style="width:8em">'
		. '<p class="description">Shown as a dot on product cards. Leave empty for no dot.</p>';
}

add_action( 'pa_colour_add_form_fields', function (): void {
	echo '<div class="form-field"><label for="evoro_colour_hex">Dot colour</label>' . evoro_colour_field_html( '' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
} );

add_action( 'pa_colour_edit_form_fields', function ( WP_Term $term ): void {
	echo '<tr class="form-field"><th scope="row"><label for="evoro_colour_hex">Dot colour</label></th><td>' . evoro_colour_field_html( evoro_colour_hex( $term ) ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
} );

function evoro_colour_term_save( int $term_id ): void {
	if ( ! current_user_can( 'manage_product_terms' ) || ! isset( $_POST['evoro_colour_nonce'] )
		|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['evoro_colour_nonce'] ) ), 'evoro_colour_save' ) ) {
		return;
	}
	$hex = sanitize_hex_color( sanitize_text_field( wp_unslash( $_POST['evoro_colour_hex'] ?? '' ) ) );
	if ( $hex ) {
		update_term_meta( $term_id, EVORO_COLOUR_META, $hex );
	} else {
		delete_term_meta( $term_id, EVORO_COLOUR_META );
	}
}
add_action( 'created_pa_colour', 'evoro_colour_term_save' );
add_action( 'edited_pa_colour', 'evoro_colour_term_save' );
