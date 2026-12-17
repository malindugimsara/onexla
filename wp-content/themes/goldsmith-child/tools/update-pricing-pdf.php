<?php
/**
 * Updates ONEXLA WooCommerce Packages, Devices, Prices (LKR), Warranty Terms,
 * Contact Details, FAQ, and Footer according to the provided POS Solutions PDF.
 *
 * Run: C:\xampp\php\php.exe wp-content/themes/goldsmith-child/tools/update-pricing-pdf.php
 */

declare( strict_types=1 );

if ( PHP_SAPI !== 'cli' ) {
	exit( "CLI only.\n" );
}

require __DIR__ . '/bootstrap.php';
evoro_tool_boot();

require_once ABSPATH . 'wp-admin/includes/image.php';
require_once __DIR__ . '/lib/elementor.php';
require_once __DIR__ . '/lib/contact-details.php';

$asset_dir = get_stylesheet_directory() . '/assets/img/onexla';

function onx_pdf_media( string $src_file, string $title, string $alt = '' ): int {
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
		return 0;
	}
	$upload = wp_upload_dir();
	$ext    = strtolower( pathinfo( $src_file, PATHINFO_EXTENSION ) );
	$mime   = 'webp' === $ext ? 'image/webp' : ( 'png' === $ext ? 'image/png' : 'image/jpeg' );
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
	return $id;
}

$media_by_title = function ( string $title ): int {
	$p = get_posts( [ 'post_type' => 'attachment', 'title' => $title, 'post_status' => 'inherit', 'posts_per_page' => 1, 'fields' => 'ids' ] );
	return $p ? (int) $p[0] : 0;
};

$m = [
	'erp'          => $media_by_title( 'onexla-prod-hetxa-erp' ),
	'bundle'       => $media_by_title( 'onexla-prod-pos-bundle' ),
	'dual'         => $media_by_title( 'onexla-prod-pos-dual' ),
	'printer'      => $media_by_title( 'onexla-prod-thermal-printer' ),
	'scanner'      => $media_by_title( 'onexla-prod-barcode-scanner' ),
	'drawer'       => $media_by_title( 'onexla-prod-cash-drawer' ),
	'label'        => $media_by_title( 'onexla-prod-label-printer' ),
	'real_pos'     => onx_pdf_media( "$asset_dir/hetxa-pos-real.webp", 'onexla-hetxa-pos-real', 'ONEXLA Dual-Screen POS Terminal Setup' ),
	'supplies'     => onx_pdf_media( "$asset_dir/hero-slide-pos-supplies.jpg", 'onexla-pos-supplies-rolls', 'ONEXLA 80mm Thermal Paper Rolls & POS Supplies' ),
	'desktop_kit'  => onx_pdf_media( "$asset_dir/prod-desktop-pos-kit.jpg", 'onexla-prod-desktop-pos-kit', 'ONEXLA Desktop POS Starter Package' ),
	'single_pos'   => onx_pdf_media( "$asset_dir/prod-single-pos.jpg", 'onexla-prod-single-pos', 'ONEXLA Single Screen POS Terminal' ),
	'desk_scanner' => onx_pdf_media( "$asset_dir/prod-desktop-scanner.jpg", 'onexla-prod-desktop-scanner', 'ONEXLA Desktop 2D Barcode Scanner' ),
	'kb_mouse'     => onx_pdf_media( "$asset_dir/prod-keyboard-mouse.jpg", 'onexla-prod-keyboard-mouse', 'ONEXLA Keyboard & Mouse Combo' ),
	'paper_rolls'  => onx_pdf_media( "$asset_dir/prod-paper-rolls.jpg", 'onexla-prod-paper-rolls', 'ONEXLA 80mm Thermal Paper Rolls' ),
];

$cat_id = function ( string $slug ): int {
	$t = get_term_by( 'slug', $slug, 'product_cat' );
	return $t instanceof WP_Term ? (int) $t->term_id : 0;
};

$cats = [
	'hetxa-erp'        => $cat_id( 'hetxa-erp' ),
	'pos-terminals'    => $cat_id( 'pos-terminals' ),
	'pos-peripherals'  => $cat_id( 'pos-peripherals' ),
	'receipt-printers' => $cat_id( 'receipt-printers' ),
	'barcode-scanners' => $cat_id( 'barcode-scanners' ),
	'cash-drawers'     => $cat_id( 'cash-drawers' ),
	'pos-bundles'      => $cat_id( 'pos-bundles' ),
];

// Update category thumbnails
if ( $m['supplies'] && $cats['pos-peripherals'] ) {
	update_term_meta( $cats['pos-peripherals'], 'thumbnail_id', $m['supplies'] );
}

// Remove old POS & placeholder ERP products that are not in the new PDF + System Only list
$keep_skus = [
	'ONX-HETXA-ONLY',
	'ONX-PKG-DESKTOP', 'ONX-PKG-SINGLE', 'ONX-PKG-DUAL',
	'ONX-DEV-SINGLE-POS', 'ONX-DEV-DUAL-POS', 'ONX-DEV-ZEBRA-PRT',
	'ONX-DEV-THERMAL-80', 'ONX-DEV-CASH-DRW', 'ONX-DEV-SCAN-HAND',
	'ONX-DEV-SCAN-DESK', 'ONX-DEV-KBMOUSE', 'ONX-DEV-PAPER-80',
];
$all_pids = get_posts( [ 'post_type' => 'product', 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids' ] );
foreach ( $all_pids as $pid ) {
	$sku = (string) get_post_meta( (int) $pid, '_sku', true );
	if ( ! in_array( $sku, $keep_skus, true ) ) {
		wp_delete_post( (int) $pid, true );
		evoro_log( "Removed superseded product #{$pid} ({$sku})" );
	}
}

$items = [
	/* ---------- HETXA ERP System Only (Rs 15,000) ---------- */
	[
		'sku'      => 'ONX-HETXA-ONLY',
		'name'     => 'HETXA ERP — System Only',
		'slug'     => 'hetxa-erp-system-only',
		'regular'  => '15000',
		'sale'     => '',
		'cats'     => [ $cats['hetxa-erp'] ],
		'img'      => $m['erp'],
		'gallery'  => [],
		'sales'    => 95,
		'featured' => true,
		'short'    => 'Complete HETXA ERP & POS software system only (for businesses using their own existing PC or POS hardware). Includes Free Installation & Staff Training.',
		'desc'     => "<h3>HETXA ERP System Only</h3>\n<ul><li><strong>Software License:</strong> Full HETXA ERP &amp; POS Billing System</li><li><strong>Modules Included:</strong> POS Billing, Inventory &amp; Stock Control, Barcode Printing, Supplier &amp; Customer Management, Sales &amp; Profit Reports</li><li><strong>Compatibility:</strong> Installs on your existing Windows PC or POS terminal and works with standard 80mm thermal printers &amp; barcode scanners</li><li><strong>Service:</strong> Free Installation &amp; Staff Training</li></ul>\n<p><em>* Prices may change depending on current stock availability.</em></p>",
	],

	/* ---------- 3 Complete HETXA ERP + POS Packages (from PDF Page 1) ---------- */
	[
		'sku'      => 'ONX-PKG-DESKTOP',
		'name'     => 'HETXA ERP + Desktop POS Package',
		'slug'     => 'onexla-desktop-pos-starter-package',
		'regular'  => '119000',
		'sale'     => '',
		'cats'     => [ $cats['hetxa-erp'], $cats['pos-bundles'], $cats['pos-terminals'] ],
		'img'      => $m['desktop_kit'] ?: $m['bundle'],
		'gallery'  => [ $m['printer'], $m['scanner'], $m['drawer'], $m['kb_mouse'] ],
		'sales'    => 65,
		'featured' => true,
		'short'    => 'Complete budget-friendly POS package: Used i5 4th Gen Desktop PC (128GB SSD, 4GB RAM, brand-new casing & 20" monitor), 80mm thermal printer, cash drawer, barcode scanner, 5× 80mm paper rolls, plus Free Installation & Training.',
		'desc'     => "<h3>Package Includes</h3>\n<ul><li><strong>Desktop Computer:</strong> Used Intel Core i5 4th Gen PC + 128GB SSD + 4GB RAM + Brand-new Casing + 20&Prime; Brand-new Monitor + Keyboard &amp; Mouse + VGA &amp; Power Cables</li><li><strong>Thermal Printer:</strong> 80mm High-Speed Thermal Receipt Printer (Brand New)</li><li><strong>Cash Drawer:</strong> Heavy-Duty Metal Cash Drawer (Brand New)</li><li><strong>Barcode Scanner:</strong> Handheld Barcode Scanner (Brand New)</li><li><strong>Consumables:</strong> 5 &times; 80mm Thermal Paper Rolls</li><li><strong>Service:</strong> Free Installation &amp; Staff Training</li></ul>\n<h3>Warranty &amp; Terms</h3>\n<ul><li>Used Desktop PC: <strong>6 Months Warranty</strong></li><li>All other brand-new devices: <strong>1 Year Warranty</strong></li><li><em>Prices may change depending on current stock availability.</em></li></ul>",
	],
	[
		'sku'      => 'ONX-PKG-SINGLE',
		'name'     => 'HETXA ERP + Single-Screen Touch POS Package',
		'slug'     => 'onexla-single-screen-touch-pos-package',
		'regular'  => '174500',
		'sale'     => '',
		'cats'     => [ $cats['hetxa-erp'], $cats['pos-bundles'], $cats['pos-terminals'] ],
		'img'      => $m['bundle'],
		'gallery'  => [ $m['single_pos'], $m['printer'], $m['scanner'], $m['drawer'] ],
		'sales'    => 78,
		'featured' => true,
		'short'    => 'All-in-one commercial Single-Screen Touch Terminal package with 80mm thermal printer, cash drawer, barcode scanner, 10× 80mm paper rolls, and Free Installation & Training.',
		'desc'     => "<h3>Package Includes</h3>\n<ul><li><strong>POS Terminal:</strong> Single-Screen Capacitive Touch POS Terminal (Brand New)</li><li><strong>Thermal Printer:</strong> 80mm Thermal Receipt Printer (Brand New)</li><li><strong>Cash Drawer:</strong> Heavy-Duty Metal Cash Drawer (Brand New)</li><li><strong>Barcode Scanner:</strong> Barcode Scanner (Brand New)</li><li><strong>Consumables:</strong> 10 &times; 80mm Thermal Paper Rolls</li><li><strong>Service:</strong> Free Installation &amp; Staff Training</li></ul>\n<h3>Warranty &amp; Terms</h3>\n<ul><li>All brand-new devices: <strong>1 Year Comprehensive Warranty</strong></li><li><em>Prices may change depending on current stock availability.</em></li></ul>",
	],
	[
		'sku'      => 'ONX-PKG-DUAL',
		'name'     => 'HETXA ERP + Dual-Screen Touch POS Package',
		'slug'     => 'onexla-dual-screen-touch-pos-package',
		'regular'  => '224500',
		'sale'     => '',
		'cats'     => [ $cats['hetxa-erp'], $cats['pos-bundles'], $cats['pos-terminals'] ],
		'img'      => $m['real_pos'] ?: $m['bundle'],
		'gallery'  => [ $m['dual'], $m['bundle'], $m['printer'], $m['scanner'], $m['drawer'] ],
		'sales'    => 84,
		'featured' => true,
		'short'    => 'Flagship Dual-Screen Touch Terminal package with customer display, 80mm thermal printer, cash drawer, barcode scanner, 10× 80mm paper rolls, and Free Installation & Training.',
		'desc'     => "<h3>Package Includes</h3>\n<ul><li><strong>POS Terminal:</strong> Dual-Screen Touch POS Terminal with Customer-Facing Display (Brand New)</li><li><strong>Thermal Printer:</strong> 80mm Thermal Receipt Printer (Brand New)</li><li><strong>Cash Drawer:</strong> Heavy-Duty Metal Cash Drawer (Brand New)</li><li><strong>Barcode Scanner:</strong> Barcode Scanner (Brand New)</li><li><strong>Consumables:</strong> 10 &times; 80mm Thermal Paper Rolls</li><li><strong>Service:</strong> Free Installation &amp; Staff Training</li></ul>\n<h3>Warranty &amp; Terms</h3>\n<ul><li>All brand-new devices: <strong>1 Year Comprehensive Warranty</strong></li><li><em>Prices may change depending on current stock availability.</em></li></ul>",
	],

	/* ---------- 9 Individual Devices (from PDF Page 1) ---------- */
	[
		'sku'      => 'ONX-DEV-SINGLE-POS',
		'name'     => 'Single Screen POS Terminal',
		'slug'     => 'single-screen-pos-terminal',
		'regular'  => '130000',
		'sale'     => '',
		'cats'     => [ $cats['pos-terminals'] ],
		'img'      => $m['single_pos'] ?: $m['dual'],
		'gallery'  => [ $m['bundle'] ],
		'sales'    => 45,
		'featured' => true,
		'short'    => 'Commercial single-screen capacitive touch POS terminal built for retail counters, supermarkets, and restaurants. 1 Year Warranty.',
		'desc'     => "<h3>Highlights</h3>\n<ul><li>Responsive commercial capacitive touchscreen display</li><li>Sturdy counter stand with full POS I/O connectivity (USB, LAN, RJ11, COM)</li><li>Brand-new hardware with <strong>1 Year Warranty</strong></li><li><em>Prices may change depending on current stock availability.</em></li></ul>",
	],
	[
		'sku'      => 'ONX-DEV-DUAL-POS',
		'name'     => 'Dual Screen POS Terminal',
		'slug'     => 'dual-screen-pos-terminal',
		'regular'  => '165000',
		'sale'     => '',
		'cats'     => [ $cats['pos-terminals'] ],
		'img'      => $m['dual'],
		'gallery'  => [ $m['real_pos'] ],
		'sales'    => 62,
		'featured' => true,
		'short'    => 'Dual-screen touch POS terminal with customer-facing rear display for transparent billing and QR checkouts. 1 Year Warranty.',
		'desc'     => "<h3>Highlights</h3>\n<ul><li>Main operator touchscreen + customer-facing rear screen</li><li>Seamless compatibility with HETXA ERP &amp; all 80mm thermal printers</li><li>Brand-new hardware with <strong>1 Year Warranty</strong></li><li><em>Prices may change depending on current stock availability.</em></li></ul>",
	],
	[
		'sku'      => 'ONX-DEV-ZEBRA-PRT',
		'name'     => 'Zebra Barcode Printer',
		'slug'     => 'zebra-barcode-printer',
		'regular'  => '65500',
		'sale'     => '',
		'cats'     => [ $cats['receipt-printers'], $cats['pos-peripherals'] ],
		'img'      => $m['label'],
		'gallery'  => [],
		'sales'    => 36,
		'featured' => false,
		'short'    => 'Industrial-grade Zebra desktop barcode & price-tag label printer with crisp high-speed thermal printing. 1 Year Warranty.',
		'desc'     => "<h3>Highlights</h3>\n<ul><li>Genuine Zebra desktop barcode &amp; adhesive label printer</li><li>Prints sharp product barcodes, price tags, and shipping labels</li><li>Direct integration with HETXA ERP inventory &amp; barcode module</li><li>Brand-new hardware with <strong>1 Year Warranty</strong></li><li><em>Prices may change depending on current stock availability.</em></li></ul>",
	],
	[
		'sku'      => 'ONX-DEV-THERMAL-80',
		'name'     => 'Thermal Printer (80mm)',
		'slug'     => 'thermal-printer-80mm',
		'regular'  => '16500',
		'sale'     => '',
		'cats'     => [ $cats['receipt-printers'], $cats['pos-peripherals'] ],
		'img'      => $m['printer'],
		'gallery'  => [],
		'sales'    => 74,
		'featured' => false,
		'short'    => 'Fast 80mm thermal POS receipt printer with auto-cutter and cash drawer RJ11 port. 1 Year Warranty.',
		'desc'     => "<h3>Highlights</h3>\n<ul><li>Standard 80mm thermal paper roll support (zero ink required)</li><li>Built-in auto-cutter and RJ11 automatic cash drawer kick</li><li>Brand-new hardware with <strong>1 Year Warranty</strong></li><li><em>Prices may change depending on current stock availability.</em></li></ul>",
	],
	[
		'sku'      => 'ONX-DEV-CASH-DRW',
		'name'     => 'Cash Drawer',
		'slug'     => 'cash-drawer',
		'regular'  => '13500',
		'sale'     => '',
		'cats'     => [ $cats['cash-drawers'], $cats['pos-peripherals'] ],
		'img'      => $m['drawer'],
		'gallery'  => [],
		'sales'    => 58,
		'featured' => false,
		'short'    => 'Heavy-duty steel POS cash drawer with 5 bill slots, coin trays, key lock, and RJ11 auto-open trigger. 1 Year Warranty.',
		'desc'     => "<h3>Highlights</h3>\n<ul><li>Reinforced steel chassis with 5 bill clips &amp; removable coin tray</li><li>RJ11 solenoid opens automatically with receipt print</li><li>Brand-new hardware with <strong>1 Year Warranty</strong></li><li><em>Prices may change depending on current stock availability.</em></li></ul>",
	],
	[
		'sku'      => 'ONX-DEV-SCAN-HAND',
		'name'     => 'Barcode Scanner (Handheld)',
		'slug'     => 'barcode-scanner-handheld',
		'regular'  => '10500',
		'sale'     => '',
		'cats'     => [ $cats['barcode-scanners'], $cats['pos-peripherals'] ],
		'img'      => $m['scanner'],
		'gallery'  => [],
		'sales'    => 69,
		'featured' => false,
		'short'    => 'Ergonomic handheld POS barcode scanner for fast retail checkout and inventory stock-taking. 1 Year Warranty.',
		'desc'     => "<h3>Highlights</h3>\n<ul><li>Fast plug-and-play USB barcode scanning</li><li>Accurate reading on product tags, retail packaging &amp; labels</li><li>Brand-new hardware with <strong>1 Year Warranty</strong></li><li><em>Prices may change depending on current stock availability.</em></li></ul>",
	],
	[
		'sku'      => 'ONX-DEV-SCAN-DESK',
		'name'     => 'Barcode Scanner (Desktop)',
		'slug'     => 'barcode-scanner-desktop',
		'regular'  => '16500',
		'sale'     => '',
		'cats'     => [ $cats['barcode-scanners'], $cats['pos-peripherals'] ],
		'img'      => $m['desk_scanner'] ?: $m['scanner'],
		'gallery'  => [],
		'sales'    => 51,
		'featured' => false,
		'short'    => 'Hands-free omnidirectional desktop 1D/2D barcode scanner for high-volume supermarket & retail counters. 1 Year Warranty.',
		'desc'     => "<h3>Highlights</h3>\n<ul><li>Hands-free omnidirectional counter scanning (1D &amp; 2D QR codes)</li><li>Reads printed barcodes and smartphone loyalty screens instantly</li><li>Brand-new hardware with <strong>1 Year Warranty</strong></li><li><em>Prices may change depending on current stock availability.</em></li></ul>",
	],
	[
		'sku'      => 'ONX-DEV-KBMOUSE',
		'name'     => 'Keyboard & Mouse Combo',
		'slug'     => 'keyboard-and-mouse-combo',
		'regular'  => '2500',
		'sale'     => '',
		'cats'     => [ $cats['pos-peripherals'] ],
		'img'      => $m['kb_mouse'] ?: $m['bundle'],
		'gallery'  => [],
		'sales'    => 40,
		'featured' => false,
		'short'    => 'Reliable wired USB keyboard and optical mouse combo for desktop POS workstations and back-office billing. 1 Year Warranty.',
		'desc'     => "<h3>Highlights</h3>\n<ul><li>Full-size tactile keyboard with numeric keypad for fast POS entry</li><li>Precision optical USB mouse, plug-and-play</li><li>Brand-new hardware with <strong>1 Year Warranty</strong></li><li><em>Prices may change depending on current stock availability.</em></li></ul>",
	],
	[
		'sku'      => 'ONX-DEV-PAPER-80',
		'name'     => '80mm Thermal Paper Roll',
		'slug'     => 'paper-rolls-80mm',
		'regular'  => '210',
		'sale'     => '',
		'cats'     => [ $cats['pos-peripherals'], $cats['receipt-printers'] ],
		'img'      => $m['paper_rolls'] ?: $m['supplies'],
		'gallery'  => [],
		'sales'    => 120,
		'featured' => false,
		'short'    => 'High-grade 80mm thermal POS receipt paper roll with crisp dark print contrast and dust-free finish.',
		'desc'     => "<h3>Highlights</h3>\n<ul><li>Standard 80mm width — compatible with all 80mm thermal POS printers</li><li>Smooth, lint-free paper protects thermal printheads</li><li>Available per roll or in bulk carton packs</li><li><em>Prices may change depending on current stock availability.</em></li></ul>",
	],
];

foreach ( $items as $item ) {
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
	$product->set_stock_quantity( 50 );
	$product->set_stock_status( 'instock' );
	$product->set_featured( $item['featured'] );
	$pid = $product->save();
	update_post_meta( $pid, '_onexla_managed', '1' );
	update_post_meta( $pid, 'total_sales', $item['sales'] );
	evoro_log( "Upserted #{$pid}: {$item['name']} (Rs {$item['regular']})" );
}

/* ---------- Update Warranty & Delivery Accordion Templates ---------- */
function onx_p( int $t, int $b, int $lr = 0 ): array {
	return [ 'unit' => 'px', 'top' => (string) $t, 'right' => (string) $lr, 'bottom' => (string) $b, 'left' => (string) $lr, 'isLinked' => false ];
}

$warranty_tpl = evoro_upsert_elementor_doc( 'ONEXLA Warranty & Support', 'section', [
	evoro_el_section( [ 'padding' => onx_p( 8, 8 ) ], [ [ 'widgets' => [
		evoro_el_widget( 'text-editor', [
			'editor' => '<ul><li><strong>Used Devices:</strong> 6 Months Warranty</li><li><strong>All Other Brand-New Devices:</strong> 1 Year Comprehensive Warranty</li><li><strong>Free Installation &amp; Training:</strong> Included with all ONEXLA POS Packages</li><li><em>Note: Prices may change depending on current stock availability.</em></li></ul>',
		] ),
	] ] ] ),
] );

$delivery_tpl = evoro_upsert_elementor_doc( 'ONEXLA Delivery & Installation', 'section', [
	evoro_el_section( [ 'padding' => onx_p( 8, 8 ) ], [ [ 'widgets' => [
		evoro_el_widget( 'text-editor', [
			'editor' => '<ul><li><strong>Free Installation &amp; Training:</strong> Included with every Desktop, Single-Screen, and Dual-Screen POS Package.</li><li><strong>Colombo &amp; Piliyandala Area:</strong> 1–2 working days fast delivery &amp; setup.</li><li><strong>Island-Wide Courier:</strong> 2–4 working days securely packed to all districts in Sri Lanka.</li></ul>',
		] ),
	] ] ] ),
] );

evoro_set_goldsmith( [
	'single_shop_size_guide_template' => (string) $warranty_tpl,
	'single_shop_delivery_template'   => (string) $delivery_tpl,
] );

/* ---------- Update FAQ Page with Exact Warranty & Package Terms ---------- */
$faq_doc = [
	evoro_el_section( [ 'css_classes' => 'evoro-faq-intro', 'padding' => onx_p( 56, 16, 16 ), 'content_width' => [ 'unit' => 'px', 'size' => 940 ] ], [ [ 'widgets' => [
		evoro_el_widget( 'heading', array_merge( [ 'title' => 'Frequently Asked <em class="evoro-accent">Questions</em>', 'header_size' => 'h2', 'align' => 'left', 'title_color' => '#111111' ], evoro_el_typo( 'Montserrat', 30, '700' ) ) ),
		evoro_el_widget( 'text-editor', array_merge( [ 'editor' => '<p>Everything you need to know about <strong>HETXA ERP</strong>, <strong>ONEXLA POS Packages</strong>, warranty terms, and free installation &amp; training. Need a custom quote? <a href="' . esc_url( home_url( '/contact/#demo' ) ) . '">Contact us</a>.</p>', 'text_color' => '#333333' ], evoro_el_typo( 'Montserrat', 15, '400' ) ) ),
	] ] ] ),
];

$faq_groups = [
	[ 'hetxa-erp', 'HETXA ERP System', [
		[ 'Can I try HETXA ERP before purchasing?', 'Yes! We offer a free live online or on-site walkthrough tailored to your business industry (retail, supermarket, restaurant, pharmacy, or distribution).' ],
		[ 'Does HETXA ERP work if the internet goes down?', 'Yes. HETXA POS counters continue billing offline and automatically sync sales, stock, and accounting ledgers to the cloud once internet connectivity returns.' ],
	] ],
	[ 'delivery', 'Installation, Training &amp; Delivery', [
		[ 'Is installation and staff training included?', 'Yes! Free Installation & Training is included with all ONEXLA POS Packages (Desktop Starter, Single-Screen Touch, and Dual-Screen Touch).' ],
		[ 'How long does hardware delivery take?', 'Colombo, Piliyandala & suburbs: 1–2 working days. Island-wide courier delivery across Sri Lanka: 2–4 working days.' ],
	] ],
	[ 'warranty', 'Warranty &amp; Pricing Terms', [
		[ 'What warranty is provided for POS devices?', 'Used Devices (such as the i5 4th Gen desktop unit in the Starter Package) carry a 6-month warranty. All other brand-new POS terminals, printers, scanners, and cash drawers carry a 1-year warranty.' ],
		[ 'Are prices fixed or subject to stock?', 'Prices may change depending on current stock availability. Contact our sales hotline (077 434 1227 / 0112 617 664) for real-time stock confirmation.' ],
	] ],
];

foreach ( $faq_groups as $fg ) {
	$qa_html = implode( '', array_map( fn( $qa ) => '<details class="evoro-faq"><summary>' . esc_html( $qa[0] ) . '</summary><p>' . esc_html( $qa[1] ) . '</p></details>', $fg[2] ) );
	$faq_doc[] = evoro_el_section( [ '_element_id' => $fg[0], 'css_classes' => 'evoro-faq-section', 'padding' => onx_p( 32, 32, 16 ), 'content_width' => [ 'unit' => 'px', 'size' => 940 ] ], [ [ 'widgets' => [
		evoro_el_widget( 'heading', array_merge( [ 'title' => $fg[1], 'header_size' => 'h2', 'align' => 'left', 'title_color' => '#111111' ], evoro_el_typo( 'Montserrat', 26, '700' ) ) ),
		evoro_el_widget( 'text-editor', array_merge( [ 'editor' => $qa_html, 'text_color' => '#333333' ], evoro_el_typo( 'Montserrat', 15, '400' ) ) ),
	] ] ] );
}

$faq_id = evoro_upsert_elementor_doc( 'FAQ', 'page', $faq_doc, [ '_wp_page_template' => 'default' ], [ 'post_content' => '' ] );
delete_post_meta( $faq_id, '_elementor_page_settings' );

/* ---------- Update Contact Page & Footer with Updated Piliyandala Address & Numbers ---------- */
$c = evoro_contact_details();
$contact_doc = [
	evoro_el_section( [ 'css_classes' => 'evoro-contact', 'padding' => onx_p( 56, 56, 16 ) ], [
		[ 'size' => 42, 'widgets' => [
			evoro_el_widget( 'heading', array_merge( [ 'title' => 'TALK TO ONEXLA', 'header_size' => 'p', 'align' => 'left', 'title_color' => '#008661' ], evoro_el_typo( 'Montserrat', 12, '700', [ 'typography_letter_spacing' => [ 'unit' => 'px', 'size' => 2 ] ] ) ) ),
			evoro_el_widget( 'heading', array_merge( [ 'title' => 'Get in <em class="evoro-accent">Touch</em>', 'header_size' => 'h1', 'align' => 'left', 'title_color' => '#111111' ], evoro_el_typo( 'Montserrat', 40, '700' ) ) ),
			evoro_el_widget( 'text-editor', array_merge( [
				'editor'     => '<p>Take your business to the next level with smarter business management! Contact us for <strong>HETXA ERP</strong> live demos, POS hardware packages, or current stock pricing.</p>'
					. '<p><strong>Address:</strong> <a href="' . esc_url( $c['maps'] ) . '">' . esc_html( $c['address'] ) . '</a></p>'
					. '<p><strong>Telephone:</strong> <a href="' . esc_url( 'tel:+94112617664' ) . '">' . esc_html( $c['office'] ) . '</a><br>'
					. '<strong>Mobile / Hotline:</strong> <a href="' . esc_url( $c['tel'] ) . '">' . esc_html( $c['mobile'] ) . '</a><br>'
					. '<strong>WhatsApp:</strong> <a href="' . esc_url( $c['whatsapp'] ) . '">' . esc_html( $c['mobile'] ) . '</a><br>'
					. '<strong>Email:</strong> <a href="' . esc_url( 'mailto:' . $c['email'] ) . '">' . esc_html( $c['email'] ) . '</a></p>'
					. '<p><em>* Used Devices: 6 months warranty · All other brand-new devices: 1 year warranty · Prices may change depending on current stock availability.</em></p>',
				'text_color' => '#333333',
			], evoro_el_typo( 'Montserrat', 15, '400', [ 'typography_line_height' => [ 'unit' => 'em', 'size' => 1.7 ] ] ) ) ),
		] ],
		[ 'size' => 58, 'settings' => [ 'padding' => onx_p( 0, 0, 24 ) ], 'widgets' => [
			evoro_el_widget( 'shortcode', [ 'shortcode' => '[onexla_demo_form]' ] ),
		] ],
	] ),
];
$contact_id = evoro_upsert_elementor_doc( 'Contact', 'page', $contact_doc, [ '_wp_page_template' => 'default' ], [ 'post_content' => '' ] );
delete_post_meta( $contact_id, '_elementor_page_settings' );

// Update Footer Contact links in Elementor data
$footer_posts = get_posts( [ 'post_type' => 'elementor_library', 'title' => 'ONEXLA Footer', 'numberposts' => 1, 'fields' => 'ids', 'post_status' => 'publish' ] );
if ( $footer_posts ) {
	$fid  = (int) $footer_posts[0];
	$raw  = (string) get_post_meta( $fid, '_elementor_data', true );
	$raw  = str_replace( [ 'Colombo, Sri Lanka', '+94 76 864 5760', '94768645760' ], [ $c['address'], $c['mobile'], '94774341227' ], $raw );
	update_post_meta( $fid, '_elementor_data', wp_slash( $raw ) );
}

if ( class_exists( '\Elementor\Plugin' ) ) {
	\Elementor\Plugin::instance()->files_manager->clear_cache();
}
if ( function_exists( 'wc_delete_product_transients' ) ) {
	wc_delete_product_transients();
}
flush_rewrite_rules();
evoro_log( 'Updated all PDF packages, devices, warranty terms, FAQ, Contact, and Footer!' );
