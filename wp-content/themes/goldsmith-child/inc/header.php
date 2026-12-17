<?php
/**
 * Evoro header (two rows, Chenara Dodge structure): a rotating message bar above Goldsmith's header,
 * a product search box in its centre slot, and Goldsmith's header menu as a second row inside it.
 * Design: docs/superpowers/specs/2026-11-19-evoro-header-v3-design.md.
 *
 * The client edits the messages in Appearance → Customize → Evoro header, and the menu in
 * Appearance → Menus ("Evoro Header Menu", which is also the phone side menu).
 */

/* ---------------------------------------------------------------------------------------------
 * Message bar
 * ------------------------------------------------------------------------------------------- */

const EVORO_MESSAGES_MOD = 'evoro_header_messages';

/**
 * One message per line; an optional link goes after the last "|".
 * A link is kept only if it is http(s) or root-relative; otherwise the text shows without a link.
 *
 * @return array<int, array{text: string, url: string}>
 */
function evoro_parse_header_messages( string $raw ): array {
	$messages = [];
	foreach ( preg_split( '/\r\n|\r|\n/', $raw ) as $line ) {
		$line = trim( $line );
		if ( '' === $line ) {
			continue;
		}
		$text = $line;
		$url  = '';
		$bar  = strrpos( $line, '|' );
		if ( false !== $bar ) {
			$text      = trim( substr( $line, 0, $bar ) );
			$candidate = trim( substr( $line, $bar + 1 ) );
			if ( preg_match( '#^(https?://|/)#i', $candidate ) && '' !== esc_url_raw( $candidate ) ) {
				$url = $candidate;
			}
		}
		if ( '' === $text ) {
			continue;
		}
		$messages[] = [ 'text' => $text, 'url' => $url ];
	}
	return $messages;
}

/** The starting messages (also the Customizer default). Links are site paths; see evoro_resolve_site_link(). */
function evoro_default_header_messages(): string {
	return implode( "\n", [
		'HETXA ERP System — Cloud & On-Premise Business Management | /product-category/hetxa-erp/',
		'Island-Wide POS Hardware Delivery & On-Site Setup | /shop/',
		'Book a Free Live Demo of HETXA ERP Today | /contact/#demo',
	] );
}

/**
 * A site path ("/offers/") becomes a full link to this site when printed, so stored links keep working
 * when the site moves from localhost/evoro to the live domain. Anything else is returned unchanged.
 */
function evoro_resolve_site_link( string $url ): string {
	return preg_match( '#^/(?!/)#', $url ) ? home_url( $url ) : $url;
}

/** @return array<int, array{text: string, url: string}> */
function evoro_header_messages(): array {
	return evoro_parse_header_messages( (string) get_theme_mod( EVORO_MESSAGES_MOD, evoro_default_header_messages() ) );
}

/** @param array<int, array{text: string, url: string}> $messages */
function evoro_message_bar_html( array $messages ): string {
	if ( ! $messages ) {
		return '';
	}
	$many  = count( $messages ) > 1;
	$items = '';
	foreach ( array_values( $messages ) as $i => $m ) {
		$text   = esc_html( $m['text'] );
		$inner  = '' !== $m['url'] ? '<a href="' . esc_url( evoro_resolve_site_link( $m['url'] ) ) . '">' . $text . '</a>' : $text;
		$class  = 'evoro-msgbar__item' . ( 0 === $i ? ' is-active' : '' );
		$items .= '<p class="' . $class . '">' . $inner . '</p>';
	}
	$prev = $many ? '<button type="button" class="evoro-msgbar__prev" aria-label="Previous message">&lsaquo;</button>' : '';
	$next = $many ? '<button type="button" class="evoro-msgbar__next" aria-label="Next message">&rsaquo;</button>' : '';
	return '<div class="evoro-msgbar" role="region" aria-label="Announcements" data-interval="5000">'
		. $prev . '<div class="evoro-msgbar__track" aria-live="off">' . $items . '</div>' . $next
		. '</div>';
}

/** Above Goldsmith's header (desktop and phones); disabled per user request. */
function evoro_print_message_bar(): void {
	$messages = evoro_header_messages();
	if ( count( $messages ) > 1 ) {
		$file = get_stylesheet_directory() . '/assets/js/message-bar.js';
		wp_enqueue_script( 'evoro-message-bar', get_stylesheet_directory_uri() . '/assets/js/message-bar.js', [], (string) filemtime( $file ), true );
	}
	echo evoro_message_bar_html( $messages ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in evoro_message_bar_html()
}

function evoro_header_customizer( WP_Customize_Manager $wp_customize ): void {
	$wp_customize->add_section( 'evoro_header', [
		'title'    => 'ONEXLA header',
		'priority' => 30,
	] );
	$wp_customize->add_setting( EVORO_MESSAGES_MOD, [
		'type'              => 'theme_mod',
		'default'           => evoro_default_header_messages(),
		'sanitize_callback' => 'sanitize_textarea_field',
		'transport'         => 'refresh',
	] );
	$wp_customize->add_control( EVORO_MESSAGES_MOD, [
		'section'     => 'evoro_header',
		'type'        => 'textarea',
		'label'       => 'Header messages',
		'description' => 'One message per line. To add a link, put | and the link after the text, e.g. Island-wide delivery | /faq/#delivery',
	] );
}
add_action( 'customize_register', 'evoro_header_customizer' );

/* ---------------------------------------------------------------------------------------------
 * Row 1: product search in Goldsmith's centre slot
 * ------------------------------------------------------------------------------------------- */

function evoro_header_search_html(): string {
	return '<form role="search" method="get" class="evoro-search" action="' . esc_url( home_url( '/' ) ) . '">'
		. '<label class="screen-reader-text" for="evoro-search-q">Search products</label>'
		. '<input type="search" id="evoro-search-q" class="evoro-search__input" name="s" value="' . esc_attr( get_search_query( false ) ) . '" placeholder="Search HETXA ERP, POS terminals, printers, scanners…">'
		. '<input type="hidden" name="post_type" value="product">'
		. '<button type="submit" class="evoro-search__btn" aria-label="Search">' . ( function_exists( 'goldsmith_svg_lists' ) ? goldsmith_svg_lists( 'search', 'goldsmith-svg-icon' ) : '' ) . '</button>'
		. '</form>';
}

/** Goldsmith prints the centre slot only when it has an item: give an empty centre our search box. */
function evoro_header_layouts_with_search( $layouts ) {
	if ( is_array( $layouts ) && ! array_diff( array_keys( (array) ( $layouts['center'] ?? [] ) ), [ 'placebo' ] ) ) {
		$layouts['center'] = [ 'evoro-search' => 'Search box' ];
	}
	return $layouts;
}
add_filter( 'goldsmith_header_layouts', 'evoro_header_layouts_with_search' );

function evoro_print_header_search(): void {
	echo evoro_header_search_html(); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in evoro_header_search_html()
}
add_action( 'goldsmith_theme_header_center', 'evoro_print_header_search' );

/* ---------------------------------------------------------------------------------------------
 * Row 2: Goldsmith's header menu (with its dropdowns), below row 1 inside <header>
 * ------------------------------------------------------------------------------------------- */

/** The header menu as row 2, or '' when no menu (or an empty one) is assigned, so there is never an empty row. */
function evoro_main_nav_html(): string {
	$menu_id = (int) ( get_nav_menu_locations()['header_menu'] ?? 0 );
	if ( ! $menu_id || ! wp_get_nav_menu_items( $menu_id ) || ! class_exists( 'Goldsmith_Header' ) ) {
		return '';
	}
	Goldsmith_Header::$location = 'header_menu';
	Goldsmith_Header::$menu     = '';
	ob_start();
	Goldsmith_Header::header_menu();
	return '<nav class="evoro-mainnav" aria-label="Main menu">' . trim( (string) ob_get_clean() ) . '</nav>';
}

/** Insert $insert before the last $needle in $html; append it when $needle is missing. */
function evoro_inject_before_last( string $html, string $needle, string $insert ): string {
	$pos = strrpos( $html, $needle );
	if ( false === $pos ) {
		return $html . $insert;
	}
	return substr( $html, 0, $pos ) . $insert . substr( $html, $pos );
}

/**
 * Goldsmith prints the desktop header (goldsmith_theme_header_layouts) at priority 10. Buffer it and put
 * the menu row before </header>, so the row is part of the sticky header.
 */
function evoro_header_buffer_start(): void {
	ob_start();
	$GLOBALS['evoro_header_buffering'] = ( $GLOBALS['evoro_header_buffering'] ?? 0 ) + 1;
}

function evoro_header_buffer_end( string $needle ): void {
	if ( empty( $GLOBALS['evoro_header_buffering'] ) || ob_get_level() < 1 ) {
		return;
	}
	$GLOBALS['evoro_header_buffering']--;
	$html = (string) ob_get_clean();
	echo evoro_inject_before_last( $html, $needle, evoro_main_nav_html() ); // phpcs:ignore WordPress.Security.EscapeOutput -- Goldsmith markup + wp_nav_menu()
}

/** Keeps Goldsmith's header spacer as tall as the (taller, two-row) header; see assets/js/header.js. */
function evoro_enqueue_header_script(): void {
	$file = get_stylesheet_directory() . '/assets/js/header.js';
	wp_enqueue_script( 'evoro-header', get_stylesheet_directory_uri() . '/assets/js/header.js', [], (string) filemtime( $file ), true );
}
add_action( 'wp_enqueue_scripts', 'evoro_enqueue_header_script' );

add_action( 'goldsmith_theme_header_layouts', 'evoro_header_buffer_start', 9 );
add_action( 'goldsmith_theme_header_layouts', fn() => evoro_header_buffer_end( '</header>' ), 11 );

/* ---------------------------------------------------------------------------------------------
 * Offer tags: each running offer as a navy tag right after the Offers pill (desktop menu and phone menu)
 * ------------------------------------------------------------------------------------------- */

const EVORO_MENU_OFFER_TAGS_MAX = 3;

/** The tags' <li> items: current offers in their slider order, by short name (else title), at most 3. */
function evoro_menu_offer_tags_html(): string {
	if ( ! function_exists( 'evoro_current_offers' ) ) {
		return '';
	}
	$out = '';
	foreach ( array_slice( evoro_current_offers(), 0, EVORO_MENU_OFFER_TAGS_MAX ) as $offer ) {
		$name = '' !== trim( $offer['short_name'] ) ? trim( $offer['short_name'] ) : wp_strip_all_tags( $offer['title'] );
		if ( '' === $name ) {
			continue;
		}
		$current = is_singular( EVORO_OFFER_TYPE ) && get_queried_object_id() === $offer['id'];
		$out    .= '<li class="evoro-menu-pill evoro-menu-offer-tag menu-item' . ( $current ? ' current-menu-item' : '' ) . '">'
			. '<a href="' . esc_url( $offer['url'] ) . '" title="' . esc_attr( wp_strip_all_tags( $offer['title'] ) ) . '"' . ( $current ? ' aria-current="page"' : '' ) . '>'
			. '<span class="evoro-menu-offer-tag__text">' . esc_html( $name ) . '</span></a></li>';
	}
	return $out;
}

/** Puts the tags after the Offers pill's </li> (at the end of the menu when there is no Offers pill). */
function evoro_menu_add_offer_tags( string $items, $args ): string {
	if ( ! in_array( $args->theme_location ?? '', [ 'header_menu', 'sidebar_menu' ], true ) ) { // desktop menu, phone slide-out menu
		return $items;
	}
	$tags = evoro_menu_offer_tags_html();
	if ( '' === $tags ) {
		return $items;
	}
	$pill = strpos( $items, 'evoro-menu-offers' );
	$end  = false !== $pill ? strpos( $items, '</li>', $pill ) : false;
	return false === $end ? $items . $tags : substr( $items, 0, $end + 5 ) . $tags . substr( $items, $end + 5 );
}
add_filter( 'wp_nav_menu_items', 'evoro_menu_add_offer_tags', 10, 2 );
