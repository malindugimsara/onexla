<?php
/**
 * ONEXLA Lightweight Full-Page HTML Cache (WordPress advanced-cache.php drop-in).
 * Serves public catalog/content pages in ~10-20ms without booting WordPress/WooCommerce/Elementor.
 * Automatically bypassed for logged-in users, active carts, checkout, cart, account, contact form, and query URLs.
 */

if ( ! defined( 'ABSPATH' ) || ! defined( 'WP_CONTENT_DIR' ) ) {
	return;
}

if ( PHP_SAPI === 'cli' || ( $_SERVER['REQUEST_METHOD'] ?? '' ) !== 'GET' ) {
	return;
}

if ( ! empty( $_SERVER['QUERY_STRING'] ) ) {
	return;
}

// Bypass for logged-in admins/users or visitors with items in their WooCommerce cart
foreach ( (array) $_COOKIE as $cname => $cval ) {
	if ( str_starts_with( (string) $cname, 'wordpress_logged_in_' ) ) {
		return;
	}
	if ( 'woocommerce_items_in_cart' === $cname && ! empty( $cval ) ) {
		return;
	}
	if ( 'woocommerce_cart_hash' === $cname && ! empty( $cval ) ) {
		return;
	}
	if ( 'onexla_has_wishlist' === $cname && ! empty( $cval ) ) {
		return;
	}
}

$uri  = (string) ( $_SERVER['REQUEST_URI'] ?? '/' );
$path = strtolower( (string) parse_url( $uri, PHP_URL_PATH ) );

// Bypass dynamic & nonce-protected routes
foreach ( [ '/wp-admin', '/wp-login', '/wp-json', '/wp-cron', '/xmlrpc', '/cart', '/checkout', '/my-account', '/order-tracking', '/wishlist', '/contact', '/feed' ] as $skip ) {
	if ( str_contains( $path, $skip ) ) {
		return;
	}
}

$host      = strtolower( (string) ( $_SERVER['HTTP_HOST'] ?? 'localhost' ) );
$cache_dir = WP_CONTENT_DIR . '/cache/onexla-pages/';
$cache_key = md5( $host . '|' . $path );
$file      = $cache_dir . $cache_key . '.html';
$ttl       = 3600; // 1 hour

// Serve cached HTML immediately if fresh
if ( is_file( $file ) && ( time() - (int) filemtime( $file ) ) < $ttl ) {
	$content = @file_get_contents( $file );
	if ( false !== $content && '' !== $content ) {
		header( 'Content-Type: text/html; charset=UTF-8' );
		header( 'X-ONEXLA-Cache: HIT' );
		echo $content; // phpcs:ignore WordPress.Security.EscapeOutput -- cached full HTML response
		exit;
	}
}

// Cache miss: buffer the output and store cleanly on shutdown if HTTP 200 HTML
header( 'X-ONEXLA-Cache: MISS' );
ob_start( function ( string $buffer ) use ( $cache_dir, $file ): string {
	$code = http_response_code();
	if ( 200 !== $code && false !== $code ) {
		return $buffer;
	}
	if ( strlen( $buffer ) < 500 || ! str_contains( $buffer, '</html>' ) ) {
		return $buffer;
	}
	if ( str_contains( $buffer, 'PHP Fatal error' ) || str_contains( $buffer, 'PHP Warning:' ) ) {
		return $buffer;
	}
	// Do not cache if a login or cart cookie was set during this request
	foreach ( headers_list() as $h ) {
		if ( stripos( $h, 'Set-Cookie:' ) === 0 && ( str_contains( $h, 'wordpress_logged_in_' ) || str_contains( $h, 'woocommerce_items_in_cart=1' ) ) ) {
			return $buffer;
		}
	}
	if ( ! is_dir( $cache_dir ) ) {
		@mkdir( $cache_dir, 0755, true );
	}
	$tmp = $file . '.' . uniqid( '', true ) . '.tmp';
	if ( false !== @file_put_contents( $tmp, $buffer . "\n<!-- Cached by ONEXLA Page Cache -->", LOCK_EX ) ) {
		@rename( $tmp, $file );
	}
	return $buffer;
} );
