<?php
/**
 * Homepage pop-ups (inc/home-popups.php): sample ads. Imports the images in sources/popups/ (ab5.jpg, ab4.webp) into
 * the Media Library once and puts them in pop-up slots 1 and 2 (linked to Women and Men), only where a slot is empty,
 * so images chosen in Customize → Homepage pop-ups are never replaced. Running it again changes nothing.
 * Run: php tools/setup-home-popups.php   (from the child theme folder)
 */
require __DIR__ . '/bootstrap.php';
evoro_tool_boot();
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

$dir     = dirname( __DIR__, 4 ) . '/sources/popups';
$samples = [ 1 => [ 'ab5.jpg', '/product-category/women/' ], 2 => [ 'ab4.webp', '/product-category/men/' ] ];

foreach ( $samples as $slot => [ $file, $link ] ) {
	$mod = 'evoro_popup_' . $slot . '_image';
	if ( absint( get_theme_mod( $mod, 0 ) ) ) {
		evoro_log( "Slot {$slot}: already has an image, left as it is" );
		continue;
	}
	$path = $dir . '/' . $file;
	if ( ! file_exists( $path ) ) {
		evoro_log( "Slot {$slot}: {$path} not found" );
		continue;
	}
	// Reuse an earlier import of the same file
	$found = get_posts( [ 'post_type' => 'attachment', 'post_status' => 'inherit', 'numberposts' => 1, 'fields' => 'ids', 'meta_query' => [ [ 'key' => '_evoro_popup_sample', 'value' => $file ] ] ] );
	$id    = $found ? (int) $found[0] : 0;
	if ( ! $id ) {
		$tmp = wp_tempnam( $file );
		copy( $path, $tmp );
		$id = media_handle_sideload( [ 'name' => 'evoro-popup-' . $file, 'tmp_name' => $tmp ], 0, 'Evoro pop-up sample ' . $slot );
		if ( is_wp_error( $id ) ) {
			@unlink( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			evoro_log( "Slot {$slot}: import failed: " . $id->get_error_message() );
			continue;
		}
		update_post_meta( $id, '_evoro_popup_sample', $file );
		update_post_meta( $id, '_wp_attachment_image_alt', 1 === $slot ? 'Women\'s collection' : 'Men\'s collection' );
	}
	set_theme_mod( $mod, $id );
	if ( '' === (string) get_theme_mod( 'evoro_popup_' . $slot . '_link', '' ) ) {
		set_theme_mod( 'evoro_popup_' . $slot . '_link', $link );
	}
	evoro_log( "Slot {$slot}: {$file} (attachment {$id}), links to {$link}" );
}
evoro_log( 'Done' );
