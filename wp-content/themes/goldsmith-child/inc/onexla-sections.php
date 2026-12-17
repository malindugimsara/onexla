<?php
/**
 * ONEXLA custom homepage & hybrid ERP/POS sections:
 *  - [onexla_hetxa_showcase]: 6-module HETXA ERP capabilities grid + demo CTA
 *  - [onexla_demo_banner]: High-contrast dark CTA band for booking a free HETXA ERP demo or hardware quote
 *  - [onexla_demo_form]: Clean built-in inquiry/demo form on the Contact page (works with zero external form plugins)
 */

function onexla_hetxa_showcase_shortcode(): string {
	$erp_link = get_term_link( 'hetxa-erp', 'product_cat' );
	$erp_url  = is_wp_error( $erp_link ) ? home_url( '/shop/' ) : (string) $erp_link;
	$demo_url = home_url( '/contact/#demo' );

	$modules = [
		[
			'title' => 'Touchscreen POS & Billing',
			'desc'  => 'Lightning-fast checkout with barcode scanning, split payments, hold bills, and seamless offline sync.',
			'icon'  => '<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M7 20h10M12 16v4"/>',
		],
		[
			'title' => 'Smart Inventory & Stock',
			'desc'  => 'Track real-time stock across warehouses, auto-reorder alerts, GRNs, stock transfers, and barcode label printing.',
			'icon'  => '<path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5M12 22V12"/>',
		],
		[
			'title' => 'Accounting & Financials',
			'desc'  => 'Automated general ledger, profit & loss, cashflow reports, supplier payables, and Sri Lankan tax compliance.',
			'icon'  => '<path d="M3 3v18h18"/><path d="m19 9-5 5-4-4-3 3"/>',
		],
		[
			'title' => 'Multi-Branch Cloud Control',
			'desc'  => 'Monitor sales, cashier shifts, and branch performance live from any desktop, tablet, or mobile device.',
			'icon'  => '<path d="M17.5 19H9a7 7 0 1 1 6.71-9h1.79a4.5 4.5 0 1 1 0 9Z"/>',
		],
		[
			'title' => 'CRM & Customer Loyalty',
			'desc'  => 'Build repeat business with customer profiles, loyalty points, SMS/WhatsApp receipts, and targeted offers.',
			'icon'  => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
		],
		[
			'title' => 'Hardware Plug & Play',
			'desc'  => 'Pre-tested with ONEXLA dual-screen POS terminals, 80mm thermal printers, 2D scanners, and automatic cash drawers.',
			'icon'  => '<path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"/>',
		],
	];

	$cards = '';
	foreach ( $modules as $m ) {
		$cards .= '<article class="onexla-mod">'
			. '<div class="onexla-mod__icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">' . $m['icon'] . '</svg></div>'
			. '<h3 class="onexla-mod__title">' . esc_html( $m['title'] ) . '</h3>'
			. '<p class="onexla-mod__desc">' . esc_html( $m['desc'] ) . '</p>'
			. '</article>';
	}

	return '<section class="onexla-erp-showcase" aria-labelledby="onexla-erp-heading">'
		. '<div class="onexla-erp-showcase__head">'
		. '<span class="onexla-eyebrow">Flagship Enterprise Platform</span>'
		. '<h2 id="onexla-erp-heading" class="onexla-erp-showcase__title">Built Around <span>HETXA ERP</span> System</h2>'
		. '<p class="onexla-erp-showcase__sub">Everything you need to automate billing, stock, accounts, and multi-branch operations — unified in one fast, reliable platform.</p>'
		. '</div>'
		. '<div class="onexla-erp-grid">' . $cards . '</div>'
		. '<div class="onexla-erp-showcase__foot">'
		. '<a class="onexla-hero__btn onexla-hero__btn--primary" href="' . esc_url( $demo_url ) . '">Book Free HETXA Live Demo</a>'
		. '<a class="onexla-hero__btn onexla-hero__btn--dark-outline" href="' . esc_url( $erp_url ) . '">View HETXA ERP Plans</a>'
		. '</div>'
		. '</section>';
}
add_shortcode( 'onexla_hetxa_showcase', 'onexla_hetxa_showcase_shortcode' );

function onexla_demo_banner_shortcode(): string {
	$demo_url = home_url( '/contact/#demo' );
	$wa_url   = 'https://wa.me/94774341227?text=' . rawurlencode( 'Hello ONEXLA, I would like to book a free HETXA ERP demo / POS hardware quote.' );

	return '<section class="onexla-cta-band" aria-labelledby="onexla-cta-title">'
		. '<div class="onexla-cta-band__inner">'
		. '<div class="onexla-cta-band__text">'
		. '<span class="onexla-eyebrow onexla-eyebrow--light">Free Consultation &amp; Live Demo</span>'
		. '<h2 id="onexla-cta-title" class="onexla-cta-band__title">Ready to Upgrade to <span>HETXA ERP</span> &amp; Smart POS?</h2>'
		. '<p class="onexla-cta-band__desc">Get a personalized walkthrough of HETXA ERP tailored to your industry, plus custom bundle pricing on POS terminals, thermal printers, and barcode scanners.</p>'
		. '</div>'
		. '<div class="onexla-cta-band__actions">'
		. '<a class="onexla-hero__btn onexla-hero__btn--primary" href="' . esc_url( $demo_url ) . '">Schedule Free Demo</a>'
		. '<a class="onexla-hero__btn onexla-hero__btn--outline" href="' . esc_url( $wa_url ) . '" target="_blank" rel="noopener">Chat on WhatsApp</a>'
		. '</div>'
		. '</div>'
		. '</section>';
}
add_shortcode( 'onexla_demo_banner', 'onexla_demo_banner_shortcode' );

/**
 * Self-contained HETXA ERP Demo & POS Quote request form ([onexla_demo_form]) for the Contact page.
 * Pre-fills the product field when linked via ?product=... from any WooCommerce product page.
 */
function onexla_demo_form_shortcode(): string {
	$submitted = false;
	$error     = '';
	$selected  = isset( $_GET['product'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['product'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

	if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) && isset( $_POST['onexla_demo_submit'] ) ) {
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( (string) ( $_POST['onexla_demo_nonce'] ?? '' ) ) ), 'onexla_demo_request' ) ) {
			$error = 'Session expired. Please submit the form again.';
		} else {
			$name    = sanitize_text_field( wp_unslash( (string) ( $_POST['onexla_name'] ?? '' ) ) );
			$company = sanitize_text_field( wp_unslash( (string) ( $_POST['onexla_company'] ?? '' ) ) );
			$phone   = sanitize_text_field( wp_unslash( (string) ( $_POST['onexla_phone'] ?? '' ) ) );
			$email   = sanitize_email( wp_unslash( (string) ( $_POST['onexla_email'] ?? '' ) ) );
			$topic   = sanitize_text_field( wp_unslash( (string) ( $_POST['onexla_topic'] ?? '' ) ) );
			$notes   = sanitize_textarea_field( wp_unslash( (string) ( $_POST['onexla_notes'] ?? '' ) ) );

			if ( '' === $name || '' === $phone || ! is_email( $email ) ) {
				$error = 'Please enter your name, phone number, and a valid email address.';
			} else {
				// Save inquiry cleanly in WP options log so nothing is lost even on local XAMPP without SMTP
				$leads   = (array) get_option( 'onexla_demo_leads', [] );
				$leads[] = [
					'date'    => current_time( 'mysql' ),
					'name'    => $name,
					'company' => $company,
					'phone'   => $phone,
					'email'   => $email,
					'topic'   => $topic,
					'notes'   => $notes,
				];
				update_option( 'onexla_demo_leads', array_slice( $leads, -200 ), false );
				$submitted = true;
			}
		}
	}

	if ( $submitted ) {
		return '<div id="demo" class="onexla-demo-form onexla-demo-form--ok" role="status">'
			. '<h3>Thank you! Your request has been received.</h3>'
			. '<p>An ONEXLA solutions specialist will contact you within 1 working day to confirm your HETXA ERP live demo or POS hardware quotation.</p>'
			. '</div>';
	}

	$options = [
		'HETXA ERP — Live Software Demo',
		'POS Hardware Bundle Quotation',
		'Touchscreen POS Terminals',
		'Thermal Printers, Scanners & Cash Drawers',
		'Multi-Branch Enterprise ERP + POS Setup',
		'Technical Support / General Inquiry',
	];
	if ( '' !== $selected && ! in_array( $selected, $options, true ) ) {
		array_unshift( $options, 'Inquiry: ' . $selected );
	}

	$opts_html = '';
	foreach ( $options as $i => $opt ) {
		$sel        = ( 0 === $i && '' !== $selected ) ? ' selected' : '';
		$opts_html .= '<option value="' . esc_attr( $opt ) . '"' . $sel . '>' . esc_html( $opt ) . '</option>';
	}

	return '<form id="demo" class="onexla-demo-form" method="post" action="#demo">'
		. '<h2 class="onexla-demo-form__title">Book a Free HETXA Demo or Request a Quote</h2>'
		. '<p class="onexla-demo-form__sub">Tell us about your business and we will schedule an online or on-site walkthrough.</p>'
		. ( '' !== $error ? '<p class="onexla-demo-form__err" role="alert">' . esc_html( $error ) . '</p>' : '' )
		. wp_nonce_field( 'onexla_demo_request', 'onexla_demo_nonce', true, false )
		. '<div class="onexla-demo-form__grid">'
		. '<p><label for="onexla-name">Your Name *</label><input id="onexla-name" name="onexla_name" type="text" required placeholder="e.g. Kasun Perera"></p>'
		. '<p><label for="onexla-company">Business / Company Name</label><input id="onexla-company" name="onexla_company" type="text" placeholder="e.g. Apex Retail (Pvt) Ltd"></p>'
		. '<p><label for="onexla-phone">Phone / WhatsApp *</label><input id="onexla-phone" name="onexla_phone" type="tel" required placeholder="e.g. 077 123 4567"></p>'
		. '<p><label for="onexla-email">Business Email *</label><input id="onexla-email" name="onexla_email" type="email" required placeholder="you@company.lk"></p>'
		. '</div>'
		. '<p><label for="onexla-topic">Interested Solution *</label><select id="onexla-topic" name="onexla_topic">' . $opts_html . '</select></p>'
		. '<p><label for="onexla-notes">Branches, Hardware Needed &amp; Message</label><textarea id="onexla-notes" name="onexla_notes" rows="4" placeholder="Tell us your number of outlets, POS terminals needed, or specific HETXA ERP modules..."></textarea></p>'
		. '<button type="submit" name="onexla_demo_submit" value="1" class="onexla-hero__btn onexla-hero__btn--primary">Submit Demo Request</button>'
		. '</form>';
}
add_shortcode( 'onexla_demo_form', 'onexla_demo_form_shortcode' );

/**
 * Zero-overhead native newsletter form ([onexla_newsletter]), replacing MailPoet (4,238 PHP files).
 */
function onexla_newsletter_shortcode(): string {
	$msg = '';
	$err = '';
	if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) && isset( $_POST['onexla_nl_submit'] ) ) {
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( (string) ( $_POST['onexla_nl_nonce'] ?? '' ) ) ), 'onexla_nl_sub' ) ) {
			$err = 'Please try submitting again.';
		} else {
			$email = sanitize_email( wp_unslash( (string) ( $_POST['onexla_nl_email'] ?? '' ) ) );
			if ( ! is_email( $email ) ) {
				$err = 'Please enter a valid email address.';
			} else {
				$subs = (array) get_option( 'onexla_newsletter_subscribers', [] );
				if ( ! in_array( strtolower( $email ), $subs, true ) ) {
					$subs[] = strtolower( $email );
					update_option( 'onexla_newsletter_subscribers', array_slice( $subs, -1000 ), false );
				}
				$msg = 'Thank you for subscribing to ONEXLA updates!';
			}
		}
	}

	if ( '' !== $msg ) {
		return '<p id="onexla-nl" class="onexla-nl__ok" role="status">' . esc_html( $msg ) . '</p>';
	}

	return '<form id="onexla-nl" class="onexla-nl" method="post" action="#onexla-nl">'
		. wp_nonce_field( 'onexla_nl_sub', 'onexla_nl_nonce', true, false )
		. '<div class="onexla-nl__row">'
		. '<label class="screen-reader-text" for="onexla-nl-email">Your email address</label>'
		. '<input id="onexla-nl-email" name="onexla_nl_email" type="email" required placeholder="Enter your business email">'
		. '<button type="submit" name="onexla_nl_submit" value="1" class="onexla-hero__btn onexla-hero__btn--primary">Subscribe</button>'
		. '</div>'
		. ( '' !== $err ? '<p class="onexla-nl__err" role="alert">' . esc_html( $err ) . '</p>' : '' )
		. '</form>';
}
add_shortcode( 'onexla_newsletter', 'onexla_newsletter_shortcode' );
