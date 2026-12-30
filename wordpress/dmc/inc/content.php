<?php
/* The content that lives once and shows in several places: services, case studies, reviews, FAQs and the site's details.
   Edited through ACF. Read here as plain post meta, so pages render without loading ACF's field code. */
defined( 'ABSPATH' ) || exit;

/* field = name => [ ACF type, label, extra settings ] */
function dmc_acf_fields() {
	$pic = [ 'return_format' => 'id', 'preview_size' => 'medium' ];
	$pos = [ 'text', 'Position of the photo', [ 'placeholder' => '50% 50%', 'wrapper' => [ 'width' => 33 ] ] ];
	return [
		'service' => [ 'Service', [ [ 'page_template', '==', 'tpl-service.php' ] ], [
			'home'     => [ 'true_false', 'Show on the home page', [ 'ui' => 1, 'instructions' => 'The order is the page’s Order number.' ] ],
			'question' => [ 'text', 'Card: question' ], 'text' => [ 'textarea', 'Card: text', [ 'rows' => 3 ] ],
			'card'     => [ 'image', 'Card: photo', $pic ], 'card_pos' => $pos,
		] ],
		'case'    => [ 'Case study', [ [ 'page_template', '==', 'tpl-case.php' ] ], [
			'name'    => [ 'text', 'Clinic' ], 'service' => [ 'text', 'Service' ],
			'revenue' => [ 'text', 'Revenue', [ 'placeholder' => '$97,000', 'wrapper' => [ 'width' => 25 ] ] ], 'revenue_short' => [ 'text', 'Revenue, short', [ 'placeholder' => '$97k', 'wrapper' => [ 'width' => 25 ] ] ],
			'spend'   => [ 'text', 'Ad spend', [ 'placeholder' => '$5,000', 'wrapper' => [ 'width' => 25 ] ] ], 'spend_short' => [ 'text', 'Ad spend, short', [ 'placeholder' => '$5k', 'wrapper' => [ 'width' => 25 ] ] ],
			'roas'    => [ 'text', 'Return on ad spend', [ 'placeholder' => '19.4×', 'wrapper' => [ 'width' => 33 ] ] ], 'spend_note' => [ 'text', 'Note after the ad spend', [ 'placeholder' => '(est.)', 'wrapper' => [ 'width' => 33 ] ] ], 'show_rate' => [ 'text', 'Show rate (optional)', [ 'wrapper' => [ 'width' => 33 ] ] ],
			'photo'   => [ 'image', 'Large photo at the top of the page', $pic ], 'photo_pos' => $pos, 'photo_pos_m' => [ 'text', 'Position on phones', $pos[2] ],
			'card'    => [ 'image', 'Photo on the home page', $pic ], 'card_pos' => $pos,
			'list'    => [ 'image', 'Photo on the Case Studies page', $pic ], 'list_pos' => $pos,
		] ],
		'faqs'    => [ 'FAQs', [ [ 'post_type', '==', 'page' ] ], [
			'faqs' => [ 'repeater', 'Questions', [ 'layout' => 'block', 'button_label' => 'Add a question', 'instructions' => 'Shown by the FAQs block of this page, and given to Google as FAQ data.', 'collapsed' => 'field_dmc_faqs_q' ], [
				'q' => [ 'text', 'Question' ], 'a' => [ 'wysiwyg', 'Answer', [ 'toolbar' => 'basic', 'media_upload' => 0 ] ],
			] ],
		] ],
		'review'  => [ 'Review', [ [ 'post_type', '==', 'dmc_review' ] ], [
			'role'   => [ 'text', 'Role or clinic', [ 'instructions' => 'The title above is the person’s name; the Featured image is their photo.' ] ],
			'quote'  => [ 'textarea', 'Quote', [ 'rows' => 4 ] ],
			'video'  => [ 'text', 'YouTube video id', [ 'placeholder' => 'xulePDv7Zt8' ] ],
			'google' => [ 'true_false', 'Google review (shows the Google logo)', [ 'ui' => 1 ] ], 'tall' => [ 'true_false', 'The video is vertical', [ 'ui' => 1 ] ],
		] ],
		'site'    => [ 'Site settings', [ [ 'options_page', '==', 'dmc-site' ] ], [
			'tagline'   => [ 'text', 'Footer line' ], 'city' => [ 'text', 'City' ], 'countries' => [ 'text', 'Countries (a comma between them)', [ 'default_value' => 'Canada, United States, Australia' ] ], 'company' => [ 'text', 'Company name' ],
			'facebook'  => [ 'url', 'Facebook' ], 'instagram' => [ 'url', 'Instagram' ], 'youtube' => [ 'url', 'YouTube' ], 'tiktok' => [ 'url', 'TikTok' ], 'x' => [ 'url', 'X' ],
		] ],
	];
}
function dmc_site_defaults() {
	return [ 'tagline' => 'The complete dental marketing & patient acquisition system.', 'city' => 'Calgary, Alberta', 'countries' => 'Canada, United States, Australia', 'company' => 'Dental Media Corp',
		'facebook' => 'https://www.facebook.com/p/Dental-Media-Corp-61578676050551/', 'instagram' => 'https://www.instagram.com/dentalmediacorp/', 'youtube' => 'https://www.youtube.com/@DentalMediaCorp', 'tiktok' => 'https://www.tiktok.com/@dentalmediacorp', 'x' => 'https://x.com/DentalMediaCorp' ];
}

add_action( 'init', function () {
	register_post_type( 'dmc_review', [
		'labels' => [ 'name' => 'Reviews', 'singular_name' => 'Review', 'add_new_item' => 'Add a review', 'edit_item' => 'Edit review', 'featured_image' => 'Photo', 'set_featured_image' => 'Set photo' ],
		'public' => false, 'show_ui' => true, 'menu_icon' => 'dashicons-format-quote', 'menu_position' => 21, 'supports' => [ 'title', 'thumbnail', 'page-attributes' ],
	] );
	add_theme_support( 'post-thumbnails' );
} );

add_action( 'acf/init', function () {
	if ( ! function_exists( 'acf_add_local_field_group' ) ) return;
	if ( function_exists( 'acf_add_options_page' ) ) acf_add_options_page( [ 'page_title' => 'Site settings', 'menu_slug' => 'dmc-site', 'capability' => 'manage_options', 'icon_url' => 'dashicons-admin-settings', 'position' => 22 ] );
	$make = function ( $fields, $pre, $sub = false ) use ( &$make ) {
		$o = [];
		foreach ( $fields as $n => $f ) {
			$x = [ 'key' => "field_{$pre}_$n", 'name' => $sub ? $n : "dmc_$n", 'type' => $f[0], 'label' => $f[1] ] + ( $f[2] ?? [] );
			if ( isset( $f[3] ) ) $x['sub_fields'] = $make( $f[3], "{$pre}_$n", true );
			$o[] = $x;
		}
		return $o;
	};
	foreach ( dmc_acf_fields() as $g => [ $title, $where, $fields ] ) {
		acf_add_local_field_group( [
			'key' => "group_dmc_$g", 'title' => $title, 'fields' => $make( $fields, 'faqs' === $g ? 'dmc' : "dmc_$g" ), 'position' => 'normal', 'menu_order' => 'faqs' === $g ? 5 : 0,
			'location' => array_map( fn( $w ) => [ [ 'param' => $w[0], 'operator' => $w[1], 'value' => $w[2] ] ], $where ),
		] );
	}
} );

/* write values the way ACF stores them (the importer uses it) */
function dmc_save( $post_id, $group, $values ) {
	foreach ( $values as $k => $v ) {
		if ( 'options' === $post_id ) {
			update_option( "options_dmc_$k", $v, false );
			update_option( "_options_dmc_$k", "field_dmc_{$group}_$k", false );
			continue;
		}
		$ref = 'faqs' === $group ? 'field_dmc_faqs' : "field_dmc_{$group}_$k";
		if ( 'faqs' === $group ) {
			foreach ( $v as $i => $row ) foreach ( $row as $s => $x ) {
				update_post_meta( $post_id, "dmc_faqs_{$i}_$s", wp_slash( $x ) );
				update_post_meta( $post_id, "_dmc_faqs_{$i}_$s", "field_dmc_faqs_$s" );
			}
			$v = count( $v );
		}
		update_post_meta( $post_id, "dmc_$k", is_string( $v ) ? wp_slash( $v ) : $v );
		update_post_meta( $post_id, "_dmc_$k", $ref );
	}
}

function dmc_fields( $post_id, $group ) {
	$o = [];
	foreach ( dmc_acf_fields()[ $group ][2] as $k => $f ) $o[ $k ] = get_post_meta( $post_id, "dmc_$k", true );
	return $o;
}
function dmc_site( $k ) {
	$v = get_option( "options_dmc_$k", null );
	return null === $v ? dmc_site_defaults()[ $k ] ?? '' : $v;
}
/* before launch the new pages are private, so administrators see them in lists too */
function dmc_status() { return dmc_live() ? [ 'publish' ] : [ 'publish', 'private' ]; }

function dmc_pages_by( $tpl ) {
	static $c = [];
	return $c[ $tpl ] ??= get_posts( [ 'post_type' => 'page', 'numberposts' => 100, 'orderby' => 'menu_order', 'order' => 'ASC', 'post_status' => dmc_status(), 'meta_key' => '_wp_page_template', 'meta_value' => $tpl, 'suppress_filters' => false ] );
}
function dmc_prime( $rows, $keys ) {
	$ids = [];
	foreach ( $rows as $r ) foreach ( $keys as $k ) if ( is_numeric( $r[ $k ] ?? '' ) ) $ids[] = (int) $r[ $k ];
	if ( $ids ) _prime_post_caches( array_unique( $ids ), false, true );
	return $rows;
}
function dmc_services() {
	$o = [];
	foreach ( dmc_pages_by( 'tpl-service.php' ) as $p ) {
		$f = dmc_fields( $p->ID, 'service' );
		if ( $f['home'] ) $o[] = $f + [ 'name' => $p->post_title, 'link' => get_permalink( $p ) ];
	}
	return dmc_prime( $o, [ 'card' ] );
}
function dmc_case( $id ) { $f = dmc_fields( $id, 'case' ); $f['name'] = $f['name'] ?: get_post_field( 'post_title', $id ); return $f; }
function dmc_cases() {
	return dmc_prime( array_map( fn( $p ) => dmc_case( $p->ID ) + [ 'link' => get_permalink( $p ) ], dmc_pages_by( 'tpl-case.php' ) ), [ 'card', 'list' ] );
}
function dmc_reviews() {
	static $r;
	if ( isset( $r ) ) return $r;
	$r = [];
	foreach ( get_posts( [ 'post_type' => 'dmc_review', 'numberposts' => 50, 'orderby' => 'menu_order', 'order' => 'ASC' ] ) as $p )
		$r[] = dmc_fields( $p->ID, 'review' ) + [ 'name' => $p->post_title, 'photo' => get_post_thumbnail_id( $p ) ];
	return $r = dmc_prime( $r, [ 'photo' ] );
}
function dmc_faqs( $id ) {
	$o = [];
	for ( $i = 0, $n = (int) get_post_meta( $id, 'dmc_faqs', true ); $i < $n; $i++ ) {
		$q = get_post_meta( $id, "dmc_faqs_{$i}_q", true );
		if ( $q ) $o[] = [ 'q' => $q, 'a' => wpautop( get_post_meta( $id, "dmc_faqs_{$i}_a", true ) ) ];
	}
	return $o;
}

/* before launch an administrator's home page is the new one */
if ( ! dmc_live() && ! is_admin() ) {
	add_filter( 'pre_option_show_on_front', fn( $v ) => get_option( 'dmc_home' ) ? 'page' : $v );
	add_filter( 'pre_option_page_on_front', fn( $v ) => get_option( 'dmc_home' ) ?: $v );
}
