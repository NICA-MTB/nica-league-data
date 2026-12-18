<?php
/**
 * Shortcodes: [league-events] [event-results] [league-teams] [league-staff] [league-sponsors]
 *
 * @package NICA_League_Data
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class NLD_Display {

	public static function init() {
		add_shortcode( 'league-events', array( __CLASS__, 'events' ) );
		add_shortcode( 'event-results', array( __CLASS__, 'results' ) );
		add_shortcode( 'event_results', array( __CLASS__, 'results' ) );
		add_shortcode( 'league-teams', array( __CLASS__, 'teams' ) );
		add_shortcode( 'league-staff', array( __CLASS__, 'staff' ) );
		add_shortcode( 'league-sponsors', array( __CLASS__, 'sponsors' ) );
		add_shortcode( 'league-contact-form', array( __CLASS__, 'render_contact_form' ) );
		add_shortcode( 'season_timeline', array( __CLASS__, 'render_season_timeline' ) );
		add_shortcode( 'button', function ( $atts ) {
			$atts = shortcode_atts(
				array(
					'label' => 'Learn more',
					'link'  => '',
					'style' => 'primary', // 'primary' or 'outline'
				),
				$atts,
				'button'
			);

			$label = trim( sanitize_text_field( (string) $atts['label'] ) );
			$url   = NLD_Util::clean_url( (string) $atts['link'] );

			if ( '' === $label && '' === $url ) {
				return '';
			}

			// Supports label-only disabled button if link is left empty.
			if ( '' === $url ) {
				return '<span class="nld-btn nld-btn--disabled" aria-disabled="true">' . esc_html( $label ) . '</span>';
			}

			$class = ( 'outline' === strtolower( (string) $atts['style'] ) )
				? 'nld-btn nld-btn--outline'
				: 'leaguePrimaryBtn nld-btn';

			return '<a class="' . esc_attr( $class ) . '" href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $label ) . '</a>';
		} );
		add_action( 'template_redirect', array( __CLASS__, 'handle_contact_form' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'maybe_enqueue' ) );
		add_action( 'admin_head', function () {
			$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
			if ( ! $screen || 'nld_event' !== $screen->post_type ) {
				return;
			}
			if ( 'true' !== get_user_option( 'rich_editing' ) ) {
				return;
			}

			add_filter( 'mce_external_plugins', function ( $plugins ) {
				$plugins['nld_button_inserter'] = NLD_URL . 'assets/admin-editor-button.js';
				return $plugins;
			} );

			add_filter( 'mce_buttons', function ( $buttons ) {
				$buttons[] = 'nld_insert_button';
				return $buttons;
			} );
		} );
	}

	public static function maybe_enqueue() {
		if ( ! is_admin() ) {
			wp_enqueue_style( 'nld-display', NLD_URL . 'assets/display.css', array(), NLD_VERSION );
			// Must happen now (before the <head> prints): inline CSS added later, while a shortcode runs, is dropped.
			self::attach_theme_css();
		}
	}

	/* ------------------------------------------------------------ event look: layout + 3 colors */

	/** The event layouts a director can pick: key => [ name, one-line description ]. */
	public static function event_layouts(): array {
		return array(
			'bars'     => array( 'Bars', 'Full-width cards in a deep shade of your league color. Best when events have lots of buttons.' ),
			'timeline' => array( 'Timeline', 'Dates down the left on a timeline, white cards on the right.' ),
			'grid'     => array( 'Grid', 'Classic white cards side by side. Add columns="2" or "3" to the shortcode.' ),
		);
	}

	/**
	 * Saved Event settings: layout plus three colors (accent, btn, dark). Raw values are a token
	 * (primary, nica_red, ...) or a hex. Sites that saved the older, longer list keep their look.
	 */
	public static function event_options(): array {
		$o = get_option( 'nld_event_styling', array() );
		$o = is_array( $o ) ? $o : array();
		$layout = isset( $o['layout'] ) && isset( self::event_layouts()[ $o['layout'] ] ) ? (string) $o['layout'] : 'bars';
		$pick   = function ( array $keys ) use ( $o ): string {
			foreach ( $keys as $k ) {
				if ( ! empty( $o[ $k ] ) ) {
					return (string) $o[ $k ];
				}
			}
			return '';
		};
		return array(
			'layout' => $layout,
			'accent' => $pick( array( 'accent', 'btn_outline', 'badge_bg' ) ),
			'btn'    => $pick( array( 'btn_bg' ) ),
			'dark'   => $pick( array( 'dark', 'hero_bg' ) ),
			'hero'   => $pick( array( 'hero' ) ),
			'card'   => $pick( array( 'card' ) ),
		);
	}

	/** '#rrggbb' for a saved color value (token, palette key or hex); '' when unknown. */
	public static function token_to_hex( string $val ): string {
		$val = trim( $val );
		if ( '' === $val ) {
			return '';
		}
		if ( class_exists( 'NLD_Profile' ) ) {
			$league = NLD_Profile::colors();
			if ( isset( $league[ $val ] ) ) {
				return (string) $league[ $val ];
			}
			$pal = NLD_Profile::palette();
			if ( isset( $pal[ $val ] ) ) {
				return (string) $pal[ $val ][1];
			}
		}
		if ( '#' !== $val[0] && preg_match( '/^[0-9a-fA-F]{3,6}$/', $val ) ) {
			$val = '#' . $val;
		}
		if ( preg_match( '/^#([0-9a-fA-F])([0-9a-fA-F])([0-9a-fA-F])$/', $val, $m ) ) {
			return strtolower( '#' . $m[1] . $m[1] . $m[2] . $m[2] . $m[3] . $m[3] );
		}
		return preg_match( '/^#[0-9a-fA-F]{6}$/', $val ) ? strtolower( $val ) : '';
	}

	/** White or near-black, whichever reads better on $hex (WCAG contrast). */
	public static function contrast_text( string $hex ): string {
		if ( ! preg_match( '/^#[0-9a-fA-F]{6}$/', $hex ) ) {
			return '#ffffff';
		}
		$lin = array();
		foreach ( array( 1, 3, 5 ) as $i ) {
			$c     = hexdec( substr( $hex, $i, 2 ) ) / 255;
			$lin[] = $c <= 0.03928 ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 );
		}
		$l = 0.2126 * $lin[0] + 0.7152 * $lin[1] + 0.0722 * $lin[2];
		return ( 1.05 / ( $l + 0.05 ) ) >= ( ( $l + 0.05 ) / 0.059 ) ? '#ffffff' : '#14181f';
	}

	/** WCAG contrast ratio between two #rrggbb colors (1 to 21). */
	public static function contrast_ratio( string $a, string $b ): float {
		$lum = function ( string $hex ): float {
			$lin = array();
			foreach ( array( 1, 3, 5 ) as $i ) {
				$c     = hexdec( substr( $hex, $i, 2 ) ) / 255;
				$lin[] = $c <= 0.03928 ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 );
			}
			return 0.2126 * $lin[0] + 0.7152 * $lin[1] + 0.0722 * $lin[2];
		};
		if ( ! preg_match( '/^#[0-9a-fA-F]{6}$/', $a ) || ! preg_match( '/^#[0-9a-fA-F]{6}$/', $b ) ) {
			return 21.0;
		}
		$la = $lum( $a );
		$lb = $lum( $b );
		return ( max( $la, $lb ) + 0.05 ) / ( min( $la, $lb ) + 0.05 );
	}

	/** Blend two hex colors ($ratio of $a, the rest $b). Used to show the default dark shade. */
	public static function mix_hex( string $a, string $b, float $ratio ): string {
		if ( ! preg_match( '/^#[0-9a-fA-F]{6}$/', $a ) || ! preg_match( '/^#[0-9a-fA-F]{6}$/', $b ) ) {
			return '#212d52';
		}
		$out = '#';
		foreach ( array( 1, 3, 5 ) as $i ) {
			$v    = round( hexdec( substr( $a, $i, 2 ) ) * $ratio + hexdec( substr( $b, $i, 2 ) ) * ( 1 - $ratio ) );
			$out .= str_pad( dechex( (int) $v ), 2, '0', STR_PAD_LEFT );
		}
		return $out;
	}

	/**
	 * CSS custom properties for the chosen colors. Text colors on top of them are worked out
	 * (white or near-black) so a pale league color never ends up with unreadable white text.
	 */
	public static function event_theme_vars( array $o ): string {
		$accent = self::resolve_color_token( (string) ( $o['accent'] ?? '' ) );
		$btn    = self::resolve_color_token( (string) ( $o['btn'] ?? '' ) );
		$dark   = self::resolve_color_token( (string) ( $o['dark'] ?? '' ) );
		$hero   = self::resolve_color_token( (string) ( $o['hero'] ?? '' ) );

		$primary  = class_exists( 'NLD_Profile' ) ? (string) ( NLD_Profile::colors()['primary'] ?? '' ) : '';
		$acc_hex  = self::token_to_hex( (string) ( $o['accent'] ?? '' ) ) ?: $primary;
		$btn_hex  = self::token_to_hex( (string) ( $o['btn'] ?? '' ) ) ?: $acc_hex;
		$dark_hex = self::token_to_hex( (string) ( $o['dark'] ?? '' ) );
		$hero_hex = self::token_to_hex( (string) ( $o['hero'] ?? '' ) );

		$d = '';
		if ( '' !== $accent ) {
			$d .= '--nld-accent:' . $accent . ';--nld-event-badge-bg:' . $accent . ';';
		}
		if ( '' !== $acc_hex ) {
			$d .= '--nld-event-badge-text:' . self::contrast_text( $acc_hex ) . ';';
		}
		$btn_css = '' !== $btn ? $btn : $accent;
		if ( '' !== $btn_css ) {
			$d .= '--nld-event-btn-bg:' . $btn_css . ';--nld-event-btn-outline:' . $btn_css . ';';
		}
		if ( '' !== $btn_hex ) {
			$d .= '--nld-event-btn-text:' . self::contrast_text( $btn_hex ) . ';';
		}
		if ( '' !== $dark ) {
			$d .= '--nld-dark:' . $dark . ';';
			if ( '' !== $dark_hex ) {
				$d .= '--nld-on-dark:' . self::contrast_text( $dark_hex ) . ';';
			}
		}
		// Timeline and Grid cards: background, with text, outlines and the solid button kept readable on it.
		$card_hex = self::token_to_hex( (string) ( $o['card'] ?? '' ) );
		if ( '' !== $card_hex ) {
			$ctext = self::contrast_text( $card_hex );
			$d    .= '--nld-event-card-bg:' . $card_hex . ';--nld-event-card-text:' . $ctext . ';--nld-event-card-border:' . self::mix_hex( $ctext, $card_hex, 0.16 ) . ';';
			$line  = ( '' !== $btn_hex && self::contrast_ratio( $btn_hex, $card_hex ) >= 3 ) ? $btn_hex : $ctext;
			$d    .= '--nld-event-card-line:' . $line . ';';
			if ( '' !== $btn_hex && self::contrast_ratio( $btn_hex, $card_hex ) >= 3 ) {
				$d .= '--nld-event-card-solid:' . $btn_hex . ';--nld-event-card-solid-text:' . self::contrast_text( $btn_hex ) . ';';
			} else {
				$d .= '--nld-event-card-solid:' . $ctext . ';--nld-event-card-solid-text:' . $card_hex . ';';
			}
		}
		// Single event page header: its own color, or the dark card color when not set.
		if ( '' !== $hero ) {
			$d .= '--nld-event-hero-bg:' . $hero . ';';
			if ( '' !== $hero_hex ) {
				$d .= '--nld-event-hero-text:' . self::contrast_text( $hero_hex ) . ';';
			}
		} elseif ( '' !== $dark ) {
			$d .= '--nld-event-hero-bg:' . $dark . ';';
			if ( '' !== $dark_hex ) {
				$d .= '--nld-event-hero-text:' . self::contrast_text( $dark_hex ) . ';';
			}
		} elseif ( '' !== $accent ) {
			$d .= '--nld-event-hero-bg:' . $accent . ';';
			if ( '' !== $acc_hex ) {
				$d .= '--nld-event-hero-text:' . self::contrast_text( $acc_hex ) . ';';
			}
		} elseif ( '' !== $primary ) {
			$d .= '--nld-event-hero-text:' . self::contrast_text( $primary ) . ';';
		}
		return $d;
	}

	/**
	 * The "body " prefix makes these win over the stylesheet's own defaults no matter which
	 * loads first (page caches and CSS optimizers sometimes reorder them).
	 */
	public static function event_theme_css(): string {
		$d = self::event_theme_vars( self::event_options() );
		return '' === $d ? '' : 'body .nld-events-wrap,body .nld-single,body .nld-card,body .nld-shortcode-group{' . $d . '}';
	}

	private static function attach_theme_css() {
		static $done = false;
		if ( $done ) {
			return;
		}
		$css = self::event_theme_css();
		if ( '' !== $css ) {
			wp_add_inline_style( 'nld-display', $css );
		}
		$done = true;
	}

	public static function resolve_color_token( string $val ): string {
		$val = trim( $val );
		if ( '' === $val ) {
			return '';
		}
		$tokens = array(
			'primary'   => 'var(--leaguePrimaryColor, #426da9)',
			'secondary' => 'var(--leagueSecondaryColor, #395382)',
			'tertiary'  => 'var(--leagueTertiaryColor, #ed9b33)',
		);
		if ( isset( $tokens[ $val ] ) ) {
			return $tokens[ $val ];
		}
		if ( class_exists( 'NLD_Profile' ) ) {
			$pal = NLD_Profile::palette();
			if ( isset( $pal[ $val ] ) ) {
				return $pal[ $val ][1];
			}
		}
		if ( '#' !== $val[0] && preg_match( '/^[0-9a-fA-F]{3,8}$/', $val ) ) {
			$val = '#' . $val;
		}
		return preg_match( '/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/', $val ) ? $val : '';
	}

	private static function enqueue() {
		wp_enqueue_style( 'nld-display', NLD_URL . 'assets/display.css', array(), NLD_VERSION );
		wp_enqueue_script( 'nld-display', NLD_URL . 'assets/display.js', array(), NLD_VERSION, true );
		self::attach_theme_css();
	}

	/** Published records of one type, ordered by the display-order field, then name. */
	private static function records( $type ) {
		$posts = get_posts( array( 'post_type' => $type, 'post_status' => 'publish', 'numberposts' => -1, 'suppress_filters' => true ) );
		$rows  = array_map( array( 'NLD_Fields', 'record' ), $posts );
		usort(
			$rows,
			function ( $a, $b ) {
				$x = isset( $a['sort'] ) && is_numeric( $a['sort'] ) ? (float) $a['sort'] : INF;
				$y = isset( $b['sort'] ) && is_numeric( $b['sort'] ) ? (float) $b['sort'] : INF;
				return $x !== $y ? ( $x < $y ? -1 : 1 ) : strnatcasecmp( $a['name'], $b['name'] );
			}
		);
		return $rows;
	}

	private static function mailto( $email ) {
		$email = sanitize_email( (string) $email );
		return '' === $email ? '' : '<a href="mailto:' . esc_attr( antispambot( $email ) ) . '">' . esc_html( antispambot( $email ) ) . '</a>';
	}

	/** Event name, linked to its page only when the event has one. */
	private static function title_html( array $e ) {
		$url = NLD_Pages::url( $e['id'] );
		return '' !== $url ? '<a href="' . esc_url( $url ) . '">' . esc_html( $e['name'] ) . '</a>' : esc_html( $e['name'] );
	}

	/* ------------------------------------------------------------ [league-events] */

	/** [league-events show="upcoming|past|all" type="" limit="-1" events_per_page="" layout="timeline|grid" columns="1" column="" filter="yes|no"] (columns only applies to layout="grid") */
	public static function events( $atts ) {
		self::enqueue();
		$a = shortcode_atts(
			array(
				'show'            => 'upcoming',
				'type'            => '',
				'limit'           => -1,
				'events_per_page' => '',
				'columns'         => 1,
				'column'          => '',
				'filter'          => 'yes',
				'layout'          => '',
			),
			$atts,
			'league-events'
		);

		$show     = in_array( $a['show'], array( 'upcoming', 'past', 'all' ), true ) ? $a['show'] : 'upcoming';
		$raw_col  = '' !== trim( (string) $a['column'] ) ? $a['column'] : $a['columns'];
		$columns  = max( 1, min( 4, (int) $raw_col ) );
		$per_page = '' !== trim( (string) $a['events_per_page'] ) ? max( 0, (int) $a['events_per_page'] ) : 0;
		$limit    = (int) $a['limit'];
		$want     = sanitize_title( $a['type'] );
		$today    = wp_date( 'Y-m-d' );

		$posts = get_posts(
			array(
				'post_type'        => 'nld_event',
				'post_status'      => 'publish',
				'numberposts'      => -1,
				'suppress_filters' => true,
				'meta_key'         => NLD_Fields::META . 'start_date',
				'orderby'          => 'meta_value',
				'order'            => 'ASC', // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		$list  = array();
		$types = array();
		foreach ( $posts as $p ) {
			$e = NLD_Fields::record( $p );
			if ( strlen( $e['start_date'] ) < 10 ) {
				continue;
			}
			$past = NLD_Pages::is_past( $e );
			if ( ( 'upcoming' === $show && $past ) || ( 'past' === $show && ! $past ) ) {
				continue;
			}
			if ( '' !== $want && $e['event_type_slug'] !== $want ) {
				continue;
			}
			$list[] = $e;
		}
		if ( 'past' === $show ) {
			$list = array_reverse( $list );
		}
		if ( $limit > 0 ) {
			$list = array_slice( $list, 0, $limit );
		}
		if ( ! $list ) {
			return '<div class="nld-events-empty">' . esc_html( 'past' === $show ? 'No past events yet.' : 'No upcoming events right now. Check back soon.' ) . '</div>';
		}

		// bars / timeline / grid: the shortcode's layout=, else the Event settings choice (bars).
		$layout = self::resolve_layout( (string) $a['layout'], is_array( $atts ) ? $atts : array() );

		$pin_svg = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 21s7-5.35 7-11a7 7 0 1 0-14 0c0 5.65 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>';
		$cards   = '';

		foreach ( $list as $idx => $e ) {
			if ( '' !== $e['event_type'] ) {
				$types[ $e['event_type_slug'] ] = $e['event_type'];
			}
			$where = NLD_Pages::where( $e );
			$maps  = NLD_Pages::maps_link( $e );
			$url   = NLD_Pages::url( $e['id'] );
			$btns  = NLD_Pages::buttons_html( $e );
			if ( '' !== $url ) {
				$btns .= '<a class="leaguePrimaryBtn nld-btn nld-btn--outline nld-btn--details" href="' . esc_url( $url ) . '">View Details</a>';
			}

			$date_label = self::format_event_date_smart( $e['start_date'], $e['end_date'], $today );
			$dist_label = NLD_Pages::is_past( $e ) ? '' : self::event_distance_label( $e['start_date'], $today );

			// Retrieve sticker URL (post meta first, falling back to schema image field if present).
			$sticker_url = (string) get_post_meta( $e['id'], '_event_sticker_url', true );
			if ( '' === $sticker_url && ! empty( $e['sticker'] ) ) {
				$sticker_url = (string) $e['sticker'];
			}
			$sticker_html = '';
			if ( '' !== $sticker_url ) {
				$sticker_html = '<div class="nld-card__sticker"><img src="' . esc_url( $sticker_url ) . '" alt="' . esc_attr( $e['name'] . ' sticker' ) . '" loading="lazy" /></div>';
			}

			$badges = '';
			if ( '' !== $e['event_type'] ) {
				$badges .= '<span class="nld-badge">' . esc_html( $e['event_type'] ) . '</span>';
			}
			if ( '' !== $dist_label ) {
				$badges .= '<span class="nld-badge nld-badge--distance">' . esc_html( $dist_label ) . '</span>';
			}

			$where_html = '';
			if ( '' !== $where ) {
				$where_text = '' !== $maps
					? '<a href="' . esc_url( $maps ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $where ) . '</a>'
					: esc_html( $where );
				$where_html = '<div class="nld-card__where">' . $pin_svg . '<span>' . $where_text . '</span></div>';
			} else {
				$where_html = '<div class="nld-card__where nld-card__where--tbd">' . $pin_svg . '<span>' . esc_html__( 'Location TBD', 'nica-league-data' ) . '</span></div>';
			}

			$hidden_attr = ( $per_page > 0 && $idx >= $per_page ) ? ' hidden' : '';

			if ( 'timeline' === $layout ) {
				$cards .= self::timeline_card( $e, $btns, $date_label, $dist_label, $sticker_url, $where_html, $hidden_attr, $today );
				continue;
			}
			if ( 'bars' === $layout ) {
				$cards .= self::bar_card( $e, $btns, $date_label, $dist_label, $sticker_url, $where_html, $hidden_attr, $today );
				continue;
			}

			$top_left = '<div class="nld-card__date">' . esc_html( $date_label ) . '</div>';
			$top_row  = '<div class="nld-card__top">'
				. $top_left
				. ( '' !== $badges ? '<div class="nld-card__badges">' . $badges . '</div>' : '' )
				. '</div>';

			$card_meta = '<div class="nld-card__meta">'
				. '<h3 class="nld-card__title">' . self::title_html( $e ) . '</h3>'
				. $where_html
				. '</div>';

			$card_row = '<div class="nld-card__row">'
				. $card_meta
				. $sticker_html
				. '</div>';

			$cards .= '<article class="nld-card' . ( NLD_Pages::is_past( $e ) ? ' nld-card--past' : '' ) . '" data-type="' . esc_attr( $e['event_type_slug'] ) . '"' . $hidden_attr . '>'
				. '<div class="nld-card__body">'
				. $top_row
				. $card_row
				. '</div>'
				. ( '' !== $btns ? '<div class="nld-card__buttons">' . $btns . '</div>' : '' )
				. '</article>';
		}

		$out = '<div class="nld-events-wrap" data-nld-events data-per-page="' . (int) $per_page . '">';
		if ( 'no' !== strtolower( trim( $a['filter'] ) ) && count( $types ) > 1 ) {
			static $filter_n = 0;
			++$filter_n;
			$fid  = 'nld-filter-' . $filter_n;
			$out .= '<div class="nld-filters"><label class="nld-filters__label" for="' . esc_attr( $fid ) . '">Filter by type</label>'
				. '<select class="nld-filter-select" id="' . esc_attr( $fid ) . '"><option value="">All events</option>';
			foreach ( $types as $slug => $name ) {
				$out .= '<option value="' . esc_attr( $slug ) . '">' . esc_html( $name ) . '</option>';
			}
			$out .= '</select></div>';
		}

		$show_more = '';
		if ( $per_page > 0 && count( $list ) > $per_page ) {
			$show_more = '<div class="nld-events-more-wrap"><button type="button" class="nld-btn nld-btn--outline nld-events-more" data-nld-events-more>Show More</button></div>';
		}

		return $out
			. '<div class="nld-events' . ( 'timeline' === $layout ? ' nld-events--tl' : ( 'bars' === $layout ? ' nld-events--bars' : '' ) ) . '" style="--nld-cols:' . (int) $columns . '">' . $cards . '</div>'
			. $show_more
			. '<div class="nld-events-none" hidden>No events of this type.</div>'
			. '</div>';
	}

	private static function resolve_layout( string $asked, array $atts ): string {
		$asked = strtolower( trim( $asked ) );
		$alias = array( 'bar' => 'bars', 'list' => 'bars', 'tl' => 'timeline', 'cards' => 'grid', 'classic' => 'grid' );
		$asked = $alias[ $asked ] ?? $asked;
		if ( isset( self::event_layouts()[ $asked ] ) ) {
			return $asked;
		}
		// Shortcodes written before layouts existed (columns="2" or "3") keep their card grid.
		$raw = isset( $atts['column'] ) && '' !== trim( (string) $atts['column'] ) ? $atts['column'] : ( $atts['columns'] ?? '' );
		if ( (int) $raw > 1 ) {
			return 'grid';
		}
		return self::event_options()['layout'];
	}

	/** One event as a full-width bar: date, race label, big title, place, then every button in one row. */
	private static function bar_card( array $e, string $btns, string $date_label, string $dist_label, string $sticker_url, string $where_html, string $hidden_attr, string $today ): string {
		$parts = self::date_parts( $e['start_date'], $e['end_date'], $today );
		$split = self::split_title( (string) $e['name'], $e );
		$url   = $e['id'] ? NLD_Pages::url( $e['id'] ) : '';
		$text  = '' !== $split['title'] ? $split['title'] : (string) $e['name'];
		$title = '' !== $url ? '<a href="' . esc_url( $url ) . '">' . esc_html( $text ) . '</a>' : esc_html( $text );

		$when = trim( $parts['mon'] . ' ' . $parts['day'] . ( '' !== $parts['year'] ? ', ' . $parts['year'] : '' ) );
		$meta = '<time class="nld-bar__when" datetime="' . esc_attr( substr( $e['start_date'], 0, 10 ) ) . '">' . esc_html( $when ) . '</time>';
		if ( '' !== $dist_label ) {
			$meta .= '<span class="nld-bar__chip">' . esc_html( 'Today' === $dist_label ? $dist_label : 'In ' . $dist_label ) . '</span>';
		}
		if ( '' !== $e['event_type'] ) {
			$meta .= '<span class="nld-bar__chip">' . esc_html( $e['event_type'] ) . '</span>';
		}

		$share = '';
		if ( '' !== $url ) {
			$share = '<button type="button" class="nld-bar__share" data-nld-share data-url="' . esc_url( $url ) . '" data-title="' . esc_attr( $e['name'] ) . '" aria-label="' . esc_attr( 'Share ' . $e['name'] ) . '" title="Share">' . NLD_Pages::icon( 'share' ) . '</button>';
		}
		$logo  = '' !== $sticker_url ? '<div class="nld-bar__logo"><img src="' . esc_url( $sticker_url ) . '" alt="" loading="lazy" /></div>' : '';
		$where = str_replace( 'nld-card__where', 'nld-bar__where', $where_html );

		return '<article class="nld-card nld-card--bar' . ( NLD_Pages::is_past( $e ) ? ' nld-card--past' : '' ) . '" data-type="' . esc_attr( $e['event_type_slug'] ) . '"' . $hidden_attr . '>'
			. '<div class="nld-bar__body">'
			. '<div class="nld-bar__meta">' . $meta . '</div>'
			. ( '' !== $split['label'] ? '<span class="nld-bar__label">' . esc_html( $split['label'] ) . '</span>' : '' )
			. '<h3 class="nld-bar__title">' . $title . '</h3>'
			. $where
			. ( '' !== $btns || '' !== $share ? '<div class="nld-bar__actions">' . $btns . $share . '</div>' : '' )
			. '</div>'
			. $logo
			. '</article>';
	}

	/** One sample event drawn in all three layouts, for the live preview on the Event settings page. */
	public static function sample_markup(): string {
		$start = gmdate( 'Y-m-d', time() + 14 * DAY_IN_SECONDS );
		$e     = array(
			'id'              => 0,
			'name'            => 'Race #1 – Sample Event',
			'start_date'      => $start,
			'end_date'        => gmdate( 'Y-m-d', time() + 15 * DAY_IN_SECONDS ),
			'event_type'      => 'Racing',
			'event_type_slug' => 'racing',
		);
		$today = wp_date( 'Y-m-d' );
		$pin   = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 21s7-5.35 7-11a7 7 0 1 0-14 0c0 5.65 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>';
		$where = '<div class="nld-card__where">' . $pin . '<span>Trailhead Park, Atlanta GA</span></div>';
		$btns  = '<a href="#" class="nld-btn nld-btn--outline" onclick="return false;">Race Flyer</a>'
			. '<a href="#" class="nld-btn nld-btn--outline" onclick="return false;">Volunteer</a>'
			. '<a href="#" class="leaguePrimaryBtn nld-btn" onclick="return false;">Register</a>'
			. '<a href="#" class="leaguePrimaryBtn nld-btn nld-btn--outline nld-btn--details" onclick="return false;">View Details</a>';
		$dist  = self::event_distance_label( $start, $today );
		$label = self::format_event_date_smart( $start, $e['end_date'], $today );

		$bars = self::bar_card( $e, $btns, $label, $dist, '', $where, '', $today );
		$tl   = self::timeline_card( $e, $btns, $label, $dist, '', $where, '', $today );
		$grid = '<article class="nld-card"><div class="nld-card__body"><div class="nld-card__top"><div class="nld-card__date">' . esc_html( $label ) . '</div><div class="nld-card__badges"><span class="nld-badge">Racing</span><span class="nld-badge nld-badge--distance">' . esc_html( $dist ) . '</span></div></div>'
			. '<h3 class="nld-card__title" style="font-size:1.65rem;">Race #1 – Sample Event</h3>' . $where . '</div><div class="nld-card__buttons">' . $btns . '</div></article>';

		return '<div class="nld-ev-sample" data-layout="bars"><div class="nld-events nld-events--bars" style="margin:0">' . $bars . '</div></div>'
			. '<div class="nld-ev-sample" data-layout="timeline" hidden><div class="nld-events nld-events--tl" style="margin:0">' . $tl . '</div></div>'
			. '<div class="nld-ev-sample" data-layout="grid" hidden><div class="nld-events" style="--nld-cols:1;margin:0">' . $grid . '</div></div>';
	}

	/**
	 * Splits "Race #1 – Ride With Honor" into a small label ("Race #1") and the title.
	 * Only splits when the part before the dash looks like a race/round number, so
	 * titles like "Spring Kickoff - Open House" are left alone. Filter: nld_split_title.
	 *
	 * @return array{label:string,title:string}
	 */
	private static function split_title( string $name, array $e = array() ): array {
		$out = array(
			'label' => '',
			'title' => $name,
		);
		if ( preg_match( '/^(.{1,24}?)\s*(?:[\x{2013}\x{2014}:]|\s-)\s+(.+)$/u', trim( $name ), $m ) ) {
			$label = trim( $m[1] );
			if ( preg_match( '/^(?:(?:race|round|stage|event|week|day|game|match|heat|leg)\s*#?\s*\d+[a-z]?|#\s*\d+[a-z]?)$/iu', $label ) ) {
				$out['label'] = $label;
				$out['title'] = trim( $m[2] );
			}
		}
		return apply_filters( 'nld_split_title', $out, $name, $e );
	}

	/** Pieces of the timeline date column: short month(s), day(s) and an optional year. */
	private static function date_parts( string $start_date, string $end_date, string $today_ymd ): array {
		$tz    = wp_timezone();
		$today = date_create_immutable( $today_ymd, $tz );
		$start = date_create_immutable( substr( $start_date, 0, 10 ), $tz );
		if ( ! $start ) {
			return array(
				'mon'  => '',
				'day'  => strtoupper( $start_date ),
				'year' => '',
			);
		}
		$end = ( '' !== $end_date && strlen( $end_date ) >= 10 ) ? date_create_immutable( substr( $end_date, 0, 10 ), $tz ) : null;
		if ( $end && $end->format( 'Y-m-d' ) <= $start->format( 'Y-m-d' ) ) {
			$end = null;
		}
		$days_away = $today ? (int) floor( ( $start->setTime( 0, 0 )->getTimestamp() - $today->setTime( 0, 0 )->getTimestamp() ) / DAY_IN_SECONDS ) : 0;
		$same_year = $today ? ( $start->format( 'Y' ) === $today->format( 'Y' ) ) : true;
		$show_year = ( $days_away > 365 ) || ( ! $same_year && $days_away > 180 );

		$mon = strtoupper( $start->format( 'M' ) );
		$day = $start->format( 'j' );
		if ( $end ) {
			$day .= "\u{2013}" . $end->format( 'j' );
			if ( $start->format( 'Y-m' ) !== $end->format( 'Y-m' ) ) {
				$mon .= " \u{2013} " . strtoupper( $end->format( 'M' ) );
			}
		}
		return array(
			'mon'  => $mon,
			'day'  => $day,
			'year' => $show_year ? $start->format( 'Y' ) : '',
		);
	}

	/** One event as a timeline row (the default [league-events] layout). */
	private static function timeline_card( array $e, string $btns, string $date_label, string $dist_label, string $sticker_url, string $where_html, string $hidden_attr, string $today ): string {
		$parts = self::date_parts( $e['start_date'], $e['end_date'], $today );
		$split = self::split_title( (string) $e['name'], $e );
		$url   = $e['id'] ? NLD_Pages::url( $e['id'] ) : '';
		$text  = '' !== $split['title'] ? $split['title'] : (string) $e['name'];
		$title = '' !== $url ? '<a href="' . esc_url( $url ) . '">' . esc_html( $text ) . '</a>' : esc_html( $text );

		$dist = '';
		if ( '' !== $dist_label ) {
			$dist = '<span class="nld-tl__dist">' . esc_html( 'Today' === $dist_label ? $dist_label : 'In ' . $dist_label ) . '</span>';
		}
		$when = '<time class="nld-tl__when" datetime="' . esc_attr( substr( $e['start_date'], 0, 10 ) ) . '">'
			. ( '' !== $parts['mon'] ? '<span class="nld-tl__mon" aria-hidden="true">' . esc_html( $parts['mon'] ) . '</span>' : '' )
			. '<span class="nld-tl__day" aria-hidden="true">' . esc_html( $parts['day'] ) . '</span>'
			. ( '' !== $parts['year'] ? '<span class="nld-tl__yr" aria-hidden="true">' . esc_html( $parts['year'] ) . '</span>' : '' )
			. '<span class="nld-tl__sr">' . esc_html( $date_label ) . '</span>'
			. '</time>';

		$kicker = '';
		if ( '' !== $split['label'] ) {
			$kicker .= '<span class="nld-tl__label">' . esc_html( $split['label'] ) . '</span>';
		}
		if ( '' !== $e['event_type'] ) {
			$kicker .= '<span class="nld-badge">' . esc_html( $e['event_type'] ) . '</span>';
		}

		$logo = '' !== $sticker_url
			? '<div class="nld-tl__logo"><img src="' . esc_url( $sticker_url ) . '" alt="" loading="lazy" /></div>'
			: '';

		return '<article class="nld-card nld-card--tl' . ( NLD_Pages::is_past( $e ) ? ' nld-card--past' : '' ) . '" data-type="' . esc_attr( $e['event_type_slug'] ) . '"' . $hidden_attr . '>'
			. '<div class="nld-tl__date">' . $when . $dist . '</div>'
			. '<div class="nld-tl__dot" aria-hidden="true"></div>'
			. '<div class="nld-tl__panel">'
			. $logo
			. '<div class="nld-tl__main">'
			. ( '' !== $kicker ? '<div class="nld-tl__kicker">' . $kicker . '</div>' : '' )
			. '<h3 class="nld-tl__title">' . $title . '</h3>'
			. $where_html
			. '</div>'
			. ( '' !== $btns ? '<div class="nld-tl__actions">' . $btns . '</div>' : '' )
			. '</div>'
			. '</article>';
	}

	private static function format_event_date_smart( string $start_date, string $end_date, string $today_ymd ): string {
		$tz    = wp_timezone();
		$today = date_create_immutable( $today_ymd, $tz );
		$start = date_create_immutable( substr( $start_date, 0, 10 ), $tz );
		if ( ! $start ) {
			return strtoupper( $start_date );
		}

		$end       = ( '' !== $end_date && strlen( $end_date ) >= 10 ) ? date_create_immutable( substr( $end_date, 0, 10 ), $tz ) : null;
		$days_away = $today ? (int) floor( ( $start->setTime( 0, 0 )->getTimestamp() - $today->setTime( 0, 0 )->getTimestamp() ) / DAY_IN_SECONDS ) : 0;
		$same_year = $today ? ( $start->format( 'Y' ) === $today->format( 'Y' ) ) : true;

		// Show year when > 12 months out, or in a different year when not already clearly near-term
		$show_year   = ( $days_away > 365 ) || ( ! $same_year && $days_away > 180 );
		$year_suffix = $show_year ? ', ' . $start->format( 'Y' ) : '';

		if ( $end && $end->format( 'Y-m-d' ) !== $start->format( 'Y-m-d' ) ) {
			if ( $start->format( 'Y-m' ) === $end->format( 'Y-m' ) ) {
				return strtoupper( $start->format( 'F j' ) . ' - ' . $end->format( 'j' ) . $year_suffix );
			}
			$end_year = $show_year ? ', ' . $end->format( 'Y' ) : '';
			return strtoupper( $start->format( 'F j' ) . $year_suffix . ' - ' . $end->format( 'F j' ) . $end_year );
		}

		return strtoupper( $start->format( 'F j' ) . $year_suffix );
	}

	private static function event_distance_label( string $start_date, string $today_ymd ): string {
		$tz    = wp_timezone();
		$today = date_create_immutable( $today_ymd, $tz );
		$start = date_create_immutable( substr( $start_date, 0, 10 ), $tz );
		if ( ! $today || ! $start ) {
			return '';
		}

		$diff_days = (int) round( ( $start->setTime( 0, 0 )->getTimestamp() - $today->setTime( 0, 0 )->getTimestamp() ) / DAY_IN_SECONDS );
		if ( $diff_days <= 0 ) {
			return 'Today';
		}
		if ( $diff_days < 30 ) {
			return $diff_days . ( 1 === $diff_days ? ' day' : ' days' );
		}
		if ( $diff_days <= 365 ) {
			$months = max( 1, (int) round( $diff_days / 30 ) );
			return $months . ( 1 === $months ? ' month' : ' months' );
		}

		$years = max( 1, (int) round( $diff_days / 365 ) );
		return $years . ( 1 === $years ? ' year' : ' years' );
	}

	/* ------------------------------------------------------------ [event-results] */

	/** [event-results default="latest|all|2026"] */
	public static function results( $atts ) {
		self::enqueue();
		$a = shortcode_atts( array( 'default' => 'latest' ), $atts, 'event-results' );

		$posts = get_posts(
			array(
				'post_type'        => 'nld_event',
				'post_status'      => 'publish',
				'numberposts'      => -1,
				'suppress_filters' => true,
				'meta_key'         => NLD_Fields::META . 'start_date',
				'orderby'          => 'meta_value',
				'order'            => 'DESC', // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		$rows  = array();
		$years = array();
		foreach ( $posts as $p ) {
			$e       = NLD_Fields::record( $p );
			$buttons = NLD_Util::link_buttons( $e['results'], $e['photos'] );
			if ( ! $buttons || strlen( $e['start_date'] ) < 10 ) {
				continue;
			}
			$year           = substr( $e['start_date'], 0, 4 );
			$years[ $year ] = true;
			$rows[]         = array( $e, $year, $buttons );
		}
		if ( ! $rows ) {
			return '<p class="nld-empty">No results or photos have been posted yet.</p>';
		}
		$years = array_keys( $years );
		rsort( $years );
		$default = strtolower( trim( (string) $a['default'] ) );
		if ( 'latest' === $default ) {
			$default = $years[0];
		} elseif ( ! in_array( $default, $years, true ) ) {
			$default = '';
		}

		$initial_count = 0;
		foreach ( $rows as $row ) {
			if ( '' === $default || $default === $row[1] ) {
				++$initial_count;
			}
		}

		$pin_svg = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 21s7-5.35 7-11a7 7 0 1 0-14 0c0 5.65 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>';

		static $n = 0;
		++$n;
		$sid  = 'nld-year-' . $n;
		$out  = '<div class="nld-results-wrap" data-nld-results data-default="' . esc_attr( $default ) . '">';
		$out .= '<div class="nld-results-bar">'
			. '<div class="nld-results-bar__left"><label for="' . esc_attr( $sid ) . '">Season Year</label><select id="' . esc_attr( $sid ) . '" class="nld-year"><option value="">All years</option>';
		foreach ( $years as $y ) {
			$out .= '<option value="' . esc_attr( $y ) . '"' . selected( $default, $y, false ) . '>' . esc_html( $y ) . '</option>';
		}
		$out .= '</select></div>'
			. '<div class="nld-results-count" data-nld-results-count>' . esc_html( 'Showing ' . $initial_count . ( 1 === $initial_count ? ' event' : ' events' ) ) . '</div>'
			. '</div>';

		$out .= '<div class="nld-results-list">'
			. '<div class="nld-rrow nld-rrow--head" aria-hidden="true">'
			. '<div>Date</div>'
			. '<div>Event &amp; Venue</div>'
			. '<div class="nld-rrow__head-right">Links</div>'
			. '</div>';

		foreach ( $rows as $row ) {
			list( $e, $year, $buttons ) = $row;
			$start      = date_create_immutable( substr( $e['start_date'], 0, 10 ), wp_timezone() );
			$end        = ( '' !== $e['end_date'] && strlen( $e['end_date'] ) >= 10 ) ? date_create_immutable( substr( $e['end_date'], 0, 10 ), wp_timezone() ) : null;
			$where      = NLD_Pages::where( $e );
			$where_text = '' !== $where ? $where : 'Location TBD';

			$date_main = '';
			if ( $start ) {
				if ( $end && $end->format( 'Y-m-d' ) !== $start->format( 'Y-m-d' ) ) {
					$date_main = ( $start->format( 'Y-m' ) === $end->format( 'Y-m' ) )
						? strtoupper( $start->format( 'M j' ) . '–' . $end->format( 'j' ) )
						: strtoupper( $start->format( 'M j' ) . '–' . $end->format( 'M j' ) );
				} else {
					$date_main = strtoupper( $start->format( 'M j' ) );
				}
			}

			$out .= '<article class="nld-rrow" data-year="' . esc_attr( $year ) . '">'
				. '<div class="nld-rrow__date">'
				. '<span class="nld-rrow__day">' . esc_html( $date_main ) . '</span>'
				. '<span class="nld-rrow__yr">' . esc_html( $year ) . '</span>'
				. '</div>'
				. '<div class="nld-rrow__main">'
				. '<h3 class="nld-rrow__title">' . self::title_html( $e ) . '</h3>'
				. '<div class="nld-rrow__loc">' . $pin_svg . '<span>' . esc_html( $where_text ) . '</span></div>'
				. '</div>'
				. '<div class="nld-rrow__actions">';

			foreach ( $buttons as $b ) {
				$btn_label  = (string) $b[0];
				$btn_type   = isset( $b[2] ) ? $b[2] : ( false !== stripos( $btn_label, 'result' ) ? 'results' : 'photos' );
				$btn_class  = ( 'results' === $btn_type ) ? 'nld-btn nld-btn--solid' : 'nld-btn nld-btn--outline';
				$out       .= '<a class="' . esc_attr( $btn_class ) . '" href="' . esc_url( $b[1] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $btn_label ) . '</a>';
			}

			$out .= '</div></article>';
		}

		return $out . '</div><div class="nld-none" hidden>No results or photos for this year yet.</div></div>';
	}

	/* ------------------------------------------------------------ [league-sponsors] */

	/** Pulls active sponsors for this league from HubDB (cached 1 hour), or returns null if unavailable. */
private static function hubdb_sponsors() {
	$table_id = defined( 'NLD_HUBDB_SPONSORS_TABLE' ) ? trim( (string) NLD_HUBDB_SPONSORS_TABLE ) : '';
	$league   = strtolower( trim( NLD_Admin::league() ) );
	if ( '' === $table_id || '' === $league ) {
		return null;
	}

	$key    = 'nld_hubdb_spons_' . md5( $table_id . '|' . $league );
	$cached = get_transient( $key );
	if ( is_array( $cached ) ) {
		return $cached;
	}

	$url = add_query_arg(
		array(
			'league__in' => $league,
		),
		'https://api.hubapi.com/cms/v3/hubdb/tables/' . rawurlencode( $table_id ) . '/rows'
	);

	$res = wp_remote_get( $url, array( 'timeout' => 8 ) );
	if ( is_wp_error( $res ) || 200 !== wp_remote_retrieve_response_code( $res ) ) {
		return null;
	}

	$body = json_decode( wp_remote_retrieve_body( $res ), true );
	$rows = isset( $body['results'] ) && is_array( $body['results'] ) ? NLD_Util::normalize_hubdb_sponsors( $body['results'] ) : array();

	set_transient( $key, $rows, HOUR_IN_SECONDS );
	return $rows;
}

	/** [league-sponsors heading="League Sponsors" per_view="6" interval="4" limit=""] */
	public static function sponsors( $atts ) {
		self::enqueue();
		$a    = shortcode_atts( array( 'heading' => '', 'per_view' => '6', 'interval' => '4', 'limit' => '' ), $atts, 'league-sponsors' );
		$rows = self::hubdb_sponsors();
		if ( empty( $rows ) ) {
			$rows = self::records( 'nld_sponsor' );
		}
		if ( (int) $a['limit'] > 0 ) {
			$rows = array_slice( $rows, 0, (int) $a['limit'] );
		}
		if ( ! $rows ) {
			return '';
		}
		$items = '';
		foreach ( $rows as $r ) {
			$img = '' !== $r['logo'] ? '<img src="' . esc_url( $r['logo'] ) . '" alt="' . esc_attr( $r['name'] ) . '" loading="lazy" />' : '<span class="nld-spon__name">' . esc_html( $r['name'] ) . '</span>';
			$in  = '<span class="nld-spon__logo">' . $img . '</span>' . ( '' !== $r['tier'] ? '<span class="nld-spon__tier">' . esc_html( $r['tier'] ) . '</span>' : '' );
			$items .= '' !== $r['logo_url']
				? '<a class="nld-spon" href="' . esc_url( $r['url'] ) . '" target="_blank" rel="noopener sponsored" aria-label="' . esc_attr( $r['name'] ) . '">' . $in . '</a>'
				: '<div class="nld-spon">' . $in . '</div>';
		}
		$label = '' !== trim( $a['heading'] ) ? trim( $a['heading'] ) : 'Sponsors';
		return '<section class="nld-spons" data-nld-spons data-per="' . max( 1, (int) $a['per_view'] ) . '" data-interval="' . max( 0, (float) $a['interval'] ) . '" aria-roledescription="carousel" aria-label="' . esc_attr( $label ) . '">'
			. ( '' !== trim( $a['heading'] ) ? '<div class="nld-spons__head">' . esc_html( $a['heading'] ) . '</div>' : '' )
			. '<div class="nld-spons__stage"><button type="button" class="nld-spons__arrow nld-spons__arrow--prev" aria-label="Previous sponsors" hidden>&#8249;</button>'
			. '<div class="nld-spons__viewport"><div class="nld-spons__track">' . $items . '</div></div>'
			. '<button type="button" class="nld-spons__arrow nld-spons__arrow--next" aria-label="Next sponsors" hidden>&#8250;</button></div>'
			. '<div class="nld-spons__bar" hidden><div class="nld-spons__dots"></div><button type="button" class="nld-spons__pause" aria-pressed="false">Pause</button></div></section>';
	}

	/* ------------------------------------------------------------ [league-staff] */

	public static function staff( $atts ) {
		self::enqueue();
		$a    = shortcode_atts( array( 'posts_per_page' => 6 ), $atts, 'league-staff' );
		$rows = self::records( 'nld_staff' );
		if ( ! $rows ) {
			return '';
		}

		$limit = (int) $a['posts_per_page'];
		ob_start();
		?>
		<div class="nica-staff-wrapper">
			<div class="nica-staff-grid" id="nica-staff-grid">
				<?php
				foreach ( $rows as $index => $r ) :
					$name    = (string) $r['name'];
					$title   = (string) $r['title'];
					$email   = sanitize_email( (string) $r['email'] );
					$img_url = (string) $r['photo'];
					$bio     = trim( (string) apply_filters( 'the_content', $r['content'] ) );
					$hidden  = ( $limit > 0 && $index >= $limit ) ? ' style="display:none"' : '';
					?>
					<div class="nica-staff-card"<?php echo $hidden; ?>
						data-index="<?php echo (int) $index; ?>"
						data-name="<?php echo esc_attr( $name ); ?>"
						data-title="<?php echo esc_attr( $title ); ?>"
						data-bio="<?php echo esc_attr( wp_kses_post( $bio ) ); ?>"
						data-email="<?php echo esc_attr( $email ); ?>"
						data-img="<?php echo esc_url( $img_url ); ?>"
						data-img-alt="<?php echo esc_attr( $name ); ?>"
						data-alignment="center">

						<div class="nica-staff-img-wrap">
							<?php if ( '' !== $img_url ) : ?>
								<img src="<?php echo esc_url( $img_url ); ?>" alt="<?php echo esc_attr( $name ); ?>" loading="lazy" style="object-position: center;" />
							<?php else : ?>
								<img src="https://files.nationalmtb.org/hubfs/Web-Assets/staff-placeholder.jpg" alt="<?php echo esc_attr( $name ); ?>" loading="lazy" />
							<?php endif; ?>
						</div>

						<h4 class="nica-staff-name"><?php echo esc_html( $name ); ?></h4>
						<?php if ( '' !== $title ) : ?>
							<p class="nica-staff-job-title"><?php echo esc_html( $title ); ?></p>
						<?php endif; ?>
						<?php if ( '' !== $email ) : ?>
							<p class="nica-staff-email-link"><?php echo self::mailto( $email ); ?></p>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>

			<?php if ( $limit > 0 && count( $rows ) > $limit ) : ?>
				<div class="nica-staff-show-more-wrap">
					<button type="button" id="nica-show-more-btn" class="nica-show-more-btn" data-limit="<?php echo (int) $limit; ?>">Show More</button>
				</div>
			<?php endif; ?>
		</div>

		<div id="nica-staff-modal" class="nica-staff-modal" role="dialog" aria-modal="true" aria-label="Staff member details">
			<div class="nica-staff-modal-overlay"></div>
			<div class="nica-staff-modal-inner">
				<button type="button" class="nica-modal-close" aria-label="Close">&times;</button>
				<button type="button" class="nica-modal-prev" aria-label="Previous">&#8592;</button>
				<button type="button" class="nica-modal-next" aria-label="Next">&#8594;</button>
				<div class="nica-modal-body">
					<div class="nica-modal-img-col">
						<img id="nica-modal-img" src="" alt="" />
					</div>
					<div class="nica-modal-info-col">
						<h4 id="nica-modal-name"></h4>
						<p id="nica-modal-title" class="nica-modal-job-title"><span></span></p>
						<p id="nica-modal-email" class="nica-modal-email"><strong class="nica-label">Email:</strong> <span></span></p>
						<div id="nica-modal-bio" class="nica-modal-bio"></div>
					</div>
				</div>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	/* ------------------------------------------------------------ [league-teams] */

	/** [league-teams map="yes" season="Fall" marker="https://..." placeholder="https://..."] */
	public static function teams( $atts ) {
		self::enqueue();
		$a    = shortcode_atts( array( 'map' => 'yes', 'season' => '', 'marker' => '', 'placeholder' => '', 'per_page' => '' ), $atts, 'league-teams' );
		$rows = self::records( 'nld_team' );
		if ( '' !== trim( $a['season'] ) ) {
			$want = strtolower( trim( $a['season'] ) );
			$rows = array_values( array_filter( $rows, function ( $r ) use ( $want ) {
				return false !== strpos( strtolower( $r['season'] ), $want );
			} ) );
		}
		if ( ! $rows ) {
			return '';
		}
		$placeholder = NLD_Util::clean_url( $a['placeholder'] );
		$marker      = NLD_Util::clean_url( $a['marker'] );
		$items       = '';
		$points      = array();
		foreach ( $rows as $i => $r ) {
			$meta   = trim( $r['city'] . ( '' !== $r['city'] && '' !== $r['season'] ? ' · ' : '' ) . $r['season'] );
			$pinned = is_numeric( $r['latitude'] ) && is_numeric( $r['longitude'] );
			$items .= '<li class="nld-tlist__li"><button type="button" class="nld-tlist__item" data-i="' . (int) $i . '" aria-expanded="false">'
				. '<span class="nld-tlist__head">'
				. '<span class="nld-tlist__name">' . esc_html( $r['name'] ) . '</span>'
				. ( '' !== $meta ? '<span class="nld-tlist__meta">' . esc_html( $meta ) . '</span>' : '' )
				. '</span>'
				. '<span class="nld-tlist__chev" aria-hidden="true">&#9662;</span>'
				. '</button>'
				. '<div class="nld-tlist__detail">' . self::team_detail( $r, '' !== $r['logo'] ? $r['logo'] : $placeholder, $meta ) . '</div></li>';
			if ( $pinned ) {
				$points[] = array( 'i' => (int) $i, 'lat' => (float) $r['latitude'], 'lng' => (float) $r['longitude'], 'name' => $r['name'] );
			}
		}
		$want_map = 'no' !== strtolower( trim( $a['map'] ) ) && $points;
		static $n = 0;
		++$n;
		$lid  = 'nld-tlist-' . $n;
		$out  = '<div class="nld-teams' . ( $want_map ? '' : ' nld-teams--nomap' ) . '" data-nld-teams';
		if ( $want_map ) {
			wp_enqueue_style( 'nld-leaflet', NLD_URL . 'assets/vendor/leaflet/leaflet.css', array(), '1.9.4' );
			wp_enqueue_script( 'nld-leaflet', NLD_URL . 'assets/vendor/leaflet/leaflet.js', array(), '1.9.4', true );
			$tiles = apply_filters( 'nld_map_tiles', array( 'url' => 'https://tile.openstreetmap.org/{z}/{x}/{y}.png', 'attribution' => '&copy; OpenStreetMap contributors' ) );
			$out  .= ' data-points="' . esc_attr( wp_json_encode( $points ) ) . '" data-tiles="' . esc_attr( (string) $tiles['url'] ) . '" data-attrib="' . esc_attr( (string) $tiles['attribution'] ) . '" data-marker="' . esc_attr( $marker ) . '"';
		}
		$out .= '><div class="nld-teams__layout">'
			. ( $want_map ? '<div class="nld-teams__map" role="region" aria-label="Map of teams. Each pin opens that team\'s details."></div>' : '' )
			. '<div class="nld-tlist-wrap">'
			. '<button type="button" class="nld-teams__toggle" aria-expanded="false" aria-controls="' . esc_attr( $lid ) . '" data-show="Show team list (' . count( $rows ) . ')" data-hide="Hide team list">Show team list (' . count( $rows ) . ')</button>'
			. '<ul class="nld-tlist" id="' . esc_attr( $lid ) . '">' . $items . '</ul></div></div></div>';
		return $out;
	}

	/** One team's details: used in the map pop-up and inline in the expandable list. */
	private static function team_detail( array $r, $img, $meta, $show_title = false ) {
		$h = '<div class="nld-tpop">';
		if ( '' !== $img ) {
			$h .= '<img class="nld-tpop__logo" src="' . esc_url( $img ) . '" alt="" loading="lazy" />';
		}
		if ( $show_title && ! empty( $r['name'] ) ) {
			$h .= '<div class="nld-tpop__name"><strong>' . esc_html( $r['name'] ) . '</strong></div>';
		}
		if ( '' !== $meta ) {
			$h .= '<div class="nld-tpop__meta">' . esc_html( $meta ) . '</div>';
		}
		foreach ( array( array( 'coach_role', 'coach_name', 'coach_email' ), array( 'coach2_role', 'coach2_name', 'coach2_email' ) ) as $set ) {
			$mail = self::mailto( $r[ $set[2] ] );
			if ( '' === $r[ $set[1] ] && '' === $mail ) {
				continue;
			}
			$h .= '<div class="nld-tpop__contact">'
				. ( '' !== $r[ $set[1] ] ? '<div><strong>' . esc_html( '' !== $r[ $set[0] ] ? $r[ $set[0] ] : 'Coach' ) . ':</strong> ' . esc_html( $r[ $set[1] ] ) . '</div>' : '' )
				. ( '' !== $mail ? '<div>' . $mail . '</div>' : '' ) . '</div>';
		}
		$links = array();
		foreach ( array( 'url' => 'Website', 'facebook' => 'Facebook', 'instagram' => 'Instagram' ) as $k => $label ) {
			if ( '' !== $r[ $k ] ) {
				$links[] = '<a href="' . esc_url( $r[ $k ] ) . '" target="_blank" rel="noopener noreferrer">' . $label . '</a>';
			}
		}
		if ( $links ) {
			$h .= '<div class="nld-tpop__links">' . implode( '', $links ) . '</div>';
		}
		return $h . '</div>';
	}

	public static function render_season_timeline( $atts = array() ) {
	$a      = shortcode_atts( array( 'season' => '' ), $atts, 'season_timeline' );
	$raw    = '' !== trim( (string) $a['season'] ) ? $a['season'] : (string) NLD_Profile::get( 'season' );
	$season = strtolower( trim( $raw ) );

	if ( 'spring' === $season ) {
		return '<ul class="nld-season-timeline nld-season-timeline--spring">'
			. '<li><strong>Coach registration opens:</strong> October 1</li>'
			. '<li><strong>Athlete registration opens:</strong> November 1</li>'
			. '<li><strong>Pre-season &amp; recruitment:</strong> October 15 – November 30</li>'
			. '<li><strong>Practices &amp; events start:</strong> December 1</li>'
			. '<li><strong>Racing:</strong> Late January or early February through June (varies by league)</li>'
			. '</ul>';
	}

	return '<ul class="nld-season-timeline nld-season-timeline--fall">'
		. '<li><strong>Coach registration opens:</strong> March 1</li>'
		. '<li><strong>Athlete registration opens:</strong> April 1</li>'
		. '<li><strong>Pre-season &amp; recruitment:</strong> April 1 – June 30</li>'
		. '<li><strong>Practices &amp; events start:</strong> July 1</li>'
		. '<li><strong>Racing:</strong> Typically August through November (varies by league)</li>'
		. '</ul>';
}

/**
 * Format event date(s) in ALL CAPS without year unless year clarifies timing.
 */
/*function nld_format_event_date_smart( string $start_date, string $end_date = '' ): string {
	$tz  = wp_timezone();
	$now = new DateTimeImmutable( 'now', $tz );
	$s   = date_create_immutable( $start_date, $tz );
	if ( ! $s ) {
		return strtoupper( $start_date );
	}

	$e = '' !== $end_date ? date_create_immutable( $end_date, $tz ) : null;
	$days_away = (int) floor( ( $s->setTime( 0, 0 )->getTimestamp() - $now->setTime( 0, 0 )->getTimestamp() ) / DAY_IN_SECONDS );

	// Show year when > 12 months away or when cross-year/future-year context makes it clearer
	$show_year = ( $days_away > 365 ) || ( (int) $s->format( 'Y' ) !== (int) $now->format( 'Y' ) && $days_away > 180 );
	$year_suffix = $show_year ? ', ' . $s->format( 'Y' ) : '';

	if ( $e && $e->format( 'Y-m-d' ) !== $s->format( 'Y-m-d' ) ) {
		if ( $s->format( 'Y-m' ) === $e->format( 'Y-m' ) ) {
			return strtoupper( $s->format( 'F j' ) . ' - ' . $e->format( 'j' ) . $year_suffix );
		}
		$end_year = $show_year ? ', ' . $e->format( 'Y' ) : '';
		return strtoupper( $s->format( 'F j' ) . $year_suffix . ' - ' . $e->format( 'F j' ) . $end_year );
	}

	return strtoupper( $s->format( 'F j' ) . $year_suffix );
}*/

/**
 * Relative distance badge (days < 30, months 30-365 days, years > 365 days).
 */
/*function nld_event_distance_label( string $start_date ): string {
	$tz  = wp_timezone();
	$now = new DateTimeImmutable( 'today', $tz );
	$s   = date_create_immutable( $start_date, $tz );
	if ( ! $s ) {
		return '';
	}

	$diff_days = (int) round( ( $s->setTime( 0, 0 )->getTimestamp() - $now->getTimestamp() ) / DAY_IN_SECONDS );
	if ( $diff_days <= 0 ) {
		return 'Today';
	}
	if ( $diff_days < 30 ) {
		return $diff_days . ( 1 === $diff_days ? ' day' : ' days' );
	}
	if ( $diff_days <= 365 ) {
		$months = max( 1, (int) round( $diff_days / 30 ) );
		return $months . ( 1 === $months ? ' month' : ' months' );
	}

	$years = max( 1, (int) round( $diff_days / 365 ) );
	return $years . ( 1 === $years ? ' year' : ' years' );
}*/

	/**
	 * Process [league-contact-form] submissions before headers are sent (Post/Redirect/Get).
	 */
	public static function handle_contact_form() {
		if ( is_admin() || 'POST' !== $_SERVER['REQUEST_METHOD'] || ! isset( $_POST['nld_contact_submit'] ) ) {
			return;
		}

		$redirect_base = remove_query_arg( array( 'nld_sent', 'nld_err' ) );

		if ( ! isset( $_POST['nld_contact_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nld_contact_nonce'] ) ), 'nld_contact_form_action' ) ) {
			wp_safe_redirect( add_query_arg( 'nld_err', 'nonce', $redirect_base ) . '#nld-contact-form' );
			exit;
		}

		// Honeypot caught a bot — redirect as if successful
		if ( ! empty( $_POST['nld_website_hp'] ) ) {
			wp_safe_redirect( add_query_arg( 'nld_sent', '1', $redirect_base ) . '#nld-contact-form' );
			exit;
		}

		$first_name = sanitize_text_field( wp_unslash( $_POST['nld_first_name'] ?? '' ) );
		$last_name  = sanitize_text_field( wp_unslash( $_POST['nld_last_name'] ?? '' ) );
		$email      = sanitize_email( wp_unslash( $_POST['nld_email'] ?? '' ) );
		$message    = sanitize_textarea_field( wp_unslash( $_POST['nld_message'] ?? '' ) );

		if ( empty( $first_name ) || empty( $last_name ) || empty( $email ) || ! is_email( $email ) ) {
			set_transient(
				'nld_cf_draft_' . wp_hash( $_SERVER['REMOTE_ADDR'] ?? '' ),
				compact( 'first_name', 'last_name', 'email', 'message' ),
				60
			);
			wp_safe_redirect( add_query_arg( 'nld_err', 'fields', $redirect_base ) . '#nld-contact-form' );
			exit;
		}

		$custom_to = sanitize_email( wp_unslash( $_POST['nld_to_override'] ?? '' ) );
		$recipient = $custom_to ?: sanitize_email( do_shortcode( '[league_email]' ) );
		if ( empty( $recipient ) || ! is_email( $recipient ) ) {
			$recipient = get_option( 'admin_email' );
		}

		$league_name = sanitize_text_field( do_shortcode( '[league_name]' ) ) ?: get_bloginfo( 'name' );
		$full_name   = trim( $first_name . ' ' . $last_name );
		$subject     = sprintf( 'New Contact Form Message from %s', $full_name );

		$body  = "You received a new message from the {$league_name} website contact form:\n\n";
		$body .= "Name: {$full_name}\n";
		$body .= "Email: {$email}\n\n";
		$body .= "Message:\n" . ( $message !== '' ? $message : '(No message entered)' ) . "\n";

		$headers = array(
			'Content-Type: text/plain; charset=UTF-8',
			sprintf( 'Reply-To: %s <%s>', $full_name, $email ),
		);

		if ( wp_mail( $recipient, $subject, $body, $headers ) ) {
			wp_safe_redirect( add_query_arg( 'nld_sent', '1', $redirect_base ) . '#nld-contact-form' );
		} else {
			set_transient(
				'nld_cf_draft_' . wp_hash( $_SERVER['REMOTE_ADDR'] ?? '' ),
				compact( 'first_name', 'last_name', 'email', 'message' ),
				60
			);
			wp_safe_redirect( add_query_arg( 'nld_err', 'mail', $redirect_base ) . '#nld-contact-form' );
		}
		exit;
	}

	/**
	 * Render a lightweight, branded contact form that emails [league_email].
	 * Usage: [league-contact-form button_text="Submit" success_message="Thanks for reaching out!"]
	 */
	public static function render_contact_form( $atts ) {
		$atts = shortcode_atts(
			array(
				'button_text'     => 'Submit',
				'success_message' => 'Thank you! Your message has been sent to our team.',
				'to'              => '',
			),
			$atts,
			'league-contact-form'
		);

		$status      = '';
		$status_type = '';
		$draft_key   = 'nld_cf_draft_' . wp_hash( $_SERVER['REMOTE_ADDR'] ?? '' );
		$draft       = get_transient( $draft_key );

		if ( is_array( $draft ) ) {
			delete_transient( $draft_key );
		} else {
			$draft = array();
		}

		$first_name = $draft['first_name'] ?? '';
		$last_name  = $draft['last_name'] ?? '';
		$email      = $draft['email'] ?? '';
		$message    = $draft['message'] ?? '';

		if ( isset( $_GET['nld_sent'] ) ) {
			$status      = $atts['success_message'];
			$status_type = 'success';
		} elseif ( isset( $_GET['nld_err'] ) ) {
			$status_type = 'error';
			$err         = sanitize_key( wp_unslash( $_GET['nld_err'] ) );
			if ( 'nonce' === $err ) {
				$status = 'Security check failed. Please refresh the page and try again.';
			} elseif ( 'fields' === $err ) {
				$status = 'Please fill out your first name, last name, and a valid email address.';
			} else {
				$status = 'Something went wrong sending your message. Please try again or email us directly.';
			}
		}

		ob_start();
		?>
		<div class="nld-contact-wrap" id="nld-contact-form">
			<?php if ( $status ) : ?>
				<div class="nld-contact-notice nld-contact-notice--<?php echo esc_attr( $status_type ); ?>" role="alert">
					<?php echo esc_html( $status ); ?>
				</div>
			<?php endif; ?>

			<form class="nld-contact-form" method="post" action="">
				<?php wp_nonce_field( 'nld_contact_form_action', 'nld_contact_nonce' ); ?>
				<?php if ( '' !== trim( $atts['to'] ) ) : ?>
					<input type="hidden" name="nld_to_override" value="<?php echo esc_attr( sanitize_email( $atts['to'] ) ); ?>">
				<?php endif; ?>

				<!-- Honeypot anti-spam field -->
				<div class="nld-hp-field" aria-hidden="true">
					<label for="nld_website_hp">Website</label>
					<input type="text" name="nld_website_hp" id="nld_website_hp" tabindex="-1" autocomplete="off">
				</div>

				<fieldset class="nld-field-group">
					<legend class="nld-label">Name <span class="nld-req" aria-hidden="true">*</span></legend>
					<div class="nld-name-row">
						<div class="nld-sub-field">
							<input type="text" id="nld_first_name" name="nld_first_name" value="<?php echo esc_attr( $first_name ); ?>" required autocomplete="given-name">
							<label for="nld_first_name" class="nld-sub-label">First</label>
						</div>
						<div class="nld-sub-field">
							<input type="text" id="nld_last_name" name="nld_last_name" value="<?php echo esc_attr( $last_name ); ?>" required autocomplete="family-name">
							<label for="nld_last_name" class="nld-sub-label">Last</label>
						</div>
					</div>
				</fieldset>

				<div class="nld-field-group nld-field-half">
					<label for="nld_email" class="nld-label">Email <span class="nld-req" aria-hidden="true">*</span></label>
					<input type="email" id="nld_email" name="nld_email" value="<?php echo esc_attr( $email ); ?>" required autocomplete="email">
				</div>

				<div class="nld-field-group">
					<label for="nld_message" class="nld-label">Message</label>
					<textarea id="nld_message" name="nld_message" rows="6"><?php echo esc_textarea( $message ); ?></textarea>
				</div>

				<div class="nld-field-actions">
					<button type="submit" name="nld_contact_submit" value="1" class="leaguePrimaryBtn">
						<?php echo esc_html( $atts['button_text'] ); ?>
					</button>
				</div>
			</form>
		</div>
		<?php
		return ob_get_clean();
	}
}