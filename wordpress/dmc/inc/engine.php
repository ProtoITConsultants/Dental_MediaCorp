<?php
/* The section templates (sections/*.html; the careers ones are DMC_TPL in blocks.php) and the small language they are written in. The same render runs on the site
   and inside the Elementor editor, so both always show the same thing.
   {{key}} text, {{@key}} attribute, {{&key}} rich text, {{h|hr|h2|spans key}} heading lines, {{ps key class}} paragraphs,
   {{img key|sizes|flags|attributes}}, {{icon key}}, {{url key}}, {{cta key light}}, {{arrows}}, {{#k}}..{{/k}}, {{^k}}..{{/k}}, {{> part}} */
defined( 'ABSPATH' ) || exit;

function dmc_json( $file ) {
	static $c = [];
	return $c[ $file ] ??= json_decode( file_get_contents( DMC_DIR . "/data/$file.json" ), true );
}

/* template text -> tree of [kind, argument, children] */
function dmc_tree( $name ) {
	static $c = [];
	if ( isset( $c[ $name ] ) ) return $c[ $name ];
	$src   = trim( DMC_TPL[ $name ] ?? file_get_contents( DMC_DIR . '/sections/' . $name . '.html' ) );
	$parts = preg_split( '/\{\{(.*?)\}\}/s', $src, -1, PREG_SPLIT_DELIM_CAPTURE );
	$stack = [ [ null, null, [] ] ];
	foreach ( $parts as $i => $p ) {
		$top = count( $stack ) - 1;
		if ( 0 === $i % 2 ) {
			if ( '' !== $p ) $stack[ $top ][2][] = [ '=', $p, null ];
			continue;
		}
		$k = $p[0];
		if ( '#' === $k || '^' === $k ) {
			$stack[] = [ $k, trim( substr( $p, 1 ) ), [] ];
		} elseif ( '/' === $k ) {
			$n = array_pop( $stack );
			$stack[ $top - 1 ][2][] = $n;
		} elseif ( '>' === $k || '@' === $k || '&' === $k ) {
			$stack[ $top ][2][] = [ $k, trim( substr( $p, 1 ) ), null ];
		} else {
			$stack[ $top ][2][] = [ '$', trim( $p ), null ];
		}
	}
	return $c[ $name ] = $stack[0][2];
}

/* look a key up, the innermost loop item first; "case.name" goes into an array */
function dmc_get( $ctx, $key ) {
	$path = explode( '.', $key );
	for ( $i = count( $ctx ) - 1; $i >= 0; $i-- ) {
		if ( ! array_key_exists( $path[0], $ctx[ $i ] ) ) continue;
		$v = $ctx[ $i ];
		foreach ( $path as $k ) $v = is_array( $v ) && isset( $v[ $k ] ) ? $v[ $k ] : '';
		return $v;
	}
	return '';
}

function dmc_tpl( $name, $data ) { return dmc_walk( dmc_tree( $name ), [ $data ] ); }

function dmc_walk( $nodes, $ctx ) {
	$o = '';
	foreach ( $nodes as [ $kind, $arg, $kids ] ) {
		switch ( $kind ) {
			case '=': $o .= $arg; break;
			case '@': $o .= esc_attr( dmc_plain( dmc_get( $ctx, $arg ) ) ); break;
			case '&': $o .= wp_kses_post( dmc_get( $ctx, $arg ) ); break;
			case '>': $o .= dmc_walk( dmc_tree( '_' . $arg ), $ctx ); break;
			case '^': if ( empty( dmc_get( $ctx, $arg ) ) ) $o .= dmc_walk( $kids, $ctx ); break;
			case '#':
				$v = dmc_get( $ctx, $arg );
				if ( empty( $v ) ) break;
				if ( ! is_array( $v ) || isset( $v['url'] ) ) { $o .= dmc_walk( $kids, $ctx ); break; }
				$n = count( $v );
				foreach ( array_values( $v ) as $i => $item ) {
					$o .= dmc_walk( $kids, [ ...$ctx, (array) $item + [
						'_i' => $i + 1, '_0' => (string) $i, '_n' => sprintf( '%02d', $i + 1 ), '_count' => $n, '_cc' => sprintf( '%02d', $n ),
						'_first' => 0 === $i, '_last' => $i === $n - 1,
					] ] );
				}
				break;
			default: $o .= dmc_token( $arg, $ctx );
		}
	}
	return $o;
}

function dmc_token( $arg, $ctx ) {
	if ( 'arrows' === $arg ) return dmc_arrows();
	if ( ! preg_match( '/^(h|hr|h2|spans|ps|img|icon|url|cta) (.+)$/s', $arg, $m ) ) return dmc_text( dmc_get( $ctx, $arg ) );
	$a = explode( '|', $m[2] );
	[ $key, $x ] = explode( ' ', $a[0] . ' ', 2 );
	$v = dmc_get( $ctx, $key );
	switch ( $m[1] ) {
		case 'icon':  return esc_attr( dmc_icon( $v ) );
		case 'url':   return esc_url( dmc_url( $v ) );
		case 'cta':   return dmc_cta( dmc_get( $ctx, $key . '_text' ), dmc_get( $ctx, $key . '_url' ), trim( $x ) );
		case 'spans': return implode( ' ', array_map( fn( $l ) => '<span>' . dmc_text( $l ) . '</span>', dmc_lines( $v ) ) );
		case 'ps':
			if ( '' === trim( (string) $v ) ) return '';
			$c = trim( $x ) ?: ( $a[1] ?? '' );
			$c = $c ? ' class="' . esc_attr( $c ) . '"' : '';
			return implode( '', array_map( fn( $p ) => "<p$c>" . dmc_text( trim( $p ) ) . '</p>', preg_split( '/\R\s*\R/', trim( $v ) ) ) );
		case 'img':
			return dmc_img( $v, $a[1] ?? '', explode( ' ', $a[2] ?? '' ),
				preg_replace_callback( '/\[\[(\w+)\]\]/', fn( $q ) => esc_attr( dmc_get( $ctx, $q[1] ) ), $a[3] ?? '' ),
				dmc_get( $ctx, $key . '_pos' ), dmc_get( $ctx, $key . '_pos_m' ) );
	}
	return dmc_heading( $v, $m[1] );
}

function dmc_lines( $v ) { return array_values( array_filter( array_map( 'trim', preg_split( '/\R/', (string) $v ) ), 'strlen' ) ); }

/* a line of a heading; the second line of hr/h2 is indented (hr: behind a short rule) */
function dmc_heading( $v, $mode ) {
	$o = [];
	foreach ( dmc_lines( $v ) as $i => $l ) {
		$all = preg_match( '/^\*[^*]+\*$/', $l );
		if ( 1 === $i && 'h' !== $mode ) {
			$o[] = '<span class="sh-l2">' . ( 'hr' === $mode ? '<span class="sh-rule" aria-hidden="true"></span>' : '' ) . '<span class="ln-m">'
				. ( $all ? '<span class="hl">' . dmc_text( trim( $l, '*' ) ) . '</span>' : '<span>' . dmc_text( $l ) . '</span>' ) . '</span></span>';
		} else {
			$o[] = '<span class="ln-m"><span>' . dmc_text( $l ) . '</span></span>';
		}
	}
	return implode( ' ', $o );
}

/* words an editor typed: a few inline tags are kept, *stars* are the serif accent */
function dmc_text( $s ) {
	$s = (string) $s;
	if ( '' === $s ) return '';
	$s = strpbrk( $s, '<&' ) === false ? esc_html( $s ) : wp_kses( $s, [ 'b' => [], 'strong' => [], 'em' => [], 'i' => [], 'br' => [], 'a' => [ 'href' => [], 'target' => [], 'rel' => [] ], 'span' => [ 'class' => [] ] ] );
	return str_contains( $s, '*' ) ? preg_replace( '/\*([^*]+)\*/', '<span class="hl">$1</span>', $s ) : $s;
}
function dmc_plain( $s ) { return html_entity_decode( wp_strip_all_tags( str_replace( '*', '', (string) $s ) ), ENT_QUOTES, 'UTF-8' ); }

function dmc_icon( $v ) {
	[ $w, $n ] = explode( '/', (string) $v . '/' );
	return $n ? ( 'regular' === $w ? 'ph' : 'ph-' . $w ) . ' ph-' . $n : '';
}
function dmc_url( $v ) {
	$v = trim( (string) $v );
	return str_starts_with( $v, '/' ) && ! str_starts_with( $v, '//' ) ? home_url( $v ) : $v;
}
function dmc_arrows() { return '<span class="cta-i"><i class="ph ph-arrow-right" aria-hidden="true"></i><i class="ph ph-arrow-right" aria-hidden="true"></i></span>'; }
function dmc_cta( $text, $url, $class = '' ) {
	if ( ! $text ) return '';
	return '<a class="cta ' . esc_attr( $class ?: 'mag' ) . '" href="' . esc_url( dmc_url( $url ) ) . '"><span class="cta-t">' . dmc_text( $text ) . '</span>' . dmc_arrows() . '</a>';
}

/* A picture: a Media Library id, Elementor's {id,url}, or "@assets/..." from the theme. */
function dmc_img( $v, $sizes = '', $flags = [], $attrs = '', $pos = '', $pos_m = '' ) {
	$p = dmc_pic( $v );
	if ( ! $p ) return '';
	$f = array_flip( $flags );
	$o = '<img src="' . esc_url( $p['src'] ) . '"';
	if ( ! empty( $p['srcset'] ) ) $o .= ' srcset="' . esc_attr( $p['srcset'] ) . '" sizes="' . esc_attr( $sizes ?: '100vw' ) . '"';
	$o .= ' alt="' . ( isset( $f['deco'] ) ? '' : esc_attr( $p['alt'] ) ) . '"';
	if ( $p['w'] ) $o .= ' width="' . (int) $p['w'] . '" height="' . (int) $p['h'] . '"';
	if ( isset( $f['lazy'] ) ) $o .= ' loading="lazy" decoding="async"';
	if ( isset( $f['hi'] ) ) $o .= ' fetchpriority="high" decoding="async"';
	if ( isset( $f['hidden'] ) ) $o .= ' aria-hidden="true"';
	$safe = fn( $x ) => preg_replace( '/[^\w%. -]/', '', (string) $x );
	if ( isset( $f['pos'] ) && $pos ) $o .= ' style="object-position: ' . $safe( $pos ) . '"';
	if ( isset( $f['vpos'] ) && $pos ) $o .= ' style="--pos: ' . $safe( $pos ) . '; --pos-m: ' . $safe( $pos_m ?: $pos ) . '"';
	return $o . ( $attrs ? ' ' . $attrs : '' ) . ' />';
}
function dmc_pic( $v ) {
	$url = '';
	if ( is_array( $v ) ) { $url = $v['url'] ?? ''; $v = ! empty( $v['id'] ) ? $v['id'] : $url; }
	if ( is_numeric( $v ) && $v > 0 ) {
		$i = wp_get_attachment_image_src( (int) $v, 'full' );
		if ( $i ) return [ 'src' => $i[0], 'w' => $i[1], 'h' => $i[2], 'srcset' => (string) wp_get_attachment_image_srcset( (int) $v, 'full' ), 'alt' => (string) get_post_meta( (int) $v, '_wp_attachment_image_alt', true ) ];
		$v = $url;
	}
	if ( ! $v ) return null;
	if ( str_starts_with( $v, '@' ) ) {
		$f = DMC_DIR . '/' . substr( $v, 1 );
		$s = is_file( $f ) ? getimagesize( $f ) : null;
		return $s ? [ 'src' => get_template_directory_uri() . '/' . substr( $v, 1 ), 'w' => $s[0], 'h' => $s[1], 'alt' => '' ] : null;
	}
	return [ 'src' => $v, 'w' => 0, 'h' => 0, 'alt' => '' ];
}
