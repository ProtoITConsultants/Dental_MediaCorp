<?php
defined( 'ABSPATH' ) || exit;
the_post();
dmc_simple( 'The Blog', get_the_title(), get_the_date(), apply_filters( 'the_content', get_the_content() ) );
