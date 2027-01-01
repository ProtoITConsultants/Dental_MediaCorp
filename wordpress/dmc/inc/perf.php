<?php
/* The HTML document. Styles and icons are inlined per page, fonts and scripts come from this theme, and pages made only of
   our blocks load nothing from the page builder. */
defined( 'ABSPATH' ) || exit;

/* the blocks of the page being shown; null = let Elementor / WordPress render it */
function dmc_current() {
	static $r = false;
	if ( false !== $r ) return $r;
	$r = null;
	if ( is_page() && ! dmc_is_editor() && ! post_password_required( get_queried_object_id() ) ) $r = dmc_page_blocks( dmc_shown_id() );
	return $r;
}
function dmc_is_editor() {
	return isset( $_GET['elementor-preview'] ) || ( class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance->preview && \Elementor\Plugin::$instance->preview->is_preview_mode() );
}
/* a page preview from the editor shows the unsaved version */
function dmc_shown_id() {
	$id = get_queried_object_id();
	if ( is_preview() && current_user_can( 'edit_post', $id ) && ( $a = wp_get_post_autosave( $id ) ) && get_post_meta( $a->ID, '_elementor_data', true ) ) return $a->ID;
	return $id;
}

function dmc_css( $bundles, $html ) {
	$u = get_template_directory_uri() . '/assets';
	$c = '';
	foreach ( [ [ 'Satoshi', 400, 'normal', 'satoshi-400' ], [ 'Satoshi', 500, 'normal', 'satoshi-500' ], [ 'Satoshi', 700, 'normal', 'satoshi-700' ], [ 'Instrument Serif', 400, 'italic', 'iserif-italic' ] ] as $f )
		$c .= "@font-face{font-family:\"$f[0]\";font-weight:$f[1];font-style:$f[2];font-display:swap;src:url($u/fonts/$f[3].woff2) format(\"woff2\")}";
	// the careers page's sheet is style.css below its header (the live host can't take new files)
	foreach ( $bundles as $b ) $c .= 'careers' === $b ? preg_replace( '~^/\*.*?\*/\s*~s', '', file_get_contents( DMC_DIR . '/style.css' ) ) : file_get_contents( DMC_DIR . "/assets/css/$b.css" );
	$c = str_replace( '%PRE%', "$u/img/v11/mark-pre.webp", $c );
	// only the icons this page shows, plus the ones the scripts put in
	preg_match_all( '/\bph(?:-(fill|bold))? ph-([a-z-]+)/', $html, $m, PREG_SET_ORDER );
	$need = [ 'regular/check' => 1, 'fill/paper-plane-tilt' => 1 ];
	foreach ( $m as $x ) $need[ ( $x[1] ?: 'regular' ) . '/' . $x[2] ] = 1;
	$c .= '.nw{white-space:nowrap}.ph,.ph-fill,.ph-bold{line-height:0!important;font-style:normal}:is(.ph,.ph-fill,.ph-bold)::before{content:"";display:inline-block;width:1em;height:1em;vertical-align:-.0625em;background:currentColor;-webkit-mask:var(--i) center/100% 100% no-repeat;mask:var(--i) center/100% 100% no-repeat}';
	foreach ( array_intersect_key( dmc_json( 'icons' ), $need ) as $k => $svg ) {
		$svg = "<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 256 256'>" . str_replace( '"', "'", $svg ) . '</svg>';
		$c  .= '.' . str_replace( ' ', '.', dmc_icon( $k ) ) . '{--i:url("data:image/svg+xml,' . str_replace( [ '%', '#', '<', '>' ], [ '%25', '%23', '%3C', '%3E' ], $svg ) . '")}';
	}
	return $c;
}

/* the page's first script: top of the page on every visit, and the loader only on the first page of a visit */
const DMC_BOOT = 'if("scrollRestoration"in history)history.scrollRestoration="manual";if(!location.hash)scrollTo(0,0);addEventListener("pageshow",e=>{if(e.persisted&&!location.hash)scrollTo(0,0)});{let s=false;try{s=sessionStorage.getItem("dmc-pre")==="1";sessionStorage.setItem("dmc-pre","1")}catch(e){}if(!s&&!matchMedia("(prefers-reduced-motion: reduce)").matches){const c=document.documentElement.classList;c.add("is-pre");setTimeout(()=>window.gsap||c.remove("is-pre"),6000)}}'
	. 'window.__preWait=()=>{const h=document.querySelector("main img[fetchpriority=high]");return Promise.race([Promise.all([h&&h.decode?h.decode().catch(()=>{}):0,document.fonts?document.fonts.ready:0]),new Promise(r=>setTimeout(r,1200))])};';

function dmc_document( $main, $bundles, $editor = false ) {
	$body = '<a class="skip" href="#main">Skip to content</a>';
	if ( str_contains( $main, '#g-logo' ) || $editor ) $body .= '<svg width="0" height="0" style="position: absolute" aria-hidden="true"><defs><symbol id="g-logo" viewBox="0 0 48 48"><path fill="#FFC107" d="M43.611 20.083H42V20H24v8h11.303c-1.649 4.657-6.08 8-11.303 8-6.627 0-12-5.373-12-12s5.373-12 12-12c3.059 0 5.842 1.154 7.961 3.039l5.657-5.657C34.046 6.053 29.268 4 24 4 12.955 4 4 12.955 4 24s8.955 20 20 20 20-8.955 20-20c0-1.341-.138-2.65-.389-3.917z"/><path fill="#FF3D00" d="M6.306 14.691l6.571 4.819C14.655 15.108 18.961 12 24 12c3.059 0 5.842 1.154 7.961 3.039l5.657-5.657C34.046 6.053 29.268 4 24 4 16.318 4 9.656 8.337 6.306 14.691z"/><path fill="#4CAF50" d="M24 44c5.166 0 9.86-1.977 13.409-5.192l-6.19-5.238A11.91 11.91 0 0 1 24 36c-5.202 0-9.619-3.317-11.283-7.946l-6.522 5.025C9.505 39.556 16.227 44 24 44z"/><path fill="#1976D2" d="M43.611 20.083H42V20H24v8h11.303a12.04 12.04 0 0 1-4.087 5.571l.003-.002 6.19 5.238C36.971 39.205 44 34 44 24c0-1.341-.138-2.65-.389-3.917z"/></symbol></defs></svg>';
	$body .= dmc_header() . '<main id="main">' . $main . '</main>';
	if ( str_contains( $main, 'q-play' ) ) $body .= '<div class="vbox" id="vbox" role="dialog" aria-modal="true" aria-label="Video testimonial" hidden><button class="vbox-x" type="button" aria-label="Close video">' . dmc_ph( 'x' ) . '</button><div class="vbox-f" id="vboxF"></div></div>';
	$body = dmc_links( $body . dmc_footer() );
	$u    = esc_url( get_template_directory_uri() );
	$css  = dmc_css( $bundles, $editor ? implode( ' ', array_map( 'dmc_icon', array_keys( dmc_json( 'icons' ) ) ) ) : $body );
	if ( $editor ) $css .= 'main .e-con:has(>.elementor-widget),main .e-con{--padding-top:0px;--padding-bottom:0px;--padding-left:0px;--padding-right:0px;--row-gap:0px;--column-gap:0px}main .elementor-widget{width:100%}';
	?><!doctype html>
<html lang="<?php echo esc_attr( dmc_lang() ); ?>">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<?php foreach ( [ 'satoshi-400', 'satoshi-500', 'satoshi-700', 'iserif-italic' ] as $f ) echo "<link rel=\"preload\" href=\"$u/assets/fonts/$f.woff2\" as=\"font\" type=\"font/woff2\" crossorigin />\n"; ?>
<style><?php echo $css; // phpcs:ignore -- the theme's own stylesheet ?></style>
<meta name="theme-color" content="#0F1716" />
<?php if ( ! has_site_icon() ) echo "<link rel=\"icon\" href=\"$u/assets/dmc-mark.png\" type=\"image/png\" />\n"; ?>
<script>window.DMC=<?php echo wp_json_encode( [ 'query' => rest_url( 'dmc/v1/query' ) ], JSON_UNESCAPED_SLASHES ); ?>;</script>
<?php wp_head(); ?>
</head>
<?php if ( $editor ) : ?>
<body <?php body_class(); ?>>
<?php else : ?>
<body>
<script><?php echo DMC_BOOT; // phpcs:ignore ?></script>
<div class="pre" id="pre" aria-hidden="true"><div class="pre-obj"></div><span class="pre-b"><img src="<?php echo $u; ?>/assets/dmc-mark.png" alt="" width="22" height="22" />Dental Media Corp</span></div>
<span class="pre-edge" id="preEdge" aria-hidden="true"></span>
<?php endif;
	wp_body_open();
	echo $body; // phpcs:ignore -- every value is escaped where it is put in
	wp_footer();
	echo "\n</body>\n</html>";
}

/* plain pages of the theme itself: a post, a list of posts, not found */
function dmc_simple( $title, $text, $html = '' ) {
	$h = '<section class="rvh" aria-labelledby="lg-title"><div class="wrap"><div class="rvh-in"><div><h1 class="t-h1" id="lg-title">' . dmc_heading( $title, 'h' ) . '</h1></div><div><p class="rvh-txt">' . esc_html( $text ) . '</p></div></div></div></section>';
	if ( $html ) $h .= '<section class="lgl"><div class="wrap"><div class="lg"><div class="lg-t">' . $html . '</div></div></div></section>';
	dmc_document( $h, [ 'legal' ] );
}

/* ---------- scripts and styles ---------- */
add_action( 'wp_enqueue_scripts', function () {
	if ( dmc_is_editor() ) return;
	$u = get_template_directory_uri() . '/assets/js/';
	wp_enqueue_script( 'dmc-lib', $u . 'lib.js', [], DMC_V, [ 'strategy' => 'defer' ] );
	wp_enqueue_script( 'dmc', $u . 'dmc.js', [ 'dmc-lib' ], DMC_V, [ 'strategy' => 'defer' ] );
} );

/* On pages made of our blocks: drop what page builders and WordPress add for their own blocks. Anything else a plugin
   adds later (analytics, a chat button) stays. */
function dmc_strip() {
	$post = is_singular( 'post' ) && ! get_post_meta( get_queried_object_id(), '_elementor_edit_mode', true );
	if ( null === dmc_current() && ! $post ) return;
	$ours = '~/plugins/(elementor|elementor-pro|pro-elements|essential-addons|royal-elementor|header-footer-elementor|elementskit)|/uploads/elementor/|/uploads/essential-addons~';
	foreach ( [ wp_styles(), wp_scripts() ] as $d ) {
		foreach ( $d->queue as $h ) {
			$src = $d->registered[ $h ]->src ?? '';
			if ( preg_match( $ours, (string) $src ) || preg_match( '/^(elementor|e-|widget-|swiper|google-fonts|wp-block-library|global-styles|classic-theme-styles|wp-emoji|wp-img-auto-sizes)/', $h ) ) $d->dequeue( $h );
		}
	}
}
add_action( 'wp_enqueue_scripts', 'dmc_strip', PHP_INT_MAX );
add_action( 'wp_print_styles', 'dmc_strip', PHP_INT_MAX );
add_action( 'wp_footer', 'dmc_strip', 1 );
add_action( 'wp_print_footer_scripts', 'dmc_strip', 0 );

add_action( 'init', function () {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
	foreach ( [ 'wp_generator', 'rsd_link', 'wlwmanifest_link', 'wp_shortlink_wp_head', 'rest_output_link_wp_head', 'wp_oembed_add_discovery_links', 'feed_links', 'feed_links_extra' ] as $f ) {
		remove_action( 'wp_head', $f );
		foreach ( [ 2, 3 ] as $p ) remove_action( 'wp_head', $f, $p );
	}
	remove_action( 'template_redirect', 'rest_output_link_header', 11 );
	add_filter( 'emoji_svg_url', '__return_false' );
} );
add_filter( 'wp_img_tag_add_auto_sizes', '__return_false' );
add_filter( 'elementor/frontend/print_google_fonts', '__return_false' );
/* hovering a link fetches that page, so the click opens it at once */
add_filter( 'wp_speculation_rules_configuration', fn( $c ) => is_array( $c ) ? [ 'mode' => 'prefetch', 'eagerness' => 'moderate' ] : $c );
/* our pages always use this theme's own template */
add_filter( 'template_include', fn( $t ) => null !== dmc_current() ? DMC_DIR . '/page.php' : $t, PHP_INT_MAX );

/* ---------- search engines ---------- */
/* the blog page has a button per topic, so WordPress's own bare category lists send visitors there and stay out of the sitemap */
add_action( 'template_redirect', function () {
	if ( is_category() && wp_safe_redirect( home_url( '/blog/' ), 301 ) ) exit;
}, 0 );
add_filter( 'rank_math/sitemap/exclude_taxonomy', fn( $no, $tax ) => 'category' === $tax ? true : $no, 10, 2 );
/* articles are signed by the company, not by whoever typed them in */
add_filter( 'get_the_author_display_name', fn( $n ) => is_singular( 'post' ) ? 'Dental Media Corp' : $n );
add_filter( 'rank_math/json_ld', function ( $d ) {
	if ( ! is_singular( 'post' ) || ! is_array( $d ) ) return $d;
	foreach ( $d as $k => $x ) {
		if ( 'ProfilePage' === $k || 'Person' === ( $x['@type'] ?? '' ) ) unset( $d[ $k ] );
		elseif ( isset( $x['author'] ) ) $d[ $k ]['author'] = [ '@type' => 'Organization', 'name' => 'Dental Media Corp', 'url' => home_url( '/' ) ];
	}
	return $d;
}, PHP_INT_MAX );
/* the country pages: each one tells search engines which country's English it is written for */
const DMC_COUNTRIES = [ 'canada' => 'en-CA', 'united-states' => 'en-US', 'australia' => 'en-AU' ];
function dmc_lang() { return is_page() ? DMC_COUNTRIES[ get_post_field( 'post_name', get_queried_object_id() ) ] ?? 'en-CA' : 'en-CA'; }
add_filter( 'rank_math/opengraph/facebook/og_locale', fn() => str_replace( '-', '_', dmc_lang() ) );
add_action( 'wp_head', function () {
	if ( ! is_page( array_keys( DMC_COUNTRIES ) ) ) return;
	foreach ( DMC_COUNTRIES + [ 'locations' => 'x-default' ] as $s => $l ) if ( ( $p = get_page_by_path( $s ) ) && 'publish' === $p->post_status ) echo '<link rel="alternate" hreflang="' . $l . '" href="' . esc_url( home_url( "/$s/" ) ) . "\" />\n";
}, 4 );
function dmc_schema() {
	$id = get_queried_object_id();
	$g  = json_decode( (string) get_post_meta( $id, 'dmc_schema', true ), true ) ?: [];
	$q  = array_filter( dmc_current() ?? [], fn( $b ) => 'faq' === $b[0] ) ? dmc_faqs( $id ) : [];
	if ( $q ) $g[] = [ '@type' => 'FAQPage', 'mainEntity' => array_map( fn( $f ) => [ '@type' => 'Question', 'name' => dmc_plain( $f['q'] ), 'acceptedAnswer' => [ '@type' => 'Answer', 'text' => trim( preg_replace( '/\s+/', ' ', dmc_plain( str_replace( '</p>', ' </p>', $f['a'] ) ) ) ) ] ], $q ) ];
	// the countries come from Site settings, the same list the footer shows
	$c = array_values( array_filter( array_map( 'trim', explode( ',', dmc_site( 'countries' ) ) ) ) );
	if ( $c ) foreach ( $g as $i => $x ) if ( isset( $x['areaServed'][0] ) ) $g[ $i ]['areaServed'] = array_map( fn( $n ) => [ '@type' => 'Country', 'name' => $n ], $c );
	// and so do the social addresses
	$s = array_values( array_filter( array_map( 'dmc_site', [ 'facebook', 'instagram', 'youtube', 'tiktok', 'x' ] ) ) );
	foreach ( $g as $i => $x ) if ( isset( $x['sameAs'] ) ) $g[ $i ]['sameAs'] = $s;
	return $g;
}
add_action( 'wp_head', function () {
	if ( null === dmc_current() ) return;
	if ( $g = dmc_schema() ) echo '<script type="application/ld+json">' . wp_json_encode( [ '@context' => 'https://schema.org', '@graph' => $g ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . "</script>\n";
	if ( defined( 'RANK_MATH_VERSION' ) || defined( 'WPSEO_VERSION' ) ) return;
	$id = get_queried_object_id();
	$m  = fn( $k ) => esc_attr( get_post_meta( $id, $k, true ) );
	echo '<meta name="description" content="' . $m( 'rank_math_description' ) . "\" />\n<meta property=\"og:type\" content=\"website\" />\n<meta property=\"og:locale\" content=\"en_CA\" />\n"
		. '<meta property="og:title" content="' . $m( 'rank_math_facebook_title' ) . "\" />\n" . '<meta property="og:description" content="' . $m( 'rank_math_facebook_description' ) . "\" />\n" . '<meta property="og:url" content="' . esc_url( get_permalink( $id ) ) . "\" />\n<meta name=\"twitter:card\" content=\"summary_large_image\" />\n";
}, 5 );
add_filter( 'pre_get_document_title', function ( $t ) {
	if ( defined( 'RANK_MATH_VERSION' ) || ! is_page() ) return $t;
	return esc_html( get_post_meta( get_queried_object_id(), 'rank_math_title', true ) ) ?: $t;
} );
/* the page already carries its own structured data */
add_filter( 'rank_math/json_ld', fn( $d ) => null !== dmc_current() && dmc_schema() ? [] : $d, PHP_INT_MAX );

/* SiteGround keeps finished pages in its own server cache. Its Speed Optimizer plugin would clear that after an edit, but it cannot
   run next to Rank Math (both ship a class called WP_Background_Process, in versions that do not fit together), so the theme
   sends the same "clear" request. Returns false on any other host. */
function dmc_clear_cache() {
	if ( function_exists( 'sg_cachepress_purge_everything' ) ) return false !== sg_cachepress_purge_everything();
	$sock = '/chroot/tmp/site-tools.sock';
	if ( ! @file_exists( $sock ) ) return false;
	$fp = @stream_socket_client( "unix://$sock", $no, $err, 5 );
	if ( ! $fp ) return false;
	stream_set_timeout( $fp, 5 );
	$host = preg_replace( '/^www\./', '', (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	fwrite( $fp, wp_json_encode( [ 'api' => 'domain-all', 'cmd' => 'update', 'params' => [ 'flush_cache' => '1', 'id' => $host, 'path' => '/(.*)' ], 'settings' => [ 'json' => 1 ] ], JSON_FORCE_OBJECT ) . "\n" );
	$r = json_decode( (string) fgets( $fp, 32768 ), true );
	fclose( $fp );
	return is_array( $r ) && ! isset( $r['err_code'] );
}
/* once per request, after everything is saved */
function dmc_clear_later() {
	static $on = false;
	if ( ! $on ) add_action( 'shutdown', 'dmc_clear_cache' );
	$on = true;
}
add_action( 'transition_post_status', function ( $new, $old, $post ) {
	if ( ( 'publish' === $new || 'publish' === $old ) && 'revision' !== $post->post_type ) dmc_clear_later();
}, 10, 3 );
foreach ( [ 'acf/save_post', 'elementor/editor/after_save', 'elementor/core/files/clear_cache', 'wp_update_nav_menu', 'customize_save_after', 'switch_theme', 'upgrader_process_complete', 'activated_plugin', 'deactivated_plugin', 'update_option_blogname', 'update_option_blogdescription', 'update_option_permalink_structure', 'edit_attachment' ] as $h ) add_action( $h, fn() => dmc_clear_later() );
