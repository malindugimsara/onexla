<?php
/**
 * Homepage department sections (Men, Women, Unisex; 2026-12-07 order), after Trending: a tall banner (photo, optional
 * small line, "Men's Collection", "Shop Men →", the whole banner links to the category) beside a carousel of the
 * department's newest products, 3 per view. The banner alternates sides: Men left, Women right, Unisex left.
 * Tablets and phones: the banner on top, then the carousel. A department with no products shows nothing.
 * Banner photos and small lines: Customize → Homepage departments (without a photo: the category's own image, then
 * the newest product's photo).
 * The Elementor homepage holds [evoro_home_department dept="women" side="left"] (tools/setup-homepage-departments.php).
 */

const EVORO_DEPT_MOD_PREFIX = 'evoro_dept_';
const EVORO_DEPT_PRODUCTS   = 10;
const EVORO_DEPARTMENTS     = [
	'hetxa-erp'       => [ 'name' => 'HETXA ERP', 'title' => 'HETXA ERP System', 'side' => 'left', 'cta' => 'Explore HETXA ERP' ],
	'pos-terminals'   => [ 'name' => 'POS Terminals', 'title' => 'Touchscreen POS Terminals', 'side' => 'right', 'cta' => 'Shop POS Terminals' ],
	'pos-peripherals' => [ 'name' => 'POS Peripherals', 'title' => 'Printers, Scanners & Drawers', 'side' => 'left', 'cta' => 'Shop Peripherals' ],
];

/** The banner photo: the Customizer's, else the category's own image, else the first product's photo, else 0. */
function evoro_dept_image_id( string $dept, ?WP_Term $term, array $product_ids = [] ): int {
	$candidates = [ absint( get_theme_mod( EVORO_DEPT_MOD_PREFIX . $dept . '_image', 0 ) ) ];
	if ( $term ) {
		$candidates[] = absint( get_term_meta( $term->term_id, 'thumbnail_id', true ) );
	}
	if ( $product_ids ) {
		$candidates[] = absint( get_post_thumbnail_id( (int) $product_ids[0] ) );
	}
	foreach ( $candidates as $id ) {
		if ( $id && wp_attachment_is_image( $id ) ) {
			return $id;
		}
	}
	return 0;
}

/** @return int[] the department's newest visible products (sub-categories included). */
function evoro_dept_product_ids( string $slug, int $limit = EVORO_DEPT_PRODUCTS ): array {
	$args = [
		'status'     => 'publish',
		'category'   => [ $slug ],
		'visibility' => 'catalog',
		'orderby'    => 'date',
		'order'      => 'DESC',
		'limit'      => $limit,
		'return'     => 'ids',
	];
	if ( 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) ) {
		$args['stock_status'] = 'instock';
	}
	return array_map( 'absint', (array) wc_get_products( $args ) );
}

/** The carousel: Goldsmith's swiper markup (scripts.js starts it), each slide the shop's own product card. */
function evoro_dept_carousel_html( string $dept, array $ids ): string {
	$options = [
		'slidesPerView' => 2,
		'touchRatio'    => 2,
		'loop'          => false,
		'rewind'        => true,
		'autoplay'      => false,
		'wrapperClass'  => 'goldsmith-swiper-wrapper',
		'speed'         => 600,
		'spaceBetween'  => 24,
		'navigation'    => [ 'nextEl' => '.slide-next-evoro-' . $dept, 'prevEl' => '.slide-prev-evoro-' . $dept ],
		'breakpoints'   => [
			'0'    => [ 'slidesPerView' => 2, 'slidesPerGroup' => 2, 'spaceBetween' => 12 ],
			'768'  => [ 'slidesPerView' => 3, 'slidesPerGroup' => 3, 'spaceBetween' => 24 ],
			'1024' => [ 'slidesPerView' => 3, 'slidesPerGroup' => 3, 'spaceBetween' => 24 ],
		],
	];
	ob_start();
	echo '<div class="goldsmith-products-widget-slider goldsmith-swiper-container goldsmith-swiper-slider nav-vertical-centered evoro-dept__slider" data-swiper-options=\'' . esc_attr( wp_json_encode( $options ) ) . '\'>';
	echo '<div class="goldsmith-swiper-wrapper">';
	global $post, $product;
	foreach ( $ids as $id ) {
		$post = get_post( $id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride -- the product loop template reads the globals
		setup_postdata( $post );
		$product = wc_get_product( $id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		if ( $product && $product->is_visible() ) {
			echo '<div class="swiper-slide product_item">';
			wc_get_template_part( 'content', 'product' );
			echo '</div>';
		}
	}
	wp_reset_postdata();
	echo '</div>';
	echo '<div class="goldsmith-swiper-prev goldsmith-nav-bg goldsmith-nav-small slide-prev-evoro-' . esc_attr( $dept ) . '" role="button" tabindex="0" aria-label="Previous products"></div>';
	echo '<div class="goldsmith-swiper-next goldsmith-nav-bg goldsmith-nav-small slide-next-evoro-' . esc_attr( $dept ) . '" role="button" tabindex="0" aria-label="Next products"></div>';
	echo '</div>';
	return (string) ob_get_clean();
}

/** One department section, or '' when the category is missing or has no products. */
function evoro_home_department_html( string $dept, string $side = '' ): string {
	$info = EVORO_DEPARTMENTS[ $dept ] ?? null;
	$term = $info ? get_term_by( 'slug', $dept, 'product_cat' ) : null;
	if ( ! $info || ! $term instanceof WP_Term ) {
		return '';
	}
	$ids = evoro_dept_product_ids( $dept );
	if ( ! $ids ) {
		return '';
	}
	$side    = in_array( $side, [ 'left', 'right' ], true ) ? $side : $info['side'];
	$url     = get_term_link( $term );
	$image   = evoro_dept_image_id( $dept, $term, $ids );
	$eyebrow = trim( (string) get_theme_mod( EVORO_DEPT_MOD_PREFIX . $dept . '_line', '' ) );
	$arrow   = '<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><path d="M4 12h15m-6-6 6 6-6 6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>';

	$banner = '<a class="evoro-dept__banner" href="' . esc_url( is_wp_error( $url ) ? home_url( '/shop/' ) : $url ) . '">'
		. ( $image ? wp_get_attachment_image( $image, 'large', false, [ 'class' => 'evoro-dept__img', 'alt' => '', 'loading' => 'lazy', 'sizes' => '(max-width: 1023px) 100vw, 34vw' ] ) : '' )
		. '<span class="evoro-dept__text">'
		. ( '' !== $eyebrow ? '<span class="evoro-dept__eyebrow">' . esc_html( $eyebrow ) . '</span>' : '' )
		. '<h2 class="evoro-dept__title" id="evoro-dept-' . esc_attr( $dept ) . '">' . esc_html( $info['title'] ) . '</h2>'
		. '<span class="evoro-dept__cta">' . esc_html( $info['cta'] ?? ( 'Shop ' . $info['name'] ) ) . ' ' . $arrow . '</span>'
		. '</span></a>';

	return '<section class="evoro-dept evoro-dept--' . esc_attr( $dept ) . ' evoro-dept--banner-' . esc_attr( $side ) . ( $image ? '' : ' evoro-dept--no-photo' ) . '" aria-labelledby="evoro-dept-' . esc_attr( $dept ) . '">'
		. $banner
		. '<div class="evoro-dept__products">' . evoro_dept_carousel_html( $dept, $ids ) . '</div>'
		. '</section>';
}

function evoro_home_department_shortcode( $atts ): string {
	$atts = shortcode_atts( [ 'dept' => '', 'side' => '' ], (array) $atts, 'evoro_home_department' );
	return evoro_home_department_html( sanitize_key( (string) $atts['dept'] ), sanitize_key( (string) $atts['side'] ) );
}
add_shortcode( 'evoro_home_department', 'evoro_home_department_shortcode' );

/** Customize → Homepage departments: a banner photo and an optional small line for each department. */
function evoro_home_departments_customizer( WP_Customize_Manager $wp_customize ): void {
	$wp_customize->add_section( 'evoro_home_departments', [
		'title'       => 'Homepage departments',
		'priority'    => 32,
		'description' => 'The HETXA ERP, POS Terminals and POS Peripherals sections: a tall banner beside the newest products. Tall (portrait) photos work best, at least 900px wide and 1200px tall. Without a photo the banner uses the category\'s own image, or else the newest product\'s photo.',
	] );
	foreach ( EVORO_DEPARTMENTS as $dept => $info ) {
		$wp_customize->add_setting( EVORO_DEPT_MOD_PREFIX . $dept . '_image', [ 'type' => 'theme_mod', 'default' => 0, 'sanitize_callback' => 'absint', 'transport' => 'refresh' ] );
		$wp_customize->add_control( new WP_Customize_Media_Control( $wp_customize, EVORO_DEPT_MOD_PREFIX . $dept . '_image', [
			'section'   => 'evoro_home_departments',
			'mime_type' => 'image',
			'label'     => $info['name'] . ' banner photo',
		] ) );
		$wp_customize->add_setting( EVORO_DEPT_MOD_PREFIX . $dept . '_line', [ 'type' => 'theme_mod', 'default' => '', 'sanitize_callback' => 'sanitize_text_field', 'transport' => 'refresh' ] );
		$wp_customize->add_control( EVORO_DEPT_MOD_PREFIX . $dept . '_line', [
			'section'     => 'evoro_home_departments',
			'type'        => 'text',
			'label'       => $info['name'] . ' small line (optional)',
			'description' => 'Shown above "' . $info['title'] . '", e.g. Winter 2026 Collection.',
		] );
	}
}
add_action( 'customize_register', 'evoro_home_departments_customizer' );
