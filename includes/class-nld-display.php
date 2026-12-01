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
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'maybe_enqueue' ) );
	}

	public static function maybe_enqueue() {
		if ( is_singular() ) {
			wp_enqueue_style( 'nld-display', NLD_URL . 'assets/display.css', array(), NLD_VERSION );
		}
	}	

	private static function enqueue() {
		wp_enqueue_style( 'nld-display', NLD_URL . 'assets/display.css', array(), NLD_VERSION );
		wp_enqueue_script( 'nld-display', NLD_URL . 'assets/display.js', array(), NLD_VERSION, true );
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

	/** [league-events show="upcoming|past|all" type="" limit="-1" columns="1" filter="yes|no"] */
	public static function events( $atts ) {
		self::enqueue();
		$a       = shortcode_atts( array( 'show' => 'upcoming', 'type' => '', 'limit' => -1, 'columns' => 1, 'filter' => 'yes' ), $atts, 'league-events' );
		$show    = in_array( $a['show'], array( 'upcoming', 'past', 'all' ), true ) ? $a['show'] : 'upcoming';
		$columns = max( 1, min( 4, (int) $a['columns'] ) );
		$limit   = (int) $a['limit'];
		$want    = sanitize_title( $a['type'] );
		$today   = wp_date( 'Y-m-d' );

		$posts = get_posts(
			array(
				'post_type' => 'nld_event', 'post_status' => 'publish', 'numberposts' => -1, 'suppress_filters' => true,
				'meta_key' => NLD_Fields::META . 'start_date', 'orderby' => 'meta_value', 'order' => 'ASC', // phpcs:ignore WordPress.DB.SlowDBQuery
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
			$list = array_reverse( $list ); // newest first
		}
		if ( $limit > 0 ) {
			$list = array_slice( $list, 0, $limit );
		}
		if ( ! $list ) {
			return '<div class="nld-events-empty">' . esc_html( 'past' === $show ? 'No past events yet.' : 'No upcoming events right now. Check back soon.' ) . '</div>';
		}
		$cards = '';
		foreach ( $list as $e ) {
			if ( '' !== $e['event_type'] ) {
				$types[ $e['event_type_slug'] ] = $e['event_type'];
			}
			$where = NLD_Pages::where( $e );
			$maps  = NLD_Pages::maps_link( $e );
			$url   = NLD_Pages::url( $e['id'] );
			$btns  = NLD_Pages::buttons_html( $e );
			if ( '' !== $url ) {
				$btns .= '<a class="nld-btn nld-btn--outline" href="' . esc_url( $url ) . '">Learn More</a>';
			}
			$cards .= '<article class="nld-card' . ( NLD_Pages::is_past( $e ) ? ' nld-card--past' : '' ) . '" data-type="' . esc_attr( $e['event_type_slug'] ) . '">'
				. '<div class="nld-card__top"><div class="nld-card__date">' . esc_html( NLD_Util::format_dates( $e['start_date'], $e['end_date'] ) ) . '</div>'
				. ( '' !== $e['event_type'] ? '<span class="nld-badge">' . esc_html( $e['event_type'] ) . '</span>' : '' ) . '</div>'
				. '<h3 class="nld-card__title">' . self::title_html( $e ) . '</h3>'
				. ( '' !== $where ? '<div class="nld-card__where">' . ( '' !== $maps ? '<a href="' . esc_url( $maps ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $where ) . '</a>' : esc_html( $where ) ) . '</div>' : '' )
				. ( '' !== $btns ? '<div class="nld-card__buttons">' . $btns . '</div>' : '' ) . '</article>';
		}
		$out = '<div class="nld-events-wrap" data-nld-events>';
		if ( 'no' !== strtolower( trim( $a['filter'] ) ) && count( $types ) > 1 ) {
			$out .= '<div class="nld-filters" role="group" aria-label="Filter events by type"><button type="button" class="nld-filter" data-type="" aria-pressed="true">All</button>';
			foreach ( $types as $slug => $name ) {
				$out .= '<button type="button" class="nld-filter" data-type="' . esc_attr( $slug ) . '" aria-pressed="false">' . esc_html( $name ) . '</button>';
			}
			$out .= '</div>';
		}
		return $out . '<div class="nld-events" style="--nld-cols:' . (int) $columns . '">' . $cards . '</div><div class="nld-events-none" hidden>No events of this type.</div></div>';
	}

	/* ------------------------------------------------------------ [event-results] */

	/** [event-results default="latest|all|2026"] */
	public static function results( $atts ) {
		self::enqueue();
		$a = shortcode_atts( array( 'default' => 'latest' ), $atts, 'event-results' );

		$posts = get_posts(
			array(
				'post_type' => 'nld_event', 'post_status' => 'publish', 'numberposts' => -1, 'suppress_filters' => true,
				'meta_key' => NLD_Fields::META . 'start_date', 'orderby' => 'meta_value', 'order' => 'DESC', // phpcs:ignore WordPress.DB.SlowDBQuery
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

		static $n = 0;
		++$n;
		$sid  = 'nld-year-' . $n;
		$out  = '<div class="nld-results-wrap" data-nld-results data-default="' . esc_attr( $default ) . '">';
		$out .= '<div class="nld-results-bar"><label for="' . esc_attr( $sid ) . '">Year</label><select id="' . esc_attr( $sid ) . '" class="nld-year"><option value="">All years</option>';
		foreach ( $years as $y ) {
			$out .= '<option value="' . esc_attr( $y ) . '"' . selected( $default, $y, false ) . '>' . esc_html( $y ) . '</option>';
		}
		$out .= '</select></div><div class="nld-results">';
		foreach ( $rows as $row ) {
			list( $e, $year, $buttons ) = $row;
			$start = DateTimeImmutable::createFromFormat( '!Y-m-d', $e['start_date'] );
			$where = trim( $e['venue'] . ( '' !== $e['venue'] && '' !== $e['address'] ? ', ' : '' ) . $e['address'] );
			$dates = NLD_Util::format_dates( $e['start_date'], $e['end_date'] );
			$out  .= '<article class="nld-result" data-year="' . esc_attr( $year ) . '"><div class="nld-result__date" aria-hidden="true"><span class="nld-result__m">'
				. esc_html( $start ? strtoupper( $start->format( 'M' ) ) : '' ) . '</span><span class="nld-result__d">' . esc_html( $start ? $start->format( 'j' ) : '' ) . '</span><span class="nld-result__y">' . esc_html( $year ) . '</span></div>'
				. '<div class="nld-result__body"><div class="nld-result__title">' . self::title_html( $e ) . '</div><div class="nld-result__meta">' . esc_html( $dates . ( '' !== $where ? '  ·  ' . $where : '' ) ) . '</div>'
				. '<div class="nld-result__links">';
			foreach ( $buttons as $b ) {
				$out .= '<a class="nld-btn nld-btn--outline" href="' . esc_url( $b[1] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $b[0] ) . '</a>';
			}
			$out .= '</div></div>';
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
		shortcode_atts( array(), $atts, 'league-staff' );
		$rows = self::records( 'nld_staff' );
		if ( ! $rows ) {
			return '';
		}
		$cards = '';
		foreach ( $rows as $r ) {
			$bio  = trim( (string) apply_filters( 'the_content', $r['content'] ) );
			$face = '<span class="nld-crew__photo">' . ( '' !== $r['photo'] ? '<img src="' . esc_url( $r['photo'] ) . '" alt="" loading="lazy" />' : '' ) . '</span>'
				. '<span class="nld-crew__name">' . esc_html( $r['name'] ) . '</span>'
				. ( '' !== $r['title'] ? '<span class="nld-crew__title">' . esc_html( $r['title'] ) . '</span>' : '' );
			$cards .= '<div class="nld-crew__card" data-name="' . esc_attr( $r['name'] ) . '" data-title="' . esc_attr( $r['title'] ) . '" data-photo="' . esc_attr( $r['photo'] ) . '" data-email="' . esc_attr( sanitize_email( $r['email'] ) ) . '">';
			if ( '' !== $bio ) {
				$cards .= '<button type="button" class="nld-crew__open" data-nld-open aria-haspopup="dialog">' . $face . '</button><div class="nld-crew__bio" hidden>' . wp_kses_post( $bio ) . '</div>';
			} else {
				$cards .= '<div class="nld-crew__open">' . $face . '</div>';
			}
			$cards .= '' !== $r['email'] ? '<div class="nld-crew__mail">' . self::mailto( $r['email'] ) . '</div>' : '';
			$cards .= '</div>';
		}
		return '<div class="nld-crew" data-nld-crew><div class="nld-crew__grid">' . $cards . '</div></div>';
	}

	/* ------------------------------------------------------------ [league-teams] */

	/** [league-teams per_page="4" map="no" season="Fall" marker="https://..." placeholder="https://..."] */
	public static function teams( $atts ) {
		self::enqueue();
		$a    = shortcode_atts( array( 'map' => 'yes', 'season' => '', 'marker' => '', 'placeholder' => '', 'per_page' => '' ), $atts, 'league-teams' ); // per_page is ignored now (kept so old shortcodes still work)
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
				. '<span class="nld-tlist__name">' . esc_html( $r['name'] ) . '</span>'
				. ( '' !== $meta ? '<span class="nld-tlist__meta">' . esc_html( $meta ) . '</span>' : '' ) . '</button>'
				. '<div class="nld-tlist__detail">' . self::team_detail( $r, '' !== $r['logo'] ? $r['logo'] : $placeholder, $meta, $pinned ) . '</div></li>';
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
			. '<button type="button" class="nld-teams__toggle" aria-expanded="false" aria-controls="' . esc_attr( $lid ) . '" data-show="Show list (' . count( $rows ) . ' teams)" data-hide="Hide list">Show list (' . count( $rows ) . ' teams)</button>'
			. '<ul class="nld-tlist" id="' . esc_attr( $lid ) . '">' . $items . '</ul></div></div></div>';
		return $out;
	}

	/** One team's details: used in the map pop-up and, for teams without a pin, inline in the list. */
	private static function team_detail( array $r, $img, $meta, $pinned ) {
		$h = '<div class="nld-tpop">';
		if ( '' !== $img ) {
			$h .= '<img class="nld-tpop__logo" src="' . esc_url( $img ) . '" alt="" loading="lazy" />';
		}
		$h .= '<div class="nld-tpop__name">' . esc_html( $r['name'] ) . '</div>';
		if ( '' !== $meta ) {
			$h .= '<div class="nld-tpop__meta">' . esc_html( $meta ) . '</div>';
		}
		if ( '' !== $r['address'] ) {
			$h .= '<div class="nld-tpop__addr">' . esc_html( $r['address'] ) . '</div>';
		}
		foreach ( array( array( 'coach_role', 'coach_name', 'coach_email' ), array( 'coach2_role', 'coach2_name', 'coach2_email' ) ) as $set ) {
			$mail = self::mailto( $r[ $set[2] ] );
			if ( '' === $r[ $set[1] ] && '' === $mail ) {
				continue;
			}
			$h .= '<div class="nld-tpop__contact">'
				. ( '' !== $r[ $set[1] ] ? '<div>' . esc_html( '' !== $r[ $set[0] ] ? $r[ $set[0] ] : 'Coach' ) . ': ' . esc_html( $r[ $set[1] ] ) . '</div>' : '' )
				. ( '' !== $mail ? '<div>' . $mail . '</div>' : '' ) . '</div>';
		}
		$links = array();
		foreach ( array( 'url' => 'Website', 'facebook' => 'Facebook', 'instagram' => 'Instagram' ) as $k => $label ) {
			if ( '' !== $r[ $k ] ) {
				$links[] = '<a href="' . esc_url( $r[ $k ] ) . '" target="_blank" rel="noopener noreferrer">' . $label . '</a>';
			}
		}
		if ( $pinned || '' !== $r['address'] ) {
			$q       = $pinned ? $r['latitude'] . ',' . $r['longitude'] : $r['address'];
			$links[] = '<a href="' . esc_url( 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( $q ) ) . '" target="_blank" rel="noopener noreferrer">Directions</a>';
		}
		if ( $links ) {
			$h .= '<div class="nld-tpop__links">' . implode( '', $links ) . '</div>';
		}
		return $h . '</div>';
	}
}
