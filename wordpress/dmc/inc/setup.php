<?php
/* Appearance > DMC setup: puts the site's pages, pictures, reviews and menus into WordPress, then switches visitors over.
   Everything can be run again: what is already there is skipped. */
defined( 'ABSPATH' ) || exit;

function dmc_find( $key, $val, $type ) {
	$p = get_posts( [ 'post_type' => $type, 'numberposts' => 1, 'post_status' => 'any', 'fields' => 'ids', 'meta_key' => $key, 'meta_value' => $val ] );
	return $p[0] ?? 0;
}
function dmc_pictures() {
	preg_match_all( '~"@(assets/[^"]+)"~', file_get_contents( DMC_DIR . '/data/content.json' ), $m );
	return array_values( array_unique( $m[1] ) );
}
function dmc_picture( $src ) {
	static $c = [];
	if ( isset( $c[ $src ] ) ) return $c[ $src ];
	$id = dmc_find( '_dmc_src', $src, 'attachment' );
	// a picture the live host did not let into the theme folder is uploaded by hand: found by its file name
	if ( ! $id && ! is_file( DMC_DIR . '/' . $src ) ) $id = $GLOBALS['wpdb']->get_var( $GLOBALS['wpdb']->prepare( "SELECT post_id FROM {$GLOBALS['wpdb']->postmeta} WHERE meta_key = '_wp_attached_file' AND meta_value LIKE %s ORDER BY post_id DESC LIMIT 1", '%/' . $GLOBALS['wpdb']->esc_like( basename( $src ) ) ) );
	return $id ? $c[ $src ] = (int) $id : 0;
}
function dmc_add_picture( $src ) {
	if ( dmc_picture( $src ) || ! is_file( DMC_DIR . '/' . $src ) ) return;
	require_once ABSPATH . 'wp-admin/includes/image.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	$tmp = wp_tempnam( basename( $src ) );
	copy( DMC_DIR . '/' . $src, $tmp );
	$alt = dmc_json( 'content' )['alt'][ $src ] ?? '';
	$id  = media_handle_sideload( [ 'name' => basename( $src ), 'tmp_name' => $tmp ], 0, $alt ?: null );
	if ( is_wp_error( $id ) ) { @unlink( $tmp ); throw new Exception( basename( $src ) . ': ' . $id->get_error_message() ); }
	update_post_meta( $id, '_dmc_src', $src );
	if ( $alt ) update_post_meta( $id, '_wp_attachment_image_alt', wp_slash( $alt ) );
}
/* "@assets/..." -> what Elementor's picture control saves */
function dmc_pic_value( $v ) {
	$id = $v ? dmc_picture( ltrim( $v, '@' ) ) : 0;
	return [ 'id' => $id ?: '', 'url' => $id ? wp_get_attachment_url( $id ) : '' ];
}
function dmc_settings( $type, $set, $seed ) {
	$o = [ 'glow' => $set['glow'] ?? '' ];
	foreach ( dmc_blocks()[ $type ][2] as $k => $f ) {
		$v = $set[ $k ] ?? '';
		if ( 'img' === $f[0] ) $v = dmc_pic_value( $v );
		if ( 'list' === $f[0] ) {
			$rows = [];
			foreach ( $v ?: [] as $i => $row ) {
				foreach ( $row as $s => $x ) if ( 'img' === ( $f[2][ $s ][0] ?? '' ) ) $row[ $s ] = dmc_pic_value( $x );
				$rows[] = $row + [ '_id' => substr( md5( "$seed$k$i" ), 0, 7 ) ];
			}
			$v = $rows;
		}
		$o[ $k ] = $v;
	}
	return $o;
}
function dmc_elementor_data( $page ) {
	$zero = [ 'unit' => 'px', 'top' => '0', 'right' => '0', 'bottom' => '0', 'left' => '0', 'isLinked' => true ];
	$els  = [];
	foreach ( $page['blocks'] as $i => $b ) {
		$seed  = $page['file'] . $i;
		$els[] = [
			'id' => substr( md5( "c$seed" ), 0, 7 ), 'elType' => 'container', 'isInner' => false,
			'settings' => [ 'content_width' => 'full', 'padding' => $zero, 'flex_gap' => [ 'column' => '0', 'row' => '0', 'isLinked' => true, 'unit' => 'px', 'size' => 0 ], '_title' => dmc_blocks()[ $b['type'] ][0] ],
			'elements' => [ [ 'id' => substr( md5( "w$seed" ), 0, 7 ), 'elType' => 'widget', 'widgetType' => 'dmc-' . $b['type'], 'settings' => dmc_settings( $b['type'], $b['set'], $seed ), 'elements' => [] ] ],
		];
	}
	return $els;
}
function dmc_add_page( $p, $over ) {
	$id = dmc_find( '_dmc_file', $p['file'], 'page' );
	if ( $id && ! $over ) return;
	$slug   = 'index' === $p['file'] ? 'dmc-home' : basename( $p['path'] );
	$parent = str_contains( $p['path'], '/' ) ? dmc_find( '_dmc_file', dirname( $p['path'] ), 'page' ) : 0;
	// an unpublished page that already has this address steps aside; a published one is never touched
	foreach ( get_posts( [ 'post_type' => 'page', 'name' => $slug, 'post_parent' => $parent, 'post_status' => [ 'publish', 'draft', 'private', 'pending', 'future' ], 'numberposts' => 5, 'exclude' => $id ? [ $id ] : [] ] ) as $x ) {
		if ( 'publish' === $x->post_status ) throw new Exception( "a published page already uses the address $slug" );
		wp_update_post( [ 'ID' => $x->ID, 'post_name' => "$slug-old" ] );
	}
	$row = [ 'post_type' => 'page', 'post_title' => $p['title'], 'post_name' => $slug, 'post_parent' => $parent, 'menu_order' => $p['order'], 'post_status' => dmc_live() ? 'publish' : 'private', 'comment_status' => 'closed', 'ping_status' => 'closed' ];
	$id  = $id ? wp_update_post( wp_slash( [ 'ID' => $id ] + $row ), true ) : wp_insert_post( wp_slash( $row ), true );
	if ( is_wp_error( $id ) ) throw new Exception( $p['title'] . ': ' . $id->get_error_message() );
	$meta = [
		'_dmc_file' => $p['file'], '_wp_page_template' => $p['template'] ? "tpl-{$p['template']}.php" : 'default',
		'_elementor_edit_mode' => 'builder', '_elementor_template_type' => 'wp-page', '_elementor_version' => defined( 'ELEMENTOR_VERSION' ) ? ELEMENTOR_VERSION : '4.0.0',
		'_elementor_data' => wp_json_encode( dmc_elementor_data( $p ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ),
		'rank_math_title' => $p['seo']['title'], 'rank_math_description' => $p['seo']['desc'], 'rank_math_facebook_title' => $p['seo']['og_title'], 'rank_math_facebook_description' => $p['seo']['og_desc'],
		'dmc_schema' => preg_replace_callback( '~https://dentalmediacorp\.com/(assets/[^"]+)~', fn( $m ) => ( $a = dmc_picture( $m[1] ) ) ? wp_get_attachment_url( $a ) : get_template_directory_uri() . '/' . $m[1], $p['schema'] ),
	];
	foreach ( $meta as $k => $v ) update_post_meta( $id, $k, wp_slash( $v ) );
	if ( $p['template'] ) {
		$f = $p['acf'];
		foreach ( dmc_acf_fields()[ $p['template'] ][2] as $k => $x ) if ( 'image' === $x[0] ) $f[ $k ] = ! empty( $f[ $k ] ) ? dmc_picture( ltrim( $f[ $k ], '@' ) ) : '';
		dmc_save( $id, $p['template'], $f );
	}
	if ( $p['faqs'] ) dmc_save( $id, 'faqs', [ 'faqs' => $p['faqs'] ] );
	if ( 'index' === $p['file'] ) update_option( 'dmc_home', $id );
}
/* a blog article: added as a draft, published by a person */
function dmc_add_post( $a, $over ) {
	$id = dmc_find( '_dmc_card', $a['card'], 'post' );
	if ( $id && ! $over ) return;
	$cat = term_exists( $a['topic'], 'category' ) ?: wp_insert_term( $a['topic'], 'category' );
	if ( is_wp_error( $cat ) ) throw new Exception( $cat->get_error_message() );
	$row = [ 'post_type' => 'post', 'post_title' => $a['title'], 'post_name' => $a['slug'], 'post_excerpt' => $a['desc'], 'post_content' => $a['body'], 'post_category' => [ (int) $cat['term_id'] ], 'comment_status' => 'closed', 'ping_status' => 'closed' ];
	$id  = $id ? wp_update_post( wp_slash( [ 'ID' => $id ] + $row ), true ) : wp_insert_post( wp_slash( $row + [ 'post_status' => 'draft' ] ), true );
	if ( is_wp_error( $id ) ) throw new Exception( $a['title'] . ': ' . $id->get_error_message() );
	foreach ( [ '_dmc_card' => $a['card'], 'rank_math_title' => $a['seo'], 'rank_math_description' => $a['desc'] ] as $k => $v ) update_post_meta( $id, $k, wp_slash( $v ) );
	if ( $pic = dmc_picture( ltrim( $a['photo'], '@' ) ) ) set_post_thumbnail( $id, $pic );
}
function dmc_add_reviews() {
	foreach ( dmc_json( 'content' )['reviews'] as $i => $r ) {
		if ( dmc_find( '_dmc_key', $r['video'], 'dmc_review' ) ) continue;
		$id = wp_insert_post( wp_slash( [ 'post_type' => 'dmc_review', 'post_status' => 'publish', 'post_title' => $r['name'], 'menu_order' => $i ] ), true );
		if ( is_wp_error( $id ) ) throw new Exception( $id->get_error_message() );
		update_post_meta( $id, '_dmc_key', $r['video'] );
		set_post_thumbnail( $id, dmc_picture( ltrim( $r['photo'], '@' ) ) );
		dmc_save( $id, 'review', array_intersect_key( $r, dmc_acf_fields()['review'][2] ) );
	}
}
function dmc_add_menus() {
	$loc = get_nav_menu_locations();
	$add = function ( $menu, $item, $parent ) {
		$p = str_contains( $item[1], '#' ) ? null : get_page_by_path( trim( $item[1], '/' ) );
		$a = [ 'menu-item-title' => $item[0], 'menu-item-status' => 'publish', 'menu-item-parent-id' => $parent ];
		$a += $p ? [ 'menu-item-type' => 'post_type', 'menu-item-object' => 'page', 'menu-item-object-id' => $p->ID ] : [ 'menu-item-type' => 'custom', 'menu-item-url' => home_url( $item[1] ) ];
		$id = wp_update_nav_menu_item( $menu, 0, wp_slash( $a ) );
		if ( is_wp_error( $id ) ) throw new Exception( $id->get_error_message() );
		return $id;
	};
	foreach ( dmc_menu_defaults() as $k => [ $name, $items ] ) {
		if ( ! empty( $loc[ $k ] ) && wp_get_nav_menu_object( $loc[ $k ] ) ) continue;
		$old  = wp_get_nav_menu_object( "DMC $name" );
		$menu = $old ? $old->term_id : wp_create_nav_menu( "DMC $name" );
		if ( is_wp_error( $menu ) ) throw new Exception( $menu->get_error_message() );
		if ( ! $old ) foreach ( $items as $i ) {
			$id = $add( $menu, $i, 0 );
			foreach ( $i[2] ?? [] as $s ) $add( $menu, $s, $id );
		}
		$loc[ $k ] = $menu;
	}
	set_theme_mod( 'nav_menu_locations', $loc );
	foreach ( dmc_site_defaults() as $k => $v ) if ( null === get_option( "options_dmc_$k", null ) ) dmc_save( 'options', 'site', [ $k => $v ] );
}

/* the work in small steps, so no single request runs long */
function dmc_steps() {
	$s = [];
	foreach ( array_chunk( dmc_pictures(), 3 ) as $i => $c ) $s[] = [ 'pictures ' . ( $i * 3 + count( $c ) ) . ' of ' . count( dmc_pictures() ), fn() => array_map( 'dmc_add_picture', $c ) ];
	$s[] = [ 'reviews', 'dmc_add_reviews' ];
	foreach ( dmc_json( 'content' )['pages'] as $p ) $s[] = [ 'page: ' . $p['title'], fn( $over ) => dmc_add_page( $p, $over ) ];
	$s[] = [ 'menus and site settings', fn() => dmc_add_menus() ];
	foreach ( dmc_json( 'content' )['posts'] ?? [] as $a ) $s[] = [ 'article: ' . $a['title'], fn( $over ) => dmc_add_post( $a, $over ) ];
	return $s;
}
add_action( 'wp_ajax_dmc_setup', function () {
	check_ajax_referer( 'dmc-setup' );
	if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Not allowed.', 403 );
	$steps = dmc_steps();
	$n     = (int) ( $_POST['step'] ?? 0 );
	if ( ! isset( $steps[ $n ] ) ) wp_send_json_error( 'No such step.', 400 );
	try {
		$steps[ $n ][1]( ! empty( $_POST['over'] ) );
	} catch ( Throwable $e ) { wp_send_json_error( $steps[ $n ][0] . ': ' . $e->getMessage(), 500 ); }
	wp_send_json_success( [ 'did' => $steps[ $n ][0], 'next' => $n + 1, 'of' => count( $steps ) ] );
} );

function dmc_purge() {
	if ( class_exists( '\Elementor\Plugin' ) ) \Elementor\Plugin::$instance->files_manager->clear_cache();
	if ( is_callable( [ '\RankMath\Sitemap\Cache', 'invalidate_storage' ] ) ) \RankMath\Sitemap\Cache::invalidate_storage();
	wp_cache_flush();
	return dmc_clear_cache();
}
function dmc_our_pages() { return get_posts( [ 'post_type' => 'page', 'numberposts' => 200, 'post_status' => 'any', 'meta_key' => '_dmc_file', 'orderby' => 'menu_order', 'order' => 'ASC' ] ); }
function dmc_go_live() {
	$home = (int) get_option( 'dmc_home' );
	if ( ! $home || dmc_live() ) return;
	$front = (int) get_option( 'page_on_front' );
	update_option( 'dmc_prev_front', [ 'show' => get_option( 'show_on_front' ), 'page' => $front, 'status' => $front ? get_post_status( $front ) : '' ], false );
	foreach ( dmc_our_pages() as $p ) if ( 'private' === $p->post_status ) wp_update_post( [ 'ID' => $p->ID, 'post_status' => 'publish' ] );
	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $home );
	if ( $front && $front !== $home ) wp_update_post( [ 'ID' => $front, 'post_status' => 'draft' ] );  // the old home page is kept, but not online twice
	update_option( 'dmc_launched', time() );
	flush_rewrite_rules();
	dmc_purge();
}
function dmc_go_back() {
	$old = get_option( 'dmc_prev_front' );
	if ( ! $old || ! dmc_live() ) return;
	if ( $old['page'] && $old['status'] ) wp_update_post( [ 'ID' => $old['page'], 'post_status' => $old['status'] ] );
	update_option( 'show_on_front', $old['show'] );
	update_option( 'page_on_front', $old['page'] );
	foreach ( dmc_our_pages() as $p ) if ( 'publish' === $p->post_status ) wp_update_post( [ 'ID' => $p->ID, 'post_status' => 'private' ] );
	delete_option( 'dmc_launched' );
	flush_rewrite_rules();
	dmc_purge();
}

add_action( 'admin_menu', fn() => add_theme_page( 'DMC setup', 'DMC setup', 'manage_options', 'dmc-setup', 'dmc_setup_page' ) );
add_action( 'admin_post_dmc_switch', function () {
	check_admin_referer( 'dmc-switch' );
	if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Not allowed.' );
	'live' === ( $_POST['to'] ?? '' ) ? dmc_go_live() : dmc_go_back();
	wp_safe_redirect( admin_url( 'themes.php?page=dmc-setup' ) );
	exit;
} );
add_action( 'admin_post_dmc_clear', function () {
	check_admin_referer( 'dmc-clear' );
	if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Not allowed.' );
	wp_safe_redirect( admin_url( 'themes.php?page=dmc-setup&cleared=' . (int) dmc_purge() ) );
	exit;
} );
add_action( 'admin_notices', function () {
	if ( ! dmc_live() && current_user_can( 'manage_options' ) ) echo '<div class="notice notice-info"><p><b>Dental Media Corp theme:</b> only administrators see it for now. Visitors still see the previous site. <a href="' . esc_url( admin_url( 'themes.php?page=dmc-setup' ) ) . '">DMC setup</a></p></div>';
} );
function dmc_setup_page() {
	$pages = dmc_our_pages();
	$need  = [ 'Elementor' => defined( 'ELEMENTOR_VERSION' ), 'ACF Pro' => class_exists( 'acf_pro' ) || defined( 'ACF_PRO' ), 'Email account' => (bool) dmc_secret( 'smtp_pass' ), 'GoHighLevel token' => (bool) dmc_secret( 'ghl_token' ) ];
	echo '<div class="wrap"><h1>DMC setup</h1><p>' . ( dmc_live() ? 'The new site is live.' : 'Visitors still see the previous site. You see the new one because you are signed in as an administrator.' ) . '</p><ul>';
	foreach ( $need as $k => $ok ) echo '<li>' . ( $ok ? '✅' : '⚠️' ) . ' ' . esc_html( $k ) . ( $ok ? '' : ': not set up yet' ) . '</li>';
	echo '</ul><p><a href="' . esc_url( admin_url( 'options-general.php?page=dmc-forms' ) ) . '">Website forms</a> is where the email account and the GoHighLevel token go.</p>';
	echo '<h2>1. Content</h2><p>' . count( $pages ) . ' of ' . count( dmc_json( 'content' )['pages'] ) . ' pages are in WordPress.</p><p><label><input type="checkbox" id="dmc-over" /> Put pages that already exist back to the original text and pictures</label></p><p><select id="dmc-only" aria-label="What to import"><option value="">Everything that is missing</option>';
	foreach ( dmc_steps() as $i => $s ) if ( preg_match( '/^(page|article): /', $s[0] ) ) echo '<option value="' . $i . '">Put back ' . esc_html( $s[0] ) . '</option>';
	echo '</select> <button class="button button-primary" id="dmc-go">Import the content</button> <span id="dmc-say" role="status"></span></p>';
	if ( $pages ) {
		echo '<table class="widefat striped" style="max-width:760px"><tbody>';
		foreach ( $pages as $p ) echo '<tr><td>' . esc_html( $p->post_title ) . '</td><td>' . esc_html( $p->post_status ) . '</td><td><a href="' . esc_url( get_permalink( $p ) ) . '">View</a> · <a href="' . esc_url( admin_url( "post.php?post={$p->ID}&action=elementor" ) ) . '">Edit with Elementor</a> · <a href="' . esc_url( get_edit_post_link( $p->ID ) ) . '">Details (ACF)</a></td></tr>';
		echo '</tbody></table>';
	}
	echo '<h2>2. ' . ( dmc_live() ? 'Switch back' : 'Go live' ) . '</h2><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="dmc_switch" /><input type="hidden" name="to" value="' . ( dmc_live() ? 'back' : 'live' ) . '" />';
	wp_nonce_field( 'dmc-switch' );
	echo dmc_live()
		? '<p>Visitors get the previous theme and home page again. The new pages stay, visible to administrators only.</p><p><button class="button">Switch back to the previous site</button></p>'
		: '<p>The new pages are published and every visitor gets this theme. The previous home page becomes a draft.</p><p><button class="button button-primary"' . ( $pages ? '' : ' disabled' ) . '>Go live</button></p>';
	echo '</form><h2>3. Page cache</h2>';
	if ( isset( $_GET['cleared'] ) ) echo '<p role="status">' . ( $_GET['cleared'] ? '✅ The page cache is empty. Visitors get the newest version.' : '⚠️ The server did not accept the request to clear the cache.' ) . '</p>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="dmc_clear" />';
	wp_nonce_field( 'dmc-clear' );
	echo '<p>SiteGround keeps a ready copy of every page so it opens fast. The copy is replaced by itself after each edit. If a change does not show, clear it here.</p><p><button class="button">Clear the page cache</button></p></form></div>';
	?><script>
	document.getElementById('dmc-go').onclick = async (e) => {
		const b = e.target, say = document.getElementById('dmc-say'), only = document.getElementById('dmc-only').value, over = only || document.getElementById('dmc-over').checked ? 1 : '';
		b.disabled = true;
		for (let step = +only, of = step + 1, tries = 0; step < of;) {
			const f = new FormData(); f.set('action', 'dmc_setup'); f.set('_ajax_nonce', <?php echo wp_json_encode( wp_create_nonce( 'dmc-setup' ) ); ?>); f.set('step', step); f.set('over', over);
			const r = await fetch(ajaxurl, { method: 'POST', body: f }).then((x) => x.json()).catch((x) => ({ success: false, data: String(x) }));
			if (r.success) { step = r.data.next; of = only ? step : r.data.of; tries = 0; say.textContent = only ? r.data.did : `${step} of ${of}: ${r.data.did}`; }
			else if (++tries > 2) { say.textContent = 'Stopped. ' + r.data; b.disabled = false; return; }
		}
		say.textContent = 'Done.'; location.reload();
	};
	</script><?php
}
