<?php
/**
 * Two-row header (docs/superpowers/specs/2026-11-19-evoro-header-v3-design.md): logo left, search
 * centre, buttons right; "Evoro Header Menu" (Home, New Arrivals, Shop All, Women/Men dropdowns, Unisex,
 * Offers pill) as row 2 and the phone side menu; message bar text; the old Elementor top bar removed.
 * Applies once; --force re-applies.
 * Run: php tools/setup-header.php   (from the child theme folder)
 */
require __DIR__ . '/bootstrap.php';
evoro_tool_boot();

/*
 * One-time data fix that runs even on an applied site: header v2 stored the Offers message link as
 * "/evoro/offers/" (the local sub-folder). Messages still equal to that old default get the new default,
 * whose "/offers/" link is resolved when printed. A client's own text is never touched.
 */
if ( ! get_option( 'evoro_applied_header-links' ) ) {
	$old_default = implode( "\n", [ 'Buy now, pay later with Koko', 'Island-wide delivery', 'Mix & match: any 5 pieces, 20% off | ' . wp_make_link_relative( home_url( '/offers/' ) ) ] );
	if ( $old_default === get_theme_mod( EVORO_MESSAGES_MOD ) ) {
		set_theme_mod( EVORO_MESSAGES_MOD, evoro_default_header_messages() );
		evoro_log( 'Header messages: Offers link updated to /offers/' );
	}
	evoro_mark_applied( 'header-links' );
}

/** Find or create a menu by name and empty it, so a forced re-run never duplicates items. */
function evoro_fresh_menu( string $name ): int {
	$menu    = wp_get_nav_menu_object( $name );
	$menu_id = $menu ? (int) $menu->term_id : (int) wp_create_nav_menu( $name );
	foreach ( wp_get_nav_menu_items( $menu_id ) ?: [] as $item ) {
		wp_delete_post( $item->ID, true );
	}
	return $menu_id;
}

/**
 * Header menu, row 2 on desktop and the phone side menu (order 2026-12-07): Home, New Arrivals, Shop All,
 * Women (dropdown), Men (dropdown), Unisex, Offers (pill). Every category is checked first, so a missing one
 * never leaves an emptied menu. Returns the menu id.
 */
function evoro_build_header_menu(): int {
	$tree = [
		'women' => [ 'women-dresses' => 'Dresses', 'women-tops' => 'Tops', 'women-skirts' => 'Skirts', 'women-pants' => 'Pants', 'women-kurtas-sets' => 'Kurtas & Sets' ],
		'men'   => [ 'men-shirts' => 'Shirts', 'men-t-shirts' => 'T-Shirts', 'men-trousers' => 'Trousers' ],
	];
	foreach ( array_merge( [ 'women', 'men', 'unisex' ], array_keys( $tree['women'] ), array_keys( $tree['men'] ) ) as $slug ) {
		if ( ! get_term_by( 'slug', $slug, 'product_cat' ) ) {
			fwrite( STDERR, "Missing product category '{$slug}' (run setup-store.php first)\n" );
			exit( 1 );
		}
	}

	$menu       = evoro_fresh_menu( 'Evoro Header Menu' );
	$front_page = (int) get_option( 'page_on_front' );
	evoro_menu_add( $menu, ( 'page' === get_option( 'show_on_front' ) && $front_page
		? [ 'menu-item-type' => 'post_type', 'menu-item-object' => 'page', 'menu-item-object-id' => $front_page ]
		: [ 'menu-item-type' => 'custom', 'menu-item-url' => home_url( '/' ) ] )
		+ [ 'menu-item-title' => 'Home' ] );
	evoro_menu_add( $menu, [ 'menu-item-type' => 'custom', 'menu-item-title' => 'New Arrivals', 'menu-item-url' => evoro_new_in_url() ] );
	evoro_menu_add( $menu, [ 'menu-item-type' => 'post_type', 'menu-item-object' => 'page', 'menu-item-object-id' => wc_get_page_id( 'shop' ), 'menu-item-title' => 'Shop All' ] );
	$women = evoro_menu_cat( $menu, 'women', 0, 'Women' );
	foreach ( $tree['women'] as $slug => $title ) {
		evoro_menu_cat( $menu, $slug, $women, $title );
	}
	$men = evoro_menu_cat( $menu, 'men', 0, 'Men' );
	foreach ( $tree['men'] as $slug => $title ) {
		evoro_menu_cat( $menu, $slug, $men, $title );
	}
	evoro_menu_cat( $menu, 'unisex', 0, 'Unisex' );
	$offers = get_posts( [ 'post_type' => 'page', 'title' => 'Offers', 'numberposts' => 1, 'fields' => 'ids' ] );
	evoro_menu_add( $menu, ( $offers
		? [ 'menu-item-type' => 'post_type', 'menu-item-object' => 'page', 'menu-item-object-id' => $offers[0] ]
		: [ 'menu-item-type' => 'custom', 'menu-item-url' => home_url( '/offers/' ) ] )
		+ [ 'menu-item-title' => 'Offers', 'menu-item-classes' => 'evoro-menu-offers evoro-menu-pill' ] );
	evoro_log( "Menu Evoro Header Menu: {$menu}" );
	return $menu;
}

/*
 * One-time menu update that runs even on an applied site (2026-12-07): the header menu is rebuilt in the new
 * order (Home, New Arrivals, Shop All, Women, Men, Unisex, Offers). A fresh site builds it below instead.
 */
if ( get_option( 'evoro_applied_setup-header' ) && ! get_option( 'evoro_applied_header-menu-order' ) ) {
	evoro_build_header_menu();
	evoro_mark_applied( 'header-menu-order' );
}

evoro_apply_once( 'setup-header' );

/* ---------- Header menu: row 2 on desktop and the phone side menu ---------- */
$header_menu = evoro_build_header_menu();
evoro_mark_applied( 'header-menu-order' );

/* ---------- Header v2's category bar menu is gone (Evoro created it) ---------- */
$cat_menu = wp_get_nav_menu_object( 'Evoro Category Bar' );
if ( $cat_menu ) {
	wp_delete_nav_menu( $cat_menu->term_id );
	evoro_log( 'Deleted menu Evoro Category Bar' );
}

/* ---------- Menu locations (left_menu, rigt_menu, mini_menu untouched) ---------- */
$locations                 = get_theme_mod( 'nav_menu_locations', [] );
$locations['header_menu']  = $header_menu;
$locations['sidebar_menu'] = $header_menu;
unset( $locations['evoro_category_bar'] );
set_theme_mod( 'nav_menu_locations', $locations );

/* ---------- Goldsmith header: logo left, centre left for the search box (inc/header.php), buttons right ---------- */
evoro_set_goldsmith( [
	'header_layouts'                => [
		'left'   => [ 'placebo' => 'placebo', 'logo' => 'Logo' ],
		'center' => [ 'placebo' => 'placebo' ],
		'right'  => [ 'placebo' => 'placebo', 'buttons' => 'Buttons' ],
		'hide'   => [ 'placebo' => 'placebo', 'menu' => 'Main Menu', 'search' => 'Search', 'sidemenu' => 'Sidemenu Toggle', 'center-logo' => 'Menu Logo Menu', 'mini-menu' => 'Mini Menu', 'double-menu' => 'Double Menu', 'custom-html' => 'Phone Number' ],
	],
	'header_buttons_layouts'        => [
		'show' => [ 'placebo' => 'placebo', 'wishlist' => 'Wishlist', 'account' => 'Account', 'cart' => 'Cart' ],
		'hide' => [ 'placebo' => 'placebo', 'search' => 'Search', 'compare' => 'Compare' ],
	],
	'before_header_template'        => '',
	'sticky_before_header_template' => '0',
] );
evoro_log( 'Header layout: logo left, search centre, buttons right' );

/* ---------- Remove the old Elementor top bar (Evoro's own template only) ---------- */
foreach ( get_posts( [ 'post_type' => 'elementor_library', 'title' => 'Evoro Top Bar', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ] ) as $id ) {
	if ( get_post_meta( $id, '_evoro_managed', true ) ) {
		wp_delete_post( $id, true );
		evoro_log( "Deleted Evoro Top Bar template {$id}" );
	}
}

/* ---------- Message bar text: store the defaults so the client sees them in the Customizer ---------- */
if ( null === get_theme_mod( EVORO_MESSAGES_MOD, null ) ) {
	set_theme_mod( EVORO_MESSAGES_MOD, evoro_default_header_messages() );
	evoro_log( 'Header messages: defaults stored' );
}

evoro_mark_applied( 'setup-header' );
evoro_log( 'Done' );
