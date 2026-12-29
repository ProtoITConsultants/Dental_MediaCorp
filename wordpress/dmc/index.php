<?php
defined( 'ABSPATH' ) || exit;
$html = '';
while ( have_posts() ) { the_post(); $html .= '<p><a href="' . esc_url( get_permalink() ) . '">' . esc_html( get_the_title() ) . '</a></p>'; }
dmc_simple( 'Dental Media Corp', is_search() ? 'Search results' : wp_strip_all_tags( get_the_archive_title() ), '', ( $html ?: '<p>Nothing here yet.</p>' ) . get_the_posts_pagination() );
