<?php
/**
 * One offer's page (/offers/<name>/, template single-evoro_offer.php): the banner, the intro, a row of
 * images and the offer's products. Design: docs/superpowers/specs/2026-11-20-evoro-offer-pages-design.md.
 */

/**
 * A banner as <picture>: the phone image (when set) for screens up to 767px, the desktop image otherwise.
 * '' when there is no desktop image. The <img> has an empty alt: the offer title is always next to it.
 */
function evoro_banner_picture_html( int $desktop, int $phone, string $class, string $sizes = '100vw', array $img_attrs = [] ): string {
	if ( ! $desktop || ! wp_attachment_is_image( $desktop ) ) {
		return '';
	}
	$source = '';
	if ( $phone && wp_attachment_is_image( $phone ) ) {
		$srcset = wp_get_attachment_image_srcset( $phone, 'full' ) ?: (string) wp_get_attachment_image_url( $phone, 'full' );
		$meta   = wp_get_attachment_metadata( $phone );
		$source = '<source media="(max-width: 767px)" srcset="' . esc_attr( $srcset ) . '" sizes="100vw"'
			. ( ! empty( $meta['width'] ) ? ' width="' . (int) $meta['width'] . '" height="' . (int) $meta['height'] . '"' : '' ) . '>';
	}
	$img = wp_get_attachment_image( $desktop, 'full', false, $img_attrs + [ 'alt' => '', 'sizes' => $sizes ] );
	return '<picture class="' . esc_attr( $class ) . '">' . $source . $img . '</picture>';
}

function evoro_offer_banner_html( array $offer, string $class, string $sizes = '100vw' ): string {
	return evoro_banner_picture_html( (int) $offer['banner'], (int) $offer['banner_phone'], $class, $sizes );
}

/** The offer's products that shoppers can see (published, visible in the catalogue), in the picked order. */
function evoro_offer_visible_products( array $offer ): array {
	if ( ! $offer['products'] || ! function_exists( 'wc_get_products' ) ) {
		return [];
	}
	$visible = wc_get_products( [ 'include' => $offer['products'], 'status' => 'publish', 'visibility' => 'catalog', 'limit' => -1, 'return' => 'ids' ] );
	return array_values( array_intersect( $offer['products'], array_map( 'intval', $visible ) ) );
}

function evoro_offers_page_url(): string {
	$page = get_posts( [ 'post_type' => 'page', 'title' => 'Offers', 'post_status' => 'publish', 'numberposts' => 1, 'fields' => 'ids' ] );
	return $page ? (string) get_permalink( $page[0] ) : home_url( '/offers/' );
}

function evoro_offer_page_html( array $offer, ?int $now = null ): string {
	$banner = evoro_offer_banner_html( $offer, 'evoro-offer__banner' );
	if ( $banner ) {
		$banner = str_replace( '<img ', '<img fetchpriority="high" ', $banner );
	}

	$crumbs = '<nav class="evoro-offer__crumbs" aria-label="Breadcrumb"><a href="' . esc_url( home_url( '/' ) ) . '">Home</a> <span aria-hidden="true">›</span> '
		. '<a href="' . esc_url( evoro_offers_page_url() ) . '">Offers</a> <span aria-hidden="true">›</span> <span aria-current="page">' . esc_html( $offer['title'] ) . '</span></nav>';
	$when = evoro_offer_has_ended( $offer, $now ) ? '<p class="evoro-offer__ended">This offer has ended</p>' : evoro_offer_countdown_html( $offer, $now );
	$intro = '<div class="evoro-offer__intro">' . $crumbs
		. ( '' !== $offer['eyebrow'] ? '<p class="evoro-offer__eyebrow">' . esc_html( $offer['eyebrow'] ) . '</p>' : '' )
		. '<h1 class="evoro-offer__title">' . esc_html( $offer['title'] ) . '</h1>'
		. ( '' !== trim( $offer['description'] ) ? '<div class="evoro-offer__desc">' . wpautop( esc_html( $offer['description'] ) ) . '</div>' : '' )
		. $when . '</div>';

	$gallery = '';
	foreach ( array_slice( $offer['gallery'], 0, EVORO_OFFER_GALLERY_MAX ) as $id ) {
		$full     = (string) wp_get_attachment_image_url( $id, 'full' );
		$gallery .= '<a href="' . esc_url( $full ) . '" target="_blank" rel="noopener">'
			. wp_get_attachment_image( $id, 'large', false, [ 'loading' => 'lazy', 'sizes' => '(max-width: 767px) 80vw, 33vw' ] ) . '</a>';
	}
	$gallery = $gallery ? '<div class="evoro-offer__gallery">' . $gallery . '</div>' : '';

	return '<article class="evoro-offer">' . ( $banner ? '<div class="evoro-offer__hero">' . $banner . '</div>' : '' ) . $intro . $gallery
		. evoro_offer_products_html( $offer ) . '</article>';
}

/* ---------- Shop the offer, a section per category (2026-12-07) ---------- */

/**
 * The offer's products grouped by the category strip's categories (strip order; a product in two goes in the
 * first), each group in the offer's own order. Products in none of them come last, under a null term.
 * Categories with no products in the offer are left out.
 *
 * @return array<int, array{term: ?WP_Term, ids: int[]}>
 */
function evoro_offer_product_groups( array $ids ): array {
	$groups = [];
	$left   = $ids;
	$terms  = function_exists( 'evoro_shop_category_terms' ) ? evoro_shop_category_terms() : [];
	foreach ( $terms as $term ) {
		if ( ! $left ) {
			break;
		}
		$in    = array_map( 'intval', wc_get_products( [ 'include' => $left, 'category' => [ $term->slug ], 'status' => 'publish', 'limit' => -1, 'return' => 'ids' ] ) );
		$group = array_values( array_intersect( $left, $in ) );
		if ( $group ) {
			$groups[] = [ 'term' => $term, 'ids' => $group ];
			$left     = array_values( array_diff( $left, $group ) );
		}
	}
	if ( $left ) {
		$groups[] = [ 'term' => null, 'ids' => $left ];
	}
	return $groups;
}

/** The id of a category's section on an offer page, the strip's link target. */
function evoro_offer_section_id( ?WP_Term $term ): string {
	return 'evoro-offer-cat-' . ( $term ? $term->slug : 'more' );
}

/**
 * The category strip (the homepage's round cards, only the categories $ids have products in), then a section
 * of cards per category. A card in the strip scrolls to its section. Used by each offer page and the Offers page.
 */
function evoro_offer_category_sections_html( array $ids, string $strip_label, string $more_title ): string {
	$groups = evoro_offer_product_groups( $ids );
	$terms  = array_values( array_filter( array_column( $groups, 'term' ) ) );
	$strip  = $terms && function_exists( 'evoro_category_strip_html' ) ? evoro_category_strip_html(
		fn() => false,
		fn( WP_Term $term ) => '#' . evoro_offer_section_id( $term ),
		$strip_label,
		$terms
	) : '';

	$sections = '';
	foreach ( $groups as $group ) {
		$name      = $group['term'] ? $group['term']->name : ( $terms ? $more_title : '' );
		$id        = evoro_offer_section_id( $group['term'] );
		$sections .= '<div class="evoro-offer__group" id="' . esc_attr( $id ) . '"' . ( '' !== $name ? ' aria-labelledby="' . esc_attr( $id ) . '-title"' : '' ) . '>'
			. ( '' !== $name ? '<h3 class="evoro-offer__group-title" id="' . esc_attr( $id ) . '-title">' . esc_html( $name ) . '</h3>' : '' )
			. do_shortcode( '[products ids="' . implode( ',', $group['ids'] ) . '" orderby="post__in" columns="5" limit="-1" cache="false"]' )
			. '</div>';
	}
	return $strip . $sections;
}

/** "Shop the offer", then the offer's products by category (evoro_offer_category_sections_html). */
function evoro_offer_products_html( array $offer ): string {
	$all = evoro_offer_visible_products( $offer );
	if ( ! $all ) {
		return '<section class="evoro-offer__products" id="evoro-offer-products"><h2>Products coming soon</h2></section>';
	}
	return '<section class="evoro-offer__products" id="evoro-offer-products"><h2>Shop the offer</h2>'
		. evoro_offer_category_sections_html( $all, 'Shop the offer by category', 'More from the offer' ) . '</section>';
}

/** Sharing image for an offer page, unless an SEO plugin already prints one. */
function evoro_offer_og_image(): void {
	if ( ! is_singular( EVORO_OFFER_TYPE ) || defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) ) {
		return;
	}
	$offer = evoro_offer( get_queried_object_id() );
	$url   = $offer && $offer['banner'] ? wp_get_attachment_image_url( $offer['banner'], 'full' ) : '';
	if ( $url ) {
		echo '<meta property="og:image" content="' . esc_url( $url ) . '">' . "\n";
		echo '<meta property="og:title" content="' . esc_attr( $offer['title'] ) . '">' . "\n";
	}
}
add_action( 'wp_head', 'evoro_offer_og_image', 5 );

/* ---------- Countdown (spec: 2026-11-27-evoro-offer-countdown-design.md) ---------- */

/** Whole days, hours and minutes in $seconds (floored; nothing left counts as 0). */
function evoro_offer_countdown_parts( int $seconds ): array {
	$seconds = max( 0, $seconds );
	return [
		'days'    => intdiv( $seconds, DAY_IN_SECONDS ),
		'hours'   => intdiv( $seconds % DAY_IN_SECONDS, HOUR_IN_SECONDS ),
		'minutes' => intdiv( $seconds % HOUR_IN_SECONDS, MINUTE_IN_SECONDS ),
	];
}

/** "Offer ends in 12 days, 5 hours and 32 minutes" (singular for 1): the timer's name for screen readers. */
function evoro_offer_countdown_label( array $parts ): string {
	$n = fn( int $v, string $one ) => $v . ' ' . $one . ( 1 === $v ? '' : 's' );
	return 'Offer ends in ' . $n( (int) $parts['days'], 'day' ) . ', ' . $n( (int) $parts['hours'], 'hour' ) . ' and ' . $n( (int) $parts['minutes'], 'minute' );
}

/**
 * Days / Hours / Mins boxes counting down to the offer's end, correct before any script runs;
 * assets/js/offer-countdown.js keeps them live. '' with no end date or once the offer has ended.
 */
function evoro_offer_countdown_html( array $offer, ?int $now = null ): string {
	$end = evoro_offer_end_timestamp( $offer );
	$now = $now ?? time();
	if ( null === $end || $now > $end ) {
		return '';
	}
	$file = get_stylesheet_directory() . '/assets/js/offer-countdown.js';
	if ( file_exists( $file ) ) {
		wp_enqueue_script( 'evoro-offer-countdown', get_stylesheet_directory_uri() . '/assets/js/offer-countdown.js', [], (string) filemtime( $file ), true );
	}
	$parts = evoro_offer_countdown_parts( $end - $now );
	$box   = fn( string $unit, string $value, string $label ) => '<span class="evoro-countdown__box"><b data-unit="' . $unit . '">' . $value . '</b><small>' . $label . '</small></span>';
	return '<div class="evoro-countdown" data-end="' . $end . '" role="timer" aria-label="' . esc_attr( evoro_offer_countdown_label( $parts ) ) . '">'
		. '<p class="evoro-countdown__label">Offer ends in</p>'
		. '<div class="evoro-countdown__boxes" aria-hidden="true">'
		. $box( 'days', (string) $parts['days'], 'Days' )
		. $box( 'hours', sprintf( '%02d', $parts['hours'] ), 'Hours' )
		. $box( 'minutes', sprintf( '%02d', $parts['minutes'] ), 'Mins' )
		. '</div>'
		. '<p class="evoro-countdown__date">Ends ' . esc_html( wp_date( 'j F', $end ) ) . ', 11:59 PM</p>'
		. '</div>';
}
