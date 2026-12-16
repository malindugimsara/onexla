<?php
/**
 * Evoro's real contact details (tools/lib/contact-details.php) and the payment logos: rebuilds only the
 * "Evoro Footer" template and the Contact page from their builders. Both were unedited in Elementor since
 * setup-elementor built them (checked 2026-11-25). Applies once; --force re-applies (overwrites edits to
 * those two documents).
 * Run: php tools/setup-contact.php   (from the child theme folder)
 */
require __DIR__ . '/bootstrap.php';
evoro_tool_boot();
evoro_apply_once( 'setup-contact' );
require_once __DIR__ . '/lib/elementor.php';
require_once __DIR__ . '/lib/homepage.php';
require_once __DIR__ . '/lib/footer.php';
require_once __DIR__ . '/lib/pages.php';

evoro_log( 'Footer: ' . evoro_build_footer() );
evoro_build_contact_page();

if ( class_exists( '\Elementor\Plugin' ) ) {
	\Elementor\Plugin::$instance->files_manager->clear_cache();
	evoro_log( 'Elementor CSS cache cleared' );
}

evoro_mark_applied( 'setup-contact' );
evoro_log( 'Done' );
