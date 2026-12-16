<?php
/**
 * One offer's page (Dashboard → Offers). Markup: evoro_offer_page_html() in inc/offer-page.php.
 */

get_header();

$evoro_offer = evoro_offer( get_queried_object_id() );
if ( $evoro_offer ) {
	echo evoro_offer_page_html( $evoro_offer ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in evoro_offer_page_html()
}

get_footer();
