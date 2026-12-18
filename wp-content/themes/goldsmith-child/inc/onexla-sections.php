<?php
/**
 * ONEXLA custom homepage & hybrid ERP/POS sections:
 *  - [onexla_hetxa_showcase]: 6-module HETXA ERP capabilities grid + demo CTA
 *  - [onexla_demo_banner]: High-contrast dark CTA band for booking a free HETXA ERP demo or hardware quote
 *  - [onexla_demo_form]: Clean built-in inquiry/demo form on the Contact page (works with zero external form plugins)
 */

function onexla_hetxa_showcase_shortcode(): string {
	$shop    = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
	$cat_url = function ( string $slug ) use ( $shop ): string {
		$t = get_term_link( $slug, 'product_cat' );
		return is_wp_error( $t ) ? $shop : (string) $t;
	};
	$img_base = get_stylesheet_directory_uri() . '/assets/img/onexla/';
	$arrow    = '<svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><path d="M4 12h15m-6-6 6 6-6 6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>';

	return '<section class="onexla-bento" aria-label="HETXA ERP and ONEXLA POS Highlights">'
		. '<div class="onexla-bento__grid">'
		// Left tall card: HETXA ERP
		. '<a class="onexla-bento__card onexla-bento__card--tall" data-onexla-reveal href="' . esc_url( $cat_url( 'hetxa-erp' ) ) . '">'
		. '<div class="onexla-bento__img"><img src="' . esc_url( $img_base . 'bento-erp-tall.jpg' ) . '" alt="HETXA ERP Dashboard on Laptop & Smartphone" loading="lazy"></div>'
		. '<div class="onexla-bento__content">'
		. '<span class="onexla-bento__eyebrow">HETXA ERP SYSTEM</span>'
		. '<h2 class="onexla-bento__title">Smarter billing, stock &amp; multi-branch control</h2>'
		. '<p class="onexla-bento__sub">From Rs 15,000 · Free installation &amp; training.</p>'
		. '<span class="onexla-bento__cta">Explore HETXA ERP ' . $arrow . '</span>'
		. '</div>'
		. '</a>'

		// Top-right card: Complete POS Bundles
		. '<a class="onexla-bento__card onexla-bento__card--dark" data-onexla-reveal style="--reveal-delay:120ms" href="' . esc_url( $cat_url( 'pos-bundles' ) ) . '">'
		. '<div class="onexla-bento__img"><img src="' . esc_url( $img_base . 'bento-pos-bundle.jpg' ) . '" alt="Complete Touch POS Terminal, Printer, Scanner & Cash Drawer" loading="lazy"></div>'
		. '<div class="onexla-bento__content">'
		. '<span class="onexla-bento__eyebrow">POS PACKAGES</span>'
		. '<h3 class="onexla-bento__title">Complete counter POS setups</h3>'
		. '<p class="onexla-bento__sub">Desktop, Single &amp; Dual-Screen packages.</p>'
		. '<span class="onexla-bento__cta">Shop Packages ' . $arrow . '</span>'
		. '</div>'
		. '</a>'

		// Bottom-right card: POS Peripherals & Supplies
		. '<a class="onexla-bento__card onexla-bento__card--mint" data-onexla-reveal style="--reveal-delay:220ms" href="' . esc_url( $cat_url( 'pos-peripherals' ) ) . '">'
		. '<div class="onexla-bento__img"><img src="' . esc_url( $img_base . 'bento-pos-supplies.jpg' ) . '" alt="Thermal Printers, Label Printers, Scanners and 80mm Paper Rolls" loading="lazy"></div>'
		. '<div class="onexla-bento__content">'
		. '<span class="onexla-bento__eyebrow">POS SUPPLIES &amp; GEAR</span>'
		. '<h3 class="onexla-bento__title">Printers, scanners &amp; 80mm rolls</h3>'
		. '<p class="onexla-bento__sub">1-year warranty on all brand-new devices.</p>'
		. '<span class="onexla-bento__cta">Shop Devices ' . $arrow . '</span>'
		. '</div>'
		. '</a>'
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

/**
 * Curated 5-item POS Hardware & Packages showcase ([onexla_featured_products]) for the homepage.
 * Displays the exact 5 requested products in order using the theme's standard .onexla-card template.
 */
function onexla_featured_products_shortcode(): string {
	if ( ! function_exists( 'wc_get_product_id_by_sku' ) ) {
		return '';
	}
	$skus = [
		'ONX-PKG-DESKTOP',    // HETXA ERP + Desktop POS Package (Rs 119,000)
		'ONX-DEV-ZEBRA-PRT',  // Zebra Barcode Printer (Rs 65,500)
		'ONX-DEV-THERMAL-80', // Thermal Printer (80mm) (Rs 16,500)
		'ONX-DEV-SCAN-DESK',  // Barcode Scanner (Desktop) (Rs 16,500)
		'ONX-DEV-DUAL-POS',   // Dual Screen POS Terminal (Rs 165,000)
	];
	$ids = array_values( array_filter( array_map( 'wc_get_product_id_by_sku', $skus ) ) );
	if ( ! $ids ) {
		return '';
	}

	ob_start();
	echo '<div class="goldsmith-products-wrapper onexla-featured-grid">';
	global $post, $product;
	foreach ( $ids as $id ) {
		$post = get_post( $id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		if ( ! $post ) {
			continue;
		}
		setup_postdata( $post );
		$product = wc_get_product( $id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		if ( $product && $product->is_visible() ) {
			echo '<div class="goldsmith-loop-product product_item">';
			wc_get_template_part( 'content', 'product' );
			echo '</div>';
		}
	}
	wp_reset_postdata();
	echo '</div>';
	return (string) ob_get_clean();
}
add_shortcode( 'onexla_featured_products', 'onexla_featured_products_shortcode' );

/**
 * Modern enterprise-tech ONEXLA footer ([onexla_footer]).
 */
function onexla_footer_shortcode(): string {
	$shop    = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
	$cat_url = function ( string $slug ) use ( $shop ): string {
		$t = get_term_link( $slug, 'product_cat' );
		return is_wp_error( $t ) ? $shop : (string) $t;
	};
	$page_url = function ( string $title ): string {
		$p = get_posts( [ 'post_type' => 'page', 'title' => $title, 'numberposts' => 1, 'fields' => 'ids', 'post_status' => 'publish' ] );
		return $p ? (string) get_permalink( (int) $p[0] ) : home_url( '/' );
	};

	$logo_posts = get_posts( [ 'post_type' => 'attachment', 'title' => 'onexla-logo-dark', 'post_status' => 'inherit', 'numberposts' => 1, 'fields' => 'ids' ] );
	$logo_url   = $logo_posts ? (string) wp_get_attachment_url( (int) $logo_posts[0] ) : get_stylesheet_directory_uri() . '/assets/img/onexla/onexla-logo-dark.png';
	$faq_url    = $page_url( 'FAQ' );
	$demo_url   = home_url( '/contact/#demo' );

	$pay_dir  = get_stylesheet_directory_uri() . '/assets/img/payments/';
	$pay_html = implode( '', array_map(
		fn( $l ) => '<img class="onexla-footer__pay-img" src="' . esc_url( $pay_dir . $l[0] ) . '" alt="' . esc_attr( $l[1] ) . '" width="54" height="32" loading="lazy">',
		[ [ 'payhere.png', 'PayHere' ], [ 'visa.png', 'Visa' ], [ 'mastercard.png', 'Mastercard' ], [ 'koko.png', 'Koko' ], [ 'mintpay.png', 'Mintpay' ] ]
	) );

	$wa_url = 'https://wa.me/94774341227?text=' . rawurlencode( 'Hello ONEXLA, I would like to inquire about HETXA ERP / POS devices.' );
	$maps   = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( '140/1, Moratuwa Road, Piliyandala, Sri Lanka' );

	return '<footer class="onexla-footer" aria-label="ONEXLA Footer">'
		. '<div class="onexla-footer__top-glow" aria-hidden="true"></div>'
		. '<div class="onexla-footer__inner">'
		. '<div class="onexla-footer__grid">'

		// Brand column
		. '<div class="onexla-footer__brand">'
		. '<a class="onexla-footer__logo" href="' . esc_url( home_url( '/' ) ) . '"><img src="' . esc_url( $logo_url ) . '" alt="ONEXLA — Solutions for Next-Gen Success" loading="lazy"></a>'
		. '<p class="onexla-footer__bio">Empowering modern retail, hospitality, and multi-branch enterprises with the <strong>HETXA ERP System</strong> and commercial-grade <strong>POS hardware</strong>.</p>'
		. '<a class="onexla-footer__demo-btn" href="' . esc_url( $demo_url ) . '">Book Free HETXA Demo &rarr;</a>'
		. '<div class="onexla-footer__socials">'
		. '<a href="#" aria-label="Facebook"><i class="fab fa-facebook-f" aria-hidden="true"></i></a>'
		. '<a href="#" aria-label="LinkedIn"><i class="fab fa-linkedin-in" aria-hidden="true"></i></a>'
		. '<a href="#" aria-label="Instagram"><i class="fab fa-instagram" aria-hidden="true"></i></a>'
		. '<a href="' . esc_url( $wa_url ) . '" target="_blank" rel="noopener" aria-label="WhatsApp"><i class="fab fa-whatsapp" aria-hidden="true"></i></a>'
		. '</div>'
		. '</div>'

		// Solutions column
		. '<div class="onexla-footer__col">'
		. '<h4 class="onexla-footer__heading">Solutions</h4>'
		. '<ul class="onexla-footer__links">'
		. '<li><a href="' . esc_url( $cat_url( 'hetxa-erp' ) ) . '">HETXA ERP System</a></li>'
		. '<li><a href="' . esc_url( $cat_url( 'pos-bundles' ) ) . '">Complete POS Packages</a></li>'
		. '<li><a href="' . esc_url( $cat_url( 'pos-terminals' ) ) . '">Touchscreen POS Terminals</a></li>'
		. '<li><a href="' . esc_url( $cat_url( 'receipt-printers' ) ) . '">Receipt &amp; Label Printers</a></li>'
		. '<li><a href="' . esc_url( $cat_url( 'barcode-scanners' ) ) . '">Barcode Scanners</a></li>'
		. '<li><a href="' . esc_url( $cat_url( 'cash-drawers' ) ) . '">Cash Drawers &amp; Rolls</a></li>'
		. '</ul>'
		. '</div>'

		// Support & Company column
		. '<div class="onexla-footer__col">'
		. '<h4 class="onexla-footer__heading">Support &amp; Info</h4>'
		. '<ul class="onexla-footer__links">'
		. '<li><a href="' . esc_url( $page_url( 'About Us' ) ) . '">About ONEXLA</a></li>'
		. '<li><a href="' . esc_url( $shop ) . '">Shop All Products</a></li>'
		. '<li><a href="' . esc_url( $faq_url . '#delivery' ) . '">Installation &amp; Training</a></li>'
		. '<li><a href="' . esc_url( $faq_url . '#warranty' ) . '">Warranty Terms</a></li>'
		. '<li><a href="' . esc_url( $page_url( 'Order Tracking' ) ) . '">Order Tracking</a></li>'
		. '<li><a href="' . esc_url( $faq_url ) . '">FAQ</a></li>'
		. '</ul>'
		. '</div>'

		// Contact Card column
		. '<div class="onexla-footer__contact-card">'
		. '<h4 class="onexla-footer__heading">Get in Touch</h4>'
		. '<ul class="onexla-footer__contact-list">'
		. '<li><span>Address</span><a href="' . esc_url( $maps ) . '" target="_blank" rel="noopener">140/1, Moratuwa Road, Piliyandala</a></li>'
		. '<li><span>Hotline</span><a href="tel:+94774341227">077 434 1227</a></li>'
		. '<li><span>Office</span><a href="tel:+94112617664">0112 617 664</a></li>'
		. '<li><span>Email</span><a href="mailto:info@onexla.com">info@onexla.com</a></li>'
		. '</ul>'
		. '<p class="onexla-footer__note">6M warranty on used devices · 1Y warranty on brand-new gear.</p>'
		. '</div>'

		. '</div>'
		. '<div class="onexla-footer__bottom">'
		. '<p class="onexla-footer__copy">&copy; 2026 <strong>ONEXLA</strong>. All rights reserved. Solutions for Next-Gen Success.</p>'
		. '<div class="onexla-footer__pay" aria-label="Accepted payment methods">' . $pay_html . '</div>'
		. '</div>'
		. '</div>'
		. '</footer>';
}
add_shortcode( 'onexla_footer', 'onexla_footer_shortcode' );

/**
 * 2-column Split CTA Card ([onexla_split_cta]) replacing the newsletter section above the footer.
 */
function onexla_split_cta_shortcode(): string {
	$demo_url = home_url( '/contact/#demo' );
	$img_url  = get_stylesheet_directory_uri() . '/assets/img/onexla/cta-team-colombo.jpg';
	$cube_svg = '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5M12 22V12"/></svg>';
	$diag_svg = '<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17 17 7M8 7h9v9"/></svg>';

	return '<section class="onexla-split-cta" data-onexla-reveal aria-labelledby="onexla-split-cta-title">'
		. '<div class="onexla-split-cta__left">'
		. '<span class="onexla-split-cta__pill">' . $cube_svg . ' GET IN TOUCH</span>'
		. '<h2 id="onexla-split-cta-title" class="onexla-split-cta__title">Let&rsquo;s Build Your Smarter Business Together.</h2>'
		. '<p class="onexla-split-cta__desc">Partner with ONEXLA to deploy HETXA ERP and commercial POS hardware, streamline daily billing, and achieve sustainable growth across Sri Lanka.</p>'
		. '<a class="onexla-split-cta__btn" href="' . esc_url( $demo_url ) . '">'
		. '<span>Get Started Now</span>'
		. '<span class="onexla-split-cta__btn-circle">' . $diag_svg . '</span>'
		. '</a>'
		. '</div>'
		. '<div class="onexla-split-cta__right">'
		. '<img src="' . esc_url( $img_url ) . '" alt="ONEXLA Enterprise Solutions & Consultation Team" loading="lazy">'
		. '</div>'
		. '</section>';
}
add_shortcode( 'onexla_split_cta', 'onexla_split_cta_shortcode' );

/**
 * Modern ONEXLA Contact Us page layout ([onexla_contact_page]).
 */
function onexla_contact_page_shortcode(): string {
	$phone_svg = '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>';
	$mail_svg  = '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>';
	$pin_svg   = '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>';
	$wa_svg    = '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>';
	$wa_url    = 'https://wa.me/94774341227?text=' . rawurlencode( 'Hello ONEXLA, I would like to book a free HETXA ERP demo / POS hardware quote.' );
	$maps_url  = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( '140/1, Moratuwa Road, Piliyandala, Sri Lanka' );

	return '<div class="onexla-contact-wrap">'
		// Dark enterprise hero header
		. '<section class="onexla-contact-hero">'
		. '<div class="onexla-contact-hero__inner">'
		. '<span class="onexla-hero__badge">Talk to ONEXLA</span>'
		. '<h1 class="onexla-contact-hero__title">Upgrade to <span>HETXA ERP</span> &amp; Smart POS</h1>'
		. '<p class="onexla-contact-hero__sub">Book a free live walkthrough, request custom multi-branch POS hardware pricing, or speak directly with our Sri Lankan engineering &amp; sales team.</p>'
		. '</div>'
		. '</section>'

		// Main 2-column content
		. '<section class="onexla-contact-body">'
		. '<div class="onexla-contact-grid">'

		// Left column: quick contact cards + showroom card
		. '<div class="onexla-contact-info">'
		. '<div class="onexla-contact-cards">'
		. '<a class="onexla-cinfo-card" href="tel:+94774341227">'
		. '<span class="onexla-cinfo-card__icon">' . $phone_svg . '</span>'
		. '<span class="onexla-cinfo-card__label">Sales &amp; Support Hotline</span>'
		. '<strong class="onexla-cinfo-card__val">077 434 1227</strong>'
		. '</a>'
		. '<a class="onexla-cinfo-card" href="tel:+94112617664">'
		. '<span class="onexla-cinfo-card__icon">' . $phone_svg . '</span>'
		. '<span class="onexla-cinfo-card__label">Office Telephone</span>'
		. '<strong class="onexla-cinfo-card__val">0112 617 664</strong>'
		. '</a>'
		. '<a class="onexla-cinfo-card onexla-cinfo-card--wa" href="' . esc_url( $wa_url ) . '" target="_blank" rel="noopener">'
		. '<span class="onexla-cinfo-card__icon">' . $wa_svg . '</span>'
		. '<span class="onexla-cinfo-card__label">WhatsApp Quick Chat</span>'
		. '<strong class="onexla-cinfo-card__val">Message on WhatsApp &rarr;</strong>'
		. '</a>'
		. '<a class="onexla-cinfo-card" href="mailto:info@onexla.com">'
		. '<span class="onexla-cinfo-card__icon">' . $mail_svg . '</span>'
		. '<span class="onexla-cinfo-card__label">Business Email</span>'
		. '<strong class="onexla-cinfo-card__val">info@onexla.com</strong>'
		. '</a>'
		. '</div>'

		// Showroom & Warranty dark surface card
		. '<div class="onexla-contact-office">'
		. '<div class="onexla-contact-office__head">'
		. '<span class="onexla-cinfo-card__icon">' . $pin_svg . '</span>'
		. '<div><span class="onexla-contact-office__eyebrow">Showroom &amp; Demo Center</span><h3>140/1, Moratuwa Road, Piliyandala</h3></div>'
		. '</div>'
		. '<p class="onexla-contact-office__hours"><strong>Business Hours:</strong> Monday – Saturday, 8:30 AM – 6:30 PM (SLST)</p>'
		. '<ul class="onexla-contact-office__perks">'
		. '<li>Free Installation &amp; Staff Training on all POS Packages</li>'
		. '<li>6 Months Warranty on Used Devices · 1 Year on Brand-New Hardware</li>'
		. '<li>Prices subject to current stock availability</li>'
		. '</ul>'
		. '<a class="onexla-contact-office__map" href="' . esc_url( $maps_url ) . '" target="_blank" rel="noopener">Open Location in Google Maps &rarr;</a>'
		. '</div>'
		. '</div>'

		// Right column: Demo & Quote Form
		. '<div class="onexla-contact-form-col">'
		. do_shortcode( '[onexla_demo_form]' )
		. '</div>'

		. '</div>'

		// 3-step onboarding strip
		. '<div class="onexla-contact-steps">'
		. '<div class="onexla-cstep"><span class="onexla-cstep__num">01</span><h4>Share Your Requirements</h4><p>Tell us your business type, branch count, and whether you need HETXA ERP, POS hardware, or a full bundle.</p></div>'
		. '<div class="onexla-cstep"><span class="onexla-cstep__num">02</span><h4>Live Demo &amp; Custom Quote</h4><p>Our specialist schedules an online or Piliyandala showroom demo and confirms live stock pricing.</p></div>'
		. '<div class="onexla-cstep"><span class="onexla-cstep__num">03</span><h4>Free Setup &amp; Training</h4><p>We pre-configure your POS devices, install HETXA ERP, and train your cashiers and managers.</p></div>'
		. '</div>'
		. '</section>'
		. '</div>';
}
add_shortcode( 'onexla_contact_page', 'onexla_contact_page_shortcode' );
