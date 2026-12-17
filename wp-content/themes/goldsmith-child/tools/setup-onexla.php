<?php
/**
 * Complete ONEXLA WordPress / WooCommerce / Elementor rebrand & provisioning script.
 * Safe to run repeatedly via PHP CLI:
 *   C:\xampp\php\php.exe wp-content/themes/goldsmith-child/tools/setup-onexla.php
 */

declare( strict_types=1 );

if ( PHP_SAPI !== 'cli' ) {
	exit( "CLI only.\n" );
}

require __DIR__ . '/bootstrap.php';
evoro_tool_boot();

require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once __DIR__ . '/lib/elementor.php';
require_once __DIR__ . '/lib/contact-details.php';

$asset_dir = get_stylesheet_directory() . '/assets/img/onexla';

/* =============================================================================================
 * 1. Process transparent light & dark ONEXLA logo PNGs from uploaded logo JPG
 * =========================================================================================== */
function onexla_generate_logo_variants( string $dir ): void {
	$src_path = $dir . '/onexla-logo-full.jpg';
	if ( ! file_exists( $src_path ) ) {
		evoro_log( "Missing source logo: {$src_path}" );
		return;
	}
	$src = imagecreatefromjpeg( $src_path );
	$w   = imagesx( $src );
	$h   = imagesy( $src );

	$light = imagecreatetruecolor( $w, $h );
	imagealphablending( $light, false );
	imagesavealpha( $light, true );
	imagefill( $light, 0, 0, imagecolorallocatealpha( $light, 0, 0, 0, 127 ) );

	$dark = imagecreatetruecolor( $w, $h );
	imagealphablending( $dark, false );
	imagesavealpha( $dark, true );
	imagefill( $dark, 0, 0, imagecolorallocatealpha( $dark, 0, 0, 0, 127 ) );

	for ( $y = 0; $y < $h; $y++ ) {
		for ( $x = 0; $x < $w; $x++ ) {
			$rgb = imagecolorat( $src, $x, $y );
			$r   = ( $rgb >> 16 ) & 0xFF;
			$g   = ( $rgb >> 8 ) & 0xFF;
			$b   = $rgb & 0xFF;
			if ( $r > 240 && $g > 240 && $b > 240 ) {
				continue;
			}
			$alpha = 0;
			if ( $r > 205 && $g > 205 && $b > 205 ) {
				$minc  = min( $r, $g, $b );
				$alpha = max( 0, min( 127, (int) round( ( $minc - 205 ) / 35 * 127 ) ) );
			}
			imagesetpixel( $light, $x, $y, imagecolorallocatealpha( $light, $r, $g, $b, $alpha ) );

			$is_green = ( $g - $r > 20 ) && ( $g > $b );
			if ( $is_green ) {
				$nr = min( 255, $r + 24 );
				$ng = min( 255, $g + 38 );
				$nb = min( 255, $b + 22 );
				imagesetpixel( $dark, $x, $y, imagecolorallocatealpha( $dark, $nr, $ng, $nb, $alpha ) );
			} else {
				$lum    = (int) round( 0.299 * $r + 0.587 * $g + 0.114 * $b );
				$dalpha = max( 0, min( 127, (int) round( ( $lum / 245 ) * 127 ) ) );
				imagesetpixel( $dark, $x, $y, imagecolorallocatealpha( $dark, 255, 255, 255, $dalpha ) );
			}
		}
	}

	$light_c = imagecropauto( $light, IMG_CROP_TRANSPARENT ) ?: $light;
	$dark_c  = imagecropauto( $dark, IMG_CROP_TRANSPARENT ) ?: $dark;

	// Scale down cleanly to sharp 2x header height (110px tall) for crisp display
	$resize = function ( $img, int $target_h ) {
		$iw = imagesx( $img );
		$ih = imagesy( $img );
		if ( $ih <= $target_h ) {
			return $img;
		}
		$nw  = (int) round( $iw * $target_h / $ih );
		$out = imagecreatetruecolor( $nw, $target_h );
		imagealphablending( $out, false );
		imagesavealpha( $out, true );
		imagefill( $out, 0, 0, imagecolorallocatealpha( $out, 0, 0, 0, 127 ) );
		imagecopyresampled( $out, $img, 0, 0, 0, 0, $nw, $target_h, $iw, $ih );
		return $out;
	};

	imagepng( $resize( $light_c, 110 ), $dir . '/onexla-logo-light.png', 9 );
	imagepng( $resize( $dark_c, 110 ), $dir . '/onexla-logo-dark.png', 9 );
	evoro_log( 'Generated transparent light and dark ONEXLA logo PNGs' );
}
onexla_generate_logo_variants( $asset_dir );

/* =============================================================================================
 * 2. Import ONEXLA visuals into WordPress Media Library (idempotent by post_title)
 * =========================================================================================== */
function onexla_import_media( string $src_file, string $title, string $alt = '' ): int {
	$existing = get_posts( [
		'post_type'      => 'attachment',
		'title'          => $title,
		'post_status'    => 'inherit',
		'posts_per_page' => 1,
		'fields'         => 'ids',
	] );
	if ( $existing ) {
		return (int) $existing[0];
	}
	if ( ! file_exists( $src_file ) ) {
		evoro_log( "WARNING: missing asset {$src_file}" );
		return 0;
	}
	$upload = wp_upload_dir();
	$ext    = strtolower( pathinfo( $src_file, PATHINFO_EXTENSION ) );
	$mime   = 'png' === $ext ? 'image/png' : ( 'webp' === $ext ? 'image/webp' : 'image/jpeg' );
	$dest   = trailingslashit( $upload['path'] ) . sanitize_file_name( $title . '.' . $ext );
	copy( $src_file, $dest );

	$id = (int) wp_insert_attachment( [
		'post_title'     => $title,
		'post_mime_type' => $mime,
		'post_status'    => 'inherit',
	], $dest );
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $dest ) );
	if ( '' !== $alt ) {
		update_post_meta( $id, '_wp_attachment_image_alt', $alt );
	}
	evoro_log( "Imported media {$title} => #{$id}" );
	return $id;
}

$media = [
	'logo_light'       => onexla_import_media( "$asset_dir/onexla-logo-light.png", 'onexla-logo-light', 'ONEXLA — Solutions for Next-Gen Success' ),
	'logo_dark'        => onexla_import_media( "$asset_dir/onexla-logo-dark.png", 'onexla-logo-dark', 'ONEXLA — Solutions for Next-Gen Success' ),
	'icon'             => onexla_import_media( "$asset_dir/onexla-icon.png", 'onexla-site-icon', 'ONEXLA Emblem' ),
	'hero'             => onexla_import_media( "$asset_dir/hero-hetxa-pos.jpg", 'onexla-hero-hetxa-pos', 'HETXA ERP Dashboard and ONEXLA Dual-Screen POS Hardware' ),
	'dept_erp'         => onexla_import_media( "$asset_dir/dept-hetxa-erp.jpg", 'onexla-dept-hetxa-erp', 'HETXA ERP Cloud System' ),
	'dept_terminals'   => onexla_import_media( "$asset_dir/dept-pos-terminals.jpg", 'onexla-dept-pos-terminals', 'ONEXLA Touchscreen POS Terminals' ),
	'dept_peripherals' => onexla_import_media( "$asset_dir/dept-pos-accessories.jpg", 'onexla-dept-pos-peripherals', 'ONEXLA POS Printers, Scanners and Cash Drawers' ),
	'prod_erp'         => onexla_import_media( "$asset_dir/prod-hetxa-erp.jpg", 'onexla-prod-hetxa-erp', 'HETXA ERP System Software Suite' ),
	'prod_bundle'      => onexla_import_media( "$asset_dir/prod-pos-bundle.jpg", 'onexla-prod-pos-bundle', 'ONEXLA Complete POS Hardware and HETXA ERP Bundle' ),
	'prod_dual'        => onexla_import_media( "$asset_dir/prod-pos-dual.jpg", 'onexla-prod-pos-dual', 'ONEXLA X15 Pro Dual-Screen Touchscreen POS Terminal' ),
	'prod_handheld'    => onexla_import_media( "$asset_dir/prod-pos-handheld.jpg", 'onexla-prod-pos-handheld', 'ONEXLA M6 Smart Handheld Android POS Terminal' ),
	'prod_printer'     => onexla_import_media( "$asset_dir/prod-thermal-printer.jpg", 'onexla-prod-thermal-printer', 'ONEXLA TP-80 High-Speed Thermal Receipt Printer' ),
	'prod_scanner'     => onexla_import_media( "$asset_dir/prod-barcode-scanner.jpg", 'onexla-prod-barcode-scanner', 'ONEXLA BS-2D Wireless QR and Barcode Scanner' ),
	'prod_drawer'      => onexla_import_media( "$asset_dir/prod-cash-drawer.jpg", 'onexla-prod-cash-drawer', 'ONEXLA CD-410 Heavy-Duty 5-Bill Metal Cash Drawer' ),
	'prod_label'       => onexla_import_media( "$asset_dir/prod-label-printer.jpg", 'onexla-prod-label-printer', 'ONEXLA LP-420 Direct Thermal Barcode Label Printer' ),
];

/* =============================================================================================
 * 3. Site Identity, Redux Options, Elementor Kit & Customizer Theme Mods
 * =========================================================================================== */
update_option( 'blogname', 'ONEXLA' );
update_option( 'blogdescription', 'Solutions for Next-Gen Success — HETXA ERP & POS Hardware' );
if ( $media['icon'] ) {
	update_option( 'site_icon', $media['icon'] );
}
update_option( 'onexla_hero_image_id', $media['hero'], false );

$logo_meta = wp_get_attachment_metadata( $media['logo_light'] );
$logo_arr  = [
	'url'       => wp_get_attachment_url( $media['logo_light'] ),
	'id'        => (string) $media['logo_light'],
	'height'    => (string) ( $logo_meta['height'] ?? '110' ),
	'width'     => (string) ( $logo_meta['width'] ?? '' ),
	'thumbnail' => wp_get_attachment_url( $media['logo_light'] ),
];

evoro_set_goldsmith( [
	'theme_clr1'       => '#339967', // Accent Green
	'theme_clr2'       => '#008661', // Primary Green
	'theme_clr3'       => '#111111', // Deep Pitch Black
	'theme_clr4'       => '#333333', // Logo Charcoal
	'logo_visibility'  => '1',
	'logo_type'        => 'img',
	'img_logo'         => $logo_arr,
	'sticky_logo'      => $logo_arr,
	'mobile_logo'      => $logo_arr,
	'logo_size'              => '0',
	'footer_copyright'       => '<p>© 2026 ONEXLA. All rights reserved.</p>',
	'sidebar_menu_copyright' => '<p>© 2026 ONEXLA. Solutions for Next-Gen Success.</p>',
] );

// Update Elementor Global Kit colors & typography to ONEXLA official palette + Montserrat
function onexla_kit_set_montserrat( array $arr ): array {
	foreach ( $arr as $k => $v ) {
		if ( is_array( $v ) ) {
			$arr[ $k ] = onexla_kit_set_montserrat( $v );
		} elseif ( is_string( $k ) && str_ends_with( $k, '_font_family' ) && '' !== $v ) {
			$arr[ $k ] = 'Montserrat';
		}
	}
	return $arr;
}

$kit_id = (int) get_option( 'elementor_active_kit' );
if ( $kit_id ) {
	$kit = get_post_meta( $kit_id, '_elementor_page_settings', true );
	$kit = onexla_kit_set_montserrat( is_array( $kit ) ? $kit : [] );
	$kit['system_colors'] = [
		[ '_id' => 'primary',   'title' => 'ONEXLA Primary Green', 'color' => '#008661' ],
		[ '_id' => 'secondary', 'title' => 'Deep Pitch Black',     'color' => '#111111' ],
		[ '_id' => 'text',      'title' => 'Logo Charcoal',        'color' => '#333333' ],
		[ '_id' => 'accent',    'title' => 'ONEXLA Accent Green',  'color' => '#339967' ],
	];
	$kit['custom_colors'] = [
		[ '_id' => 'onexla_primary', 'title' => 'ONEXLA Primary Green', 'color' => '#008661' ],
		[ '_id' => 'onexla_accent',  'title' => 'ONEXLA Accent Green',  'color' => '#339967' ],
		[ '_id' => 'onexla_black',   'title' => 'Deep Pitch Black',     'color' => '#111111' ],
		[ '_id' => 'onexla_charcoal','title' => 'Logo Charcoal',        'color' => '#333333' ],
		[ '_id' => 'onexla_surface', 'title' => 'Soft Surface Gray',    'color' => '#F4F7F6' ],
		[ '_id' => 'onexla_white',   'title' => 'Pure White',           'color' => '#FFFFFF' ],
	];
	update_post_meta( $kit_id, '_elementor_page_settings', $kit );
	evoro_log( "Updated Elementor kit #{$kit_id} to ONEXLA palette & Montserrat" );
}

// Clear old Evoro Customizer mods & set ONEXLA header/department mods
set_theme_mod( EVORO_MESSAGES_MOD, evoro_default_header_messages() );
for ( $n = 1; $n <= 3; $n++ ) {
	remove_theme_mod( 'evoro_popup_' . $n . '_image' );
	remove_theme_mod( 'evoro_popup_' . $n . '_link' );
	remove_theme_mod( 'evoro_hero_slide_' . $n );
}
set_theme_mod( 'evoro_hero_slide_1', $media['hero'] );
set_theme_mod( 'evoro_dept_hetxa-erp_image', $media['dept_erp'] );
set_theme_mod( 'evoro_dept_hetxa-erp_line', 'Cloud & On-Premise Software' );
set_theme_mod( 'evoro_dept_pos-terminals_image', $media['dept_terminals'] );
set_theme_mod( 'evoro_dept_pos-terminals_line', 'Commercial Retail Hardware' );
set_theme_mod( 'evoro_dept_pos-peripherals_image', $media['dept_peripherals'] );
set_theme_mod( 'evoro_dept_pos-peripherals_line', 'Printers, Scanners & Drawers' );

/* =============================================================================================
 * 4. Replace WooCommerce Catalog: Remove Old Clothing Items & Create HETXA ERP + POS Catalog
 * =========================================================================================== */
// Delete old Evoro clothing products (anything without _onexla_managed)
$old_products = get_posts( [
	'post_type'      => [ 'product', 'product_variation' ],
	'post_status'    => 'any',
	'posts_per_page' => -1,
	'fields'         => 'ids',
] );
$deleted_prods = 0;
foreach ( $old_products as $pid ) {
	if ( ! get_post_meta( $pid, '_onexla_managed', true ) ) {
		wp_delete_post( (int) $pid, true );
		$deleted_prods++;
	}
}
// Delete old Evoro clothing offer posts
foreach ( get_posts( [ 'post_type' => 'evoro_offer', 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids' ] ) as $oid ) {
	wp_delete_post( (int) $oid, true );
}
evoro_log( "Removed {$deleted_prods} legacy Evoro products" );

// Remove old clothing categories
$old_cat_slugs = [ 'women', 'women-tops', 'women-dresses', 'women-skirts', 'women-pants', 'women-kurtas-sets', 'men', 'men-shirts', 'men-t-shirts', 'men-trousers', 'unisex' ];
foreach ( $old_cat_slugs as $slug ) {
	$t = get_term_by( 'slug', $slug, 'product_cat' );
	if ( $t instanceof WP_Term ) {
		wp_delete_term( $t->term_id, 'product_cat' );
	}
}

// Create ONEXLA product categories
function onexla_upsert_cat( string $slug, string $name, string $desc, int $thumb_id = 0, int $parent = 0 ): int {
	$term = get_term_by( 'slug', $slug, 'product_cat' );
	if ( $term instanceof WP_Term ) {
		wp_update_term( $term->term_id, 'product_cat', [ 'name' => $name, 'description' => $desc, 'parent' => $parent ] );
		$id = (int) $term->term_id;
	} else {
		$res = wp_insert_term( $name, 'product_cat', [ 'slug' => $slug, 'description' => $desc, 'parent' => $parent ] );
		if ( is_wp_error( $res ) ) {
			return 0;
		}
		$id = (int) $res['term_id'];
	}
	if ( $thumb_id ) {
		update_term_meta( $id, 'thumbnail_id', $thumb_id );
	}
	return $id;
}

$cats = [];
$cats['hetxa-erp']        = onexla_upsert_cat( 'hetxa-erp', 'HETXA ERP', 'Cloud & on-premise ERP software packages built for retail, hospitality & enterprise operations.', $media['prod_erp'] );
$cats['pos-terminals']    = onexla_upsert_cat( 'pos-terminals', 'POS Terminals', 'Commercial dual-screen touchscreen POS systems and handheld Android POS devices.', $media['prod_dual'] );
$cats['pos-peripherals']  = onexla_upsert_cat( 'pos-peripherals', 'POS Peripherals', 'High-speed thermal receipt printers, barcode scanners, label printers, and steel cash drawers.', $media['prod_printer'] );
$cats['receipt-printers'] = onexla_upsert_cat( 'receipt-printers', 'Receipt Printers', '80mm high-speed thermal receipt printers and direct thermal barcode label printers.', $media['prod_printer'], $cats['pos-peripherals'] );
$cats['barcode-scanners'] = onexla_upsert_cat( 'barcode-scanners', 'Barcode Scanners', 'Wireless and corded 1D/2D QR barcode scanners for fast retail checkout and warehouse stock takes.', $media['prod_scanner'], $cats['pos-peripherals'] );
$cats['cash-drawers']     = onexla_upsert_cat( 'cash-drawers', 'Cash Drawers', 'Heavy-duty steel POS cash drawers with RJ11 auto-kick triggers and 3-position locks.', $media['prod_drawer'], $cats['pos-peripherals'] );
$cats['pos-bundles']      = onexla_upsert_cat( 'pos-bundles', 'POS Bundles', 'Counter-ready all-in-one POS hardware kits pre-configured with HETXA ERP.', $media['prod_bundle'] );

// Upsert 10 ONEXLA HETXA ERP & POS Hardware Products
$catalog = [
	[
		'sku'      => 'ONX-HETXA-START',
		'name'     => 'HETXA ERP — Retail & POS Starter',
		'slug'     => 'hetxa-erp-retail-starter',
		'regular'  => '45000',
		'sale'     => '39500',
		'cats'     => [ $cats['hetxa-erp'] ],
		'img'      => $media['prod_erp'],
		'gallery'  => [ $media['hero'] ],
		'sales'    => 48,
		'stock'    => 99,
		'featured' => true,
		'short'    => 'Fast single-branch POS billing, inventory control, barcode printing, and daily sales reporting powered by HETXA ERP.',
		'desc'     => "<h3>Built for Single-Outlet Retail &amp; Minimarts</h3>\n<ul><li>Touchscreen POS billing with barcode scanner &amp; 80mm receipt printer support</li><li>Real-time stock tracking, low-stock alerts, and GRN entry</li><li>Daily shift closing, cash reconciliation, and profit summaries</li><li>Works seamlessly online and offline with automatic cloud backup</li><li>Includes remote onboarding, data import assistance &amp; 1-year technical support</li></ul>",
	],
	[
		'sku'      => 'ONX-HETXA-PRO',
		'name'     => 'HETXA ERP — Business Pro (Multi-Branch)',
		'slug'     => 'hetxa-erp-business-pro',
		'regular'  => '95000',
		'sale'     => '',
		'cats'     => [ $cats['hetxa-erp'] ],
		'img'      => $media['prod_erp'],
		'gallery'  => [ $media['prod_bundle'], $media['hero'] ],
		'sales'    => 64,
		'stock'    => 99,
		'featured' => true,
		'short'    => 'Complete multi-branch ERP with centralized cloud inventory, full accounting ledger, supplier payables, and customer loyalty CRM.',
		'desc'     => "<h3>Unified Multi-Branch Operations</h3>\n<ul><li>Manage up to 5 branches &amp; warehouses from one live executive dashboard</li><li>Full double-entry accounting: P&amp;L, Balance Sheet, Cashflow, VAT &amp; SSCL reports</li><li>Inter-branch stock transfers, purchase orders, and supplier credit tracking</li><li>Customer loyalty points, SMS/WhatsApp digital receipts &amp; promo rules</li><li>Role-based staff permissions, audit trails, and on-site/remote team training</li></ul>",
	],
	[
		'sku'      => 'ONX-HETXA-ENT',
		'name'     => 'HETXA ERP — Enterprise Cloud Suite',
		'slug'     => 'hetxa-erp-enterprise-suite',
		'regular'  => '185000',
		'sale'     => '',
		'cats'     => [ $cats['hetxa-erp'] ],
		'img'      => $media['prod_erp'],
		'gallery'  => [ $media['hero'] ],
		'sales'    => 22,
		'stock'    => 50,
		'featured' => false,
		'short'    => 'Unlimited branches, advanced warehousing, HR & payroll, WooCommerce sync, and dedicated SLA support for scaling enterprises.',
		'desc'     => "<h3>Enterprise-Grade Control Without Limits</h3>\n<ul><li>Unlimited retail outlets, warehouses, and concurrent POS counters</li><li>Integrated HR, attendance, shift rostering, and commission payroll</li><li>Real-time e-commerce sync and custom API / webhook integrations</li><li>Automated executive KPI dashboards and custom report builder</li><li>Dedicated account engineer, priority SLA &amp; on-site rollout across Sri Lanka</li></ul>",
	],
	[
		'sku'      => 'ONX-POS-X15PRO',
		'name'     => 'ONEXLA X15 Pro Dual-Screen POS Terminal',
		'slug'     => 'onexla-x15-pro-dual-screen-pos',
		'regular'  => '148000',
		'sale'     => '135000',
		'cats'     => [ $cats['pos-terminals'] ],
		'img'      => $media['prod_dual'],
		'gallery'  => [ $media['prod_bundle'] ],
		'sales'    => 56,
		'stock'    => 18,
		'featured' => true,
		'short'    => 'Commercial 15.6" Full HD capacitive touchscreen POS with 11.6" customer-facing display, Intel Core i5, 8GB RAM, and 256GB NVMe SSD.',
		'desc'     => "<h3>Key Hardware Specifications</h3>\n<ul><li><strong>Main Display:</strong> 15.6\" Full HD (1920×1080) 10-point capacitive touchscreen</li><li><strong>Customer Display:</strong> 11.6\" HD rear display for live cart totals &amp; QR payments</li><li><strong>Processor &amp; Memory:</strong> Intel Core i5 · 8GB DDR4 RAM · 256GB NVMe SSD</li><li><strong>Connectivity:</strong> 6× USB, Gigabit LAN, Dual-Band Wi-Fi, Bluetooth, RJ11, COM</li><li><strong>Chassis:</strong> Fanless matte-black die-cast aluminum stand (spill &amp; dust resistant)</li><li><strong>Warranty:</strong> 1-Year ONEXLA comprehensive hardware warranty</li></ul>",
	],
	[
		'sku'      => 'ONX-POS-M6',
		'name'     => 'ONEXLA M6 Smart Handheld Android POS',
		'slug'     => 'onexla-m6-handheld-android-pos',
		'regular'  => '54000',
		'sale'     => '',
		'cats'     => [ $cats['pos-terminals'] ],
		'img'      => $media['prod_handheld'],
		'gallery'  => [ $media['prod_dual'] ],
		'sales'    => 39,
		'stock'    => 24,
		'featured' => true,
		'short'    => 'All-in-one portable Android POS terminal with integrated 58mm high-speed thermal printer, 4G LTE, Wi-Fi, NFC, and 2D barcode camera.',
		'desc'     => "<h3>Mobile Billing for Cafes, Delivery &amp; Field Sales</h3>\n<ul><li><strong>Display:</strong> 6.0\" HD IPS anti-glare sunlight-readable touchscreen</li><li><strong>Built-in Printer:</strong> High-speed 58mm thermal receipt printer (80mm/s)</li><li><strong>Connectivity:</strong> 4G LTE SIM slot, Dual-Band Wi-Fi, Bluetooth 5.0, GPS &amp; NFC</li><li><strong>Battery:</strong> High-capacity 5000mAh all-day battery with USB-C fast charging</li><li><strong>Software Ready:</strong> Pre-tested with HETXA Mobile POS &amp; table-side ordering</li></ul>",
	],
	[
		'sku'      => 'ONX-BND-COUNTER',
		'name'     => 'ONEXLA Complete Counter POS + HETXA Bundle',
		'slug'     => 'onexla-complete-counter-pos-bundle',
		'regular'  => '198000',
		'sale'     => '179000',
		'cats'     => [ $cats['pos-bundles'], $cats['pos-terminals'] ],
		'img'      => $media['prod_bundle'],
		'gallery'  => [ $media['prod_dual'], $media['prod_printer'], $media['prod_scanner'], $media['prod_drawer'] ],
		'sales'    => 72,
		'stock'    => 12,
		'featured' => true,
		'short'    => 'Turnkey checkout kit: X15 Pro Dual-Screen POS + TP-80 Thermal Printer + BS-2D Wireless Scanner + CD-410 Cash Drawer + HETXA ERP Starter.',
		'desc'     => "<h3>Plug In and Start Selling in One Afternoon</h3>\n<ul><li>1× ONEXLA X15 Pro Dual-Screen Touchscreen POS Terminal</li><li>1× ONEXLA TP-80 80mm Auto-Cutter Thermal Receipt Printer</li><li>1× ONEXLA BS-2D Wireless QR &amp; Barcode Scanner with Dock</li><li>1× ONEXLA CD-410 Heavy-Duty 5-Bill Metal Cash Drawer</li><li>1× HETXA ERP Retail &amp; POS Starter License (pre-installed &amp; configured)</li><li>Includes 5× 80mm thermal rolls, free Colombo delivery &amp; setup training</li></ul>",
	],
	[
		'sku'      => 'ONX-PRT-TP80',
		'name'     => 'ONEXLA TP-80 High-Speed Thermal Receipt Printer',
		'slug'     => 'onexla-tp80-thermal-receipt-printer',
		'regular'  => '24500',
		'sale'     => '22000',
		'cats'     => [ $cats['receipt-printers'], $cats['pos-peripherals'] ],
		'img'      => $media['prod_printer'],
		'gallery'  => [ $media['prod_bundle'] ],
		'sales'    => 61,
		'stock'    => 35,
		'featured' => false,
		'short'    => 'Ultra-reliable 80mm thermal POS receipt printer with 260mm/s print speed, heavy-duty auto-cutter, USB + Ethernet LAN, and RJ11 cash drawer kick.',
		'desc'     => "<h3>Engineered for High-Volume Checkout &amp; Kitchens</h3>\n<ul><li><strong>Print Speed:</strong> 260mm/s direct thermal (zero ink or ribbon needed)</li><li><strong>Paper Width:</strong> Standard 80mm thermal rolls with drop-in easy loading</li><li><strong>Auto-Cutter:</strong> Rated for 1.5 million crisp cuts</li><li><strong>Interfaces:</strong> USB + LAN (Ethernet) + RJ11 Cash Drawer port (ESC/POS compatible)</li><li><strong>Warranty:</strong> 1-Year ONEXLA hardware replacement &amp; service warranty</li></ul>",
	],
	[
		'sku'      => 'ONX-PRT-LP420',
		'name'     => 'ONEXLA LP-420 Direct Thermal Barcode Label Printer',
		'slug'     => 'onexla-lp420-barcode-label-printer',
		'regular'  => '29500',
		'sale'     => '',
		'cats'     => [ $cats['receipt-printers'], $cats['pos-peripherals'] ],
		'img'      => $media['prod_label'],
		'gallery'  => [],
		'sales'    => 31,
		'stock'    => 20,
		'featured' => false,
		'short'    => 'Fast desktop direct thermal label printer for product barcodes, price tags, pharmacy labels, and courier waybills — native HETXA ERP integration.',
		'desc'     => "<h3>Crisp Barcodes &amp; Price Stickers On Demand</h3>\n<ul><li><strong>Print Width:</strong> Supports 20mm to 108mm adhesive labels &amp; shipping waybills</li><li><strong>Resolution:</strong> 203 DPI high-contrast barcodes &amp; QR codes</li><li><strong>Speed:</strong> Up to 152mm/s with automatic gap &amp; black-mark label calibration</li><li><strong>Software:</strong> Direct 1-click barcode printing from HETXA ERP inventory module</li></ul>",
	],
	[
		'sku'      => 'ONX-SCN-BS2D',
		'name'     => 'ONEXLA BS-2D Wireless QR & Barcode Scanner',
		'slug'     => 'onexla-bs2d-wireless-barcode-scanner',
		'regular'  => '16500',
		'sale'     => '',
		'cats'     => [ $cats['barcode-scanners'], $cats['pos-peripherals'] ],
		'img'      => $media['prod_scanner'],
		'gallery'  => [],
		'sales'    => 54,
		'stock'    => 40,
		'featured' => false,
		'short'    => 'Ergonomic 2.4GHz wireless 1D/2D/QR barcode scanner with sleek USB charging dock — scans damaged labels and smartphone screens effortlessly.',
		'desc'     => "<h3>Precision Scanning for Counters &amp; Warehouses</h3>\n<ul><li><strong>Decode Capability:</strong> All standard 1D barcodes, QR codes, DataMatrix &amp; PDF417</li><li><strong>Screen Scanning:</strong> Reads loyalty QR codes directly off customer smartphones</li><li><strong>Wireless Range:</strong> Up to 50m open range via 2.4GHz USB receiver cradle</li><li><strong>Battery Life:</strong> Up to 14 hours continuous scanning; drop-resistant up to 1.8m</li></ul>",
	],
	[
		'sku'      => 'ONX-DRW-CD410',
		'name'     => 'ONEXLA CD-410 Heavy-Duty 5-Bill Metal Cash Drawer',
		'slug'     => 'onexla-cd410-metal-cash-drawer',
		'regular'  => '15800',
		'sale'     => '',
		'cats'     => [ $cats['cash-drawers'], $cats['pos-peripherals'] ],
		'img'      => $media['prod_drawer'],
		'gallery'  => [],
		'sales'    => 42,
		'stock'    => 28,
		'featured' => false,
		'short'    => 'Reinforced matte-black steel POS cash drawer featuring 5 spring-loaded bill clips, 8 removable coin trays, 3-position lock, and RJ11 auto-open.',
		'desc'     => "<h3>Built for Daily Commercial Retail Use</h3>\n<ul><li><strong>Construction:</strong> Heavy-duty cold-rolled matte-black steel with ball-bearing rollers</li><li><strong>Layout:</strong> 5 Sri Lankan currency bill slots with stainless steel clips + 8 coin trays</li><li><strong>Trigger:</strong> 12V/24V RJ11 solenoid — opens automatically when receipt prints</li><li><strong>Security:</strong> 3-position key lock (Locked / Auto-Open / Manual Open) + front media slot</li></ul>",
	],
];

foreach ( $catalog as $item ) {
	$existing_id = wc_get_product_id_by_sku( $item['sku'] );
	$product     = $existing_id ? wc_get_product( $existing_id ) : new WC_Product_Simple();
	if ( ! $product ) {
		$product = new WC_Product_Simple();
	}
	$product->set_name( $item['name'] );
	$product->set_slug( $item['slug'] );
	$product->set_status( 'publish' );
	$product->set_catalog_visibility( 'visible' );
	$product->set_sku( $item['sku'] );
	$product->set_regular_price( $item['regular'] );
	$product->set_sale_price( $item['sale'] );
	$product->set_price( '' !== $item['sale'] ? $item['sale'] : $item['regular'] );
	$product->set_short_description( $item['short'] );
	$product->set_description( $item['desc'] );
	$product->set_category_ids( array_values( array_filter( $item['cats'] ) ) );
	$product->set_image_id( $item['img'] );
	$product->set_gallery_image_ids( array_values( array_filter( $item['gallery'] ) ) );
	$product->set_manage_stock( true );
	$product->set_stock_quantity( $item['stock'] );
	$product->set_stock_status( 'instock' );
	$product->set_featured( $item['featured'] );
	$pid = $product->save();
	update_post_meta( $pid, '_onexla_managed', '1' );
	update_post_meta( $pid, 'total_sales', $item['sales'] );
	evoro_log( "Upserted product #{$pid}: {$item['name']}" );
}

/* =============================================================================================
 * 5. Navigation Menu ("ONEXLA Header Menu")
 * =========================================================================================== */
function onexla_fresh_menu( string $name ): int {
	$menu    = wp_get_nav_menu_object( $name );
	$menu_id = $menu ? (int) $menu->term_id : (int) wp_create_nav_menu( $name );
	foreach ( wp_get_nav_menu_items( $menu_id ) ?: [] as $item ) {
		wp_delete_post( $item->ID, true );
	}
	return $menu_id;
}

$page_id = fn( string $title ): int => (int) ( get_posts( [ 'post_type' => 'page', 'title' => $title, 'numberposts' => 1, 'fields' => 'ids', 'post_status' => 'publish' ] )[0] ?? 0 );
$menu_id = onexla_fresh_menu( 'ONEXLA Header Menu' );

$front_id = $page_id( 'Home' ) ?: (int) get_option( 'page_on_front' );
evoro_menu_add( $menu_id, [ 'menu-item-type' => 'post_type', 'menu-item-object' => 'page', 'menu-item-object-id' => $front_id, 'menu-item-title' => 'Home' ] );
evoro_menu_cat( $menu_id, 'hetxa-erp', 0, 'HETXA ERP' );

$pos_parent = evoro_menu_cat( $menu_id, 'pos-terminals', 0, 'POS Devices' );
evoro_menu_cat( $menu_id, 'pos-terminals', $pos_parent, 'Touchscreen POS Terminals' );
evoro_menu_cat( $menu_id, 'receipt-printers', $pos_parent, 'Receipt & Label Printers' );
evoro_menu_cat( $menu_id, 'barcode-scanners', $pos_parent, 'Barcode Scanners' );
evoro_menu_cat( $menu_id, 'cash-drawers', $pos_parent, 'Cash Drawers' );
evoro_menu_cat( $menu_id, 'pos-bundles', $pos_parent, 'Complete POS Bundles' );

evoro_menu_add( $menu_id, [ 'menu-item-type' => 'post_type', 'menu-item-object' => 'page', 'menu-item-object-id' => wc_get_page_id( 'shop' ), 'menu-item-title' => 'Shop All' ] );
if ( $about_id = $page_id( 'About Us' ) ) {
	evoro_menu_add( $menu_id, [ 'menu-item-type' => 'post_type', 'menu-item-object' => 'page', 'menu-item-object-id' => $about_id, 'menu-item-title' => 'About Us' ] );
}
if ( $faq_id = $page_id( 'FAQ' ) ) {
	evoro_menu_add( $menu_id, [ 'menu-item-type' => 'post_type', 'menu-item-object' => 'page', 'menu-item-object-id' => $faq_id, 'menu-item-title' => 'FAQ' ] );
}
evoro_menu_add( $menu_id, [
	'menu-item-type'    => 'custom',
	'menu-item-title'   => 'Book Free Demo',
	'menu-item-url'     => home_url( '/contact/#demo' ),
	'menu-item-classes' => 'evoro-menu-offers evoro-menu-pill',
] );

$locations                 = (array) get_theme_mod( 'nav_menu_locations', [] );
$locations['header_menu']  = $menu_id;
$locations['sidebar_menu'] = $menu_id;
set_theme_mod( 'nav_menu_locations', $locations );
evoro_log( "Built and assigned ONEXLA Header Menu (#{$menu_id})" );

/* =============================================================================================
 * 6. Elementor Helpers (ONEXLA Palette & Montserrat)
 * =========================================================================================== */
function onx_pad( int $top, int $bottom, int $lr = 16 ): array {
	return [ 'unit' => 'px', 'top' => (string) $top, 'right' => (string) $lr, 'bottom' => (string) $bottom, 'left' => (string) $lr, 'isLinked' => false ];
}

function onx_heading( string $html, int $size, string $color = '#111111', string $align = 'center', string $tag = 'h2' ): array {
	return evoro_el_widget( 'heading', array_merge(
		[ 'title' => $html, 'header_size' => $tag, 'align' => $align, 'title_color' => $color ],
		evoro_el_typo( 'Montserrat', $size, '700', [
			'typography_line_height'      => [ 'unit' => 'em', 'size' => 1.15 ],
			'typography_font_size_mobile' => [ 'unit' => 'px', 'size' => max( 24, (int) round( $size * 0.72 ) ) ],
		] )
	) );
}

function onx_section_title( string $html ): array {
	$w             = onx_heading( $html, 32, '#111111', 'center', 'h2' );
	$w['settings'] = array_merge( $w['settings'], [
		'typography_font_weight'    => '800',
		'typography_text_transform' => 'uppercase',
		'typography_letter_spacing' => [ 'unit' => 'px', 'size' => 0.8 ],
		'_css_classes'              => 'evoro-home-title',
	] );
	return $w;
}

function onx_label( string $text, string $color = '#008661', string $align = 'center', int $size = 12 ): array {
	return evoro_el_widget( 'heading', array_merge(
		[ 'title' => $text, 'header_size' => 'p', 'align' => $align, 'title_color' => $color ],
		evoro_el_typo( 'Montserrat', $size, '700', [
			'typography_text_transform' => 'uppercase',
			'typography_letter_spacing' => [ 'unit' => 'px', 'size' => 2 ],
		] )
	) );
}

function onx_button( string $text, string $url, bool $green = true, string $align = 'center' ): array {
	return evoro_el_widget( 'button', array_merge( [
		'text'                          => $text,
		'link'                          => [ 'url' => $url, 'is_external' => '', 'nofollow' => '' ],
		'align'                         => $align,
		'align_mobile'                  => 'center',
		'background_color'              => $green ? '#008661' : '#111111',
		'button_text_color'             => '#FFFFFF',
		'button_background_hover_color' => $green ? '#339967' : '#333333',
		'hover_color'                   => '#FFFFFF',
		'border_radius'                 => [ 'unit' => 'px', 'top' => '999', 'right' => '999', 'bottom' => '999', 'left' => '999', 'isLinked' => true ],
		'text_padding'                  => [ 'unit' => 'px', 'top' => '14', 'right' => '30', 'bottom' => '14', 'left' => '30', 'isLinked' => false ],
	], evoro_el_typo( 'Montserrat', 13, '700', [
		'typography_text_transform' => 'uppercase',
		'typography_letter_spacing' => [ 'unit' => 'px', 'size' => 1.2 ],
	] ) ) );
}

function onx_product_slider( string $scenario ): array {
	return evoro_el_widget( 'goldsmith-woo-slider', [
		'scenario' => $scenario, 'post_per_page' => 8, 'order' => 'DESC', 'orderby' => 'date',
		'loop' => 'no', 'autoplay' => 'no', 'nav' => 'yes', 'dots' => 'no', 'space' => 24, 'speed' => 600,
		'mditems' => 4, 'smitems' => 3, 'xsitems' => 2,
	] );
}

function onx_section( string $classes, array $columns, array $extra = [] ): array {
	return evoro_el_section( array_merge( [ 'css_classes' => $classes, 'padding' => onx_pad( 56, 56 ) ], $extra ), $columns );
}

/* =============================================================================================
 * 7. Build Homepage ("Home")
 * =========================================================================================== */
$tile_ids     = array_values( array_filter( [
	$cats['hetxa-erp'],
	$cats['pos-terminals'],
	$cats['receipt-printers'],
	$cats['barcode-scanners'],
	$cats['cash-drawers'],
	$cats['pos-bundles'],
] ) );
$all_cat_ids  = array_map( 'intval', wp_list_pluck( get_terms( [ 'taxonomy' => 'product_cat', 'hide_empty' => false ] ), 'term_id' ) );
$exclude_cats = array_map( 'strval', array_values( array_diff( $all_cat_ids, $tile_ids ) ) );

// MailPoet form (reuse existing or rename to ONEXLA Newsletter)
$form_id = 0;
if ( class_exists( '\MailPoet\DI\ContainerWrapper' ) ) {
	try {
		$em   = \MailPoet\DI\ContainerWrapper::getInstance()->get( \MailPoetVendor\Doctrine\ORM\EntityManager::class );
		$repo = $em->getRepository( \MailPoet\Entities\FormEntity::class );
		$form = $repo->findOneBy( [ 'name' => 'ONEXLA Newsletter' ] ) ?: $repo->findOneBy( [ 'name' => 'Evoro Newsletter' ] );
		if ( $form ) {
			$form->setName( 'ONEXLA Newsletter' );
			$em->flush();
			$form_id = (int) $form->getId();
		}
	} catch ( Throwable $e ) {
		evoro_log( 'MailPoet skipped: ' . $e->getMessage() );
	}
}

$reviews = [
	[ 'name' => 'Roshan Silva', 'pos' => 'Director, Lanka Mart Supermarkets (Colombo)', 'text' => '“Switching our 4 branches to HETXA ERP cut our monthly stock-taking time in half. Live head-office sales tracking is a game changer.”' ],
	[ 'name' => 'Fathima Nazeer', 'pos' => 'Owner, Urban Brew Cafe (Kandy)', 'text' => '“The ONEXLA X15 Pro dual-screen POS and TP-80 printers run nonstop through busy weekends without a single hiccup.”' ],
	[ 'name' => 'Chathura Wijesinghe', 'pos' => 'Managing Partner, MediCare Pharmacy (Galle)', 'text' => '“Barcode printing, expiry alerts, and automated accounting in HETXA ERP saved our staff hours every week. Outstanding local support!”' ],
	[ 'name' => 'Dinesh Fernando', 'pos' => 'Founder, Apex Hardware & Electricals (Negombo)', 'text' => '“Ordered the Complete Counter POS Bundle on Monday and ONEXLA had our counter live and trained by Wednesday afternoon.”' ],
	[ 'name' => 'Nadeesha Perera', 'pos' => 'Operations Lead, StyleHub Retail (Kurunegala)', 'text' => '“The wireless 2D barcode scanners and M6 handheld POS terminals made peak-season queues disappear completely.”' ],
];
$review_items = array_map( fn( $r ) => $r + [ '_id' => substr( md5( $r['name'] . $r['pos'] ), 0, 7 ) ], $reviews );

$btn_margin = [ 'unit' => 'px', 'top' => '40', 'right' => '0', 'bottom' => '0', 'left' => '0', 'isLinked' => false ];

$home_doc = [
	// 1. Flagship ONEXLA Split Hero (full-bleed)
	evoro_el_section( [
		'css_classes' => 'evoro-home-1-hero',
		'layout'      => 'full_width',
		'gap'         => 'no',
		'padding'     => onx_pad( 0, 0, 0 ),
	], [ [ 'widgets' => [ evoro_el_widget( 'shortcode', [ 'shortcode' => '[onexla_hero]' ] ) ] ] ] ),

	// 2. Browse Solutions by Category
	onx_section( 'evoro-home-3-categories', [ [ 'widgets' => [
		evoro_el_widget( 'goldsmith-woo-category-grid', [
			'type' => 'slider', 'post_per_page' => 6, 'order' => 'ASC', 'orderby' => 'id', 'category_exclude' => $exclude_cats,
			'thumbnail_size' => 'medium_large', 'cat_count' => 'no', 'cat_desc' => 'no', 'slide_item_space' => 16,
			'autoplay' => 'no', 'centermode' => 'no', 'dots' => 'no', 'speed' => 500,
			'large' => 6, 'desktop' => 6, 'laptop' => 5, 'tablet_extra' => 4, 'tablet' => 3, 'phone_extra' => 2, 'phone' => 2,
		] ),
	] ] ], [ 'padding' => onx_pad( 44, 24 ) ] ),

	// 3. Featured ERP & POS Solutions (Newest)
	onx_section( 'evoro-home-4-new', [ [ 'widgets' => [
		onx_section_title( 'Featured <em class="evoro-accent">Solutions</em>' ),
		onx_product_slider( '' ),
		array_replace_recursive( onx_button( 'Explore All Products', wc_get_page_permalink( 'shop' ), true ), [ 'settings' => [ '_margin' => $btn_margin ] ] ),
	] ] ], [ 'padding' => onx_pad( 24, 56 ) ] ),

	// 4. HETXA ERP Capabilities Grid on Soft Surface Gray (#F4F7F6)
	onx_section( 'onexla-home-erp', [ [ 'widgets' => [
		evoro_el_widget( 'shortcode', [ 'shortcode' => '[onexla_hetxa_showcase]' ] ),
	] ] ], [ 'background_background' => 'classic', 'background_color' => '#F4F7F6', 'padding' => onx_pad( 64, 64 ) ] ),

	// 5. Most Popular Hardware & Software (Best Sellers)
	onx_section( 'evoro-home-6-best', [ [ 'widgets' => [
		onx_section_title( 'Best-Selling <em class="evoro-accent">Systems</em>' ),
		onx_product_slider( 'best' ),
	] ] ] ),

	// 6. Three Alternating Department Showcases: HETXA ERP, POS Terminals, POS Peripherals
	onx_section( 'evoro-home-5-dept evoro-home-dept-hetxa-erp', [ [ 'widgets' => [
		evoro_el_widget( 'shortcode', [ 'shortcode' => '[evoro_home_department dept="hetxa-erp" side="left"]' ] ),
	] ] ], [ 'padding' => onx_pad( 48, 48 ) ] ),

	onx_section( 'evoro-home-5-dept evoro-home-dept-pos-terminals', [ [ 'widgets' => [
		evoro_el_widget( 'shortcode', [ 'shortcode' => '[evoro_home_department dept="pos-terminals" side="right"]' ] ),
	] ] ], [ 'padding' => onx_pad( 48, 48 ) ] ),

	onx_section( 'evoro-home-5-dept evoro-home-dept-pos-peripherals', [ [ 'widgets' => [
		evoro_el_widget( 'shortcode', [ 'shortcode' => '[evoro_home_department dept="pos-peripherals" side="left"]' ] ),
	] ] ], [ 'padding' => onx_pad( 48, 48 ) ] ),

	// 7. Book Free HETXA Demo CTA Band
	onx_section( 'onexla-home-cta', [ [ 'widgets' => [
		evoro_el_widget( 'shortcode', [ 'shortcode' => '[onexla_demo_banner]' ] ),
	] ] ], [ 'padding' => onx_pad( 24, 64 ) ] ),

	// 8. Client Testimonials on Soft Surface Gray (#F4F7F6)
	onx_section( 'evoro-home-8-reviews', [ [ 'widgets' => [
		onx_section_title( 'Trusted by <em class="evoro-accent">ONEXLA</em> Clients' ),
	] ] ], [ 'background_background' => 'classic', 'background_color' => '#F4F7F6', 'padding' => onx_pad( 56, 8 ) ] ),

	onx_section( 'evoro-home-8-reviews evoro-reviews', [ [ 'widgets' => [
		evoro_el_widget( 'goldsmith-testimonials', [
			'type' => '2', 'alignment' => 'left', 'ntag' => 'h3', 'loop' => 'yes', 'autoplay' => 'yes', 'dots' => 'yes', 'centermode' => 'no',
			'speed' => 600, 'mditems' => 3, 'smitems' => 2, 'xsitems' => 1, 'items' => $review_items,
		] ),
	] ] ], [ 'background_background' => 'classic', 'background_color' => '#F4F7F6', 'padding' => onx_pad( 8, 56 ) ] ),

	// 9. Newsletter / Product Updates (lightweight native form — zero MailPoet overhead)
	onx_section( 'evoro-home-9-newsletter evoro-newsletter', [ [ 'widgets' => [
		onx_section_title( 'Stay Ahead with <em class="evoro-accent">ONEXLA</em>' ),
		onx_label( 'HETXA ERP release notes, hardware bundles & retail tech insights', '#333333' ),
		evoro_el_widget( 'shortcode', [ 'shortcode' => '[onexla_newsletter]' ] ),
	] ] ], [ 'background_background' => 'classic', 'background_color' => '#FFFFFF', 'padding' => onx_pad( 56, 56 ) ] ),
];

$home_id = evoro_upsert_elementor_doc( 'Home', 'page', $home_doc, [ '_wp_page_template' => 'default' ], [ 'post_name' => 'home', 'post_content' => '' ] );
update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $home_id );
evoro_log( "Built ONEXLA Homepage (#{$home_id})" );

/* =============================================================================================
 * 8. Build ONEXLA Footer (Deep Pitch Black #111111 + Official Green Hover + White/Dark Logo)
 * =========================================================================================== */
function onx_footer_links( array $links ): array {
	return evoro_el_widget( 'icon-list', array_merge( [
		'icon_list'        => array_map( fn( $l ) => [
			'_id'           => evoro_el_id(),
			'text'          => $l[0],
			'link'          => [ 'url' => is_wp_error( $l[1] ) ? home_url( '/shop/' ) : (string) $l[1] ],
			'selected_icon' => [ 'value' => '', 'library' => '' ],
		], $links ),
		'space_between'    => [ 'unit' => 'px', 'size' => 8 ],
		'text_color'       => '#F4F7F6',
		'text_color_hover' => '#339967',
	], evoro_el_typo( 'Montserrat', 13, '400', [], 'icon_typography' ) ) );
}

$page_url = fn( string $title ): string => ( $id = $page_id( $title ) ) ? (string) get_permalink( $id ) : home_url( '/' );
$faq_url  = $page_url( 'FAQ' );
$pay_dir  = get_stylesheet_directory_uri() . '/assets/img/payments/';
$pay_html = implode( '', array_map(
	fn( $l ) => '<img class="evoro-pay-logo" src="' . esc_url( $pay_dir . $l[0] ) . '" alt="' . esc_attr( $l[1] ) . '" width="60" height="36" loading="lazy">',
	[ [ 'payhere.png', 'PayHere' ], [ 'visa.png', 'Visa' ], [ 'mastercard.png', 'Mastercard' ], [ 'koko.png', 'Koko' ], [ 'mintpay.png', 'Mintpay' ] ]
) );
$c = evoro_contact_details();

$footer_doc = [
	evoro_el_section( [
		'css_classes'           => 'evoro-footer',
		'background_background' => 'classic',
		'background_color'      => '#111111',
		'padding'               => onx_pad( 64, 36 ),
	], [
		[ 'size' => 34, 'widgets' => [
			evoro_el_widget( 'image', [
				'image'      => [ 'url' => wp_get_attachment_url( $media['logo_dark'] ), 'id' => $media['logo_dark'], 'source' => 'library' ],
				'image_size' => 'full',
				'align'      => 'left',
				'width'      => [ 'unit' => 'px', 'size' => 190 ],
				'link_to'    => 'custom',
				'link'       => [ 'url' => home_url( '/' ) ],
			] ),
			evoro_el_widget( 'text-editor', array_merge( [
				'editor'     => '<p>ONEXLA empowers modern retail, hospitality, and enterprise businesses with the <strong>HETXA ERP System</strong> and commercial-grade <strong>POS hardware</strong> — Solutions for Next-Gen Success.</p>',
				'text_color' => '#D8E2DE',
			], evoro_el_typo( 'Montserrat', 13, '400' ) ) ),
			evoro_el_widget( 'social-icons', [
				'social_icon_list'     => array_map( fn( $s ) => [
					'_id'         => evoro_el_id(),
					'social_icon' => [ 'value' => $s[0], 'library' => 'fa-brands' ],
					'link'        => [ 'url' => $s[1], 'is_external' => 'on' ],
				], [ [ 'fab fa-facebook-f', '#' ], [ 'fab fa-linkedin-in', '#' ], [ 'fab fa-instagram', '#' ], [ 'fab fa-whatsapp', $c['whatsapp'] ] ] ),
				'icon_color'           => 'custom',
				'icon_primary_color'   => 'rgba(255,255,255,0.08)',
				'icon_secondary_color' => '#FFFFFF',
				'icon_size'            => [ 'unit' => 'px', 'size' => 15 ],
				'align'                => 'left',
				'_css_classes'         => 'evoro-footer-social',
			] ),
		] ],
		[ 'size' => 22, 'widgets' => [
			onx_label( 'Solutions', '#339967', 'left', 11 ),
			onx_footer_links( [
				[ 'HETXA ERP System', get_term_link( 'hetxa-erp', 'product_cat' ) ],
				[ 'Touchscreen POS Terminals', get_term_link( 'pos-terminals', 'product_cat' ) ],
				[ 'Receipt & Label Printers', get_term_link( 'receipt-printers', 'product_cat' ) ],
				[ 'Barcode Scanners', get_term_link( 'barcode-scanners', 'product_cat' ) ],
				[ 'Cash Drawers', get_term_link( 'cash-drawers', 'product_cat' ) ],
				[ 'Complete POS Bundles', get_term_link( 'pos-bundles', 'product_cat' ) ],
			] ),
		] ],
		[ 'size' => 22, 'widgets' => [
			onx_label( 'Support & Info', '#339967', 'left', 11 ),
			onx_footer_links( [
				[ 'About ONEXLA', $page_url( 'About Us' ) ],
				[ 'Book a Free Demo', home_url( '/contact/#demo' ) ],
				[ 'Delivery & Installation', $faq_url . '#delivery' ],
				[ 'Warranty & Support', $faq_url . '#warranty' ],
				[ 'Order Tracking', $page_url( 'Order Tracking' ) ],
				[ 'FAQ', $faq_url ],
			] ),
		] ],
		[ 'size' => 22, 'widgets' => [
			onx_label( 'Contact Us', '#339967', 'left', 11 ),
			onx_footer_links( [
				[ $c['address'], $c['maps'] ],
				[ 'Hotline: ' . $c['mobile'], $c['tel'] ],
				[ 'WhatsApp: ' . $c['mobile'], $c['whatsapp'] ],
				[ 'Email: ' . $c['email'], 'mailto:' . $c['email'] ],
				[ 'Request a Quote', home_url( '/contact/#demo' ) ],
			] ),
		] ],
	] ),
	evoro_el_section( [
		'css_classes'           => 'evoro-footer evoro-footer-bottom',
		'background_background' => 'classic',
		'background_color'      => '#111111',
		'padding'               => onx_pad( 18, 28 ),
		'border_border'         => 'solid',
		'border_width'          => [ 'unit' => 'px', 'top' => '1', 'right' => '0', 'bottom' => '0', 'left' => '0', 'isLinked' => false ],
		'border_color'          => 'rgba(255,255,255,0.12)',
	], [
		[ 'size' => 50, 'settings' => [ 'content_position' => 'center' ], 'widgets' => [
			evoro_el_widget( 'text-editor', array_merge( [
				'editor'     => '<p>© 2026 ONEXLA. All rights reserved. Solutions for Next-Gen Success.</p>',
				'text_color' => '#D8E2DE',
			], evoro_el_typo( 'Montserrat', 12, '400' ) ) ),
		] ],
		[ 'size' => 50, 'settings' => [ 'content_position' => 'center' ], 'widgets' => [
			evoro_el_widget( 'html', [ 'html' => '<div class="evoro-pay-logos">' . $pay_html . '</div>' ] ),
		] ],
	] ),
];

$footer_id = evoro_upsert_elementor_doc( 'ONEXLA Footer', 'section', $footer_doc );
evoro_set_goldsmith( [
	'footer_visibility'          => '1',
	'footer_template'            => 'elementor',
	'footer_elementor_templates' => (string) $footer_id,
] );
evoro_log( "Built and assigned ONEXLA Footer (#{$footer_id})" );

/* =============================================================================================
 * 9. Rebuild Content Pages (About Us, Contact, FAQ) & Product Accordion Templates
 * =========================================================================================== */
function onx_p_section( string $classes, string $heading, string $body_html, array $extra = [] ): array {
	$widgets = [];
	if ( '' !== $heading ) {
		$widgets[] = onx_heading( $heading, 30, '#111111', 'left', 'h2' );
	}
	$widgets[] = evoro_el_widget( 'text-editor', array_merge(
		[ 'editor' => $body_html, 'text_color' => '#333333' ],
		evoro_el_typo( 'Montserrat', 15, '400', [ 'typography_line_height' => [ 'unit' => 'em', 'size' => 1.7 ] ] )
	) );
	return evoro_el_section( array_merge( [
		'css_classes'   => $classes,
		'padding'       => onx_pad( 36, 36 ),
		'content_width' => [ 'unit' => 'px', 'size' => 940 ],
	], $extra ), [ [ 'widgets' => $widgets ] ] );
}

function onx_faq_html( array $qas ): string {
	return implode( '', array_map( fn( $qa ) => '<details class="evoro-faq"><summary>' . esc_html( $qa[0] ) . '</summary><p>' . esc_html( $qa[1] ) . '</p></details>', $qas ) );
}

function onx_upsert_page( string $title, array $elements ): void {
	$id = evoro_upsert_elementor_doc( $title, 'page', $elements, [ '_wp_page_template' => 'default' ], [ 'post_content' => '' ] );
	delete_post_meta( $id, '_elementor_page_settings' );
	evoro_log( "Rebuilt Page {$title} (#{$id})" );
}

// About Us
$about_doc = [
	evoro_el_section( [
		'css_classes'           => 'evoro-about-intro',
		'padding'               => onx_pad( 56, 56 ),
		'background_background' => 'classic',
		'background_color'      => '#F4F7F6',
	], [
		[ 'size' => 48, 'widgets' => [
			evoro_el_widget( 'image', [
				'image'      => [ 'url' => wp_get_attachment_url( $media['hero'] ), 'id' => $media['hero'], 'source' => 'library' ],
				'image_size' => 'full',
				'width'      => [ 'unit' => '%', 'size' => 100 ],
			] ),
		] ],
		[ 'size' => 52, 'settings' => [ 'content_position' => 'center', 'padding' => onx_pad( 20, 20, 32 ) ], 'widgets' => [
			onx_label( 'About ONEXLA', '#008661', 'left' ),
			onx_heading( 'Solutions for <em class="evoro-accent">Next-Gen</em> Success', 40, '#111111', 'left', 'h1' ),
			evoro_el_widget( 'text-editor', array_merge( [
				'editor'     => '<p><strong>ONEXLA</strong> is a technology solutions provider delivering enterprise-grade business automation through our flagship <strong>HETXA ERP System</strong> and commercial <strong>POS hardware</strong>.</p><p>From single-counter retail stores and restaurants to multi-branch supermarkets, pharmacies, and distribution networks across Sri Lanka, we combine reliable software with battle-tested hardware — backed by rapid local installation and dedicated technical support.</p>',
				'text_color' => '#333333',
			], evoro_el_typo( 'Montserrat', 15, '400', [ 'typography_line_height' => [ 'unit' => 'em', 'size' => 1.7 ] ] ) ) ),
			onx_button( 'Book Free HETXA Demo', home_url( '/contact/#demo' ), true, 'left' ),
		] ],
	] ),
	onx_section( 'onexla-about-erp', [ [ 'widgets' => [
		evoro_el_widget( 'shortcode', [ 'shortcode' => '[onexla_hetxa_showcase]' ] ),
	] ] ], [ 'padding' => onx_pad( 64, 64 ) ] ),
];
onx_upsert_page( 'About Us', $about_doc );

// Contact Page
$contact_doc = [
	evoro_el_section( [ 'css_classes' => 'evoro-contact', 'padding' => onx_pad( 56, 56 ) ], [
		[ 'size' => 42, 'widgets' => [
			onx_label( 'Talk to ONEXLA', '#008661', 'left' ),
			onx_heading( 'Get in <em class="evoro-accent">Touch</em>', 40, '#111111', 'left', 'h1' ),
			evoro_el_widget( 'text-editor', array_merge( [
				'editor'     => '<p>Looking to schedule a live walkthrough of <strong>HETXA ERP</strong>, order POS hardware for a new branch, or request bulk corporate pricing? Our solutions team replies within one working day.</p>'
					. '<p><strong>Location:</strong> <a href="' . esc_url( $c['maps'] ) . '">' . esc_html( $c['address'] ) . '</a></p>'
					. '<p><strong>Office:</strong> <a href="' . esc_url( $c['tel'] ) . '">' . esc_html( $c['office'] ) . '</a><br>'
					. '<strong>Hotline / Mobile:</strong> <a href="' . esc_url( $c['tel'] ) . '">' . esc_html( $c['mobile'] ) . '</a><br>'
					. '<strong>WhatsApp:</strong> <a href="' . esc_url( $c['whatsapp'] ) . '">' . esc_html( $c['mobile'] ) . '</a><br>'
					. '<strong>Email:</strong> <a href="' . esc_url( 'mailto:' . $c['email'] ) . '">' . esc_html( $c['email'] ) . '</a></p>'
					. '<p><strong>Support Hours:</strong> Monday – Saturday, 8:30 AM – 6:30 PM (SLST)</p>',
				'text_color' => '#333333',
			], evoro_el_typo( 'Montserrat', 15, '400', [ 'typography_line_height' => [ 'unit' => 'em', 'size' => 1.7 ] ] ) ) ),
		] ],
		[ 'size' => 58, 'settings' => [ 'padding' => onx_pad( 0, 0, 24 ) ], 'widgets' => [
			evoro_el_widget( 'shortcode', [ 'shortcode' => '[onexla_demo_form]' ] ),
		] ],
	] ),
];
onx_upsert_page( 'Contact', $contact_doc );

// FAQ Page
$faq_doc = [
	onx_p_section( 'evoro-faq-intro', 'Frequently Asked <em class="evoro-accent">Questions</em>', '<p>Everything you need to know about <strong>HETXA ERP</strong> licensing, POS hardware warranties, island-wide delivery, and technical support. Need personalized advice? <a href="' . esc_url( home_url( '/contact/#demo' ) ) . '">Book a free consultation</a>.</p>', [ 'padding' => onx_pad( 56, 16 ) ] ),
	onx_p_section( 'evoro-faq-section', 'HETXA ERP System', onx_faq_html( [
		[ 'Can I try HETXA ERP before purchasing?', 'Yes! We offer a free live online or on-site walkthrough tailored to your business industry (retail, supermarket, restaurant, pharmacy, or distribution).' ],
		[ 'Does HETXA ERP work if the internet goes down?', 'Yes. HETXA POS counters continue billing offline and automatically sync sales, stock, and accounting ledgers to the cloud once internet connectivity returns.' ],
		[ 'Do you assist with data migration and staff training?', 'Every HETXA ERP package includes guided setup, product/inventory CSV import support, and hands-on training for cashiers and managers.' ],
	] ), [ '_element_id' => 'hetxa-erp' ] ),
	onx_p_section( 'evoro-faq-section', 'Delivery &amp; Installation', onx_faq_html( [
		[ 'How long does hardware delivery take?', 'Colombo & suburbs: 1–2 working days (on-site setup available). Island-wide courier delivery across Sri Lanka: 2–4 working days.' ],
		[ 'Are POS hardware devices pre-configured?', 'Yes. When purchased with HETXA ERP or as a bundle, our engineers pre-install drivers, calibrate thermal printers, and test cash drawer triggers prior to dispatch.' ],
	] ), [ '_element_id' => 'delivery' ] ),
	onx_p_section( 'evoro-faq-section', 'Warranty &amp; Support', onx_faq_html( [
		[ 'What warranty comes with ONEXLA POS devices?', 'All ONEXLA POS terminals, thermal printers, barcode scanners, and cash drawers include a 1-year comprehensive hardware warranty.' ],
		[ 'How do I reach technical support?', 'Our support desk is available via WhatsApp, phone hotline, and remote desktop support Monday through Saturday.' ],
	] ), [ '_element_id' => 'warranty' ] ),
	onx_p_section( 'evoro-faq-section', 'Payments &amp; Corporate Quotes', onx_faq_html( [
		[ 'What payment methods do you accept?', 'We accept Visa/Mastercard via PayHere, bank transfers, Cash on Delivery (selected areas), and 3-instalment options via Koko or Mintpay.' ],
		[ 'Do you offer custom pricing for multi-branch rollouts?', 'Yes! Use the Request a Quote form on our Contact page with your branch count and hardware list for corporate volume discounts.' ],
	] ), [ '_element_id' => 'payment', 'padding' => onx_pad( 36, 64 ) ] ),
];
onx_upsert_page( 'FAQ', $faq_doc );

// Update Product Page Accordion Elementor Templates (Warranty & Delivery)
$warranty_tpl = evoro_upsert_elementor_doc( 'ONEXLA Warranty & Support', 'section', [
	evoro_el_section( [ 'padding' => onx_pad( 8, 8, 0 ) ], [ [ 'widgets' => [
		evoro_el_widget( 'text-editor', [
			'editor' => '<ul><li><strong>1-Year Hardware Warranty:</strong> Comprehensive local repair or replacement coverage on all ONEXLA POS devices.</li><li><strong>HETXA Software Support:</strong> Guided remote onboarding, driver configuration, and ongoing local helpdesk assistance.</li><li><strong>Genuine Spares:</strong> Thermal paper rolls, adapters, and replacement parts stocked locally in Colombo.</li></ul>',
		] ),
	] ] ] ),
] );

$delivery_tpl = evoro_upsert_elementor_doc( 'ONEXLA Delivery & Installation', 'section', [
	evoro_el_section( [ 'padding' => onx_pad( 8, 8, 0 ) ], [ [ 'widgets' => [
		evoro_el_widget( 'text-editor', [
			'editor' => '<ul><li><strong>Colombo &amp; Suburbs:</strong> 1–2 working days (optional on-site installation &amp; cashier training).</li><li><strong>Island-Wide Courier:</strong> 2–4 working days securely packed to all districts in Sri Lanka.</li><li><strong>Pre-Tested Dispatch:</strong> Every POS terminal and printer is bench-tested with HETXA ERP before shipping.</li></ul>',
		] ),
	] ] ] ),
] );

evoro_set_goldsmith( [
	'single_shop_size_guide_template' => (string) $warranty_tpl,
	'single_shop_delivery_template'   => (string) $delivery_tpl,
] );
evoro_log( "Updated product accordion templates: Warranty=#{$warranty_tpl}, Delivery=#{$delivery_tpl}" );

/* =============================================================================================
 * 10. Clear Elementor CSS Cache, WooCommerce Transients & Flush Rewrite Rules
 * =========================================================================================== */
if ( class_exists( '\Elementor\Plugin' ) ) {
	\Elementor\Plugin::instance()->files_manager->clear_cache();
	evoro_log( 'Cleared Elementor CSS cache' );
}
if ( function_exists( 'wc_delete_product_transients' ) ) {
	wc_delete_product_transients();
}
flush_rewrite_rules();
evoro_log( 'ONEXLA full site provisioning complete!' );
