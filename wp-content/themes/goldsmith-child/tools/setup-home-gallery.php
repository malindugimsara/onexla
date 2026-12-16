<?php
/**
 * Homepage gallery panels: the gallery needs 4 to 6 photos, so empty pickers 3 and 4 get sample photos.
 * Filled pickers are left alone. Applies once; --force re-applies (still only fills empty pickers).
 * Run: php tools/setup-home-gallery.php   (from the child theme folder)
 */
require __DIR__ . '/bootstrap.php';
evoro_tool_boot();
evoro_apply_once( 'home-gallery' );
require_once __DIR__ . '/lib/elementor.php';
require_once __DIR__ . '/lib/homepage.php';

evoro_log( 'Gallery pickers filled: ' . evoro_seed_gallery_panels() );
evoro_mark_applied( 'home-gallery' );
evoro_log( 'Done' );
