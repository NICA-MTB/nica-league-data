<?php
/**
 * League profile: one place for the league's name, state, season, colors, logos and contact details,
 * plus [league_name]-style tokens that print them. A new league's site is "paste the profile, import the CSVs".
 *
 * @package NICA_League_Data
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class NLD_Profile {

	const OPT  = 'nld_profile';
	const SLUG = 'nld-profile';

	/** Fields, in the order they show on the page. kind: text, email, phone, url, color, image. */
	public static function fields() {
		return array(
			'Identity' => array(
				array( 'name', 'League name', 'text', 'Indiana Cycling League' ),
				array( 'state', 'State or region', 'text', 'Indiana' ),
				array( 'state_abbr', 'State abbreviation', 'text', 'IN' ),
				array( 'season', 'Season', 'text', 'Fall' ),
				array( 'event_page_slug', 'Events page slug', 'text', 'weekend-events' ),
			),
			'Colors'   => array(
				array( 'primary_color', 'Primary color', 'color', '' ),
				array( 'secondary_color', 'Secondary color (optional)', 'color', '' ),
				array( 'tertiary_color', 'Tertiary color (optional)', 'color', '' ),
			),
			'Logos'    => array(
				array( 'logo_circle', 'Circle', 'logo', 'https://…' ),
				array( 'logo_oval', 'Oval', 'logo', 'https://…' ),
				array( 'logo_lockup_abbreviation', 'Lockup, abbreviation', 'logo', '' ),
				array( 'logo_lockup_abbreviation_white', 'Lockup, abbreviation (white)', 'logo', '' ),
				array( 'logo_lockup_full', 'Lockup, full name', 'logo', '' ),
				array( 'logo_lockup_full_white', 'Lockup, full name (white)', 'logo', '' ),
			),
			'Social'   => array(
				array( 'instagram', 'Instagram', 'url', 'https://instagram.com/...' ),
				array( 'facebook', 'Facebook', 'url', 'https://facebook.com/...' ),
				array( 'youtube', 'YouTube', 'url', 'https://youtube.com/@...' ),
				array( 'linkedin', 'LinkedIn', 'url', 'https://linkedin.com/company/...' ),
				array( 'email', 'Contact Email', 'email', 'info@league.org' ),
			),
		);
	}

	/** The NICA brand colors, offered next to primary/secondary/tertiary in the role dropdowns. */
	public static function palette() {
		return array(
			'nica_red'     => array( 'NICA Red', '#ca3604' ),
			'nica_blue'    => array( 'NICA Blue', '#426da9' ),
			'nica_navy'    => array( 'NICA Navy', '#395382' ),
			'nica_sunrise' => array( 'NICA Sunrise', '#ed9b33' ),
			'pale_orange'  => array( 'Pale Orange', '#efb661' ),
			'subtle_red'   => array( 'Subtle Red', '#da8879' ),
			'muted_blue'   => array( 'Muted Blue', '#8abadd' ),
			'nica_cloud'   => array( 'NICA Cloud', '#d9d9d9' ),
			'nica_gray'    => array( 'NICA Gray', '#575757' ),
		);
	}

	/** Where the colors are used: key => label. Each is set to primary, secondary, tertiary, or left to the theme. */
	public static function roles() {
		return array(
			'link'           => 'Links',
			'heading'        => 'Headings',
			'button'         => 'Primary buttons',
			'callout_bg'     => 'Callout block background',
			'callout_button' => 'Callout block button',
			'social_hover'   => 'Social icons hover',
		);
	}

	/** Colors that are filled in: [ 'primary' => '#aabbcc', ... ]. */
	public static function colors() {
		$out = array();
		foreach ( array( 'primary', 'secondary', 'tertiary' ) as $k ) {
			$c = NLD_Util::clean_hex( (string) self::get( $k . '_color' ) );
			if ( '' !== $c ) {
				$out[ $k ] = $c;
			}
		}
		return $out;
	}

	/** The color a role uses: the one picked; if that one is empty, the primary, then any that is set. '' = left to the theme. */
	public static function role_color( $role ) {
		$choice = (string) self::get( 'role_' . $role );
		$pal    = self::palette();
		if ( isset( $pal[ $choice ] ) ) {
			return $pal[ $choice ][1];
		}
		if ( ! in_array( $choice, array( 'primary', 'secondary', 'tertiary' ), true ) ) {
			return '';
		}
		$c = self::colors();
		if ( isset( $c[ $choice ] ) ) {
			return $c[ $choice ];
		}
		return $c ? ( isset( $c['primary'] ) ? $c['primary'] : reset( $c ) ) : '';
	}

	/** Every CSS variable this profile prints. Roles left to the theme print nothing, so the theme's own colors (and var() fallbacks) stay in charge. */
	public static function vars() {
		$v = array();
		foreach ( self::palette() as $k => $p ) {
			// Turns 'nica_sunrise' into '--nicaSunrise' (and '--nicaSunriseOn' for readable text)
			$var                   = '--' . lcfirst( str_replace( ' ', '', ucwords( str_replace( '_', ' ', $k ) ) ) );
			$v[ $var ]             = $p[1];
			$v[ $var . 'On' ]      = NLD_Util::on_color( $p[1] );
		}
		$ini = strtoupper( preg_replace( '/[^A-Za-z0-9]/', '', (string) self::get( 'state_abbr' ) ) );
		if ( '' !== $ini ) {
			$v['--leagueInitials'] = '"' . $ini . '"'; // for CSS: content: var(--leagueInitials)
			$v['--leagueInitialsRows'] = '"' . $ini . '\\A ' . $ini . '\\A ' . $ini . '"'; // three rows, for content + white-space: pre
		}
		foreach ( self::colors() as $k => $hex ) {
			$v[ '--league' . ucfirst( $k ) . 'Color' ] = $hex;
			$v[ '--league' . ucfirst( $k ) . 'On' ]    = NLD_Util::on_color( $hex );
		}
		if ( $c = self::role_color( 'link' ) ) {
			$v['--leagueLinkColor']      = $c;
			$v['--leagueLinkHoverColor'] = NLD_Util::hover_shade( $c );
		}
		if ( $c = self::role_color( 'heading' ) ) {
			$v['--leagueHeadingColor'] = $c;
		}
		if ( $c = self::role_color( 'button' ) ) {
			$v['--leagueButtonColor']     = $c;
			$v['--leagueButtonText']      = NLD_Util::on_color( $c );
			$v['--leagueButtonHover']     = NLD_Util::hover_shade( $c );
		}
		if ( $c = self::role_color( 'callout_bg' ) ) {
			$v['--leagueCalloutBg']   = $c;
			$v['--leagueCalloutText'] = NLD_Util::on_color( $c );
		}
		if ( $c = self::role_color( 'callout_button' ) ) {
			$v['--leagueCalloutButton']      = $c;
			$v['--leagueCalloutButtonText']  = NLD_Util::on_color( $c );
			$v['--leagueCalloutButtonHover'] = NLD_Util::hover_shade( $c );
		}
		if ( $c = self::role_color( 'social_hover' ) ) {
			$v['--leagueSocialHoverColor'] = $c;
		}
		return $v;
	}

	public static function snippet() {
		return "/* Paste into your theme CSS. Put each color you use today after the comma, as the fallback,\n   and change the selectors to your own. A league that sets nothing keeps the fallback. */\n"
			. "a { color: var(--leagueLinkColor, #1a5fb4); }\n"
			. "a:hover { color: var(--leagueLinkHoverColor, #144a8c); }\n"
			. "h1, h2, h3, h4, h5, h6 { color: var(--leagueHeadingColor, #222222); }\n"
			. ".callout-block { background: var(--leagueCalloutBg, #222222); color: var(--leagueCalloutText, #ffffff); }\n"
			. ".callout-block .button { background: var(--leagueCalloutButton, #fcb040); color: var(--leagueCalloutButtonText, #111111); }\n"
			. ".callout-block .button:hover { background: var(--leagueCalloutButtonHover, #e0982a); }\n"
			. "/* Also: --leaguePrimaryColor, --leagueSecondaryColor, --leagueTertiaryColor, and ...On (readable text on each) */";
	}

	private static function flat() {
		$out = array();
		foreach ( self::fields() as $group ) {
			foreach ( $group as $f ) {
				$out[ $f[0] ] = array( 'key' => $f[0], 'label' => $f[1], 'kind' => $f[2], 'ph' => $f[3] );
			}
		}
		return $out;
	}

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 11 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );
		add_action( 'admin_post_nld_profile_export', array( __CLASS__, 'export' ) );
		add_action( 'admin_post_nld_profile_import', array( __CLASS__, 'import' ) );
		add_action( 'wp_head', array( __CLASS__, 'css_vars' ), 99 );
		add_filter( 'get_site_icon_url', array( __CLASS__, 'site_icon_url' ), 20, 3 );
		add_action( 'wp_head', array( __CLASS__, 'favicon_tags' ), 5 );
		add_action( 'admin_head', array( __CLASS__, 'favicon_tags' ), 5 );
		add_action( 'init', array( __CLASS__, 'shortcodes' ), 20 );
		add_action( 'wp_ajax_nld_profile_hubdb_lookup', array( __CLASS__, 'ajax_hubdb_lookup' ) );
		add_filter( 'the_title', array( __CLASS__, 'in_title' ), 20 );
		add_filter( 'widget_title', array( __CLASS__, 'in_title' ), 20 );
		add_filter( 'document_title_parts', array( __CLASS__, 'in_document_title' ), 20 );
		add_filter( 'nav_menu_item_title', array( __CLASS__, 'in_title' ), 20 );
		add_filter( 'nav_menu_link_attributes', array( __CLASS__, 'in_menu_url' ), 20 );
	}

	public static function in_menu_url( $atts ) {
		if ( ! empty( $atts['href'] ) && false !== stripos( $atts['href'], '[league_' ) ) {
			$clean        = preg_replace( '#^https?://(?=\[league_)#i', '', $atts['href'] );
			$resolved     = NLD_Util::replace_tokens( $clean, self::text_map(), false );
			$atts['href'] = '' !== trim( $resolved ) ? esc_url( $resolved ) : '#';
		}
		return $atts;
	}

	private static function resolve_color_token( string $val ): string {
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

	/* ------------------------------------------------------------ values */

	public static function all() {
		$v = get_option( self::OPT, array() );
		return is_array( $v ) ? $v : array();
	}

	public static function get( $key ) {
		$v = self::all();
		return isset( $v[ $key ] ) ? $v[ $key ] : '';
	}

	/** Web address saved for a logo field ('' if it is not an address, such as an old media id). */
	public static function logo_url( $key ) {
		$u = (string) self::get( $key );
		return 0 === strpos( $u, 'http' ) ? $u : '';
	}

	/** Custom tokens: "director | Jane Doe" on a line becomes [league_director]. */
	public static function custom() {
		$out = array();
		foreach ( preg_split( '/\r\n|\r|\n/', (string) self::get( 'custom_tokens' ) ) as $line ) {
			$pos = strpos( $line, '|' );
			if ( false === $pos ) {
				continue;
			}
			$k = strtolower( preg_replace( '/[^a-z0-9_]+/i', '_', trim( substr( $line, 0, $pos ) ) ) );
			$k = trim( $k, '_' );
			if ( '' !== $k && ! isset( self::flat()[ $k ] ) && 'year' !== $k ) {
				$out[ $k ] = trim( substr( $line, $pos + 1 ) );
			}
		}
		return $out;
	}
	

	/* ------------------------------------------------------------ front end */

	public static function shortcodes() {
		$tags = array_merge( array_keys( self::flat() ), self::hidden_keys(), array_keys( self::custom() ), array( 'year' ) );
		foreach ( $tags as $k ) {
			add_shortcode( 'league_' . $k, array( __CLASS__, 'render' ) );
		}
		add_shortcode( 'league_social_icons', array( __CLASS__, 'render_social_icons' ) );
		add_shortcode( 'league_handbook', array( __CLASS__, 'render_handbook' ) );
	}

	/** Every text-like token and its value, for replacing in titles. */
	public static function text_map() {
		$map = array( 'year' => wp_date( 'Y' ) );
		foreach ( self::flat() as $k => $f ) {
			if ( 'logo' !== $f['kind'] ) {
				$v = trim( (string) self::get( $k ) );
				if ( '' !== $v ) {
					$map[ $k ] = $v;
				}
			}
		}
		foreach ( self::hidden_keys() as $hk ) {
			$v = trim( (string) self::get( $hk ) );
			if ( '' !== $v ) {
				$map[ $hk ] = $v;
			}
		}
		return array_merge( self::custom(), $map );
	}

	/* ------------------------------------------------------------ front end */

	/** [league_name]  [league_facebook link="yes"]  [league_logo_circle width="120"]  [league_logo_oval url="yes"] */
	public static function render( $atts, $content, $tag ) {
		$key  = substr( (string) $tag, 7 );
		$flat = self::flat();
		$a = shortcode_atts( array( 'link' => '', 'text' => '', 'url' => '', 'width' => '', 'height' => '', 'class' => '', 'alt' => '', 'align' => '' ), $atts, $tag );
		if ( 'year' === $key ) {
			return esc_html( wp_date( 'Y' ) );
		}
		if ( in_array( $key, self::hidden_keys(), true ) ) {
			$val = (string) self::get( $key );
			return '' !== $val ? self::custom_out( $val, $a, $key ) : '';
		}
		if ( ! isset( $flat[ $key ] ) ) { // a custom token
			$custom = self::custom();
			return isset( $custom[ $key ] ) ? self::custom_out( $custom[ $key ], $a, $key ) : '';
		}
		$kind = $flat[ $key ]['kind'];
		if ( 'logo' === $kind ) {
			$src = self::logo_url( $key );
			if ( '' === $src ) {
				return '';
			}
			if ( 'yes' === strtolower( $a['url'] ) ) {
				return esc_url( $src );
			}
			$alt   = '' !== $a['alt'] ? $a['alt'] : (string) self::get( 'name' );
			$align = strtolower( $a['align'] );
			$style = array(
				'center' => 'display:block;margin-left:auto;margin-right:auto;',
				'left'   => 'float:left;margin:0 1em 1em 0;',
				'right'  => 'float:right;margin:0 0 1em 1em;',
			);
			$img = '<img src="' . esc_url( $src ) . '" alt="' . esc_attr( $alt ) . '"'
				. ( '' !== $a['class'] ? ' class="' . esc_attr( $a['class'] ) . '"' : '' )
				. ( '' !== $a['width'] ? ' width="' . (int) $a['width'] . '"' : '' )
				. ( '' !== $a['height'] ? ' height="' . (int) $a['height'] . '"' : '' )
				. ( isset( $style[ $align ] ) ? ' style="' . $style[ $align ] . '"' : '' ) . ' loading="lazy" />';

			$link = trim( (string) $a['url'] );
			return '' !== $link ? '<a href="' . esc_url( $link ) . '">' . $img . '</a>' : $img;
		}
		$val = (string) self::get( $key );
		if ( in_array( $kind, array( 'url', 'email' ), true ) ) {
			return '' !== $val ? self::custom_out( $val, $a, $key ) : '';
		}
		return esc_html( $val );
	}

	private static function hidden_keys() {
		return array( 'fundraiseup_id', 'donate_url', 'site_url', 'events_url', 'handbook_url', 'event_page_slug' );
	}

	/** A custom token's value. Web addresses, emails and phone numbers can be printed as links: [league_facebook link="yes" text="Follow us"]. */
	private static function custom_out( $val, array $a, $key ) {
		$auto_link_keys = array( 'director_email' );
		$link_attr      = strtolower( trim( (string) $a['link'] ) );
		$link           = '' !== $link_attr
			? ( 'yes' === $link_attr )
			: in_array( $key, $auto_link_keys, true );
		$label          = '' !== $a['text'] ? $a['text'] : $val;

		if ( preg_match( '#^https?://#i', $val ) ) {
			return $link ? '<a href="' . esc_url( $val ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $label ) . '</a>' : esc_url( $val );
		}
		if ( $link && is_email( $val ) ) {
			$display = '' !== $a['text'] ? esc_html( $label ) : esc_html( antispambot( $val ) );
			return '<a href="' . esc_url( 'mailto:' . antispambot( $val, 1 ) ) . '">' . $display . '</a>';
		}
		if ( $link && preg_match( '/^[0-9+().\s-]{7,}$/', $val ) ) {
			return '<a href="' . esc_url( 'tel:' . preg_replace( '/[^0-9+]/', '', $val ) ) . '">' . esc_html( $label ) . '</a>';
		}
		return esc_html( $val );
	}

	/** Prints the --league* variables in the page head. */
	public static function css_vars() {
		if ( '0' === (string) self::get( 'output_css' ) ) {
			return;
		}
		$css = '';
		foreach ( self::vars() as $name => $val ) {
			$css .= $name . ':' . $val . ';';
		}
		if ( '' !== $css ) {
			// :root and body, so these win over a theme that sets the same variable on either.
			echo '<style id="nld-profile-colors">:root,body{' . $css . '}</style>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- validated hex colors
		}
	}

	/** Uses logo_circle as the WordPress Site Icon (favicon) when set. */
	public static function site_icon_url( $url, $size, $blog_id ) {
		$circle = self::logo_url( 'logo_circle' );
		return '' !== $circle ? $circle : $url;
	}

	/** Outputs standard favicon and Apple Touch Icon tags if WordPress didn't already print them. */
	public static function favicon_tags() {
		$circle = self::logo_url( 'logo_circle' );
		if ( '' === $circle || has_site_icon() ) {
			return;
		}
		$esc = esc_url( $circle );
		echo '<link rel="icon" href="' . $esc . '" sizes="32x32" />' . "\n";
		echo '<link rel="icon" href="' . $esc . '" sizes="192x192" />' . "\n";
		echo '<link rel="apple-touch-icon" href="' . $esc . '" />' . "\n";
	}

	private static function titles_on() {
		return '0' !== (string) self::get( 'replace_titles' ) && ! is_admin();
	}

	public static function in_title( $title ) {
		return ( is_string( $title ) && self::titles_on() ) ? NLD_Util::replace_tokens( $title, self::text_map(), true ) : $title;
	}

	public static function in_document_title( $parts ) {
		if ( self::titles_on() && is_array( $parts ) ) {
			$map = self::text_map();
			foreach ( $parts as $k => $v ) {
				$parts[ $k ] = is_string( $v ) ? NLD_Util::replace_tokens( $v, $map, false ) : $v; // escaped later by WordPress
			}
		}
		return $parts;
	}

	/** [league_social_icons size="22" color="#ffffff"] */
	public static function render_social_icons( $atts ) {
		$a     = shortcode_atts( array( 'size' => '22', 'color' => '#ffffff' ), $atts, 'league_social_icons' );
		$size  = max( 14, min( 48, (int) $a['size'] ) );
		$icons = self::social_svgs();
		$svg = str_replace( '<svg ', '<svg width="' . $size . '" height="' . $size . '" ', $icons[ $k ] );
		$links[] = '<a class="nld-social__link" href="' . $href . '"' . $target . ' aria-label="' . esc_attr( $f[1] ) . '">' . $svg . '</a>';	
		$links = array();

		foreach ( self::fields()['Social'] as $f ) {
			$k   = $f[0];
			$val = trim( (string) self::get( $k ) );
			if ( '' === $val || ! isset( $icons[ $k ] ) ) {
				continue;
			}
			$href   = 'email' === $k ? 'mailto:' . antispambot( sanitize_email( $val ), 1 ) : esc_url( $val );
			$target = 'email' === $k ? '' : ' target="_blank" rel="noopener noreferrer"';
			$links[] = '<a class="nld-social__link" href="' . $href . '"' . $target . ' aria-label="' . esc_attr( $f[1] ) . '">' . $icons[ $k ] . '</a>';
		}

		if ( ! $links ) {
			return '';
		}

		$style = '--nld-social-size:' . $size . 'px;' . ( '' !== $a['color'] ? '--nld-social-color:' . esc_attr( $a['color'] ) . ';' : '' );
		return '<div class="nld-social" style="' . $style . '">' . implode( '', $links ) . '</div>';
	}

	private static function social_svgs() {
		return array(
			'instagram' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M7.8 2h8.4C19.4 2 22 4.6 22 7.8v8.4a5.8 5.8 0 0 1-5.8 5.8H7.8C4.6 22 2 19.4 2 16.2V7.8A5.8 5.8 0 0 1 7.8 2m-.2 2A3.6 3.6 0 0 0 4 7.6v8.8C4 18.39 5.61 20 7.6 20h8.8a3.6 3.6 0 0 0 3.6-3.6V7.6C20 5.61 18.39 4 16.4 4H7.6m9.65 1.5a1.25 1.25 0 0 1 1.25 1.25A1.25 1.25 0 0 1 17.25 8 1.25 1.25 0 0 1 16 6.75a1.25 1.25 0 0 1 1.25-1.25M12 7a5 5 0 0 1 5 5 5 5 0 0 1-5 5 5 5 0 0 1-5-5 5 5 0 0 1 5-5m0 2a3 3 0 0 0-3 3 3 3 0 0 0 3 3 3 3 0 0 0 3-3 3 3 0 0 0-3-3Z"/></svg>',
			'facebook'  => '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 2.04c-5.5 0-10 4.49-10 10.02 0 5 3.66 9.15 8.44 9.9v-7H7.9v-2.9h2.54V9.85c0-2.51 1.49-3.89 3.78-3.89 1.09 0 2.23.19 2.23.19v2.47h-1.26c-1.24 0-1.63.77-1.63 1.56v1.88h2.78l-.45 2.9h-2.33v7a10 10 0 0 0 8.44-9.9c0-5.53-4.5-10.02-10-10.02Z"/></svg>',
			'youtube'   => '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M23.5 6.19a3.02 3.02 0 0 0-2.12-2.14C19.54 3.5 12 3.5 12 3.5s-7.54 0-9.38.55A3.02 3.02 0 0 0 .5 6.19C0 8.04 0 12 0 12s0 3.96.5 5.81a3.02 3.02 0 0 0 2.12 2.14c1.84.55 9.38.55 9.38.55s7.54 0 9.38-.55a3.02 3.02 0 0 0 2.12-2.14C24 15.96 24 12 24 12s0-3.96-.5-5.81ZM9.54 15.57V8.43L15.82 12l-6.28 3.57Z"/></svg>',
			'x'         => '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>',
			'linkedin'  => '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M19 3a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h14m-.5 15.5v-5.3a3.26 3.26 0 0 0-3.26-3.26c-.85 0-1.84.52-2.28 1.3v-1.11h-2.79v8.37h2.79v-4.93c0-.77.62-1.4 1.39-1.4a1.4 1.4 0 0 1 1.4 1.4v4.93h2.75M6.88 8.56a1.68 1.68 0 0 0 1.68-1.68c0-.93-.75-1.69-1.68-1.69a1.69 1.69 0 0 0-1.69 1.69c0 .93.76 1.68 1.69 1.68m1.39 9.94v-8.37H5.5v8.37h2.77Z"/></svg>',
			'strava'    => '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M15.387 17.944l-2.089-4.116h-3.065L15.387 24l5.15-10.172h-3.066m-7.008-5.599l2.836 5.598h4.172L10.463 0l-7 13.828h4.169"/></svg>',
			'email'     => '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M20 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4-8 5-8-5V6l8 5 8-5v2z"/></svg>',
		);
	}

	public static function ajax_hubdb_lookup() {
		check_ajax_referer( 'nld_profile_hubdb', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Permission denied.' );
		}

		$state = isset( $_POST['state'] ) ? sanitize_text_field( wp_unslash( $_POST['state'] ) ) : '';
		if ( '' === $state ) {
			wp_send_json_error( 'Enter a state or region name first (for example, Indiana or Kansas).' );
		}

		$table     = defined( 'NLD_HUBDB_ASSETS_TABLE' ) ? trim( (string) NLD_HUBDB_ASSETS_TABLE ) : 'league_email_template_assets';
		$portal_id = defined( 'NLD_HUBSPOT_PORTAL_ID' ) ? trim( (string) NLD_HUBSPOT_PORTAL_ID ) : '';
		$url       = 'https://api.hubapi.com/cms/v3/hubdb/tables/' . rawurlencode( $table ) . '/rows';
		if ( '' !== $portal_id && ( ! defined( 'NLD_HUBSPOT_TOKEN' ) || '' === NLD_HUBSPOT_TOKEN ) ) {
			$url = add_query_arg( 'portalId', $portal_id, $url );
		}

		$args = array( 'timeout' => 10 );
		if ( defined( 'NLD_HUBSPOT_TOKEN' ) && '' !== NLD_HUBSPOT_TOKEN ) {
			$args['headers'] = array( 'Authorization' => 'Bearer ' . NLD_HUBSPOT_TOKEN );
		}

		$res = wp_remote_get( $url, $args );
		if ( is_wp_error( $res ) ) {
			wp_send_json_error( 'Could not reach HubSpot: ' . $res->get_error_message() );
		}
		$code = wp_remote_retrieve_response_code( $res );
		if ( 200 !== $code ) {
			$err_body = json_decode( wp_remote_retrieve_body( $res ), true );
			$detail   = isset( $err_body['message'] ) ? ' (' . $err_body['message'] . ')' : '';
			wp_send_json_error( 'HubSpot returned HTTP ' . $code . $detail );
		}

		$body    = json_decode( wp_remote_retrieve_body( $res ), true );
		$results = isset( $body['results'] ) && is_array( $body['results'] ) ? $body['results'] : array();
		$matched = null;

		foreach ( $results as $row ) {
			$candidate = '';
			if ( isset( $row['values']['name'] ) ) {
				$candidate = trim( (string) $row['values']['name'] );
			} elseif ( isset( $row['name'] ) ) {
				$candidate = trim( (string) $row['name'] );
			}
			if ( '' !== $candidate && 0 === strcasecmp( $candidate, $state ) ) {
				$matched = $row;
				break;
			}
		}

		if ( ! $matched || empty( $matched['values'] ) ) {
			wp_send_json_error( 'No league matched "' . $state . '" in HubDB.' );
		}

		$v   = $matched['values'];
		$img = function ( $col ) use ( $v ) {
			return ( isset( $v[ $col ]['url'] ) ) ? NLD_Util::clean_url( $v[ $col ]['url'] ) : '';
		};
		$str = function ( $col ) use ( $v ) {
			return isset( $v[ $col ] ) ? trim( (string) $v[ $col ] ) : '';
		};

		$matched_name = $str( 'name' ) ?: $state;
		$abbr         = self::state_abbr( $matched_name );

		$extras = array();
		foreach ( array( 'donate_url' => 'league_donation_url', 'site_url' => 'league_site_url', 'events_url' => 'league_events_url' ) as $tok => $col ) {
			$u = NLD_Util::clean_url( $str( $col ) );
			if ( '' !== $u ) {
				$extras[] = $tok . ' | ' . $u;
			}
		}

		$fru_id       = '';
		$handbook_url = '';
		$fru_table    = defined( 'NLD_HUBDB_FRU_TABLE' ) ? trim( (string) NLD_HUBDB_FRU_TABLE ) : '';
		if ( '' !== $fru_table ) {
			$fru_url = 'https://api.hubapi.com/cms/v3/hubdb/tables/' . rawurlencode( $fru_table ) . '/rows';
			if ( '' !== $portal_id && ( ! defined( 'NLD_HUBSPOT_TOKEN' ) || '' === NLD_HUBSPOT_TOKEN ) ) {
				$fru_url = add_query_arg( 'portalId', $portal_id, $fru_url );
			}
			$fru_res = wp_remote_get( $fru_url, $args );
			if ( ! is_wp_error( $fru_res ) && 200 === wp_remote_retrieve_response_code( $fru_res ) ) {
				$fru_body = json_decode( wp_remote_retrieve_body( $fru_res ), true );
				foreach ( (array) ( $fru_body['results'] ?? array() ) as $frow ) {
					$fv   = $frow['values'] ?? array();
					$fleg = isset( $fv['league_name'] ) ? trim( (string) $fv['league_name'] ) : ( isset( $fv['name'] ) ? trim( (string) $fv['name'] ) : '' );
					if ( '' !== $fleg && 0 === strcasecmp( $fleg, $matched_name ) ) {
						$fru_id = strtoupper( preg_replace( '/[^A-Za-z0-9]/', '', (string) ( $fv['fru_id'] ?? '' ) ) );

						$hb_raw = $fv['handbook_url'] ?? '';
						if ( is_array( $hb_raw ) && ! empty( $hb_raw['url'] ) ) {
							$handbook_url = NLD_Util::clean_url( $hb_raw['url'] );
						} elseif ( is_string( $hb_raw ) && '' !== trim( $hb_raw ) ) {
							// Handles CSV/string shapes like "id,https://..." if ever returned as a string.
							$parts        = explode( ',', $hb_raw );
							$candidate_hb = trim( (string) end( $parts ) );
							$handbook_url = NLD_Util::clean_url( $candidate_hb );
						}
						break;
					}
				}
			}
		}

		wp_send_json_success(
			array(
				'fields' => array(
					'state'                          => $matched_name,
					'name'                           => $matched_name . ' Cycling League',
					'state_abbr'                     => $abbr,
					'primary_color'                  => NLD_Util::clean_hex( $str( 'league_color_1' ) ),
					'secondary_color'                => NLD_Util::clean_hex( $str( 'league_color_2' ) ),
					'tertiary_color'                 => NLD_Util::clean_hex( $str( 'league_color_3' ) ),
					'logo_circle'                    => $img( 'league_circle_icon' ),
					'logo_oval'                      => $img( 'league_oval' ),
					'logo_lockup_abbreviation'       => $img( 'league_abbrv_logo' ),
					'logo_lockup_abbreviation_white' => $img( 'league_abbrv_logo_white' ),
					'logo_lockup_full'               => $img( 'league_full_lockup' ),
					'logo_lockup_full_white'         => $img( 'league_full_lockup_white' ),
					'facebook'                       => NLD_Util::clean_url( $str( 'league_facebook' ) ),
					'instagram'                      => NLD_Util::clean_url( $str( 'league_instagram' ) ),
					'linkedin'                       => NLD_Util::clean_url( $str( 'league_linkedin' ) ),
					'youtube'                        => NLD_Util::clean_url( $str( 'league_youtube' ) ),
					'fundraiseup_id'                 => $fru_id,
					'handbook_url'                   => $handbook_url,
				),
				'extras' => $extras,
			)
		);
	}

	private static function state_abbr( $name ) {
		$map = array(
			'Alabama' => 'AL', 'Alaska' => 'AK', 'Arizona' => 'AZ', 'Arkansas' => 'AR', 'California' => 'CA',
			'Colorado' => 'CO', 'Connecticut' => 'CT', 'Delaware' => 'DE', 'Florida' => 'FL', 'Georgia' => 'GA',
			'Hawaii' => 'HI', 'Idaho' => 'ID', 'Illinois' => 'IL', 'Indiana' => 'IN', 'Iowa' => 'IA',
			'Kansas' => 'KS', 'Kentucky' => 'KY', 'Louisiana' => 'LA', 'Maine' => 'ME', 'Maryland' => 'MD',
			'Massachusetts' => 'MA', 'Michigan' => 'MI', 'Minnesota' => 'MN', 'Mississippi' => 'MS', 'Missouri' => 'MO',
			'Montana' => 'MT', 'Nebraska' => 'NE', 'Nevada' => 'NV', 'Nevada North' => 'NVN', 'Nevada South' => 'NVS',
			'New Hampshire' => 'NH', 'New Jersey' => 'NJ', 'New Mexico' => 'NM', 'New York' => 'NY', 'NorCal' => 'NORCAL',
			'North Carolina' => 'NC', 'North Dakota' => 'ND', 'Ohio' => 'OH', 'Oklahoma' => 'OK', 'Oregon' => 'OR',
			'Pennsylvania' => 'PA', 'Rhode Island' => 'RI', 'South Carolina' => 'SC', 'South Dakota' => 'SD',
			'Tennessee' => 'TN', 'Texas' => 'TX', 'Utah' => 'UT', 'Vermont' => 'VT', 'Virginia' => 'VA',
			'Washington' => 'WA', 'West Virginia' => 'WV', 'Wisconsin' => 'WI', 'Wyoming' => 'WY',
			'Golden State South' => 'GoSo',
		);
		foreach ( $map as $k => $v ) {
			if ( 0 === strcasecmp( trim( $name ), $k ) ) {
				return $v;
			}
		}
		return '';
	}

	/* ------------------------------------------------------------ admin page */

	public static function menu() {
		add_submenu_page( NLD_Admin::MENU, 'League profile', 'League profile', 'manage_options', self::SLUG, array( __CLASS__, 'page' ), 1 );
	}

	public static function register() {
		register_setting( 'nld_profile_group', self::OPT, array( 'type' => 'array', 'sanitize_callback' => array( __CLASS__, 'sanitize' ) ) );
	}

	public static function admin_assets( $hook ) {
		if ( false === strpos( (string) $hook, self::SLUG ) ) {
			return;
		}
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'nld-admin', NLD_URL . 'assets/admin.js', array(), NLD_VERSION, true );
		wp_enqueue_script( 'nld-profile', NLD_URL . 'assets/profile.js', array( 'wp-color-picker', 'jquery' ), NLD_VERSION, true );
		$pal = array();
		foreach ( self::palette() as $k => $p ) {
			$pal[ $k ] = $p[1];
		}
		wp_enqueue_style( 'nld-admin', NLD_URL . 'assets/admin.css', array(), NLD_VERSION );
		wp_localize_script(
			'nld-profile',
			'NLD_PROFILE',
			array(
				'palette' => $pal,
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'nld_profile_hubdb' ),
			)
		);
	}

	public static function sanitize( $in ) {
		$in  = is_array( $in ) ? wp_unslash( $in ) : array();
		$out = array();
		foreach ( self::flat() as $k => $f ) {
			$raw = isset( $in[ $k ] ) ? $in[ $k ] : '';
			switch ( $f['kind'] ) {
				case 'email':
					$v = sanitize_email( $raw );
					break;
				case 'url':
					$v = NLD_Util::clean_url( $raw );
					break;
				case 'color':
					$c = trim( (string) $raw );
					$c = ( '' !== $c && '#' !== $c[0] ) ? '#' . $c : $c;
					$v = (string) sanitize_hex_color( $c );
					break;
				case 'logo':
					$v = NLD_Util::clean_url( $raw );
					break;
				default:
					$v = sanitize_text_field( $raw );
			}
			if ( '' !== $v ) {
				$out[ $k ] = $v;
			}
		}
		foreach ( array_keys( self::roles() ) as $r ) {
			$c = isset( $in[ 'role_' . $r ] ) ? sanitize_key( $in[ 'role_' . $r ] ) : '';
			if ( in_array( $c, array( 'primary', 'secondary', 'tertiary' ), true ) || isset( self::palette()[ $c ] ) ) {
				$out[ 'role_' . $r ] = $c;
			}
		}
		$out['fundraiseup_id'] = isset( $in['fundraiseup_id'] ) ? strtoupper( preg_replace( '/[^A-Za-z0-9]/', '', (string) $in['fundraiseup_id'] ) ) : '';
		$out['handbook_url'] = isset( $in['handbook_url'] ) ? NLD_Util::clean_url( $in['handbook_url'] ) : '';
		$out['custom_tokens']  = isset( $in['custom_tokens'] ) ? sanitize_textarea_field( $in['custom_tokens'] ) : '';
		$out['output_css']     = empty( $in['output_css'] ) ? '0' : '1';
		$out['replace_titles'] = empty( $in['replace_titles'] ) ? '0' : '1';
		$raw_slug               = isset( $in['event_page_slug'] ) ? trim( (string) $in['event_page_slug'], " \t\n\r\0\x0B/" ) : '';
		$slug_segments          = array_filter( array_map( 'sanitize_title', explode( '/', $raw_slug ) ) );
		$out['event_page_slug'] = implode( '/', $slug_segments );

		return array_filter(
			$out,
			function ( $v ) {
				return '' !== $v;
			}
		);
	}

	private static function roles_ui( array $v ) {
		echo '<h3>Which color is used where</h3><p class="description">Set per league, so one theme can serve every league. &ldquo;Leave to the theme&rdquo; keeps the color written in your theme CSS.</p><table class="form-table" role="presentation">';
		foreach ( self::roles() as $r => $label ) {
			$cur = isset( $v[ 'role_' . $r ] ) ? $v[ 'role_' . $r ] : '';
			echo '<tr><th scope="row"><label for="nld-role-' . esc_attr( $r ) . '">' . esc_html( $label ) . '</label></th><td><select class="nld-role" id="nld-role-' . esc_attr( $r ) . '" name="' . esc_attr( self::OPT . '[role_' . $r . ']' ) . '"><option value="">Leave to the theme</option><optgroup label="This league">';
			foreach ( array( 'primary' => 'Primary', 'secondary' => 'Secondary', 'tertiary' => 'Tertiary' ) as $k => $cl ) {
				echo '<option value="' . esc_attr( $k ) . '"' . selected( $cur, $k, false ) . '>' . esc_html( $cl ) . '</option>';
			}
			echo '</optgroup><optgroup label="NICA colors">';
			foreach ( self::palette() as $k => $p ) {
				echo '<option value="' . esc_attr( $k ) . '"' . selected( $cur, $k, false ) . '>' . esc_html( $p[0] . ' ' . $p[1] ) . '</option>';
			}
			echo '</optgroup></select></td></tr>';
		}
		echo '</table>';
		echo '<h3>Preview</h3><div class="nld-pv" id="nld-pv" aria-label="Preview">'
			. '<h3 class="nld-pv__h">Heading in the heading color</h3>'
			. '<p class="nld-pv__p">Body text with <a href="#" class="nld-pv__a" onclick="return false">a link in the link color</a>. A regular button looks like this:</p>'
			. '<p><a href="#" class="nld-pv__reg" onclick="return false">Register</a></p>'
			. '<div class="nld-pv__callout">'
			. '<h3 class="nld-pv__ch">Callout block title</h3>'
			. '<p class="nld-pv__cp">A sentence of callout text goes here.</p>'
			. '<div class="nld-pv__social">'
			. '<a href="#" class="nld-pv__soc" onclick="return false" aria-label="Instagram">' . self::social_svgs()['instagram'] . '</a>'
			. '<a href="#" class="nld-pv__soc" onclick="return false" aria-label="Facebook">' . self::social_svgs()['facebook'] . '</a>'
			. '<a href="#" class="nld-pv__soc" onclick="return false" aria-label="YouTube">' . self::social_svgs()['youtube'] . '</a>'
			. '</div>'
			. '<a href="#" class="nld-pv__btn" onclick="return false">Learn more</a>'
			. '</div></div>'
			. '<div id="nld-pv-warn" class="nld-pv-warn" aria-live="polite"></div>';
	}

	/** Shown once after an import. */
	private static function notice() {
		$key = 'nld_profile_result_' . get_current_user_id();
		$r   = get_transient( $key );
		if ( ! $r ) {
			return;
		}
		delete_transient( $key );
		echo '<div class="notice ' . ( ! empty( $r['error'] ) ? 'notice-error' : 'notice-success' ) . '"><p>' . esc_html( $r['msg'] ) . '</p>';
		if ( ! empty( $r['notes'] ) ) {
			echo '<ul style="list-style:disc;margin-left:20px">';
			foreach ( $r['notes'] as $n ) {
				echo '<li>' . esc_html( $n ) . '</li>';
			}
			echo '</ul>';
		}
		echo '</div>';
	}

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$v   = self::all();
		$opt = self::OPT;
		echo '<div class="wrap"><h1>League profile</h1>';
		self::notice();
		settings_errors();
		echo '<p>Fill this in once per league. Everything below becomes a token you can type anywhere on the site, for example <code>[league_name]</code>, so a new league never needs a find-and-replace.</p>';
		echo '<form method="post" action="options.php">';
		settings_fields( 'nld_profile_group' );
		echo '<input type="hidden" id="nld-p-fundraiseup_id" name="' . esc_attr( $opt . '[fundraiseup_id]' ) . '" value="' . esc_attr( (string) ( $v['fundraiseup_id'] ?? '' ) ) . '" />';
		echo '<input type="hidden" id="nld-p-handbook_url" name="' . esc_attr( $opt . '[handbook_url]' ) . '" value="' . esc_attr( (string) ( $v['handbook_url'] ?? '' ) ) . '" />';
		foreach ( self::fields() as $group => $rows ) {
			echo '<h2>' . esc_html( $group ) . '</h2><table class="form-table" role="presentation">';
			$locked = in_array( $group, array( 'Logos', 'Resources' ), true ) ? ' readonly aria-readonly="true"' : '';
			foreach ( $rows as $r ) {
				list( $k, $label, $kind, $ph ) = $r;
				$val = isset( $v[ $k ] ) ? $v[ $k ] : '';
				$id  = 'nld-p-' . $k;
				echo '<tr><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label></th><td>';
				if ( 'logo' === $kind ) {
					$u = self::logo_url( $k );
					echo '<input type="url" class="large-text nld-logo-in" id="' . esc_attr( $id ) . '" name="' . esc_attr( $opt . '[' . $k . ']' ) . '" value="' . esc_attr( $u ) . '" placeholder="' . esc_attr( $ph ) . '"' . $locked . ' />'
						. '<span class="nld-logo-pv" style="' . ( false !== strpos( $k, 'white' ) ? 'background:#333;' : '' ) . '">' . ( $u ? '<img src="' . esc_url( $u ) . '" alt="" />' : '' ) . '</span>';
				} elseif ( 'color' === $kind ) {
					echo '<input type="text" class="nld-color" data-key="' . esc_attr( str_replace( '_color', '', $k ) ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $opt . '[' . $k . ']' ) . '" value="' . esc_attr( (string) $val ) . '" />';
				} else {
					echo '<input type="text" class="regular-text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $opt . '[' . $k . ']' ) . '" value="' . esc_attr( (string) $val ) . '" placeholder="' . esc_attr( $ph ) . '"' . ( 'email' === $kind ? ' inputmode="email"' : '' ) . ' />';
					if ( 'state' === $k ) {
						echo ' <button type="button" class="button" id="nld-hubdb-fill">Fill from HubSpot</button> <span id="nld-hubdb-status" class="description"></span>';
					}
				}
				echo ' <code class="nld-token">[league_' . esc_html( $k ) . ']</code></td></tr>';
			}
			echo '</table>';
			if ( 'Colors' === $group ) {
				self::roles_ui( $v );
			}
		}

		echo '<h2>Your own tokens</h2><p class="description">One per line, <code>name | value</code>. Use these for anything that differs by league, such as social media, email or a phone number. <code>director | Jane Doe</code> gives you <code>[league_director]</code>; <code>facebook | https://facebook.com/...</code> gives you <code>[league_facebook]</code> (the address) or <code>[league_facebook link="yes" text="Follow us"]</code> (a link).</p>';
		echo '<textarea name="' . esc_attr( $opt ) . '[custom_tokens]" rows="6" class="large-text code" placeholder="director | Jane Doe&#10;email | info@example.org&#10;facebook | https://facebook.com/yourleague&#10;instagram | https://instagram.com/yourleague">' . esc_textarea( (string) ( isset( $v['custom_tokens'] ) ? $v['custom_tokens'] : '' ) ) . '</textarea>';
		echo '<h2>Site behaviour</h2><table class="form-table" role="presentation">'
			. '<tr><th scope="row">Colors</th><td><label><input type="checkbox" name="' . esc_attr( $opt ) . '[output_css]" value="1"' . checked( '0' !== ( isset( $v['output_css'] ) ? $v['output_css'] : '1' ), true, false ) . ' /> Print the color variables (<code>--leaguePrimaryColor</code>, <code>--leagueLinkColor</code> and the rest) from the settings above</label>'
			. '<p class="description">Only when a color is filled in. If your theme also sets these variables, remove its copy or whichever loads last wins.</p></td></tr>'
			. '<tr><th scope="row">Titles</th><td><label><input type="checkbox" name="' . esc_attr( $opt ) . '[replace_titles]" value="1"' . checked( '0' !== ( isset( $v['replace_titles'] ) ? $v['replace_titles'] : '1' ), true, false ) . ' /> Also replace tokens in page titles, menu labels, widget titles and the browser tab title</label>'
			. '<p class="description">Page text and Nimble Builder text modules use the tokens as shortcodes. Titles and menus are not shortcode-aware, so this does the swap for them.</p></td></tr></table>';
		submit_button( 'Save profile' );
		echo '</form>';

		echo '<h2>Move this profile to another site</h2><p>Download the profile as a file, then upload it on the new league&rsquo;s site. Logos are web addresses, so nothing needs copying.</p>';
		echo '<p><a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=nld_profile_export' ), 'nld_profile_export' ) ) . '">Download profile (.json)</a></p>';
		echo '<form method="post" enctype="multipart/form-data" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="nld_profile_import" />';
		wp_nonce_field( 'nld_profile_import', 'nld_profile_nonce' );
		echo '<input type="file" name="profile" accept=".json,application/json" required /> ';
		submit_button( 'Import profile', 'secondary', 'submit', false );
		echo '</form><p class="description">Importing replaces the fields that are in the file and leaves the others alone.</p>';

		self::cheat_sheet( $v );
		echo '</div>';
	}

	private static function cheat_sheet( array $v ) {
		echo '<h2>Tokens on this site</h2><table class="widefat striped" style="max-width:760px"><thead><tr><th>Type this</th><th>Prints</th></tr></thead><tbody>';
		$rows = array( array( '[league_year]', esc_html( wp_date( 'Y' ) ) ) );
		foreach ( self::flat() as $k => $f ) {
			$val = isset( $v[ $k ] ) ? $v[ $k ] : '';
			if ( 'logo' === $f['kind'] ) {
				$url   = self::logo_url( $k );
				$rows[] = array( '[league_' . $k . ']', $url ? '<img src="' . esc_url( $url ) . '" alt="" style="max-height:40px;width:auto" />' : '<em>not set</em>' );
			} else {
				$rows[] = array( '[league_' . $k . ']', '' !== $val ? esc_html( (string) $val ) : '<em>not set</em>' );
			}
		}
		foreach ( self::custom() as $k => $val ) {
			$rows[] = array( '[league_' . $k . ']', esc_html( $val ) );
		}
		foreach ( $rows as $r ) {
			echo '<tr><td><code>' . esc_html( $r[0] ) . '</code></td><td>' . $r[1] . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</tbody></table><p class="description">Extras: <code>[league_logo_circle width="120" align="center" class="my-class" alt="…"]</code>, <code>[league_logo_oval url="yes"]</code> (just the image address). Your own tokens that hold a web address, email or phone take <code>link="yes" text="…"</code>.</p>';
		echo '<h2>Color variables for your theme</h2><p>Printed in the page head whenever a color is set. Use them with your current color as the fallback, so nothing changes until a league sets one.</p><pre class="nld-code">' . esc_html( self::snippet() ) . '</pre>';
		$vars = self::vars();
		if ( $vars ) {
			echo '<p class="description">Printing on this site now: ';
			foreach ( $vars as $k => $val ) {
				echo '<code>' . esc_html( $k . ': ' . $val ) . '</code> ';
			}
			echo '</p>';
		}
	}

	/* ------------------------------------------------------------ export / import */

	/** The profile as a portable array (logos as web addresses). */
	public static function export_data() {
		$v      = self::all();
		$values = array();
		foreach ( self::flat() as $k => $f ) {
			if ( ! isset( $v[ $k ] ) ) {
				continue;
			}
			$values[ $k ] = $v[ $k ];
		}

		foreach (
			array_merge(
				array( 'fundraiseup_id', 'custom_tokens', 'output_css', 'replace_titles' ),
				array_map(
					function ( $r ) {
						return 'role_' . $r;
					},
					array_keys( self::roles() )
				)
			) as $k
		) {
			if ( isset( $v[ $k ] ) ) {
				$values[ $k ] = $v[ $k ];
			}
		}
		return array( 'nica_league_profile' => 1, 'values' => $values );
	}

	public static function export() {
		check_admin_referer( 'nld_profile_export' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'You do not have permission to do that.' );
		}
		$v    = self::all();
		$file = sanitize_file_name( ( isset( $v['state'] ) ? strtolower( $v['state'] ) . '-' : '' ) . 'league-profile.json' );
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $file . '"' );
		echo wp_json_encode( self::export_data(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ); // phpcs:ignore WordPress.Security.EscapeOutput
		exit;
	}

	public static function import() {
		check_admin_referer( 'nld_profile_import', 'nld_profile_nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'You do not have permission to do that.' );
		}
		$res = array( 'error' => true, 'msg' => 'No file came through.', 'notes' => array() );
		if ( ! empty( $_FILES['profile']['tmp_name'] ) && is_uploaded_file( $_FILES['profile']['tmp_name'] ) && (int) $_FILES['profile']['size'] < 1048576 ) { // phpcs:ignore
			$res = self::apply( (string) file_get_contents( $_FILES['profile']['tmp_name'] ) ); // phpcs:ignore
		}
		set_transient( 'nld_profile_result_' . get_current_user_id(), $res, 600 );
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::SLUG ) );
		exit;
	}

	/** Merge a profile file into the saved profile. Returns [error, msg, notes]. */
	public static function apply( $json ) {
		$d = json_decode( $json, true );
		if ( ! is_array( $d ) || empty( $d['nica_league_profile'] ) || empty( $d['values'] ) || ! is_array( $d['values'] ) ) {
			return array( 'error' => true, 'msg' => 'That is not a league profile file.', 'notes' => array() );
		}
		$notes = array();
		$in    = self::all();
		foreach ( self::flat() as $k => $f ) {
			if ( ! isset( $d['values'][ $k ] ) ) {
				continue;
			}
			$in[ $k ] = (string) $d['values'][ $k ];
		}
		foreach (
			array_merge(
				array( 'fundraiseup_id', 'custom_tokens', 'output_css', 'replace_titles' ),
				array_map(
					function ( $r ) {
						return 'role_' . $r;
					},
					array_keys( self::roles() )
				)
			) as $k
		) {
			if ( isset( $d['values'][ $k ] ) ) {
				$in[ $k ] = (string) $d['values'][ $k ];
			}
		}
		update_option( self::OPT, self::sanitize( wp_slash( $in ) ) );
		return array( 'error' => false, 'msg' => 'Profile imported.', 'notes' => $notes );
	}
}
