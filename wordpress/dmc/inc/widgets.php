<?php
/* The Elementor side of every block: its controls, built from dmc_blocks(). */
defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager as C;

abstract class DMC_Widget extends \Elementor\Widget_Base {
	const T = '';
	public function get_name() { return 'dmc-' . static::T; }
	public function get_title() { return dmc_blocks()[ static::T ][0]; }
	public function get_icon() { return 'eicon-section'; }
	public function get_categories() { return [ 'dmc' ]; }
	public function get_keywords() { return [ 'dmc', 'dental' ]; }
	public function has_widget_inner_wrapper(): bool { return false; }
	protected function is_dynamic_content(): bool { return true; }

	private static function control( $f, $default = null ) {
		[ $type, $label ] = $f;
		$c = [ 'label' => $label, 'label_block' => ! in_array( $type, [ 'yes', 'icon', 'pick' ], true ) ];
		switch ( $type ) {
			case 'lines': $c += [ 'type' => C::TEXTAREA, 'rows' => 3 ]; break;
			case 'area':  $c += [ 'type' => C::TEXTAREA, 'rows' => 5 ]; break;
			case 'rich':  $c += [ 'type' => C::WYSIWYG ]; break;
			case 'img':   $c += [ 'type' => C::MEDIA ]; break;
			case 'yes':   $c += [ 'type' => C::SWITCHER, 'return_value' => 'yes' ]; break;
			case 'pick':  $c += [ 'type' => C::SELECT, 'options' => $f[2] ]; break;
			case 'icon':
				$k  = array_keys( dmc_json( 'icons' ) );
				$c += [ 'type' => C::SELECT2, 'options' => [ '' => 'None' ] + array_combine( $k, array_map( fn( $x ) => ucfirst( str_replace( [ 'regular/', 'fill/', 'bold/', '-' ], [ '', '', '', ' ' ], $x ) ) . ( str_starts_with( $x, 'regular/' ) ? ' (outline)' : '' ), $k ) ) ];
				break;
			default: $c += [ 'type' => C::TEXT ];
		}
		if ( null !== $default ) $c['default'] = 'img' === $type ? self::pic( $default ) : $default;
		elseif ( 'img' === $type ) $c['default'] = [ 'url' => '', 'id' => '' ];
		return $c;
	}
	private static function pic( $v ) { return is_array( $v ) ? $v : [ 'url' => $v ? get_template_directory_uri() . '/' . ltrim( $v, '@' ) : '', 'id' => '' ]; }

	protected function register_controls() {
		$b    = dmc_blocks()[ static::T ];
		$def  = dmc_json( 'defaults' )[ static::T ] ?? [];
		$list = [];
		$this->start_controls_section( 'dmc_main', [ 'label' => 'Content' ] );
		if ( ! empty( $b[3] ) ) $this->add_control( 'dmc_note', [ 'type' => C::RAW_HTML, 'raw' => esc_html( $b[3] ), 'content_classes' => 'elementor-panel-alert elementor-panel-alert-info' ] );
		foreach ( $b[2] as $k => $f ) {
			if ( 'list' === $f[0] ) { $list[ $k ] = $f; continue; }
			$this->add_control( $k, self::control( $f, $def[ $k ] ?? '' ) );
		}
		$this->add_control( 'glow', [ 'label' => 'Glow below this section', 'type' => C::SELECT, 'options' => [ '' => 'None', 'mint' => 'Mint', 'pink' => 'Pink' ], 'default' => '' ] );
		$this->end_controls_section();
		foreach ( $list as $k => $f ) {
			$this->start_controls_section( "dmc_$k", [ 'label' => $f[1] ] );
			$r = new \Elementor\Repeater();
			foreach ( $f[2] as $s => $sf ) $r->add_control( $s, self::control( $sf ) );
			$rows = array_map( function ( $row ) use ( $f ) {
				foreach ( $row as $s => $v ) if ( 'img' === ( $f[2][ $s ][0] ?? '' ) ) $row[ $s ] = self::pic( $v );
				return $row;
			}, $def[ $k ] ?? [] );
			$name = isset( $f[2]['title'] ) ? 'title' : ( isset( $f[2]['bold'] ) ? 'bold' : ( isset( $f[2]['num'] ) ? 'num' : array_key_first( $f[2] ) ) );
			$this->add_control( $k, [ 'label' => $f[1], 'type' => C::REPEATER, 'fields' => $r->get_controls(), 'default' => $rows, 'title_field' => "{{{ $name }}}" ] );
			$this->end_controls_section();
		}
	}
	protected function render() {
		$s = $this->get_settings_for_display();
		$h = dmc_block( static::T, $s, get_the_ID() );
		if ( ! $h && \Elementor\Plugin::$instance->editor->is_edit_mode() ) $h = '<p style="padding:40px;text-align:center">' . esc_html( $this->get_title() ) . ': nothing to show yet.</p>';
		echo $h; // phpcs:ignore -- escaped in the engine
	}
}

class DMC_W_home_hero extends DMC_Widget { const T = 'home-hero'; }
class DMC_W_home_problems extends DMC_Widget { const T = 'home-problems'; }
class DMC_W_home_method extends DMC_Widget { const T = 'home-method'; }
class DMC_W_home_cases extends DMC_Widget { const T = 'home-cases'; }
class DMC_W_home_services extends DMC_Widget { const T = 'home-services'; }
class DMC_W_booking extends DMC_Widget { const T = 'booking'; }
class DMC_W_svc_hero extends DMC_Widget { const T = 'svc-hero'; }
class DMC_W_svc_help extends DMC_Widget { const T = 'svc-help'; }
class DMC_W_reviews extends DMC_Widget { const T = 'reviews'; }
class DMC_W_faq extends DMC_Widget { const T = 'faq'; }
class DMC_W_case_hero extends DMC_Widget { const T = 'case-hero'; }
class DMC_W_case_video extends DMC_Widget { const T = 'case-video'; }
class DMC_W_case_list extends DMC_Widget { const T = 'case-list'; }
class DMC_W_review_head extends DMC_Widget { const T = 'review-head'; }
class DMC_W_blog_list extends DMC_Widget { const T = 'blog-list'; }
class DMC_W_legal_head extends DMC_Widget { const T = 'legal-head'; }
class DMC_W_legal_body extends DMC_Widget { const T = 'legal-body'; }
class DMC_W_loc_list extends DMC_Widget { const T = 'loc-list'; }
class DMC_W_cr_quote extends DMC_Widget { const T = 'cr-quote'; }
class DMC_W_cr_text extends DMC_Widget { const T = 'cr-text'; }
class DMC_W_cr_team extends DMC_Widget { const T = 'cr-team'; }
class DMC_W_cr_next extends DMC_Widget { const T = 'cr-next'; }
class DMC_W_cr_form extends DMC_Widget { const T = 'cr-form'; }

function dmc_register_widgets( $m ) {
	foreach ( array_keys( dmc_blocks() ) as $t ) {
		$c = 'DMC_W_' . str_replace( '-', '_', $t );
		$m->register( new $c() );
	}
}
