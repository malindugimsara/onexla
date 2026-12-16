<?php
/**
 * Goldsmith (Redux) and Elementor settings for the Evoro look. Safe to run repeatedly.
 * Run: php tools/setup-theme.php   (from the child theme folder)
 */
require __DIR__ . '/bootstrap.php';
evoro_tool_boot();
evoro_apply_once( 'theme' );


/* ---------- Colours ---------- */
// theme_clr1..4 feed --goldsmith-base, --goldsmith-primary, --goldsmith-black, --goldsmith-black2.
evoro_set_goldsmith( [
	'theme_clr1' => '#DD9F4E', // base  → gold
	'theme_clr2' => '#F3AD4A', // primary → amber
	'theme_clr3' => '#1B2236', // black → navy
	'theme_clr4' => '#3C425A', // black2 → slate navy
] );
evoro_log( 'Redux colours set' );

/* ---------- Fonts ---------- */
// Goldsmith's Jost/Manrope loader is replaced in inc/brand.php; Elementor must not pull Google Fonts either.
update_option( 'elementor_google_font', '0' );
update_option( 'elementor_font_display', 'swap' );
evoro_log( 'Elementor Google Fonts disabled' );

/* ---------- Elementor global kit: fonts and colours ---------- */
// Every *_font_family in the kit becomes Montserrat, except heading-like keys, which become Cormorant Garamond.
function evoro_kit_font_for( string $key, array $context ): string {
	$haystack = strtolower( $key . ' ' . ( $context['_id'] ?? '' ) . ' ' . ( $context['title'] ?? '' ) );
	return preg_match( '/\b(h[1-6]|primary|secondary|title|heading)\b|h[1-6]_/', $haystack ) ? 'Cormorant Garamond' : 'Montserrat';
}
function evoro_kit_fix_fonts( array $arr ): array {
	foreach ( $arr as $k => $v ) {
		if ( is_array( $v ) ) {
			$arr[ $k ] = evoro_kit_fix_fonts( $v );
		} elseif ( is_string( $k ) && str_ends_with( $k, '_font_family' ) && '' !== $v ) {
			$arr[ $k ] = evoro_kit_font_for( $k, $arr );
		}
	}
	return $arr;
}
$kit_id = (int) get_option( 'elementor_active_kit' );
if ( $kit_id ) {
	$kit = get_post_meta( $kit_id, '_elementor_page_settings', true );
	$kit = evoro_kit_fix_fonts( is_array( $kit ) ? $kit : [] );
	$kit['system_colors'] = [
		[ '_id' => 'primary', 'title' => 'Evoro Navy', 'color' => '#1B2236' ],
		[ '_id' => 'secondary', 'title' => 'Evoro Slate', 'color' => '#3C425A' ],
		[ '_id' => 'text', 'title' => 'Evoro Text', 'color' => '#1B2236' ],
		[ '_id' => 'accent', 'title' => 'Evoro Amber', 'color' => '#F3AD4A' ],
	];
	$kit['custom_colors'] = [
		[ '_id' => 'evoro_gold', 'title' => 'Evoro Gold', 'color' => '#DD9F4E' ],
		[ '_id' => 'evoro_ivory', 'title' => 'Evoro Ivory', 'color' => '#FCF3E7' ],
		[ '_id' => 'evoro_linen', 'title' => 'Evoro Linen', 'color' => '#EFE4D6' ],
		[ '_id' => 'evoro_clay', 'title' => 'Evoro Clay', 'color' => '#A78366' ],
		[ '_id' => 'evoro_white', 'title' => 'White', 'color' => '#FFFFFF' ],
	];
	update_post_meta( $kit_id, '_elementor_page_settings', $kit );
	evoro_log( "Elementor kit {$kit_id}: fonts and colours set" );
}

/* ---------- Logos (amber wordmark from sources/logo.webp) ---------- */
require_once ABSPATH . 'wp-admin/includes/image.php';
function evoro_logo_attachment( string $title, int $height ): array {
	$found = get_posts( [ 'post_type' => 'attachment', 'title' => $title, 'post_status' => 'inherit', 'numberposts' => 1, 'fields' => 'ids' ] );
	if ( ! $found ) {
		$src  = imagecreatefromwebp( ABSPATH . 'sources/logo.webp' );
		// Trim the transparent margin around the wordmark, then scale to the target height.
		$cropped = imagecropauto( $src, IMG_CROP_TRANSPARENT ) ?: $src;
		$w   = (int) round( imagesx( $cropped ) * $height / imagesy( $cropped ) );
		$dst = imagecreatetruecolor( $w, $height );
		imagealphablending( $dst, false );
		imagesavealpha( $dst, true );
		imagefill( $dst, 0, 0, imagecolorallocatealpha( $dst, 0, 0, 0, 127 ) );
		imagecopyresampled( $dst, $cropped, 0, 0, 0, 0, $w, $height, imagesx( $cropped ), imagesy( $cropped ) );
		$file = trailingslashit( wp_upload_dir()['path'] ) . $title . '.webp';
		imagewebp( $dst, $file, 90 );
		$id = wp_insert_attachment( [ 'post_title' => $title, 'post_mime_type' => 'image/webp', 'post_status' => 'inherit' ], $file );
		wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $file ) );
		$found = [ $id ];
	}
	$id   = (int) $found[0];
	$meta = wp_get_attachment_metadata( $id );
	return [ 'url' => wp_get_attachment_url( $id ), 'id' => (string) $id, 'height' => (string) ( $meta['height'] ?? $height ), 'width' => (string) ( $meta['width'] ?? '' ), 'thumbnail' => '' ];
}
$logo        = evoro_logo_attachment( 'evoro-logo', 80 );        // shown at 40px tall (2x for sharp screens)
$logo_mobile = evoro_logo_attachment( 'evoro-logo-mobile', 64 ); // shown at 32px tall
evoro_set_goldsmith( [
	'logo_visibility' => '1',
	'logo_type'       => 'img',
	'img_logo'        => $logo,
	'sticky_logo'     => $logo,
	'mobile_logo'     => $logo_mobile,
	'logo_size'       => '0',
] );
evoro_log( 'Logos set' );

/* ---------- Header buttons and phone header (the desktop layout and header menu: tools/setup-header.php) ---------- */
evoro_set_goldsmith( [
	'header_template'           => 'default',
	'header_visibility'         => '1',
	'header_sticky_visibility'  => '1',
	'header_buttons_layouts'    => [
		'show' => [ 'placebo' => 'placebo', 'search' => 'Search', 'wishlist' => 'Wishlist', 'account' => 'Account', 'cart' => 'Cart' ],
		'hide' => [ 'placebo' => 'placebo', 'compare' => 'Compare' ],
	],
	'mobile_header_layouts'         => [
		'show' => [ 'placebo' => 'placebo', 'toggle' => 'Toggle Button', 'logo' => 'Logo', 'buttons' => 'Buttons' ],
		'hide' => [ 'placebo' => 'placebo' ],
	],
	'mobile_header_buttons_layouts' => [
		'show' => [ 'placebo' => 'placebo', 'search' => 'Search Form', 'cart' => 'Cart' ],
		'hide' => [ 'placebo' => 'placebo', 'account' => 'Account' ],
	],
	'header_custom_html'        => '',
] );
evoro_log( 'Header layout set' );

/* ---------- Main menu ---------- */
$menu = wp_get_nav_menu_object( 'Evoro Main' );
$menu_id = $menu ? (int) $menu->term_id : (int) wp_create_nav_menu( 'Evoro Main' );
foreach ( wp_get_nav_menu_items( $menu_id ) ?: [] as $item ) { // rebuild from scratch each run
	wp_delete_post( $item->ID, true );
}
evoro_menu_add( $menu_id, [ 'menu-item-type' => 'custom', 'menu-item-title' => 'New In', 'menu-item-url' => evoro_new_in_url() ] );
$women = evoro_menu_cat( $menu_id, 'women' );
foreach ( [ 'women-tops', 'women-dresses', 'women-skirts', 'women-pants', 'women-kurtas-sets' ] as $slug ) {
	evoro_menu_cat( $menu_id, $slug, $women );
}
$men = evoro_menu_cat( $menu_id, 'men' );
foreach ( [ 'men-shirts', 'men-t-shirts', 'men-trousers' ] as $slug ) {
	evoro_menu_cat( $menu_id, $slug, $men );
}
evoro_menu_cat( $menu_id, 'unisex' );
evoro_menu_add( $menu_id, [ 'menu-item-type' => 'custom', 'menu-item-title' => 'Offers', 'menu-item-url' => home_url( '/offers/' ), 'menu-item-classes' => 'evoro-menu-offers' ] );
$contact = get_posts( [ 'post_type' => 'page', 'title' => 'Contact', 'numberposts' => 1, 'fields' => 'ids' ] );
evoro_menu_add( $menu_id, $contact
	? [ 'menu-item-type' => 'post_type', 'menu-item-object' => 'page', 'menu-item-object-id' => $contact[0], 'menu-item-title' => 'Contact' ]
	: [ 'menu-item-type' => 'custom', 'menu-item-title' => 'Contact', 'menu-item-url' => home_url( '/contact/' ) ] );
$locations = get_theme_mod( 'nav_menu_locations', [] );
foreach ( [ 'sidebar_menu', 'left_menu', 'rigt_menu' ] as $loc ) { // header_menu: tools/setup-header.php
	$locations[ $loc ] = $menu_id;
}
set_theme_mod( 'nav_menu_locations', $locations );
evoro_log( "Menu Evoro Main: {$menu_id}" );

/* ---------- Shop and product pages ---------- */
$opt          = get_option( 'goldsmith' );
$summary      = $opt['single_shop_summary_layouts'] ?? [ 'show' => [], 'hide' => [] ];
foreach ( [ 'visitors-message' => 'Visitors Message', 'trust-badge' => 'Trusted Badge' ] as $key => $label ) { // fake urgency / demo badge
	unset( $summary['show'][ $key ] );
	$summary['hide'][ $key ] = $label;
}
$term_ids = fn( string $tax ) => array_map( 'strval', wp_list_pluck( get_terms( [ 'taxonomy' => $tax, 'hide_empty' => false, 'orderby' => 'menu_order' ] ), 'term_id' ) );
evoro_set_goldsmith( [
	'shop_before_loop_templates'          => '',   // demo "Free Shipping On Over $50" banner
	'shop_hero_visibility'                => '1',
	'shop_hero_type'                      => 'default',
	'shop_hero_layout_type'               => 'small',
	'shop_hero_bg'                        => [ 'background-color' => '#FCF3E7' ],
	'shop_colxxl'                         => '4',
	'shop_colxl'                          => '4',
	'shop_collg'                          => '3',
	'shop_colsm'                          => '2',
	'shop_colxs'                          => '2',
	'shop_fast_filter_visibility'         => '1',
	'shop_fast_filter_main'               => [ 'show' => [ 'placebo' => 'placebo', 'bestseller' => 'Best Seller' ], 'hide' => [ 'placebo' => 'placebo', 'featured' => 'Featured', 'toprated' => 'Top Rated' ] ],
	'shop_fast_filter_terms'              => [], // no Size or Colour chips (2026-12-02: tools/setup-shop-filters.php)
	'shop_fast_filter_terms_title_size'   => 'Size',
	'shop_fast_filter_terms_attr_size'    => $term_ids( 'pa_size' ),
	'shop_fast_filter_terms_title_colour' => 'Colour',
	'shop_fast_filter_terms_attr_colour'  => $term_ids( 'pa_colour' ),
	'single_shop_summary_layouts'         => $summary,
	'product_trust_image_elementor_template' => '',
	'product_trust_image_visibility'      => '0',
	'product_visitiors_message_visibility' => '0', // "25 people have this in their carts" fake urgency
	'cart_limited_timer_visibility'       => '0', // "These products are limited, checkout within" countdown
	'free_shipping_progressbar_visibility' => '1',
	'free_shipping_progressbar_amount'    => '10000', // free island-wide delivery over Rs 10,000
] );
evoro_log( 'Shop and product page options set' );

if ( class_exists( '\Elementor\Plugin' ) ) {
	\Elementor\Plugin::$instance->files_manager->clear_cache();
}

evoro_mark_applied( 'theme' );
