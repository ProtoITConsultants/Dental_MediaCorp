<?php
defined( 'ABSPATH' ) || exit;
$blocks = dmc_current();
if ( null !== $blocks ) {
	$id   = get_queried_object_id();
	$html = '';
	foreach ( $blocks as [ $type, $set ] ) $html .= dmc_block( $type, $set, $id );
	dmc_document( $html, dmc_bundles( $blocks ) );
	return;
}
/* the Elementor editor, or a page that also holds other widgets */
the_post();
$editor = dmc_is_editor();
if ( $editor || get_post_meta( get_the_ID(), '_elementor_edit_mode', true ) ) {
	ob_start();
	the_content();
	$html = ob_get_clean();
	$own  = dmc_bundles( array_filter( array_map( fn( $t ) => str_contains( $html, "dmc-$t" ) ? [ $t, [] ] : null, array_keys( dmc_blocks() ) ) ) );
	$own  = $own && [ 'legal' ] !== $own ? $own : [ 'service' ];
	dmc_document( $html, $editor ? [ ...array_diff( [ 'careers', 'legal', 'blog', 'cases', 'reviews', 'case', 'service', 'service-checks', 'home' ], $own ), ...$own ] : $own, $editor );
	return;
}
dmc_simple( '', get_the_title(), '', apply_filters( 'the_content', get_the_content() ) );
