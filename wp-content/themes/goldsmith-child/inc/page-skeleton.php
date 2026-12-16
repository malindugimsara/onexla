<?php
/**
 * Loading screen (2026-12-10): a skeleton of the page (grey outline blocks with a soft shimmer) shown the moment a page
 * starts to draw, faded out once it has loaded, and never longer than 3 seconds.
 *  - Its CSS is inline in the <head> so it paints before any stylesheet arrives; the markup comes right after <body>.
 *  - One outline per page type: home (hero, category circles, cards), grid (shop, categories, offers: title, circles,
 *    a card grid), product (photo grid; title, price, sizes, button), page (title and text lines).
 *  - Only shown when JavaScript runs (the head script adds html.evoro-loading), so it can never get stuck.
 *  - Never blocks clicks (pointer-events: none) and hidden from screen readers (aria-hidden).
 *  - Off in WP Admin, the Elementor editor and the Customizer preview; Customize → Loading screen switches it off.
 *  - No shimmer for visitors whose device asks for reduced motion.
 */

const EVORO_SKELETON_MOD = 'evoro_page_skeleton';
const EVORO_SKELETON_MAX = 3000; // ms: the longest the skeleton stays, even if a slow image is still loading

function evoro_skeleton_enabled(): bool {
	if ( is_admin() || wp_doing_ajax() || is_feed() || is_embed() || is_customize_preview() || isset( $_GET['elementor-preview'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- read only
		return false;
	}
	if ( class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->preview ) && \Elementor\Plugin::$instance->preview->is_preview_mode() ) {
		return false;
	}
	return (bool) get_theme_mod( EVORO_SKELETON_MOD, true );
}

/** The outline to show for the current page: home, grid, product or page. */
function evoro_skeleton_variant(): string {
	if ( is_front_page() ) {
		return 'home';
	}
	if ( function_exists( 'is_product' ) && is_product() ) {
		return 'product';
	}
	$offers = function_exists( 'evoro_offers_page_url' ) && is_page() && untrailingslashit( (string) get_permalink() ) === untrailingslashit( evoro_offers_page_url() );
	if ( ( function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() ) ) || is_search() || is_singular( 'evoro_offer' ) || $offers ) {
		return 'grid';
	}
	return 'page';
}

/** $n copies of a block. */
function evoro_skel_repeat( string $html, int $n ): string {
	return str_repeat( $html, max( 0, $n ) );
}

function evoro_skeleton_html( string $variant ): string {
	$variant = in_array( $variant, [ 'home', 'grid', 'product', 'page' ], true ) ? $variant : 'page';
	$b       = fn( string $part, string $extra = '' ) => '<div class="evoro-skel__b evoro-skel__' . $part . ( $extra ? ' ' . $extra : '' ) . '"></div>';

	$header = '<div class="evoro-skel__msgbar"></div>'
		. '<div class="evoro-skel__header">'
		. $b( 'logo' ) . $b( 'search' ) . '<div class="evoro-skel__icons">' . evoro_skel_repeat( $b( 'icon' ), 3 ) . '</div>'
		. '</div>'
		. '<div class="evoro-skel__nav">' . evoro_skel_repeat( $b( 'navitem' ), 7 ) . '</div>';

	$card    = '<div class="evoro-skel__card">' . $b( 'cardimg' ) . $b( 'line', 'is-80' ) . $b( 'line', 'is-40' ) . '</div>';
	$circles = '<div class="evoro-skel__circles">' . evoro_skel_repeat( '<div class="evoro-skel__catitem">' . $b( 'circle' ) . $b( 'line', 'is-60' ) . '</div>', 6 ) . '</div>';
	$title   = $b( 'title' );

	switch ( $variant ) {
		case 'home':
			$body = $b( 'hero' ) . '<div class="evoro-skel__wrap">' . $circles . $title . '<div class="evoro-skel__cards">' . evoro_skel_repeat( $card, 5 ) . '</div></div>';
			break;
		case 'grid':
			$body = '<div class="evoro-skel__wrap">' . $title . $circles . '<div class="evoro-skel__cards">' . evoro_skel_repeat( $card, 10 ) . '</div></div>';
			break;
		case 'product':
			$body = '<div class="evoro-skel__wrap evoro-skel__product">'
				. '<div class="evoro-skel__photos">' . evoro_skel_repeat( $b( 'photo' ), 4 ) . '</div>'
				. '<div class="evoro-skel__summary">' . $b( 'line', 'is-40' ) . $b( 'title' ) . $b( 'line', 'is-30 is-tall' ) . $b( 'line', 'is-90' ) . $b( 'line', 'is-70' )
				. '<div class="evoro-skel__pills">' . evoro_skel_repeat( $b( 'pill' ), 5 ) . '</div>' . $b( 'button' ) . $b( 'line', 'is-60' ) . $b( 'line', 'is-80' )
				. '</div></div>';
			break;
		default:
			$body = '<div class="evoro-skel__wrap evoro-skel__text">' . $title . evoro_skel_repeat( $b( 'line', 'is-90' ) . $b( 'line', 'is-80' ) . $b( 'line', 'is-60' ), 3 ) . '</div>';
	}

	return '<div id="evoro-skel" class="evoro-skel" data-variant="' . esc_attr( $variant ) . '" aria-hidden="true">' . $header . $body . '</div>';
}

/** In the <head>: mark the page as loading (only when JS runs) and the skeleton's CSS, before any stylesheet. */
add_action( 'wp_head', function (): void {
	if ( ! evoro_skeleton_enabled() ) {
		return;
	}
	echo '<script id="evoro-skel-flag">document.documentElement.classList.add("evoro-loading");</script>' . "\n";
	echo '<style id="evoro-skel-css">' . evoro_skeleton_css() . '</style>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- static CSS
}, 0 );

/** Right after <body>: the skeleton, then the script that fades it out. */
add_action( 'wp_body_open', function (): void {
	if ( ! evoro_skeleton_enabled() ) {
		return;
	}
	echo evoro_skeleton_html( evoro_skeleton_variant() ); // phpcs:ignore WordPress.Security.EscapeOutput -- built from static markup
	echo '<script id="evoro-skel-js">' . evoro_skeleton_js() . '</script>'; // phpcs:ignore WordPress.Security.EscapeOutput -- static JS
}, 0 );

function evoro_skeleton_js(): string {
	return '(function(){var d=document,h=d.documentElement,done=false;'
		. 'function hide(){if(done)return;done=true;var s=d.getElementById("evoro-skel");h.classList.add("evoro-loaded");'
		. 'setTimeout(function(){h.classList.remove("evoro-loading","evoro-loaded");if(s&&s.parentNode)s.parentNode.removeChild(s);},320);}'
		. 'if(d.readyState==="complete")hide();else window.addEventListener("load",hide);'
		. 'setTimeout(hide,' . EVORO_SKELETON_MAX . ');'
		. 'window.addEventListener("pageshow",function(e){if(e.persisted)hide();});})();';
}

function evoro_skeleton_css(): string {
	return <<<'CSS'
.evoro-skel{display:none}
html.evoro-loading .evoro-skel{display:block;position:fixed;inset:0;z-index:2147483000;background:#fff;overflow:hidden;pointer-events:none;opacity:1;transition:opacity .3s ease}
html.evoro-loaded .evoro-skel{opacity:0}
.evoro-skel__b{background:#EFE4D6;border-radius:4px;position:relative;overflow:hidden}
.evoro-skel__b::after{content:"";position:absolute;inset:0;transform:translateX(-100%);background:linear-gradient(90deg,transparent,rgba(252,243,231,.85),transparent);animation:evoro-skel-shine 1.3s ease-in-out infinite}
@keyframes evoro-skel-shine{to{transform:translateX(100%)}}
@media (prefers-reduced-motion:reduce){.evoro-skel__b::after{animation:none;display:none}html.evoro-loading .evoro-skel{transition:none}}
.evoro-skel__msgbar{height:36px;background:#1B2236}
.evoro-skel__header{display:flex;align-items:center;gap:16px;height:60px;padding:0 24px;border-bottom:1px solid #F1ECE4}
.evoro-skel__logo{width:110px;height:26px}
.evoro-skel__search{display:none;flex:1;height:44px;border-radius:999px}
.evoro-skel__icons{display:flex;gap:14px;margin-left:auto}
.evoro-skel__icon{width:24px;height:24px;border-radius:50%}
.evoro-skel__nav{display:none}
.evoro-skel__wrap{padding:24px}
.evoro-skel__hero{height:52vh;border-radius:0}
.evoro-skel__title{width:220px;max-width:60%;height:28px;margin:8px auto 24px}
.evoro-skel__circles{display:flex;gap:16px;justify-content:flex-start;margin:8px 0 32px;overflow:hidden}
.evoro-skel__catitem{flex:0 0 auto;width:84px;display:flex;flex-direction:column;align-items:center;gap:10px}
.evoro-skel__circle{width:84px;height:84px;border-radius:50%}
.evoro-skel__cards{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}
.evoro-skel__card{display:flex;flex-direction:column;gap:10px}
.evoro-skel__cardimg{aspect-ratio:3/4;border-radius:6px}
.evoro-skel__line{height:12px;width:100%}
.evoro-skel__line.is-90{width:90%}.evoro-skel__line.is-80{width:80%}.evoro-skel__line.is-70{width:70%}.evoro-skel__line.is-60{width:60%}.evoro-skel__line.is-40{width:40%}.evoro-skel__line.is-30{width:30%}
.evoro-skel__line.is-tall{height:22px}
.evoro-skel__text{max-width:880px;margin:0 auto;display:flex;flex-direction:column;gap:14px}
.evoro-skel__text .evoro-skel__title{margin:16px 0 18px}
.evoro-skel__product{display:grid;gap:24px}
.evoro-skel__photos{display:grid;grid-template-columns:1fr;gap:12px}
.evoro-skel__photo{aspect-ratio:3/4;border-radius:6px}
.evoro-skel__photo~.evoro-skel__photo{display:none}
.evoro-skel__summary{display:flex;flex-direction:column;gap:14px}
.evoro-skel__summary .evoro-skel__title{margin:0;width:75%;max-width:none;height:32px}
.evoro-skel__pills{display:flex;gap:10px;margin:6px 0}
.evoro-skel__pill{width:52px;height:40px;border-radius:0}
.evoro-skel__button{height:52px;border-radius:0;margin:6px 0 10px}
@media (min-width:768px){
.evoro-skel__wrap{padding:32px 48px}
.evoro-skel__header{padding:0 48px}
.evoro-skel__cards{grid-template-columns:repeat(3,minmax(0,1fr))}
.evoro-skel__catitem{width:110px}.evoro-skel__circle{width:110px;height:110px}
.evoro-skel__product{grid-template-columns:minmax(0,1.3fr) minmax(0,1fr);gap:48px}
.evoro-skel__photos{grid-template-columns:1fr 1fr}
.evoro-skel__photo~.evoro-skel__photo{display:block}
.evoro-skel__hero{height:60vh}
}
@media (min-width:1024px){
.evoro-skel__msgbar{height:40px}
.evoro-skel__header{height:76px;gap:24px;padding:0 80px}
.evoro-skel__logo{width:140px;height:32px}
.evoro-skel__search{display:block;max-width:1240px}
.evoro-skel__icons{margin-left:0}
.evoro-skel__nav{display:flex;justify-content:center;align-items:center;gap:32px;height:52px;border-bottom:1px solid #F1ECE4}
.evoro-skel__navitem{width:72px;height:12px}
.evoro-skel__wrap{padding:40px 80px}
.evoro-skel__cards{grid-template-columns:repeat(4,minmax(0,1fr));gap:24px}
.evoro-skel__circles{justify-content:center}
.evoro-skel__catitem{width:140px}.evoro-skel__circle{width:140px;height:140px}
.evoro-skel__hero{height:calc(100vh - 168px);min-height:420px}
}
@media (min-width:1281px){.evoro-skel__cards{grid-template-columns:repeat(5,minmax(0,1fr))}}
CSS;
}

/** Customize → Loading screen: on/off. */
add_action( 'customize_register', function ( WP_Customize_Manager $wp_customize ): void {
	$wp_customize->add_section( 'evoro_page_skeleton', [ 'title' => 'Loading screen', 'priority' => 34, 'description' => 'A grey outline of the page shown while it loads (at most 3 seconds).' ] );
	$wp_customize->add_setting( EVORO_SKELETON_MOD, [
		'type'              => 'theme_mod',
		'default'           => true,
		'sanitize_callback' => fn( $v ) => (bool) $v,
		'transport'         => 'refresh',
	] );
	$wp_customize->add_control( EVORO_SKELETON_MOD, [
		'section' => 'evoro_page_skeleton',
		'label'   => 'Show the loading screen',
		'type'    => 'checkbox',
	] );
} );
