<?php
/**
 * Builds the Evoro footer (Elementor template "Evoro Footer") and assigns it in Goldsmith's options.
 * Navy background, ivory text, amber link hover; payment logos; "© 2026 Evoro Clothing".
 * Contact details come from tools/lib/contact-details.php. Called from tools/setup-elementor.php and
 * tools/setup-contact.php.
 */
require_once __DIR__ . '/contact-details.php';

function evoro_footer_links( array $links ): array {
	return evoro_el_widget( 'icon-list', array_merge( [
		'icon_list'          => array_map( fn( $l ) => [
			'_id'           => evoro_el_id(),
			'text'          => $l[0],
			'link'          => [ 'url' => $l[1] ],
			'selected_icon' => [ 'value' => '', 'library' => '' ],
		], $links ),
		'space_between'      => [ 'unit' => 'px', 'size' => 8 ],
		'text_color'         => '#FCF3E7',
		'text_color_hover'   => '#F3AD4A',
	], evoro_el_typo( 'Montserrat', 13, '400', [], 'icon_typography' ) ) );
}

function evoro_footer_title( string $text ): array {
	return evoro_h_label( $text, '#F3AD4A', 'left', 11 );
}

function evoro_build_footer(): int {
	$page = fn( string $title ) => ( $p = get_posts( [ 'post_type' => 'page', 'title' => $title, 'numberposts' => 1, 'fields' => 'ids' ] ) ) ? get_permalink( $p[0] ) : home_url( '/' );
	$faq  = $page( 'FAQ' );
	$logo = get_posts( [ 'post_type' => 'attachment', 'title' => 'evoro-logo', 'post_status' => 'inherit', 'numberposts' => 1, 'fields' => 'ids' ] );
	$pay  = get_stylesheet_directory_uri() . '/assets/img/payments/';
	// The providers' own logos, each on a white badge of one fixed size (brand.css .evoro-pay-logo).
	$logos = implode( '', array_map(
		fn( $l ) => '<img class="evoro-pay-logo" src="' . esc_url( $pay . $l[0] ) . '" alt="' . esc_attr( $l[1] ) . '" width="60" height="36" loading="lazy">',
		[ [ 'koko.png', 'Koko' ], [ 'mintpay.png', 'Mintpay' ], [ 'payhere.png', 'PayHere' ], [ 'visa.png', 'Visa' ], [ 'mastercard.png', 'Mastercard' ] ]
	) );
	$c = evoro_contact_details();

	$doc = [
		evoro_el_section( [
			'css_classes'           => 'evoro-footer',
			'background_background' => 'classic',
			'background_color'      => '#1B2236',
			'padding'               => evoro_h_pad( 64, 32 ),
		], [
			[ 'size' => 34, 'widgets' => [
				evoro_el_widget( 'image', [
					'image'      => [ 'url' => $logo ? wp_get_attachment_url( $logo[0] ) : '', 'id' => $logo[0] ?? '', 'source' => 'library' ],
					'image_size' => 'full',
					'align'      => 'left',
					'width'      => [ 'unit' => 'px', 'size' => 150 ],
					'link_to'    => 'custom',
					'link'       => [ 'url' => home_url( '/' ) ],
				] ),
				evoro_el_widget( 'text-editor', array_merge( [
					'editor'     => '<p>Modern Sri Lankan fashion: easy fits, island colours and fabrics that breathe. Style without limits.</p>',
					'text_color' => '#FCF3E7',
				], evoro_el_typo( 'Montserrat', 13, '400' ) ) ),
				evoro_el_widget( 'social-icons', [
					'social_icon_list' => array_map( fn( $s ) => [
						'_id'         => evoro_el_id(),
						'social_icon' => [ 'value' => $s[0], 'library' => 'fa-brands' ],
						'link'        => [ 'url' => $s[1], 'is_external' => 'on' ],
					], [ [ 'fab fa-facebook-f', '#' ], [ 'fab fa-instagram', '#' ], [ 'fab fa-tiktok', '#' ], [ 'fab fa-whatsapp', '#' ] ] ),
					'icon_color'         => 'custom',
					'icon_primary_color' => 'rgba(252,243,231,0.08)',
					'icon_secondary_color' => '#FCF3E7',
					'icon_size'          => [ 'unit' => 'px', 'size' => 15 ],
					'align'              => 'left',
					'_css_classes'       => 'evoro-footer-social',
				] ),
			] ],
			[ 'size' => 22, 'widgets' => [
				evoro_footer_title( 'Shop' ),
				evoro_footer_links( [
					[ 'New Arrivals', evoro_new_in_url() ],
					[ 'Women', get_term_link( 'women', 'product_cat' ) ],
					[ 'Men', get_term_link( 'men', 'product_cat' ) ],
					[ 'Unisex', get_term_link( 'unisex', 'product_cat' ) ],
					[ 'Offers', home_url( '/offers/' ) ],
				] ),
			] ],
			[ 'size' => 22, 'widgets' => [
				evoro_footer_title( 'Customer care' ),
				evoro_footer_links( [
					[ 'Delivery', $faq . '#delivery' ],
					[ 'Returns', $faq . '#returns' ],
					[ 'Size guide', $faq . '#size-guide' ],
					[ 'Order tracking', $page( 'Order Tracking' ) ],
					[ 'FAQ', $faq ],
				] ),
			] ],
			[ 'size' => 22, 'widgets' => [
				evoro_footer_title( 'Contact' ),
				evoro_footer_links( [
					[ $c['address'], $c['maps'] ],
					[ 'Office: ' . $c['office'], $c['tel'] ],
					[ 'Mobile: ' . $c['mobile'], $c['tel'] ],
					[ 'WhatsApp: ' . $c['mobile'], $c['whatsapp'] ],
					[ 'Email: ' . $c['email'], 'mailto:' . $c['email'] ],
					[ 'Contact form', $page( 'Contact' ) ],
				] ),
			] ],
		] ),
		evoro_el_section( [
			'css_classes'           => 'evoro-footer evoro-footer-bottom',
			'background_background' => 'classic',
			'background_color'      => '#1B2236',
			'padding'               => evoro_h_pad( 18, 28 ),
			'border_border'         => 'solid',
			'border_width'          => [ 'unit' => 'px', 'top' => '1', 'right' => '0', 'bottom' => '0', 'left' => '0', 'isLinked' => false ],
			'border_color'          => 'rgba(252,243,231,0.12)',
		], [
			[ 'size' => 50, 'settings' => [ 'content_position' => 'center' ], 'widgets' => [
				evoro_el_widget( 'text-editor', array_merge( [
					'editor'     => '<p>© 2026 Evoro Clothing. All rights reserved.</p>',
					'text_color' => '#FCF3E7',
				], evoro_el_typo( 'Montserrat', 12, '400' ) ) ),
			] ],
			[ 'size' => 50, 'settings' => [ 'content_position' => 'center' ], 'widgets' => [
				evoro_el_widget( 'html', [ 'html' => '<div class="evoro-pay-logos">' . $logos . '</div>' ] ),
			] ],
		] ),
	];

	$id = evoro_upsert_elementor_doc( 'Evoro Footer', 'section', $doc );
	evoro_set_goldsmith( [
		'footer_visibility'          => '1',
		'footer_template'            => 'elementor',
		'footer_elementor_templates' => (string) $id,
		'footer_copyright'           => '<p>© 2026 Evoro Clothing</p>',
	] );
	return $id;
}
