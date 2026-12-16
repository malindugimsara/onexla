<?php
/**
 * Offers (Dashboard → Offers): one form per offer, which makes its page at /offers/<name>/ and, when
 * ticked, a homepage hero slide. Showcase only: prices are the products' own; Part 3's automatic
 * discounts attach to these offers later. Design: docs/superpowers/specs/2026-11-20-evoro-offer-pages-design.md.
 */

const EVORO_OFFER_TYPE     = 'evoro_offer';
const EVORO_OFFERS_REWRITE = '1'; // bump to flush the address rules once after a change to the post type
const EVORO_OFFER_META     = '_evoro_offer_';
const EVORO_OFFER_GALLERY_MAX = 6;
const EVORO_OFFER_SLIDER_MAX  = 5;
const EVORO_OFFER_SHORT_NAME_MAX = 30; // characters; the header menu tag (inc/header.php)
/** The homepage hero's frame (brand.css): banners at these sizes show whole there; other shapes are trimmed. */
const EVORO_BANNER_SIZES = [ 'desktop' => [ 1920, 600 ], 'phone' => [ 1080, 1080 ] ];

function evoro_register_offer_type(): void {
	register_post_type( EVORO_OFFER_TYPE, [
		'labels'              => [
			'name'          => 'Offers',
			'singular_name' => 'Offer',
			'add_new_item'  => 'Add new offer',
			'edit_item'     => 'Edit offer',
			'new_item'      => 'New offer',
			'view_item'     => 'View offer',
			'search_items'  => 'Search offers',
			'not_found'     => 'No offers yet',
			'all_items'     => 'All offers',
			'menu_name'     => 'Offers',
		],
		'public'              => true,
		'has_archive'         => false, // the Offers page (/offers/) lists them
		'rewrite'             => [ 'slug' => 'offers', 'with_front' => false ],
		'menu_icon'           => 'dashicons-tag',
		'menu_position'       => 56,
		'supports'            => [ 'title' ],
		'show_in_rest'        => true,
		'exclude_from_search' => false,
	] );
}
add_action( 'init', 'evoro_register_offer_type' );

/** Flush the address rules once (not on every page load), so /offers/<name>/ resolves. */
function evoro_offers_maybe_flush(): void {
	if ( EVORO_OFFERS_REWRITE !== get_option( 'evoro_offers_rewrite' ) ) {
		flush_rewrite_rules( false );
		update_option( 'evoro_offers_rewrite', EVORO_OFFERS_REWRITE );
	}
}
add_action( 'init', 'evoro_offers_maybe_flush', 99 );

/* ---------------------------------------------------------------------------------------------
 * Data
 * ------------------------------------------------------------------------------------------- */

function evoro_offer_image_id( $id ): int {
	$id = absint( $id );
	return $id && wp_attachment_is_image( $id ) ? $id : 0;
}

/** @return int[] */
function evoro_offer_id_list( $value ): array {
	$list = is_array( $value ) ? $value : explode( ',', (string) $value );
	return array_values( array_unique( array_filter( array_map( 'absint', $list ) ) ) );
}

/** A notice when the banner is more than 5% off the hero's shape for $which ('desktop' or 'phone'); '' otherwise. */
function evoro_offer_banner_shape_notice( int $attachment_id, string $which ): string {
	$want = EVORO_BANNER_SIZES[ $which ] ?? null;
	$m    = $attachment_id ? wp_get_attachment_metadata( $attachment_id ) : [];
	if ( ! $want || empty( $m['width'] ) || empty( $m['height'] ) ) {
		return '';
	}
	$off = abs( ( $m['width'] / $m['height'] ) / ( $want[0] / $want[1] ) - 1 );
	return $off > 0.05
		? sprintf( 'The %s banner is %d × %d, so the homepage will trim it. Use %d × %d.', $which, $m['width'], $m['height'], $want[0], $want[1] )
		: '';
}

/**
 * Clean the form values. The slider tick needs both banners: without them it is turned off and the
 * notice says which banner is missing.
 *
 * @return array{meta: array, notice: string}
 */
function evoro_offer_sanitize( array $raw ): array {
	$ends = (string) ( $raw['ends'] ?? '' );
	$date = DateTimeImmutable::createFromFormat( '!Y-m-d', $ends );
	$meta = [
		'eyebrow'      => sanitize_text_field( (string) ( $raw['eyebrow'] ?? '' ) ),
		'short_name'   => mb_substr( sanitize_text_field( (string) ( $raw['short_name'] ?? '' ) ), 0, EVORO_OFFER_SHORT_NAME_MAX ),
		'description'  => sanitize_textarea_field( (string) ( $raw['description'] ?? '' ) ),
		'banner'       => evoro_offer_image_id( $raw['banner'] ?? 0 ),
		'banner_phone' => evoro_offer_image_id( $raw['banner_phone'] ?? 0 ),
		'gallery'      => array_slice( array_values( array_filter( evoro_offer_id_list( $raw['gallery'] ?? [] ), 'evoro_offer_image_id' ) ), 0, EVORO_OFFER_GALLERY_MAX ),
		'products'     => array_values( array_filter( evoro_offer_id_list( $raw['products'] ?? [] ), fn( $id ) => 'product' === get_post_type( $id ) ) ),
		'in_slider'    => ! empty( $raw['in_slider'] ),
		'order'        => (int) ( $raw['order'] ?? 0 ),
		'ends'         => $date && $date->format( 'Y-m-d' ) === $ends ? $ends : '',
	];
	$notice = '';
	if ( $meta['in_slider'] && ( ! $meta['banner'] || ! $meta['banner_phone'] ) ) {
		$missing = array_filter( [ $meta['banner'] ? '' : 'the desktop banner', $meta['banner_phone'] ? '' : 'the phone banner' ] );
		$notice  = 'Not on the homepage slider yet: add ' . implode( ' and ', $missing ) . '.';
		$meta['in_slider'] = false;
	}
	if ( $meta['in_slider'] ) { // only the homepage trims, so only slider offers get the shape notices
		$notice = implode( ' ', array_filter( [
			$notice,
			evoro_offer_banner_shape_notice( $meta['banner'], 'desktop' ),
			evoro_offer_banner_shape_notice( $meta['banner_phone'], 'phone' ),
		] ) );
	}
	return [ 'meta' => $meta, 'notice' => $notice ];
}

/**
 * One offer's fields, or null when $post is not an offer. Banners deleted from the Media Library read as 0.
 *
 * @return array{id: int, title: string, short_name: string, eyebrow: string, description: string, banner: int, banner_phone: int, gallery: int[], products: int[], in_slider: bool, order: int, ends: string, url: string}|null
 */
function evoro_offer( $post ): ?array {
	$post = get_post( $post );
	if ( ! $post || EVORO_OFFER_TYPE !== $post->post_type ) {
		return null;
	}
	$m = fn( string $k ) => get_post_meta( $post->ID, EVORO_OFFER_META . $k, true );
	return [
		'id'           => (int) $post->ID,
		'title'        => get_the_title( $post ),
		'short_name'   => (string) $m( 'short_name' ),
		'eyebrow'      => (string) $m( 'eyebrow' ),
		'description'  => (string) $m( 'description' ),
		'banner'       => evoro_offer_image_id( $m( 'banner' ) ),
		'banner_phone' => evoro_offer_image_id( $m( 'banner_phone' ) ),
		'gallery'      => array_values( array_filter( evoro_offer_id_list( $m( 'gallery' ) ?: [] ), 'evoro_offer_image_id' ) ),
		'products'     => evoro_offer_id_list( $m( 'products' ) ?: [] ),
		'in_slider'    => (bool) $m( 'in_slider' ),
		'order'        => (int) $m( 'order' ),
		'ends'         => (string) $m( 'ends' ),
		'url'          => (string) get_permalink( $post ),
	];
}

/** An offer runs to the end of its last day, in the site's timezone. No end date: never ends. */
function evoro_offer_has_ended( array $offer, ?int $now = null ): bool {
	$end = evoro_offer_end_timestamp( $offer );
	return null !== $end && ( $now ?? time() ) > $end;
}

/** The moment an offer ends: 23:59:59 on its "Ends on" day, site time. Null when it has no end date. */
function evoro_offer_end_timestamp( array $offer ): ?int {
	if ( '' === (string) ( $offer['ends'] ?? '' ) ) {
		return null;
	}
	$end = DateTimeImmutable::createFromFormat( 'Y-m-d H:i:s', $offer['ends'] . ' 23:59:59', wp_timezone() );
	return $end ? $end->getTimestamp() : null;
}

/** Published offers that have not ended: lower order first, newest first on a tie. */
function evoro_current_offers( ?int $now = null ): array {
	$posts  = get_posts( [ 'post_type' => EVORO_OFFER_TYPE, 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'date', 'order' => 'DESC', 'suppress_filters' => false ] );
	$offers = array_values( array_filter( array_map( 'evoro_offer', $posts ), fn( $o ) => $o && ! evoro_offer_has_ended( $o, $now ) ) );
	usort( $offers, fn( $a, $b ) => $a['order'] <=> $b['order'] ); // stable: keeps newest first within an order
	/**
	 * The current offers (Offers page, homepage slider).
	 *
	 * @param array $offers evoro_offer() arrays, in display order.
	 */
	return array_values( (array) apply_filters( 'evoro_current_offers', $offers ) );
}

/** The homepage hero's offers: current, ticked, with both banners; at most five. */
function evoro_slider_offers( ?int $now = null ): array {
	$ticked = array_filter( evoro_current_offers( $now ), fn( $o ) => $o['in_slider'] && $o['banner'] && $o['banner_phone'] );
	return array_slice( array_values( $ticked ), 0, EVORO_OFFER_SLIDER_MAX );
}

/* ---------------------------------------------------------------------------------------------
 * Dashboard form
 * ------------------------------------------------------------------------------------------- */

function evoro_offer_add_meta_box(): void {
	add_meta_box( 'evoro_offer_details', 'Offer details', 'evoro_offer_meta_box', EVORO_OFFER_TYPE, 'normal', 'high' );
}
add_action( 'add_meta_boxes', 'evoro_offer_add_meta_box' );

function evoro_offer_image_field( string $key, string $label, string $guidance, int $id ): string {
	$thumb = $id ? wp_get_attachment_image( $id, 'medium', false, [ 'style' => 'max-width:100%;height:auto' ] ) : '';
	return '<div class="evoro-offer-field evoro-offer-image" data-multiple="0">'
		. '<p><strong>' . esc_html( $label ) . '</strong><br><span class="description">' . esc_html( $guidance ) . '</span></p>'
		. '<input type="hidden" name="evoro_offer[' . esc_attr( $key ) . ']" value="' . esc_attr( $id ?: '' ) . '">'
		. '<div class="evoro-offer-preview">' . $thumb . '</div>'
		. '<p><button type="button" class="button evoro-offer-pick">Choose image</button> '
		. '<button type="button" class="button-link evoro-offer-clear"' . ( $id ? '' : ' hidden' ) . '>Remove</button></p>'
		. '</div>';
}

function evoro_offer_meta_box( WP_Post $post ): void {
	$o = evoro_offer( $post ) ?? [];
	wp_nonce_field( 'evoro_offer_save', 'evoro_offer_nonce' );
	$products = '';
	foreach ( $o['products'] ?? [] as $pid ) {
		$p = function_exists( 'wc_get_product' ) ? wc_get_product( $pid ) : null;
		if ( $p ) {
			$products .= '<option value="' . esc_attr( $pid ) . '" selected>' . esc_html( wp_strip_all_tags( $p->get_formatted_name() ) ) . '</option>';
		}
	}
	$gallery = '';
	foreach ( $o['gallery'] ?? [] as $gid ) {
		$gallery .= wp_get_attachment_image( $gid, 'thumbnail' );
	}
	$rows = [
		'<p><label for="evoro-offer-short-name"><strong>Navbar name</strong></label><br><input type="text" class="regular-text" id="evoro-offer-short-name" name="evoro_offer[short_name]" maxlength="' . EVORO_OFFER_SHORT_NAME_MAX . '" value="' . esc_attr( $o['short_name'] ?? '' ) . '" placeholder="Black Friday"> <span class="description">The short name on the navy tag after Offers in the header menu (up to ' . EVORO_OFFER_SHORT_NAME_MAX . ' characters), shown while the offer runs. Leave blank to use the title.</span></p>',
		'<p><label for="evoro-offer-eyebrow"><strong>Small line</strong></label><br><input type="text" class="widefat" id="evoro-offer-eyebrow" name="evoro_offer[eyebrow]" value="' . esc_attr( $o['eyebrow'] ?? '' ) . '" placeholder="FESTIVE COLLECTION 2026"></p>',
		'<p><label for="evoro-offer-description"><strong>Description</strong></label><br><textarea class="widefat" rows="4" id="evoro-offer-description" name="evoro_offer[description]">' . esc_textarea( $o['description'] ?? '' ) . '</textarea></p>',
		'<div style="display:grid;grid-template-columns:2fr 1fr;gap:24px">'
			. evoro_offer_image_field( 'banner', 'Banner image (desktop)', '1920 × 600, keep words inside the middle 80%', (int) ( $o['banner'] ?? 0 ) )
			. evoro_offer_image_field( 'banner_phone', 'Banner image (phone)', '1080 × 1080', (int) ( $o['banner_phone'] ?? 0 ) )
			. '</div>',
		'<div class="evoro-offer-field evoro-offer-image" data-multiple="1"><p><strong>More images</strong><br><span class="description">Up to ' . EVORO_OFFER_GALLERY_MAX . ' images, shown on the offer page.</span></p>'
			. '<input type="hidden" name="evoro_offer[gallery]" value="' . esc_attr( implode( ',', $o['gallery'] ?? [] ) ) . '">'
			. '<div class="evoro-offer-preview">' . $gallery . '</div>'
			. '<p><button type="button" class="button evoro-offer-pick">Choose images</button> <button type="button" class="button-link evoro-offer-clear"' . ( empty( $o['gallery'] ) ? ' hidden' : '' ) . '>Remove all</button></p></div>',
		'<p><label for="evoro-offer-products"><strong>Products</strong></label><br><select class="wc-product-search" multiple style="width:100%" id="evoro-offer-products" name="evoro_offer[products][]" data-action="woocommerce_json_search_products" data-placeholder="Search for a product…">' . $products . '</select></p>',
		'<p><label><input type="checkbox" name="evoro_offer[in_slider]" value="1"' . checked( ! empty( $o['in_slider'] ), true, false ) . '> <strong>Show on homepage slider</strong></label> <span class="description">Needs both banners.</span></p>',
		'<p><label for="evoro-offer-order"><strong>Slider order</strong></label> <input type="number" id="evoro-offer-order" name="evoro_offer[order]" value="' . esc_attr( (string) ( $o['order'] ?? 0 ) ) . '" style="width:80px"> <span class="description">Lower numbers show first.</span></p>',
		'<p><label for="evoro-offer-ends"><strong>Ends on</strong></label> <input type="date" id="evoro-offer-ends" name="evoro_offer[ends]" value="' . esc_attr( $o['ends'] ?? '' ) . '"> <span class="description">Optional. After this day the offer leaves the slider and the Offers page; its page still opens.</span></p>',
	];
	echo implode( "\n", $rows ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above
}

function evoro_offer_save( int $post_id, WP_Post $post ): void {
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
		return;
	}
	if ( ! isset( $_POST['evoro_offer_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['evoro_offer_nonce'] ) ), 'evoro_offer_save' ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$raw = isset( $_POST['evoro_offer'] ) && is_array( $_POST['evoro_offer'] ) ? wp_unslash( $_POST['evoro_offer'] ) : []; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- evoro_offer_sanitize()
	$r   = evoro_offer_sanitize( $raw );
	foreach ( $r['meta'] as $key => $value ) {
		update_post_meta( $post_id, EVORO_OFFER_META . $key, is_bool( $value ) ? ( $value ? '1' : '' ) : $value );
	}
	if ( '' !== $r['notice'] ) {
		set_transient( 'evoro_offer_notice_' . get_current_user_id(), $r['notice'], 120 );
	}
}
add_action( 'save_post_' . EVORO_OFFER_TYPE, 'evoro_offer_save', 10, 2 );

function evoro_offer_admin_notice(): void {
	$key    = 'evoro_offer_notice_' . get_current_user_id();
	$notice = get_transient( $key );
	if ( $notice ) {
		delete_transient( $key );
		echo '<div class="notice notice-warning is-dismissible"><p>' . esc_html( (string) $notice ) . '</p></div>';
	}
}
add_action( 'admin_notices', 'evoro_offer_admin_notice' );

function evoro_offer_admin_assets( string $hook ): void {
	if ( ! in_array( $hook, [ 'post.php', 'post-new.php' ], true ) || EVORO_OFFER_TYPE !== get_current_screen()->post_type ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_script( 'wc-enhanced-select' );
	wp_enqueue_style( 'woocommerce_admin_styles' );
	$file = get_stylesheet_directory() . '/assets/js/offer-admin.js';
	wp_enqueue_script( 'evoro-offer-admin', get_stylesheet_directory_uri() . '/assets/js/offer-admin.js', [ 'jquery', 'wc-enhanced-select' ], (string) filemtime( $file ), true );
}
add_action( 'admin_enqueue_scripts', 'evoro_offer_admin_assets' );

/* The offers list: navbar name, on slider, order, end date */
function evoro_offer_columns( array $cols ): array {
	return array_slice( $cols, 0, 2, true ) + [ 'evoro_navbar' => 'Navbar name', 'evoro_slider' => 'On slider', 'evoro_order' => 'Order', 'evoro_ends' => 'Ends' ] + $cols;
}
add_filter( 'manage_' . EVORO_OFFER_TYPE . '_posts_columns', 'evoro_offer_columns' );

function evoro_offer_column( string $col, int $post_id ): void {
	$o = evoro_offer( $post_id );
	if ( ! $o ) {
		return;
	}
	if ( 'evoro_navbar' === $col ) {
		echo '' === $o['short_name'] ? '<span aria-hidden="true">–</span> <span class="description">(title)</span>' : esc_html( $o['short_name'] );
	} elseif ( 'evoro_slider' === $col ) {
		echo $o['in_slider'] ? '✓' : '–';
	} elseif ( 'evoro_order' === $col ) {
		echo esc_html( (string) $o['order'] );
	} elseif ( 'evoro_ends' === $col ) {
		echo '' === $o['ends'] ? '–' : esc_html( wp_date( 'j M Y', strtotime( $o['ends'] . ' 12:00:00' ) ) );
	}
}
add_action( 'manage_' . EVORO_OFFER_TYPE . '_posts_custom_column', 'evoro_offer_column', 10, 2 );
