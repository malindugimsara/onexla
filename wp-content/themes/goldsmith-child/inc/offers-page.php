<?php
/**
 * Evoro Offers page (/offers/): [evoro_offers] lists the current offers (Dashboard → Offers) as cards,
 * each linking to its offer page, then every offer's products by category. With no current offers
 * it shows one band and all on-sale products. Design: docs/superpowers/specs/2026-11-20-evoro-offer-pages-design.md.
 */

function evoro_offer_band_html( string $title, string $subtitle = '', string $badge = '' ): string {
	return '<div class="evoro-band evoro-offer-band">'
		. ( '' !== $badge ? '<span class="evoro-offer-band__badge">' . esc_html( $badge ) . '</span>' : '' )
		. '<h2 class="evoro-offer-band__title">' . esc_html( $title ) . '</h2>'
		. ( '' !== $subtitle ? '<p class="evoro-offer-band__subtitle">' . esc_html( $subtitle ) . '</p>' : '' )
		. '</div>';
}

/** One offer on the Offers page: its banner (or text only), small line, title and "View offer →". */
function evoro_offer_card_html( array $offer ): string {
	$banner = evoro_offer_banner_html( $offer, 'evoro-offer-card__banner', '(max-width: 767px) 100vw, 50vw' );
	return '<a class="evoro-offer-card' . ( $banner ? '' : ' evoro-offer-card--text' ) . '" href="' . esc_url( $offer['url'] ) . '">'
		. $banner
		. '<span class="evoro-offer-card__body">'
		. ( '' !== $offer['eyebrow'] ? '<span class="evoro-offer-card__eyebrow">' . esc_html( $offer['eyebrow'] ) . '</span>' : '' )
		. '<h2 class="evoro-offer-card__title">' . esc_html( $offer['title'] ) . '</h2>'
		. '<span class="evoro-offer-card__cta">View offer →</span>'
		. '</span></a>';
}

/** Every current offer's visible products, once each: offer by offer, each in its picked order. */
function evoro_all_offers_product_ids( array $offers ): array {
	$ids = [];
	foreach ( $offers as $offer ) {
		$ids = array_merge( $ids, evoro_offer_visible_products( $offer ) );
	}
	return array_values( array_unique( $ids ) );
}

/**
 * With current offers (2026-12-07): the offer cards, then "Shop all offers", every offer's products by category
 * (the category strip, then a section per category, as on each offer page); no other on-sale products.
 * Without current offers: one band and the on-sale products.
 */
function evoro_offers_shortcode(): string {
	$offers = function_exists( 'evoro_current_offers' ) ? evoro_current_offers() : [];
	if ( ! $offers ) {
		return '<div class="evoro-offers">'
			. evoro_offer_band_html( 'Current offers', 'Special POS hardware bundles and HETXA ERP launch offers.' )
			. do_shortcode( '[products on_sale="true" limit="12" columns="5" cache="false"]' )
			. '</div>';
	}
	$out = '<div class="evoro-offers"><div class="evoro-offers__list">' . implode( '', array_map( 'evoro_offer_card_html', $offers ) ) . '</div>';

	$in_offers = evoro_all_offers_product_ids( $offers );
	if ( $in_offers ) {
		$out .= '<section class="evoro-offers__products">' . evoro_offer_band_html( 'Shop all offers' )
			. evoro_offer_category_sections_html( $in_offers, 'Shop all offers by category', 'More from our offers' ) . '</section>';
	}
	return $out . '</div>';
}
add_shortcode( 'evoro_offers', 'evoro_offers_shortcode' );

/**
 * Homepage "Hot Offers" (2026-12-07): the current offers as banner cards, the Offers page's own cards, each linking
 * to its offer page. '' with no current offers; brand.css then hides the whole homepage section (its title and
 * "View all offers" button too).
 */
function evoro_home_offers_shortcode(): string {
	$offers = function_exists( 'evoro_current_offers' ) ? evoro_current_offers() : [];
	if ( ! $offers ) {
		return '';
	}
	return '<div class="evoro-offers evoro-home-offers"><div class="evoro-offers__list" data-count="' . count( $offers ) . '">'
		. implode( '', array_map( 'evoro_offer_card_html', $offers ) ) . '</div></div>';
}
add_shortcode( 'evoro_home_offers', 'evoro_home_offers_shortcode' );

/**
 * The page holding [evoro_offers] gets the body class evoro-offers-page, so brand.css can give it the shop's page
 * width and spacing instead of Goldsmith's 780px reading column for default pages.
 */
function evoro_offers_page_body_class( array $classes ): array {
	$post = is_singular( 'page' ) ? get_post() : null;
	if ( $post && has_shortcode( (string) $post->post_content, 'evoro_offers' ) ) {
		$classes[] = 'evoro-offers-page';
	}
	return $classes;
}
add_filter( 'body_class', 'evoro_offers_page_body_class' );
