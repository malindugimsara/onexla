<?php
/**
 * Rewrites the kept demo pages (About Us, Contact, FAQ) with placeholder Evoro copy and creates the
 * Contact Form 7 form they use. All copy is marked as placeholder for the client to replace.
 * Called from tools/setup-elementor.php.
 */

/** Contact Form 7 form "Evoro Contact" (created once). Returns its shortcode, or '' without CF7. */
function evoro_contact_form_shortcode(): string {
	if ( ! class_exists( 'WPCF7_ContactForm' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		// Installed but inactive in the demo import. Current CF7 needs PHP 8.3; on older PHP activation
		// fails and the Contact page falls back to WhatsApp / email buttons (see evoro_contact_fallback()).
		$activated = activate_plugin( 'contact-form-7/wp-contact-form-7.php' );
		if ( is_wp_error( $activated ) || ! class_exists( 'WPCF7_ContactForm' ) ) {
			evoro_log( 'Contact Form 7 unavailable: ' . ( is_wp_error( $activated ) ? wp_strip_all_tags( $activated->get_error_message() ) : 'not loaded' ) );
			return '';
		}
	}
	$found = get_posts( [ 'post_type' => 'wpcf7_contact_form', 'title' => 'Evoro Contact', 'numberposts' => 1, 'fields' => 'ids', 'post_status' => 'any' ] );
	if ( $found ) {
		$id = (int) $found[0];
	} else {
		$form = WPCF7_ContactForm::get_template( [ 'title' => 'Evoro Contact' ] );
		$form->set_properties( [
			'form' => "<label> Your name\n    [text* your-name autocomplete:name] </label>\n\n<label> Your email\n    [email* your-email autocomplete:email] </label>\n\n<label> Phone (optional)\n    [tel your-phone] </label>\n\n<label> Order number (optional)\n    [text your-order] </label>\n\n<label> Your message\n    [textarea* your-message] </label>\n\n[submit \"Send message\"]",
		] );
		$id = (int) $form->save();
	}
	return '[contact-form-7 id="' . $id . '" title="Evoro Contact"]';
}

require_once __DIR__ . '/contact-details.php';

/** Without a form plugin: two direct contact buttons (WhatsApp, email). */
function evoro_contact_fallback(): array {
	$c = evoro_contact_details();
	return [
		evoro_h_label( 'Message us directly', '#DD9F4E', 'left' ),
		evoro_el_widget( 'html', [ 'html' => '<div class="evoro-contact-actions">'
			. '<a class="evoro-btn" href="' . esc_url( $c['whatsapp'] ) . '">Chat on WhatsApp</a> '
			. '<a class="evoro-btn evoro-btn--navy" href="' . esc_url( 'mailto:' . $c['email'] ) . '">Send an email</a></div>' ] ),
	];
}

/** A page section with a serif heading and an HTML body (Montserrat). */
function evoro_p_section( string $classes, string $heading, string $body_html, array $extra = [] ): array {
	$widgets = [];
	if ( '' !== $heading ) {
		$widgets[] = evoro_h_heading( $heading, 34, '#1B2236', 'left', 'h2' );
	}
	$widgets[] = evoro_el_widget( 'text-editor', array_merge( [ 'editor' => $body_html, 'text_color' => '#1B2236' ], evoro_el_typo( 'Montserrat', 15, '400', [ 'typography_line_height' => [ 'unit' => 'em', 'size' => 1.7 ] ] ) ) );
	return evoro_el_section( array_merge( [ 'css_classes' => $classes, 'padding' => evoro_h_pad( 40, 40 ), 'content_width' => [ 'unit' => 'px', 'size' => 900 ] ], $extra ), [ [ 'widgets' => $widgets ] ] );
}

/** FAQ block: native <details> accordions (no script needed, accessible by default). */
function evoro_p_faq( array $qas ): string {
	return implode( '', array_map( fn( $qa ) => '<details class="evoro-faq"><summary>' . esc_html( $qa[0] ) . '</summary><p>' . esc_html( $qa[1] ) . '</p></details>', $qas ) );
}

/** The About Us intro photo (the model half of the old hero banner): made once, found again after that. */
function evoro_about_photo_id(): int {
	require_once __DIR__ . '/homepage.php';
	return evoro_hero_attachment( 'evoro-hero-mobile', 900, 200 * 1024, [ 1376, 0, 1376, 1536 ] );
}

function evoro_build_content_pages(): void {
	$note  = '<p class="evoro-note"><strong>Placeholder</strong> copy, to be replaced with Evoro\'s own text.</p>';
	$photo = array_filter( [ evoro_about_photo_id() ] );

	/* About Us */
	$about = [
		evoro_el_section( [ 'css_classes' => 'evoro-about-intro', 'padding' => evoro_h_pad( 56, 56 ), 'background_background' => 'classic', 'background_color' => '#FCF3E7' ], [
			[ 'size' => 50, 'widgets' => $photo ? [ evoro_h_image( (int) $photo[0], home_url( '/' ) ) ] : [] ],
			[ 'size' => 50, 'settings' => [ 'content_position' => 'center', 'padding' => evoro_h_pad( 24, 24, 32 ) ], 'widgets' => [
				evoro_h_label( 'Our story', '#DD9F4E', 'left' ),
				evoro_h_heading( 'Style <em class="evoro-accent">without</em> limits', 44, '#1B2236', 'left', 'h1' ),
				evoro_el_widget( 'text-editor', array_merge( [
					'editor'     => '<p>Evoro is a Sri Lankan clothing label for people who want to look put-together without trying too hard. We design easy silhouettes in breathable fabrics, in colours made for island light, and price them so you can build a wardrobe, not just buy a piece.</p><p>Every collection is small, considered and made to mix: tops that work with every bottom, and sets you can wear apart.</p>' . $note,
					'text_color' => '#1B2236',
				], evoro_el_typo( 'Montserrat', 15, '400', [ 'typography_line_height' => [ 'unit' => 'em', 'size' => 1.7 ] ] ) ) ),
				evoro_h_button( 'Shop the collection', get_term_link( 'women', 'product_cat' ), true, 'left' ),
			] ],
		] ),
	];
	evoro_p_upsert_page( 'About Us', $about );

	evoro_build_contact_page();

	/* FAQ — sections carry the ids the footer links to (#delivery, #returns, #size-guide) */
	$sizes = [ [ 'XS', 32, 25, 35 ], [ 'S', 34, 27, 37 ], [ 'M', 36, 29, 39 ], [ 'L', 38, 31, 41 ], [ 'XL', 40, 33, 43 ], [ 'XXL', 42, 35, 45 ] ];
	$rows  = implode( '', array_map( fn( $r ) => "<tr><td>{$r[0]}</td><td>{$r[1]}</td><td>{$r[2]}</td><td>{$r[3]}</td></tr>", $sizes ) );
	$faq   = [
		evoro_p_section( 'evoro-faq-intro', 'Frequently asked <em class="evoro-accent">questions</em>', '<p>Everything about delivery, returns, sizing and payments. Can\'t find your answer? <a href="' . esc_url( home_url( '/contact/' ) ) . '">Contact us</a>.</p>' . $note, [ 'padding' => evoro_h_pad( 56, 16 ) ] ),
		evoro_p_section( 'evoro-faq-section', 'Delivery', evoro_p_faq( [
			[ 'How long does delivery take?', 'Colombo and suburbs: 1–2 working days. Other areas: 2–4 working days.' ],
			[ 'How much is delivery?', 'Delivery is free on orders over Rs 10,000. Below that a flat delivery fee is shown at checkout.' ],
			[ 'Do you deliver island-wide?', 'Yes, we deliver to every district in Sri Lanka.' ],
		] ), [ '_element_id' => 'delivery' ] ),
		evoro_p_section( 'evoro-faq-section', 'Returns &amp; exchanges', evoro_p_faq( [
			[ 'Can I return or exchange an item?', 'Yes. Unworn items with tags can be returned or exchanged within 7 days of delivery.' ],
			[ 'What about sale items?', 'Sale items can be exchanged for a different size.' ],
			[ 'How do I start a return?', 'Message us on WhatsApp or email with your order number and we will arrange it.' ],
		] ), [ '_element_id' => 'returns' ] ),
		evoro_p_section( 'evoro-faq-section', 'Size guide', '<table class="evoro-size-table"><thead><tr><th>Size</th><th>Chest (in)</th><th>Waist (in)</th><th>Hip (in)</th></tr></thead><tbody>' . $rows . '</tbody></table><p class="evoro-note">Body measurements in inches. Between sizes? Choose the larger size for a relaxed fit. Placeholder measurements.</p>', [ '_element_id' => 'size-guide' ] ),
		evoro_p_section( 'evoro-faq-section', 'Payments &amp; offers', evoro_p_faq( [
			[ 'How can I pay?', 'Cash on delivery, card, and 3 interest-free instalments with Koko or Mintpay.' ],
			[ 'How do the mix & match offers work?', 'Offer discounts are applied automatically in your cart when the items in it qualify, for example a top with a bottom.' ],
		] ), [ '_element_id' => 'payment', 'padding' => evoro_h_pad( 40, 64 ) ] ),
	];
	evoro_p_upsert_page( 'FAQ', $faq );
}

/** Overwrite a kept page with new Elementor content and drop the demo page settings it carried. */
function evoro_p_upsert_page( string $title, array $elements ): void {
	$id = evoro_upsert_elementor_doc( $title, 'page', $elements, [ '_wp_page_template' => 'default' ], [ 'post_content' => '' ] );
	delete_post_meta( $id, '_elementor_page_settings' );
	evoro_log( "Page {$title}: {$id}" );
}

/** The Contact page: Evoro's details (tools/lib/contact-details.php) beside the form, or WhatsApp / email buttons. */
function evoro_build_contact_page(): void {
	$c = evoro_contact_details();
	$contact = [
		evoro_el_section( [ 'css_classes' => 'evoro-contact', 'padding' => evoro_h_pad( 56, 56 ) ], [
			[ 'size' => 40, 'widgets' => [
				evoro_h_heading( 'Get in <em class="evoro-accent">touch</em>', 44, '#1B2236', 'left', 'h1' ),
				evoro_el_widget( 'text-editor', array_merge( [
					'editor'     => '<p>Questions about sizing, an order or our offers? We usually reply within one working day.</p>'
						. '<p><strong>Address:</strong> <a href="' . esc_url( $c['maps'] ) . '">' . esc_html( $c['address'] ) . '</a></p>'
						. '<p><strong>Office:</strong> <a href="' . esc_url( $c['tel'] ) . '">' . esc_html( $c['office'] ) . '</a><br>'
						. '<strong>Mobile:</strong> <a href="' . esc_url( $c['tel'] ) . '">' . esc_html( $c['mobile'] ) . '</a><br>'
						. '<strong>WhatsApp:</strong> <a href="' . esc_url( $c['whatsapp'] ) . '">' . esc_html( $c['mobile'] ) . '</a><br>'
						. '<strong>Email:</strong> <a href="' . esc_url( 'mailto:' . $c['email'] ) . '">' . esc_html( $c['email'] ) . '</a></p>',
					'text_color' => '#1B2236',
				], evoro_el_typo( 'Montserrat', 15, '400', [ 'typography_line_height' => [ 'unit' => 'em', 'size' => 1.7 ] ] ) ) ),
			] ],
			[ 'size' => 60, 'settings' => [ 'padding' => evoro_h_pad( 0, 0, 24 ) ], 'widgets' => ( $form = evoro_contact_form_shortcode() )
				? [ evoro_el_widget( 'shortcode', [ 'shortcode' => $form ] ) ]
				: evoro_contact_fallback() ],
		] ),
	];
	evoro_p_upsert_page( 'Contact', $contact );
}
