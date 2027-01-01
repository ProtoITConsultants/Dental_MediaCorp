<?php
/* Header, mobile menu, footer, menus. */
defined( 'ABSPATH' ) || exit;

function dmc_menu_defaults() {
	$svc = [
		[ 'Dental Marketing', '/dental-marketing/', [ [ 'Dental Implant Marketing', '/dental-implant-marketing/' ], [ 'Full-Arch Marketing', '/full-arch-marketing/' ], [ 'Invisalign Marketing', '/invisalign-marketing/' ], [ 'General Dentistry Marketing', '/general-dentistry-marketing/' ], [ 'Multi-Location Marketing', '/multi-location-dental-marketing/' ] ] ],
		[ 'Dental Call Centre', '/dental-call-centre/' ], [ 'Dental Video Marketing', '/dental-video-marketing/' ], [ 'Dental SEO & AI SEO', '/dental-seo/' ],
		[ 'Dental Website Design', '/dental-website-design/' ], [ 'Consultation Training', '/treatment-coordinator-training/' ], [ 'Dental Reporting Dashboard', '/dental-reporting-dashboard/' ],
	];
	return [
		'services' => [ 'Header: services', $svc ],
		'main'     => [ 'Header: links', [ [ 'DMC Method', '/#dmc' ], [ 'Case Studies', '/case-studies/' ], [ 'Reviews', '/reviews/' ], [ 'FAQ', '/#faq' ], [ 'Blog', '/blog/' ] ] ],
		'foot1'    => [ 'Footer: services', [ $svc[0], [ 'Call Centre', '/dental-call-centre/' ], [ 'Video Marketing', '/dental-video-marketing/' ] ] ],
		'foot2'    => [ 'Footer: more services', [ [ 'SEO & AI SEO', '/dental-seo/' ], [ 'Website Design', '/dental-website-design/' ], [ 'Consultation Training', '/treatment-coordinator-training/' ] ] ],
		'foot3'    => [ 'Footer: company', [ [ 'Case Studies', '/case-studies/' ], [ 'The DMC Method', '/#dmc' ], [ 'FAQ', '/#faq' ], [ 'Blog', '/blog/' ], [ 'Careers', '/careers/' ] ] ],
		'legal'    => [ 'Footer: legal', [ [ 'Terms of Use', '/terms-of-service/' ], [ 'Privacy Policy', '/privacy-policy/' ] ] ],
	];
}
add_action( 'after_setup_theme', function () {
	register_nav_menus( array_map( fn( $m ) => $m[0], dmc_menu_defaults() ) );
	add_theme_support( 'title-tag' );
	add_theme_support( 'html5', [ 'script', 'style', 'gallery', 'caption' ] );
	add_theme_support( 'responsive-embeds' );
	add_image_size( 'dmc-480', 480 );
	add_image_size( 'dmc-1200', 1200 );
	add_image_size( 'dmc-1760', 1760 );
} );

/* [ [ title, url, children ] ]: the WordPress menu of that place, or the list above until one is assigned */
function dmc_menu( $loc ) {
	static $c = [];
	if ( isset( $c[ $loc ] ) ) return $c[ $loc ];
	$id    = get_nav_menu_locations()[ $loc ] ?? 0;
	$items = $id ? wp_get_nav_menu_items( $id ) : false;
	if ( ! $items ) return $c[ $loc ] = array_map( fn( $i ) => $i + [ 2 => [] ], dmc_menu_defaults()[ $loc ][1] );
	$kids = [];
	foreach ( $items as $i ) $kids[ (int) $i->menu_item_parent ][] = $i;
	$tree = fn( $p ) => array_map( fn( $i ) => [ html_entity_decode( $i->title, ENT_QUOTES, 'UTF-8' ), $i->url, array_map( fn( $s ) => [ html_entity_decode( $s->title, ENT_QUOTES, 'UTF-8' ), $s->url, [] ], $kids[ $i->ID ] ?? [] ) ], $kids[ $p ] ?? [] );
	return $c[ $loc ] = $tree( 0 );
}
function dmc_a( $item, $class = '', $after = '' ) {
	return '<a' . ( $class ? ' class="' . $class . '"' : '' ) . ' href="' . esc_url( dmc_url( $item[1] ) ) . '">' . esc_html( $item[0] ) . $after . '</a>';
}
function dmc_ph( $n, $w = 'ph' ) { return '<i class="' . $w . ' ph-' . $n . '" aria-hidden="true"></i>'; }
function dmc_brand( $attr = '' ) {
	return '<a class="brand" href="' . esc_url( home_url( '/' ) ) . '"' . $attr . '><img src="' . esc_url( get_template_directory_uri() ) . '/assets/dmc-mark.png" alt="' . esc_attr( dmc_site( 'company' ) ) . ' logo" width="28" height="28" /><span><b>' . esc_html( dmc_site( 'company' ) ) . '</b><small>Dental marketing</small></span></a>';
}

/* A link to a section of the home page works as a plain #link where this page has that section itself. */
function dmc_links( $html ) {
	$home = esc_url( home_url( '/' ) );
	preg_match_all( '/\sid="([\w-]+)"/', $html, $m );
	$ids  = array_flip( $m[1] );
	$here = is_page() ? '|' . preg_quote( esc_url( get_permalink() ), '~' ) : '';
	$html = preg_replace_callback( '~href="(?:' . preg_quote( $home, '~' ) . $here . ')#([\w-]+)"~', fn( $x ) => isset( $ids[ $x[1] ] ) ? 'href="#' . $x[1] . '"' : $x[0], $html );
	return isset( $ids['hero'] ) ? str_replace( 'class="brand" href="' . $home . '"', 'class="brand" href="#main"', $html ) : $html;
}

function dmc_is_section( $what ) {
	$t = is_page() ? get_page_template_slug( get_queried_object_id() ) : '';
	if ( 'services' === $what ) return 'tpl-service.php' === $t;
	return false;
}
function dmc_is_current( $url ) {
	if ( ! is_page() ) return false;
	$id = get_queried_object_id();
	foreach ( [ $id, wp_get_post_parent_id( $id ) ] as $p ) if ( $p && untrailingslashit( get_permalink( $p ) ) === untrailingslashit( dmc_url( $url ) ) ) return true;
	return false;
}

function dmc_header() {
	$svc = $mob = $main = $mmain = '';
	foreach ( dmc_menu( 'services' ) as $i => $s ) {
		if ( $s[2] ) {
			$svc .= '<div class="dd-sub">' . dmc_a( $s, '', ' ' . dmc_ph( 'caret-right' ) ) . '<div class="dd-fly">' . implode( '', array_map( 'dmc_a', $s[2] ) ) . '</div></div>';
			$mob .= '<li><div class="mnav-row">' . dmc_a( $s ) . '<button class="mnav-tg" type="button" aria-expanded="false" aria-controls="mnSub" aria-label="Show ' . esc_attr( $s[0] ) . ' treatments">' . dmc_ph( 'caret-down' ) . '</button></div><ul class="mnav-sub" id="mnSub" hidden>'
				. implode( '', array_map( fn( $x ) => '<li>' . dmc_a( $x ) . '</li>', $s[2] ) ) . '</ul></li>';
		} else {
			$svc .= dmc_a( $s );
			$mob .= '<li>' . dmc_a( $s ) . '</li>';
		}
	}
	$links = dmc_menu( 'main' );
	$last  = count( $links ) - 1;
	$blog  = '';
	foreach ( $links as $i => $l ) {
		$cur    = dmc_is_current( $l[1] ) ? 'is-cur' : '';
		$mmain .= '<li>' . dmc_a( $l ) . '</li>';
		if ( $i === $last ) $blog = dmc_a( $l, trim( "nav-txt $cur" ) );
		else $main .= dmc_a( $l, $cur );
	}
	// the footer's company links that the bar has no room for (Careers) close the phone menu's list
	$in = array_column( $links, 1 );
	foreach ( dmc_menu( 'foot3' ) as $l ) if ( ! in_array( $l[1], $in, true ) ) $mmain .= '<li>' . dmc_a( $l ) . '</li>';
	$call = esc_url( home_url( '/#contact' ) );
	return '<header class="top" id="top"><nav class="nav" aria-label="Primary">' . dmc_brand( ' aria-label="Dental Media Corp home"' )
		. '<div class="menu"><div class="dd"><a class="dd-t' . ( dmc_is_section( 'services' ) ? ' is-cur' : '' ) . '" href="' . esc_url( home_url( '/#services' ) ) . '" aria-haspopup="true">Services ' . dmc_ph( 'caret-down' ) . '</a><div class="dd-m" aria-label="Services">' . $svc . '</div></div>' . $main . '</div>'
		. '<div class="nav-r">' . $blog . '<a class="nav-cta" href="' . $call . '">Book a Call</a><button class="burger" type="button" aria-controls="mnav" aria-expanded="false" aria-label="Open menu"><div><span></span><span></span><span></span></div></button></div></nav></header>'
		. '<div class="mnav" id="mnav" role="dialog" aria-modal="true" aria-label="Menu" hidden><div class="mnav-in"><div class="mnav-hd">' . dmc_brand( ' aria-label="Dental Media Corp home"' ) . '<button class="mnav-x" type="button" aria-label="Close menu">' . dmc_ph( 'x' ) . '</button></div>'
		. '<p class="mnav-cap">Services:</p><ul class="mnav-list">' . $mob . '</ul><div class="mnav-rule"></div><ul class="mnav-list mnav-2">' . $mmain . '</ul>'
		. '<div class="mnav-foot">' . dmc_cta( 'Book a Strategy Call', '/#contact', 'light' ) . '<small>© ' . wp_date( 'Y' ) . ' ' . esc_html( dmc_site( 'company' ) ) . '</small></div></div></div>';
}

function dmc_footer() {
	$ul  = fn( $loc, $name ) => '<nav aria-label="' . $name . '"><ul>' . implode( '', array_map( fn( $i ) => '<li>' . dmc_a( $i ) . ( $i[2] ? '<ul class="f-sub">' . implode( '', array_map( fn( $s ) => '<li>' . dmc_a( $s ) . '</li>', $i[2] ) ) . '</ul>' : '' ) . '</li>', dmc_menu( $loc ) ) ) . '</ul></nav>';
	$soc = '';
	foreach ( [ 'facebook' => 'Facebook', 'instagram' => 'Instagram', 'youtube' => 'YouTube', 'tiktok' => 'TikTok', 'x' => 'X' ] as $k => $n )
		if ( $u = dmc_site( $k ) ) $soc .= '<li><a href="' . esc_url( $u ) . '" target="_blank" rel="noopener" aria-label="' . esc_attr( dmc_site( 'company' ) . " on $n" ) . '">' . dmc_ph( "$k-logo" ) . '</a></li>';
	$ctry = array_filter( array_map( 'trim', explode( ',', dmc_site( 'countries' ) ) ) );
	// a country with its own published page opens it; anything else goes to its row on the Locations page
	$loc  = fn( $n, $t ) => '<a href="' . esc_url( home_url( ( $s = sanitize_title( $n ) ) && ( $p = get_page_by_path( $s ) ) && 'publish' === $p->post_status ? "/$s/" : "/locations/#$s" ) ) . '">' . esc_html( $t ) . '</a>';
	$ctry = $ctry ? '<ul class="f-ctry" aria-label="Locations"><li>' . implode( '</li><li>', array_map( fn( $n ) => $loc( $n, $n ), $ctry ) ) . '</li></ul>' : '';
	return '<div class="sbreak" aria-hidden="true"></div><footer class="foot"><div class="wrap f-g"><div>' . dmc_brand( ' aria-label="Dental Media Corp home"' ) . '<p class="f-tag">' . esc_html( dmc_site( 'tagline' ) ) . '</p>'
		. ( $soc ? '<ul class="f-soc" aria-label="Follow us">' . $soc . '</ul>' : '' ) . '</div>'
		. '<div class="f-cols">' . $ul( 'foot1', 'Services' ) . $ul( 'foot2', 'More services' ) . $ul( 'foot3', 'Company' ) . '</div>'
		. '<div class="f-big"><form class="f-ask"><input type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true" style="position: absolute; left: -9999px; width: 1px; height: 1px; opacity: 0" />'
		. dmc_ph( 'envelope-simple f-ask-i' ) . dmc_ph( 'file-text f-ask-t' ) . '<textarea name="q" rows="1" placeholder="Write your query" aria-label="Your query"></textarea>'
		. '<div class="f-ask-e" inert><div><input type="email" name="email" placeholder="Please enter your email" aria-label="Your email" autocomplete="email" /></div></div>'
		. '<button class="f-ask-c" type="button" aria-label="Close the form">' . dmc_ph( 'caret-up' ) . '</button><button type="submit" aria-label="Send your query">' . dmc_ph( 'paper-plane-tilt', 'ph-fill' ) . '</button></form><div class="f-end"><div class="f-loc">' . $loc( dmc_site( 'city' ), 'Headquarters: ' . dmc_site( 'city' ) ) . $ctry . '</div>' . dmc_cta( 'Book Now', '/#contact', 'light' ) . '</div></div></div>'
		. '<div class="f-bot"><span>© ' . wp_date( 'Y' ) . ' ' . esc_html( dmc_site( 'company' ) ) . '</span><nav aria-label="Legal">' . implode( '', array_map( fn( $i ) => dmc_a( $i ), dmc_menu( 'legal' ) ) ) . '</nav></div></footer>';
}
