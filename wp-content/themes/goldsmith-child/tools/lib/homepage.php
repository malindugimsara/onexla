<?php
/**
 * Builds the Evoro homepage (an Elementor page called "Home") and makes it the front page.
 * Section order and content follow the spec's "Homepage" section. Product sections are rule-based
 * (newest / best selling) — never hand-picked product ids, because products are re-imported at launch.
 * Called from tools/setup-elementor.php.
 */

require_once ABSPATH . 'wp-admin/includes/image.php';
require_once __DIR__ . '/hero.php';

/** Create (once) a WebP attachment from the hero banner, optionally cropped, under a byte budget. */
function evoro_hero_attachment( string $title, int $width, int $max_bytes, ?array $crop = null ): int {
	$found = get_posts( [ 'post_type' => 'attachment', 'title' => $title, 'post_status' => 'inherit', 'numberposts' => 1, 'fields' => 'ids' ] );
	if ( $found ) {
		return (int) $found[0];
	}
	$src = imagecreatefromjpeg( ABSPATH . 'sources/hero banner-main.jpeg' );
	[ $sx, $sy, $sw, $sh ] = $crop ?? [ 0, 0, imagesx( $src ), imagesy( $src ) ];
	$height = (int) round( $sh * $width / $sw );
	$dst    = imagecreatetruecolor( $width, $height );
	imagecopyresampled( $dst, $src, 0, 0, $sx, $sy, $width, $height, $sw, $sh );
	$file = trailingslashit( wp_upload_dir()['path'] ) . $title . '.webp';
	for ( $q = 82; $q >= 40; $q -= 6 ) { // step quality down until the file fits the budget
		imagewebp( $dst, $file, $q );
		clearstatcache( true, $file );
		if ( filesize( $file ) <= $max_bytes ) {
			break;
		}
	}
	$id = wp_insert_attachment( [ 'post_title' => $title, 'post_mime_type' => 'image/webp', 'post_status' => 'inherit' ], $file );
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $file ) );
	return (int) $id;
}

/** Give the homepage category tiles an image (sample crops until the client sends real ones). */
function evoro_category_tile_images( array $slugs ): void {
	foreach ( $slugs as $i => $slug ) {
		$term = get_term_by( 'slug', $slug, 'product_cat' );
		if ( $term && ! get_term_meta( $term->term_id, 'thumbnail_id', true ) ) {
			$sample = get_posts( [ 'post_type' => 'attachment', 'title' => sprintf( 'evoro-sample-%02d', $i + 1 ), 'post_status' => 'inherit', 'numberposts' => 1, 'fields' => 'ids' ] );
			if ( $sample ) {
				update_term_meta( $term->term_id, 'thumbnail_id', $sample[0] );
			}
		}
	}
}

/** MailPoet signup form "Evoro Newsletter" on the default list. Returns the form id (0 without MailPoet). */
function evoro_newsletter_form(): int {
	if ( ! class_exists( '\MailPoet\DI\ContainerWrapper' ) ) {
		return 0;
	}
	$em   = \MailPoet\DI\ContainerWrapper::getInstance()->get( \MailPoetVendor\Doctrine\ORM\EntityManager::class );
	$form = $em->getRepository( \MailPoet\Entities\FormEntity::class )->findOneBy( [ 'name' => 'Evoro Newsletter' ] );
	if ( ! $form ) {
		$list = $em->getRepository( \MailPoet\Entities\SegmentEntity::class )->findOneBy( [ 'type' => 'default' ] );
		$form = new \MailPoet\Entities\FormEntity( 'Evoro Newsletter' );
		$form->setBody( [
			[ 'id' => 'email', 'name' => 'Email', 'type' => 'text', 'params' => [ 'label' => 'Your email address', 'required' => true, 'label_within' => true ], 'styles' => [ 'full_width' => true ] ],
			[ 'id' => 'submit', 'name' => 'Submit', 'type' => 'submit', 'params' => [ 'label' => 'Subscribe' ], 'styles' => [ 'full_width' => false ] ],
		] );
		$form->setSettings( [
			'segments'             => [ (string) $list->getId() ],
			'segments_selected_by' => 'admin',
			'on_success'           => 'message',
			'success_message'      => 'Thank you! Check your inbox to confirm your subscription.',
			'form_placement'       => [],
		] );
		$form->setStatus( 'enabled' );
		$form->setStyles( '' );
		$em->persist( $form );
		$em->flush();
	}
	return (int) $form->getId();
}

/* ---------- Small builders for repeated widgets ---------- */

function evoro_h_pad( int $top, int $bottom, int $lr = 16 ): array {
	return [ 'unit' => 'px', 'top' => (string) $top, 'right' => (string) $lr, 'bottom' => (string) $bottom, 'left' => (string) $lr, 'isLinked' => false ];
}

/** Serif heading; $html may contain <em class="evoro-accent"> for the gold italic accent word. */
function evoro_h_heading( string $html, int $size, string $color = '#1B2236', string $align = 'center', string $tag = 'h2' ): array {
	return evoro_el_widget( 'heading', array_merge(
		[ 'title' => $html, 'header_size' => $tag, 'align' => $align, 'title_color' => $color ],
		evoro_el_typo( 'Cormorant Garamond', $size, '500', [
			'typography_line_height'      => [ 'unit' => 'em', 'size' => 1.05 ],
			// Type scale (header v2 spec): phone headings 30px, the 52px hero headline 34px.
			'typography_font_size_mobile' => [ 'unit' => 'px', 'size' => ( 'h1' === $tag && $size >= 52 ) ? 34 : max( 30, (int) round( $size * 0.68 ) ) ],
		] )
	) );
}

/** Homepage section titles (homepage v3 spec): bold Montserrat capitals, set in Elementor so the client can change them. */
function evoro_home_title_settings(): array {
	return [
		'typography_typography'       => 'custom',
		'typography_font_family'      => 'Montserrat',
		'typography_font_weight'      => '700',
		'typography_font_size'        => [ 'unit' => 'px', 'size' => 34 ],
		'typography_font_size_mobile' => [ 'unit' => 'px', 'size' => 24 ],
		'typography_text_transform'   => 'uppercase',
		'typography_letter_spacing'   => [ 'unit' => 'px', 'size' => 1 ],
		'typography_line_height'      => [ 'unit' => 'em', 'size' => 1.15 ],
		'_css_classes'                => 'evoro-home-title',
	];
}

/** A homepage section title; $html may hold <em class="evoro-accent"> for the amber word. */
function evoro_h_section_title( string $html ): array {
	$w             = evoro_h_heading( $html, 34 );
	$w['settings'] = array_merge( $w['settings'], evoro_home_title_settings() );
	return $w;
}

/** The space above the New Arrivals button (homepage v3: it sat 20px under the cards). */
function evoro_home_button_margin(): array {
	return [ 'unit' => 'px', 'top' => '48', 'right' => '0', 'bottom' => '0', 'left' => '0', 'isLinked' => false ];
}

/** Placeholder reviews for the homepage slider (homepage v3), clearly labelled until real ones replace them in Elementor. */
const EVORO_HOME_REVIEWS = [
	[ 'name' => 'Placeholder review', 'pos' => 'Colombo', 'text' => '“The fit is perfect and the fabric feels so light. Already ordered a second colour.”' ],
	[ 'name' => 'Placeholder review', 'pos' => 'Kandy', 'text' => '“Fast delivery and the Koko instalments made it easy. Lovely quality for the price.”' ],
	[ 'name' => 'Placeholder review', 'pos' => 'Galle', 'text' => '“Got the top and the skirt together with the bundle offer. Looks exactly like the photos.”' ],
	[ 'name' => 'Placeholder review', 'pos' => 'Negombo', 'text' => 'Soft fabric and the colours are exactly as shown. My go-to shop for work outfits.' ],
	[ 'name' => 'Placeholder review', 'pos' => 'Matara', 'text' => "Ordered on Monday, wore it on Wednesday. Easy returns too, though I didn't need them." ],
	[ 'name' => 'Placeholder review', 'pos' => 'Jaffna', 'text' => 'The kurta set fits so well. Already sent the link to my sisters.' ],
];

/** The ivory band behind the reviews (heading and slider). */
function evoro_home_reviews_band(): array {
	return [ 'background_background' => 'classic', 'background_color' => '#FCF3E7' ];
}

/** The reviews as box cards in Goldsmith's Testimonials Carousel (editable in Elementor): 3 / 2 / 1 per view. */
function evoro_home_reviews_section(): array {
	$items = array_map( fn( $r ) => $r + [ '_id' => substr( md5( $r['pos'] . $r['text'] ), 0, 7 ) ], EVORO_HOME_REVIEWS );
	return evoro_h_section( 'evoro-home-8-reviews evoro-reviews', [ [ 'widgets' => [ evoro_el_widget( 'goldsmith-testimonials', [
		'type' => '2', 'alignment' => 'left', 'ntag' => 'h3', 'loop' => 'yes', 'autoplay' => 'yes', 'dots' => 'yes', 'centermode' => 'no',
		'speed' => 600, 'mditems' => 3, 'smitems' => 2, 'xsitems' => 1, 'items' => $items,
	] ) ] ] ], [ 'padding' => evoro_h_pad( 8, 64 ) ] + evoro_home_reviews_band() );
}

/** Small uppercase sans label line. */
function evoro_h_label( string $text, string $color = '#1B2236', string $align = 'center', int $size = 12 ): array {
	return evoro_el_widget( 'heading', array_merge(
		[ 'title' => $text, 'header_size' => 'p', 'align' => $align, 'title_color' => $color ],
		evoro_el_typo( 'Montserrat', $size, '500', [
			'typography_text_transform' => 'uppercase',
			'typography_letter_spacing' => [ 'unit' => 'px', 'size' => 2 ],
		] )
	) );
}

/** Pill button: amber with navy text, or navy with ivory text. */
function evoro_h_button( string $text, string $url, bool $amber = true, string $align = 'center' ): array {
	return evoro_el_widget( 'button', array_merge( [
		'text'                          => $text,
		'link'                          => [ 'url' => $url, 'is_external' => '', 'nofollow' => '' ],
		'align'                         => $align,
		'align_mobile'                  => 'center',
		'background_color'              => $amber ? '#F3AD4A' : '#1B2236',
		'button_text_color'             => $amber ? '#1B2236' : '#FCF3E7',
		'button_background_hover_color' => $amber ? '#DD9F4E' : '#3C425A',
		'hover_color'                   => $amber ? '#1B2236' : '#FCF3E7',
		'border_radius'                 => [ 'unit' => 'px', 'top' => '999', 'right' => '999', 'bottom' => '999', 'left' => '999', 'isLinked' => true ],
		'text_padding'                  => [ 'unit' => 'px', 'top' => '14', 'right' => '30', 'bottom' => '14', 'left' => '30', 'isLinked' => false ],
	], evoro_el_typo( 'Montserrat', 13, '600', [
		'typography_text_transform' => 'uppercase',
		'typography_letter_spacing' => [ 'unit' => 'px', 'size' => 1.5 ],
	] ) ) );
}

/** Goldsmith product slider. $scenario: '' = newest, 'best' = best selling. Always 8 items, never hand-picked. */
function evoro_h_product_slider( string $scenario ): array {
	return evoro_el_widget( 'goldsmith-woo-slider', [
		'scenario' => $scenario, 'post_per_page' => 8, 'order' => 'DESC', 'orderby' => 'date',
		'loop' => 'no', 'autoplay' => 'no', 'nav' => 'yes', 'dots' => 'no', 'space' => 24, 'speed' => 600,
		'mditems' => 4, 'smitems' => 3, 'xsitems' => 2,
	] );
}

function evoro_h_section( string $classes, array $columns, array $extra = [] ): array {
	return evoro_el_section( array_merge( [ 'css_classes' => $classes, 'padding' => evoro_h_pad( 64, 64 ) ], $extra ), $columns );
}

function evoro_h_image( int $id, string $link ): array {
	return evoro_el_widget( 'image', [
		'image'      => [ 'url' => wp_get_attachment_url( $id ), 'id' => $id, 'source' => 'library' ],
		'image_size' => 'full',
		'link_to'    => 'custom',
		'link'       => [ 'url' => $link ],
		'width'      => [ 'unit' => '%', 'size' => 100 ],
	] );
}

/* ---------- The page ---------- */

/** Category slider cards per row, by Goldsmith's breakpoints (homepage v2 spec: 5 on desktop, 3 on tablets, 2 on phones). */
const EVORO_HOME_CATEGORY_COUNTS = [ 'large' => 5, 'desktop' => 5, 'laptop' => 5, 'tablet_extra' => 4, 'tablet' => 3, 'phone_extra' => 2, 'phone' => 2 ];

/** Department sections (2026-12-02; order 2026-12-07): Men, Women, Unisex after Trending; banner sides alternate. */
const EVORO_HOME_DEPT_SIDES = [ 'men' => 'left', 'women' => 'right', 'unisex' => 'left' ];

/**
 * Hot Offers (2026-12-07): the current offers as banner cards ([evoro_home_offers], inc/offers-page.php) and a
 * "View all offers" button. brand.css hides the section while no offer is running.
 */
function evoro_home_offers_section(): array {
	return evoro_h_section( 'evoro-home-5-offers', [ [ 'widgets' => [
		evoro_h_section_title( 'Hot <em class="evoro-accent">Offers</em>' ),
		evoro_el_widget( 'shortcode', [ 'shortcode' => '[evoro_home_offers]' ] ),
		array_replace_recursive( evoro_h_button( 'View all offers', evoro_offers_page_url(), false ), [ 'settings' => [ '_margin' => evoro_home_button_margin() ] ] ),
	] ] ], [ 'padding' => evoro_h_pad( 48, 64 ) ] );
}

/** Trending (2026-12-07; was Best Sellers): the best-selling products slider. */
function evoro_home_trending_section(): array {
	return evoro_h_section( 'evoro-home-6-best', [ [ 'widgets' => [
		evoro_h_section_title( '<em class="evoro-accent">Trending</em>' ),
		evoro_h_product_slider( 'best' ),
	] ] ] );
}

/** @return array[] the three sections, in order. */
function evoro_home_department_sections(): array {
	$out = [];
	foreach ( EVORO_HOME_DEPT_SIDES as $dept => $side ) {
		$out[] = evoro_h_section( 'evoro-home-5-dept evoro-home-dept-' . $dept, [ [ 'widgets' => [
			evoro_el_widget( 'shortcode', [ 'shortcode' => '[evoro_home_department dept="' . $dept . '" side="' . $side . '"]' ] ),
		] ] ], [ 'padding' => evoro_h_pad( 60, 60 ) ] );
	}
	return $out;
}

/** The homepage gallery: one full-width section holding [evoro_home_gallery] (inc/home-gallery.php). */
function evoro_home_gallery_section(): array {
	return evoro_h_section( 'evoro-home-gallery', [ [ 'widgets' => [ evoro_el_widget( 'shortcode', [ 'shortcode' => '[evoro_home_gallery]' ] ) ] ] ],
		[ 'layout' => 'full_width', 'gap' => 'no', 'padding' => evoro_h_pad( 0, 0, 0 ) ] );
}

/** Gallery photos for a new homepage: hero slots 2 and 3 (slot 1 for an empty one), only when neither gallery photo is set. */
function evoro_seed_home_gallery(): void {
	if ( null !== get_theme_mod( 'evoro_gallery_image_1', null ) || null !== get_theme_mod( 'evoro_gallery_image_2', null ) ) {
		return;
	}
	$one = absint( get_theme_mod( 'evoro_hero_slide_1', 0 ) );
	$a   = absint( get_theme_mod( 'evoro_hero_slide_2', 0 ) ) ?: $one;
	$b   = absint( get_theme_mod( 'evoro_hero_slide_3', 0 ) ) ?: $one;
	set_theme_mod( 'evoro_gallery_image_1', $a );
	set_theme_mod( 'evoro_gallery_image_2', $b !== $a ? $b : 0 );
}

/**
 * Homepage gallery panels (2026-11-26 spec): it needs 4 to 6 photos, so pickers 3 and 4 get sample photos when
 * they hold no image. Filled pickers are never changed. Returns how many were set.
 */
function evoro_seed_gallery_panels(): int {
	$set = 0;
	foreach ( [ 3 => '1-4-scaled-500x750-1.webp', 4 => '2-6-scaled-500x750-1.webp' ] as $n => $file ) {
		$current = absint( get_theme_mod( 'evoro_gallery_image_' . $n, 0 ) );
		if ( $current && wp_attachment_is_image( $current ) ) {
			continue;
		}
		$found = get_posts( [ 'post_type' => 'attachment', 'post_status' => 'inherit', 'numberposts' => 1, 'fields' => 'ids', 'meta_query' => [ [ 'key' => '_wp_attached_file', 'value' => $file, 'compare' => 'LIKE' ] ] ] );
		if ( $found ) {
			set_theme_mod( 'evoro_gallery_image_' . $n, (int) $found[0] );
			$set++;
		}
	}
	return $set;
}

/**
 * The homepage's sections (homepage v2; 2026-12-02: gallery removed, departments added; 2026-12-07 order): hero,
 * categories, New Arrivals, Hot Offers, Trending, Men, Women, Unisex, reviews, newsletter.
 *
 * @param string[] $exclude_cats category ids the category slider leaves out
 */
function evoro_homepage_sections( array $exclude_cats, int $form_id ): array {
	return array_merge( [
		// 1. Hero: offer banners or the Customizer photos (inc/hero.php).
		evoro_hero_section(),

		// 2. Shop by category
		evoro_h_section( 'evoro-home-3-categories', [ [ 'widgets' => [
			evoro_el_widget( 'goldsmith-woo-category-grid', [
				'type' => 'slider', 'post_per_page' => 6, 'order' => 'ASC', 'orderby' => 'id', 'category_exclude' => $exclude_cats,
				'thumbnail_size' => 'medium_large', 'cat_count' => 'no', 'cat_desc' => 'no', 'slide_item_space' => 16, 'autoplay' => 'no', 'centermode' => 'no', 'dots' => 'no', 'speed' => 500,
			] + EVORO_HOME_CATEGORY_COUNTS ),
		] ] ] ),

		// 3. New Arrivals (newest first)
		evoro_h_section( 'evoro-home-4-new', [ [ 'widgets' => [
			evoro_h_section_title( 'New <em class="evoro-accent">Arrivals</em>' ),
			evoro_h_product_slider( '' ),
			array_replace_recursive( evoro_h_button( 'View all new in', evoro_new_in_url(), false ), [ 'settings' => [ '_margin' => evoro_home_button_margin() ] ] ),
		] ] ], [ 'padding' => evoro_h_pad( 24, 64 ) ] ),

		// 4. Hot Offers, then Trending (the best sellers)
		evoro_home_offers_section(),
		evoro_home_trending_section(),

		// 5. Men's, Women's and Unisex collections
	], evoro_home_department_sections(), [
		// 6. Customer reviews (placeholders, clearly labelled, until real reviews exist)
		evoro_h_section( 'evoro-home-8-reviews', [ [ 'widgets' => [ evoro_h_section_title( 'Loved by <em class="evoro-accent">Evoro</em> customers' ) ] ] ], [ 'padding' => evoro_h_pad( 64, 8 ) ] + evoro_home_reviews_band() ),
		evoro_home_reviews_section(),

		// 7. Newsletter (the CTA)
		evoro_h_section( 'evoro-home-9-newsletter evoro-newsletter', [ [ 'widgets' => [
			evoro_h_section_title( 'Join the <em class="evoro-accent">Evoro</em> list' ),
			evoro_h_label( 'New drops and members-only offers, straight to your inbox', '#3C425A' ),
			evoro_el_widget( 'shortcode', [ 'shortcode' => $form_id ? '[mailpoet_form id="' . $form_id . '"]' : '' ] ),
		] ] ], [ 'background_background' => 'classic', 'background_color' => '#FCF3E7', 'padding' => evoro_h_pad( 56, 56 ) ] ),
	] );
}

function evoro_build_homepage( string $offers_url ): int { // $offers_url: kept for setup-elementor; the offer band it fed is gone (homepage v2)
	$hero_slide = evoro_hero_placeholder_id();
	update_option( 'evoro_hero_fallback_id', $hero_slide, false );
	if ( null === get_theme_mod( 'evoro_hero_slide_1', null ) ) {
		set_theme_mod( 'evoro_hero_slide_1', $hero_slide );
	}
	evoro_log( "Hero image: {$hero_slide}" );

	$tile_cats = [ 'women-tops', 'women-dresses', 'women-skirts', 'women-pants', 'men', 'unisex' ];
	evoro_category_tile_images( $tile_cats );
	$tile_ids     = array_map( fn( $s ) => (int) get_term_by( 'slug', $s, 'product_cat' )->term_id, $tile_cats );
	$all_ids      = array_map( 'intval', wp_list_pluck( get_terms( [ 'taxonomy' => 'product_cat', 'hide_empty' => false ] ), 'term_id' ) );
	$exclude_cats = array_map( 'strval', array_values( array_diff( $all_ids, $tile_ids ) ) );

	$form_id = evoro_newsletter_form();
	evoro_log( "MailPoet form: {$form_id}" );

	$page = evoro_homepage_sections( $exclude_cats, $form_id );

	$home_id = evoro_upsert_elementor_doc( 'Home', 'page', $page, [ '_wp_page_template' => 'default' ], [ 'post_name' => 'home' ] );

	update_option( 'show_on_front', 'page' );
	$old_front = (int) get_option( 'page_on_front' );
	update_option( 'page_on_front', $home_id );
	if ( $old_front && $old_front !== $home_id && get_post( $old_front ) && ! get_post_meta( $old_front, '_evoro_managed', true ) ) {
		wp_delete_post( $old_front, true );
	}
	if ( get_post( 8616 ) ) { // the demo "Home - Left Sidebar"
		wp_delete_post( 8616, true );
	}
	return $home_id;
}
