<?php
/* Every section of the site: its fields (they become the controls in Elementor) and the data it reads from ACF. */
defined( 'ABSPATH' ) || exit;

/* The careers and locations pages' own templates. They are here, not in sections/, because the live host lets us change the theme's files but not add new ones. */
const DMC_TPL = [
	'cr-quote' => <<<'H'
<section class="cr-ceo" aria-label="Quote from {{@name}}"><div class="wrap"><figure class="cr-in">{{#photo}}<div class="cr-ph">{{img photo|(min-width: 900px) 34vw, 92vw|lazy}}</div>{{/photo}}<blockquote>{{text}}</blockquote><figcaption><b>{{name}}</b><span>{{role}}</span></figcaption></figure></div></section>
H,
	'loc-list' => <<<'H'
<section class="loc" aria-labelledby="places-title"><div class="wrap"><div class="cr-in"><h2 class="t-h2" id="places-title">{{h title}}</h2>
<div class="loc-l">{{#places}}<article class="loc-r" id="{{@id}}"><h3>{{name}}{{#small}}<small>{{small}}</small>{{/small}}</h3><div><p>{{text}}</p>{{#link_text}}<a href="{{url link_url}}">{{link_text}}</a>{{/link_text}}</div></article>{{/places}}</div></div></div></section>
H,
	'cr-text'  => <<<'H'
<section class="cr-std{{#photo}} has-ph{{/photo}}" aria-labelledby="std-title"><div class="wrap"><div class="cr-in"><h2 class="t-h2" id="std-title">{{h title}}</h2><div>{{ps text}}{{#big}}<p class="cr-big">{{big}}</p>{{/big}}</div>{{#photo}}<div class="cr-std-ph">{{img photo|(min-width: 900px) 48vw, 92vw|lazy}}</div>{{/photo}}</div></div></section>
H,
	'cr-team'  => <<<'H'
<section class="cr-say" aria-labelledby="say-title"><div class="wrap"><div class="sh"><h2 class="t-h2" id="say-title">{{hr title}}</h2></div>
<div class="cr-q cr-in">{{#items}}<figure><i class="ph-fill ph-quotes" aria-hidden="true"></i><blockquote>{{text}}</blockquote><figcaption><b>{{name}}</b><span>{{role}}</span></figcaption></figure>{{/items}}</div></div></section>
H,
	'cr-next'  => <<<'H'
<section class="cr-next" aria-labelledby="next-title"><div class="wrap"><h2 class="t-h2" id="next-title">{{hr title}}</h2>{{ps text}}{{cta cta}}</div></section>
H,
	'cr-form'  => <<<'H'
<section class="cr-join" aria-labelledby="join-title"><div class="wrap"><div class="cr-in" id="introduce"><div><h2 class="t-h2" id="join-title">{{h title}}</h2>{{ps text}}</div>
<div class="cr-form"><form id="crForm" novalidate><input type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true" style="position: absolute; left: -9999px; width: 1px; height: 1px; opacity: 0" />
<div class="bk-fields"><div class="field"><label for="cr-name">Full name *</label><input id="cr-name" name="name" type="text" autocomplete="name" maxlength="120" required aria-describedby="cr-name-e" /><span class="err" id="cr-name-e" aria-live="polite"></span></div>
<div class="field"><label for="cr-email">Email *</label><input id="cr-email" name="email" type="email" autocomplete="email" maxlength="254" required aria-describedby="cr-email-e" /><span class="err" id="cr-email-e" aria-live="polite"></span></div>
<div class="field"><label for="cr-area">Where do you see yourself? *</label><select id="cr-area" name="area" required aria-describedby="cr-area-e"><option value="">Choose an area</option>{{#options}}<option>{{name}}</option>{{/options}}</select><span class="err" id="cr-area-e" aria-live="polite"></span></div>
<div class="field"><label for="cr-link">LinkedIn or portfolio link</label><input id="cr-link" name="link" type="text" inputmode="url" autocomplete="url" maxlength="300" /></div>
<div class="field full"><label for="cr-q">Tell us about yourself *</label><textarea id="cr-q" name="q" maxlength="2000" required aria-describedby="cr-q-e"></textarea><span class="err" id="cr-q-e" aria-live="polite"></span></div></div>
<p class="cr-fail" role="alert"></p><button class="cta" type="submit"><span class="cta-t">{{button}}</span>{{arrows}}</button></form>
<div class="cr-done" id="crDone" role="status" tabindex="-1" hidden><i class="ph-fill ph-check-circle" aria-hidden="true"></i><h3>{{done_title}}</h3><p>{{done_text}}</p></div></div></div></div></section>
H,
];

/* field = key => [ type, label, extra ]; types: text, lines (one line per row, *accent*), area, rich, img, icon, yes, list, pick */
function dmc_blocks() {
	static $b;
	if ( $b ) return $b;
	$title = [ 'title' => [ 'lines', 'Heading (each row is a line, *stars* make the accent)' ] ];
	$cta   = [ 'cta_text' => [ 'text', 'Button text' ], 'cta_url' => [ 'text', 'Button link' ] ];
	$intro = $title + [ 'text' => [ 'area', 'Text' ] ];
	$nums  = [ 'numbers' => [ 'list', 'Numbers', [ 'icon' => [ 'icon', 'Icon' ], 'bold' => [ 'text', 'Number' ], 'text' => [ 'text', 'Words' ], 'stars' => [ 'yes', 'Show five stars' ] ] ] ];
	$stats = [ 'stats' => [ 'list', 'Numbers', [ 'num' => [ 'text', 'Number' ], 'label' => [ 'text', 'Words' ] ] ] ];
	$note  = [ 'icon' => [ 'icon', 'Icon' ], 'title' => [ 'text', 'Bold line' ], 'text' => [ 'text', 'Small line' ] ];
	$dash  = fn( $n, $w ) => [
		"d{$n}_title"  => [ 'lines', "$w: heading" ], "d{$n}_text" => [ 'area', "$w: text" ],
		"d{$n}b_text"  => [ 'text', "$w: button text" ], "d{$n}b_url" => [ 'text', "$w: button link" ],
		"d{$n}_laptop" => [ 'img', "$w: laptop picture" ], "d{$n}_phone" => [ 'img', "$w: phone picture" ],
		"d{$n}_a"      => [ 'text', "$w: first step" ], "d{$n}_b" => [ 'text', "$w: second step" ],
		"d{$n}_notes"  => [ 'list', "$w: small cards", $note ],
	];
	$b = [
		'home-hero'     => [ 'Home: hero', 'home', $title + [ 'sub' => [ 'area', 'Text' ], 'mark' => [ 'img', 'Picture' ] ] + $cta + [
			'badges' => [ 'list', 'Badges', [ 'kind' => [ 'pick', 'Logo', [ 'google' => 'Google', 'meta' => 'Meta', 'image' => 'Picture', 'icon' => 'Icon' ] ], 'icon' => [ 'icon', 'Icon' ], 'image' => [ 'img', 'Picture' ], 'css' => [ 'text', 'Style name' ], 'bold' => [ 'text', 'Bold word' ], 'text' => [ 'text', 'Words' ] ] ],
		] + $stats ],
		'home-problems' => [ 'Home: problems', 'home', $title + [ 'sub' => [ 'area', 'Text' ], 'items' => [ 'list', 'Problems', [ 'title' => [ 'text', 'Title' ], 'text' => [ 'area', 'Text' ], 'icon' => [ 'icon', 'Icon' ] ] ] ] ],
		'home-method'   => [ 'Home: the DMC Method', 'home', $title + [ 'steps' => [ 'list', 'Steps', [
			'tab' => [ 'text', 'Tab name' ], 'title' => [ 'lines', 'Heading' ], 'text' => [ 'area', 'Text' ], 'cta_text' => [ 'text', 'Button text' ], 'cta_url' => [ 'text', 'Button link' ],
			'kind' => [ 'pick', 'Picture style', [ 'phone' => 'Phone', 'photo' => 'Photo', 'duo' => 'Laptop and phone' ] ], 'image' => [ 'img', 'Picture' ], 'image2' => [ 'img', 'Phone picture' ],
			'chip_icon' => [ 'icon', 'Small card: icon' ], 'chip_title' => [ 'text', 'Small card: title' ], 'chip_text' => [ 'text', 'Small card: text' ], 'chip_pink' => [ 'yes', 'Small card in pink' ],
		] ] ] ],
		'home-cases'    => [ 'Home: case studies', 'home', $title + [ 'note' => [ 'text', 'Small note' ] ], 'The clinics come from the Case Studies pages.' ],
		'home-services' => [ 'Home: services', 'home', $title + $cta, 'The cards come from the service pages.' ],
		'booking'       => [ 'Booking calendar', 'case', $title + [
			'calendar' => [ 'pick', 'Calendar', [ 'eUrf2zbFwuzAXtbJs1I8' => 'Intro Call (45 min)', '709qVi9A1w9vEmue5l75' => 'Discovery Call (30 min)' ] ],
			'call' => [ 'text', 'Name of the call' ], 'length' => [ 'text', 'Length' ], 'desc' => [ 'area', 'Text' ], 'dash' => [ 'yes', 'Show the dashboards above the calendar' ],
		] + $dash( 1, 'Bookings' ) + $dash( 2, 'Reporting' ) ],
		'svc-hero'      => [ 'Service: top', 'service', $title + [ 'text' => [ 'area', 'Text (an empty row starts a new paragraph)' ], 'photo' => [ 'img', 'Photo' ], 'photo_pos' => [ 'text', 'Photo position, e.g. 50% 40%' ], 'photo_pos_m' => [ 'text', 'Photo position on phones' ] ] + $cta + $stats + [
			'bar_label' => [ 'text', 'Name of the row below (screen readers)' ], 'bar' => [ 'list', 'Row below the photo', [ 'icon' => [ 'icon', 'Icon' ], 'bold' => [ 'text', 'Bold word' ], 'text' => [ 'text', 'Words' ] ] ],
			'checks_title' => [ 'text', 'Checklist title' ], 'checks' => [ 'list', 'Checklist', [ 'title' => [ 'text', 'Title' ], 'text' => [ 'area', 'Text' ] ] ],
		] ],
		'svc-help'      => [ 'Service: how we help', 'service', $title + [ 'text' => [ 'area', 'Text' ], 'items' => [ 'list', 'Cards', [ 'icon' => [ 'icon', 'Icon' ], 'title' => [ 'text', 'Title' ], 'text' => [ 'area', 'Text' ] ] ] ] + $cta ],
		'reviews'       => [ 'Client reviews', '', $title + [ 'page' => [ 'yes', 'Reviews page (no heading)' ] ], 'The reviews come from Reviews in the menu.' ],
		'faq'           => [ 'FAQs', '', $title + [ 'mark' => [ 'img', 'Picture beside the questions (optional)' ] ] + $cta, 'The questions are in the FAQs box of this page (ACF).' ],
		'case-hero'     => [ 'Case study: top', 'case', $title + [ 'heading' => [ 'lines', 'Second heading' ], 'text' => [ 'area', 'Text (an empty row starts a new paragraph)' ] ] + $cta, 'The clinic, its numbers and photo are in the Case study box of this page (ACF).' ],
		'case-video'    => [ 'Case study: video', 'case', [ 'embed' => [ 'text', 'Video embed address' ], 'still' => [ 'img', 'Picture' ], 'still_pos' => [ 'text', 'Picture position' ], 'line' => [ 'text', 'First line' ], 'line2' => [ 'text', 'Second line' ], 'play_label' => [ 'text', 'Play button name (screen readers)' ], 'button' => [ 'text', 'Button text' ] ] ],
		'case-list'     => [ 'Case studies: all', 'cases', $intro + $cta + [ 'note' => [ 'text', 'Small note' ] ], 'The clinics come from the Case Studies pages.' ],
		'review-head'   => [ 'Reviews: top', 'reviews', $intro + $nums + $cta ],
		'blog-list'     => [ 'Blog: list', 'blog', $intro + $nums + [ 'posts' => [ 'list', 'Posts', [ 'title' => [ 'text', 'Title' ], 'topic' => [ 'text', 'Topic' ], 'mins' => [ 'text', 'Minutes to read' ], 'link' => [ 'text', 'Link' ], 'photo' => [ 'img', 'Photo' ], 'photo_pos' => [ 'text', 'Photo position' ], 'icon' => [ 'icon', 'Icon' ] ] ] ] + $cta ],
		'legal-head'    => [ 'Legal: top', 'legal', $intro + [ 'date' => [ 'text', 'Last updated line' ] ] ],
		'legal-body'    => [ 'Legal: text', 'legal', [ 'label' => [ 'text', 'Page name (screen readers)' ], 'rows' => [ 'list', 'Rows', [ 'title' => [ 'text', 'Title' ], 'body' => [ 'rich', 'Text' ] ] ] ] ],
		'cr-quote'      => [ 'Careers: quote', 'careers', [ 'photo' => [ 'img', 'Photo' ], 'text' => [ 'area', 'Quote' ], 'name' => [ 'text', 'Name' ], 'role' => [ 'text', 'Role' ] ] ],
		'loc-list'      => [ 'Locations: list', 'careers', $title + [ 'places' => [ 'list', 'Places', [ 'name' => [ 'text', 'Name (as in Site settings, so the footer can link to it)' ], 'small' => [ 'text', 'Small line under it' ], 'text' => [ 'area', 'Text' ], 'link_text' => [ 'text', 'Link text' ], 'link_url' => [ 'text', 'Link' ] ] ] ] ],
		'cr-text'       => [ 'Careers: how we work', 'careers', $title + [ 'text' => [ 'area', 'Text (an empty row starts a new paragraph)' ], 'big' => [ 'text', 'Large last line' ], 'photo' => [ 'img', 'Photo beside the text (optional, shown whole)' ] ] ],
		'cr-team'       => [ 'Careers: team quotes', 'careers', $title + [ 'items' => [ 'list', 'Quotes', [ 'name' => [ 'text', 'Name' ], 'role' => [ 'text', 'Role' ], 'text' => [ 'area', 'Quote' ] ] ] ] ],
		'cr-next'       => [ 'Careers: invitation', 'careers', $title + [ 'text' => [ 'area', 'Text' ] ] + $cta ],
		'cr-form'       => [ 'Careers: form', 'careers', $title + [ 'text' => [ 'area', 'Text' ], 'areas' => [ 'lines', 'Areas to choose from (one per row)' ], 'button' => [ 'text', 'Button text' ], 'done_title' => [ 'text', 'After sending: title' ], 'done_text' => [ 'text', 'After sending: text' ] ], 'The form writes to Brad and saves the person in GoHighLevel with the tag “careers”.' ],
	];
	return $b;
}

/* one block's HTML. $set = what the editor saved; a field Elementor left out has its default */
function dmc_block( $type, $set, $post_id ) {
	$blocks = dmc_blocks();
	if ( ! isset( $blocks[ $type ] ) ) return '';
	$def = dmc_json( 'defaults' )[ $type ] ?? [];
	$d   = [];
	foreach ( $blocks[ $type ][2] as $k => $f ) {
		$v = $set[ $k ] ?? $def[ $k ] ?? '';
		if ( 'list' === $f[0] ) {
			$v = array_map( fn( $r ) => array_intersect_key( (array) $r, $f[2] ) + array_fill_keys( array_keys( $f[2] ), '' ), is_array( $v ) ? array_values( $v ) : [] );
		} elseif ( 'img' === $f[0] && is_array( $v ) && empty( $v['id'] ) && empty( $v['url'] ) ) {
			$v = '';
		}
		$d[ $k ] = $v;
	}
	$glow = $set['glow'] ?? '';
	switch ( $type ) {
		case 'home-hero':
			$d['reviews'] = dmc_reviews();
			foreach ( $d['badges'] as &$x ) {
				$x['is_google'] = 'google' === $x['kind'];
				$x['is_meta']   = 'meta' === $x['kind'];
				if ( 'image' !== $x['kind'] || ! dmc_pic( $x['image'] ) ) $x['image'] = '';
				if ( $x['is_meta'] && ! $x['icon'] ) $x['icon'] = 'fill/meta-logo';
			}
			break;
		case 'home-method':
			foreach ( $d['steps'] as &$x ) foreach ( [ 'phone', 'photo', 'duo' ] as $k ) $x[ "is_$k" ] = $k === $x['kind'];
			break;
		case 'home-cases': case 'case-list': $d['cases'] = dmc_cases(); break;
		case 'home-services': $d['services'] = dmc_services(); break;
		case 'reviews': $d['reviews'] = dmc_reviews(); $d['is_page'] = ! empty( $d['page'] ); break;
		case 'faq': $d['faqs'] = dmc_faqs( $post_id ); if ( ! $d['faqs'] ) return ''; break;
		case 'case-hero':
			$d['case'] = dmc_case( $post_id );
			if ( $d['case']['spend_note'] ) $d['case']['spend_note'] = ' ' . $d['case']['spend_note'];
			break;
		case 'svc-help':  // a second one on the page gets its own ids
			static $nth = 0;
			$d['nth'] = ++$nth > 1 ? "-$nth" : '';
			break;
		case 'loc-list': foreach ( $d['places'] as &$x ) $x['id'] = sanitize_title( $x['name'] ); break;  // the footer links to these
		case 'cr-form': $d['options'] = array_map( fn( $l ) => [ 'name' => $l ], dmc_lines( $d['areas'] ) ); break;
		case 'booking':
			$d['book_url'] = esc_url( rest_url( 'dmc/v1/book' ) );
			$d['logo']     = esc_url( get_template_directory_uri() . '/assets/dmc-mark.png' );
			break;
		case 'blog-list':
			$d['posts'] = dmc_blog_cards( $d['posts'] );
			$n = [];
			foreach ( $d['posts'] as &$x ) {
				$x['slug'] = sanitize_title( str_replace( '&', '', $x['topic'] ) );
				$n[ $x['slug'] ] ??= [ 'slug' => $x['slug'], 'name' => $x['topic'], 'count' => 0 ];
				$n[ $x['slug'] ]['count']++;
			}
			$d['topics'] = [ [ 'slug' => 'all', 'name' => 'All posts', 'count' => count( $d['posts'] ) ], ...array_values( $n ) ];
			break;
	}
	unset( $x );
	$h = dmc_tpl( $type, $d );
	if ( in_array( $glow, [ 'mint', 'pink' ], true ) ) $h .= '<div class="sbreak ' . $glow . '" aria-hidden="true"></div>';
	return $h;
}

/* The page's blocks in order, read straight from what Elementor saved. Null when the page also holds other widgets. */
function dmc_page_blocks( $post_id ) {
	$raw = get_post_meta( $post_id, '_elementor_data', true );
	$els = is_string( $raw ) ? json_decode( $raw, true ) : $raw;
	if ( ! $els || ! is_array( $els ) ) return null;
	$out  = [];
	$walk = function ( $list ) use ( &$walk, &$out ) {
		foreach ( $list as $e ) {
			if ( 'widget' === ( $e['elType'] ?? '' ) ) {
				if ( ! str_starts_with( $e['widgetType'] ?? '', 'dmc-' ) ) return false;
				$out[] = [ substr( $e['widgetType'], 4 ), (array) ( $e['settings'] ?? [] ) ];
			} elseif ( ! empty( $e['elements'] ) && ! $walk( $e['elements'] ) ) {
				return false;
			}
		}
		return true;
	};
	if ( ! $walk( $els ) || ! $out ) return null;
	// one query for every picture on the page instead of one each
	if ( preg_match_all( '/"id":"?(\d+)/', is_string( $raw ) ? $raw : wp_json_encode( $raw ), $m ) ) _prime_post_caches( array_unique( array_map( 'intval', $m[1] ) ), false, true );
	return $out;
}

/* which stylesheets a page needs: the one of its main block last, so it wins */
/* The blog page's cards. A card typed into the block opens its published article (found by the card's #name, or by the title);
   every other published post gets a card by itself, newest first. Once there are articles, cards without one are left out. */
function dmc_mins( $post ) { return max( 1, (int) round( str_word_count( wp_strip_all_tags( $post->post_content ) ) / 200 ) ); }
function dmc_topic( $post ) {
	$t = get_the_category( $post->ID )[0] ?? null;
	return $t && 'uncategorized' !== $t->slug ? html_entity_decode( $t->name, ENT_QUOTES ) : 'News';
}
function dmc_blog_cards( $cards ) {
	$posts = get_posts( [ 'numberposts' => 200, 'post_status' => 'publish' ] );
	if ( ! $posts ) return $cards;
	$by = $icons = $out = [];
	foreach ( $posts as $p ) {
		$k = get_post_meta( $p->ID, '_dmc_card', true );
		if ( $k ) $by[ "#$k" ] = $p;
		$by[ $p->post_title ] ??= $p;
	}
	foreach ( $cards as $c ) {
		$icons[ $c['topic'] ] ??= $c['icon'];
		$p = $by[ $c['link'] ] ?? $by[ dmc_plain( $c['title'] ) ] ?? null;
		if ( $p ) { $c['link'] = get_permalink( $p ); $c['mins'] = dmc_mins( $p ); $c['id'] = $p->ID; }
		if ( $p || ! str_starts_with( $c['link'], '#' ) ) $out[] = $c;
	}
	$used = array_column( $out, 'id' );
	$new  = [];
	foreach ( $posts as $p ) if ( ! in_array( $p->ID, $used, true ) ) {
		$t     = dmc_topic( $p );
		$new[] = [ 'title' => get_the_title( $p ), 'topic' => $t, 'mins' => dmc_mins( $p ), 'link' => get_permalink( $p ), 'photo' => get_post_thumbnail_id( $p ) ?: '@assets/img/v11/mark-pre.webp', 'photo_pos' => '', 'icon' => $icons[ $t ] ?? 'fill/article', 'id' => $p->ID ];
	}
	return array_merge( $new, $out );
}

function dmc_bundles( $blocks ) {
	$all = dmc_blocks();
	$r   = [];
	foreach ( $blocks as [ $t, $s ] ) {
		$b = $all[ $t ][1] ?? '';
		if ( 'svc-hero' === $t && ! empty( $s['checks'] ) ) $b = 'service-checks';
		if ( $b ) $r[ $b ] ??= true;
	}
	$r = array_keys( $r );
	if ( array_intersect( [ 'home', 'careers' ], $r ) ) $r = array_diff( $r, [ 'case' ] );  // both sheets already have the calendar
	if ( array_intersect( [ 'service-checks', 'careers' ], $r ) ) $r = array_diff( $r, [ 'service' ] );  // both hold it already
	return array_reverse( array_values( $r ) ) ?: [ 'legal' ];
}

add_action( 'elementor/elements/categories_registered', fn( $m ) => $m->add_category( 'dmc', [ 'title' => 'Dental Media Corp', 'icon' => 'eicon-font' ] ) );
