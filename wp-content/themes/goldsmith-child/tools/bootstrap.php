<?php
/**
 * Shared bootstrap for the CLI setup scripts in tools/.
 * Usage: require __DIR__ . '/bootstrap.php'; evoro_tool_boot();
 */

function evoro_tool_boot(): void {
	if ( PHP_SAPI !== 'cli' ) {
		exit( 1 );
	}
	$_SERVER['HTTP_HOST']   = 'localhost';
	$_SERVER['REQUEST_URI'] = '/evoro/';
	$_SERVER['SERVER_NAME'] = 'localhost';
	require_once dirname( __DIR__, 4 ) . '/wp-load.php';

	if ( false === strpos( home_url(), 'localhost' ) ) {
		fwrite( STDERR, "Refusing to run: home_url() is not localhost (" . home_url() . ")\n" );
		exit( 1 );
	}
	wp_set_current_user( 1 );
}

function evoro_log( string $msg ): void {
	fwrite( STDOUT, $msg . "\n" );
}

/** Merge values into Goldsmith's Redux option array. */
function evoro_set_goldsmith( array $values ): void {
	$opt = get_option( 'goldsmith', [] );
	update_option( 'goldsmith', array_merge( is_array( $opt ) ? $opt : [], $values ) );
}

/** True when the script was called with the given flag, e.g. --force. */
function evoro_has_arg( string $flag ): bool {
	return in_array( $flag, $GLOBALS['argv'] ?? [], true );
}

/**
 * The local database becomes the live site, so each setup script applies once. Later runs change
 * nothing (keeping the client's edits) unless called with --force, which re-applies Evoro's settings
 * and overwrites Evoro's own documents.
 */
function evoro_apply_once( string $script ): void {
	if ( get_option( "evoro_applied_{$script}" ) && ! evoro_has_arg( '--force' ) ) {
		evoro_log( "{$script}: already applied on " . get_option( "evoro_applied_{$script}" ) . ', nothing changed. Use --force to re-apply (overwrites Evoro settings and documents).' );
		exit( 0 );
	}
}

function evoro_mark_applied( string $script ): void {
	update_option( "evoro_applied_{$script}", gmdate( 'Y-m-d H:i' ) . ' UTC', false );
}

/** Menu helpers shared by setup-theme.php and setup-header.php. */
function evoro_menu_add( int $menu_id, array $args, int $parent = 0 ): int {
	return (int) wp_update_nav_menu_item( $menu_id, 0, array_merge( [ 'menu-item-status' => 'publish', 'menu-item-parent-id' => $parent ], $args ) );
}
function evoro_menu_cat( int $menu_id, string $slug, int $parent = 0, string $title = '' ): int {
	$term = get_term_by( 'slug', $slug, 'product_cat' );
	return evoro_menu_add( $menu_id, [ 'menu-item-type' => 'taxonomy', 'menu-item-object' => 'product_cat', 'menu-item-object-id' => $term->term_id, 'menu-item-title' => $title ?: $term->name ], $parent );
}
