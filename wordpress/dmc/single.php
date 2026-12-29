<?php
/* a blog article: the blog page's head, the photo, the text, then three more to read */
defined( 'ABSPATH' ) || exit;
the_post();
if ( dmc_is_editor() || get_post_meta( get_the_ID(), '_elementor_edit_mode', true ) ) { require __DIR__ . '/page.php'; return; }
$post  = get_post();
$topic = dmc_topic( $post );
$html  = '<article class="blg art"><div class="wrap"><div class="blg-in"><header class="blg-top"><div><p class="eyb">' . esc_html( $topic ) . '</p><h1 class="t-h1">' . dmc_heading( get_the_title(), 'h' ) . '</h1></div><div class="blg-txt"><p>' . esc_html( $post->post_excerpt ) . '</p>'
	. '<div class="art-m"><span>' . dmc_mins( $post ) . ' min read</span><span><time datetime="' . esc_attr( get_the_date( 'Y-m-d' ) ) . '">' . esc_html( get_the_date( 'F j, Y' ) ) . '</time></span></div></div></header>';
if ( has_post_thumbnail() ) $html .= '<div class="art-p">' . dmc_img( get_post_thumbnail_id(), '(min-width: 1400px) 1330px, 94vw', [ 'hi', 'deco' ] ) . '</div>';
$html .= '<div class="art-g"><aside class="art-s"><p>Want more patients without more work for your front desk?</p>' . dmc_cta( 'Book a Strategy Call', '/#contact' ) . '</aside><div class="art-b">' . apply_filters( 'the_content', get_the_content() ) . '</div></div>';

/* the same topic first, then the newest */
$more = get_posts( [ 'numberposts' => 30, 'post_status' => 'publish', 'exclude' => [ $post->ID ] ] );
usort( $more, fn( $a, $b ) => ( dmc_topic( $b ) === $topic ) <=> ( dmc_topic( $a ) === $topic ) );
if ( $more ) {
	$html .= '<section class="art-n" aria-labelledby="more-title"><h2 id="more-title">Keep <span class="hl">reading.</span></h2><div class="bgrid">';
	foreach ( array_slice( $more, 0, 3 ) as $p ) $html .= '<article class="bc"><a class="bc-in" href="' . esc_url( get_permalink( $p ) ) . '"><div class="bc-fig"><div class="bc-media">' . dmc_img( get_post_thumbnail_id( $p ) ?: '@assets/img/v11/mark-pre.webp', '(min-width: 1200px) 31vw, (min-width: 700px) 46vw, 92vw', [ 'lazy', 'deco' ] ) . '</div></div><p class="bc-meta"><span>' . esc_html( dmc_topic( $p ) ) . '</span><span>' . dmc_mins( $p ) . ' min read</span></p><h3>' . esc_html( get_the_title( $p ) ) . '</h3></a></article>';
	$html .= '</div></section>';
}
dmc_document( $html . '</div></div></article>', [ 'blog' ] );
