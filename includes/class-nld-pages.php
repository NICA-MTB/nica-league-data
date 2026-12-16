<?php
/**
 * Event pages at /events/event-name/. A page exists only for events with "Give this event its own page" checked;
 * every other event answers 404 and stays out of the sitemap.
 *
 * @package NICA_League_Data
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class NLD_Pages {

	const TYPE = 'nld_event';

	public static function init() {
		add_filter( 'template_include', array( __CLASS__, 'template' ) );
		add_action( 'template_redirect', array( __CLASS__, 'gate' ), 1 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'wp_sitemaps_posts_query_args', array( __CLASS__, 'sitemap_args' ), 10, 2 );
		add_filter( 'post_row_actions', array( __CLASS__, 'row_actions' ), 10, 2 );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
		add_filter( 'the_content', array( __CLASS__, 'group_button_shortcodes' ), 7 );
	}

	public static function has_page( $post_id ) {
		return '1' === (string) get_post_meta( $post_id, NLD_Fields::META . 'has_page', true );
	}

	/** Link for an event, or '' when it has no page of its own (or is not published). */
	public static function url( $post_id ) {
		return ( self::has_page( $post_id ) && 'publish' === get_post_status( $post_id ) ) ? (string) get_permalink( $post_id ) : '';
	}

	/** Events without the checkbox are not pages: 404. */
	public static function gate() {
		if ( ! is_singular( self::TYPE ) ) {
			return;
		}
		if ( ! self::has_page( get_queried_object_id() ) ) {
			global $wp_query;
			$wp_query->set_404();
			status_header( 404 );
			nocache_headers();
		}
	}

	public static function template( $template ) {
		if ( is_singular( self::TYPE ) && ! is_404() ) {
			$theme = locate_template( 'nica-league-data/single-event.php' );
			return $theme ? $theme : NLD_DIR . 'templates/single-event.php';
		}
		return $template;
	}

	public static function assets() {
		if ( is_singular( self::TYPE ) && ! is_404() ) {
			wp_enqueue_style( 'nld-display', NLD_URL . 'assets/display.css', array(), NLD_VERSION );
			wp_enqueue_script( 'nld-display', NLD_URL . 'assets/display.js', array(), NLD_VERSION, true );
		}
	}

	public static function body_class( $classes ) {
		if ( is_singular( self::TYPE ) ) {
			$classes[] = 'nld-event-page';
		}
		return $classes;
	}

	public static function sitemap_args( $args, $post_type ) {
		if ( self::TYPE === $post_type ) {
			$args['meta_query'] = array( array( 'key' => NLD_Fields::META . 'has_page', 'value' => '1' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		}
		return $args;
	}

	/** No "View" link in the list for events that have no page. */
	public static function row_actions( $actions, $post ) {
		if ( self::TYPE === $post->post_type && ! self::has_page( $post->ID ) ) {
			unset( $actions['view'] );
		}
		return $actions;
	}

	/* ------------------------------------------------------------ helpers for templates */

	public static function location_data( array $e ) {
		$data = array(
			'venue'          => isset( $e['venue'] ) ? (string) $e['venue'] : '',
			'address'        => isset( $e['address'] ) ? (string) $e['address'] : '',
			'lat'            => '',
			'lng'            => '',
			'directions_url' => '',
			'details'        => '',
		);

		if ( empty( $e['id'] ) ) {
			return $data;
		}

		$terms = wp_get_object_terms( (int) $e['id'], 'nld_event_location', array( 'number' => 1 ) );
		if ( is_wp_error( $terms ) || empty( $terms ) ) {
			return $data;
		}

		$term = $terms[0];
		$data['venue']          = (string) $term->name;
		$data['details']        = trim( (string) $term->description );
		$term_address           = (string) get_term_meta( $term->term_id, '_nld_address', true );
		$term_lat               = (string) get_term_meta( $term->term_id, '_nld_latitude', true );
		$term_lng               = (string) get_term_meta( $term->term_id, '_nld_longitude', true );
		$term_directions        = (string) get_term_meta( $term->term_id, '_nld_directions_url', true );

		if ( '' !== $term_address ) {
			$data['address'] = $term_address;
		}
		if ( '' !== $term_lat && '' !== $term_lng ) {
			$data['lat'] = $term_lat;
			$data['lng'] = $term_lng;
		}
		if ( '' !== $term_directions ) {
			$data['directions_url'] = $term_directions;
		}

		return $data;
	}

	public static function group_button_shortcodes( $content ) {
		if ( false === strpos( $content, '[button' ) ) {
			return $content;
		}

		$token_pattern = '/\[button\b[^\]]*\]/i';
		$sep_pattern   = '/^(?:\s|&nbsp;|<br\s*\/?>|<\/p>\s*<p[^>]*>)*$/i';

		preg_match_all( $token_pattern, $content, $matches, PREG_OFFSET_CAPTURE );
		if ( empty( $matches[0] ) || count( $matches[0] ) < 2 ) {
			return $content;
		}

		$tokens = $matches[0];
		$result = '';
		$cursor = 0;
		$i      = 0;
		$total  = count( $tokens );

		while ( $i < $total ) {
			$start_idx = $i;
			$end_idx   = $i;

			while ( $end_idx + 1 < $total ) {
				$between_start = $tokens[ $end_idx ][1] + strlen( $tokens[ $end_idx ][0] );
				$between_len   = $tokens[ $end_idx + 1 ][1] - $between_start;
				$between_str   = substr( $content, $between_start, $between_len );

				if ( preg_match( $sep_pattern, $between_str ) ) {
					$end_idx++;
				} else {
					break;
				}
			}

			if ( $end_idx > $start_idx ) {
				$group_start = $tokens[ $start_idx ][1];
				$group_end   = $tokens[ $end_idx ][1] + strlen( $tokens[ $end_idx ][0] );
				$group_raw   = substr( $content, $group_start, $group_end - $group_start );
				$clean_inner = preg_replace( '/(?:<br\s*\/?>|<\/?p[^>]*>)/i', ' ', $group_raw );

				$result .= substr( $content, $cursor, $group_start - $cursor );
				$result .= '<div class="nld-shortcode-group">' . trim( $clean_inner ) . '</div>';
				$cursor  = $group_end;
				$i       = $end_idx + 1;
			} else {
				$i++;
			}
		}

		$result .= substr( $content, $cursor );
		return $result;
	}

	public static function is_past( array $e ) {
		$last = '' !== $e['end_date'] ? $e['end_date'] : $e['start_date'];
		return '' !== $last && $last < wp_date( 'Y-m-d' );
	}

	public static function where( array $e ) {
		$loc = self::location_data( $e );
		return trim( $loc['venue'] . ( '' !== $loc['venue'] && '' !== $loc['address'] ? ', ' : '' ) . $loc['address'] );
	}

	private static function map_query( array $e ) {
		$loc = self::location_data( $e );
		if ( '' !== $loc['lat'] && '' !== $loc['lng'] ) {
			return $loc['lat'] . ',' . $loc['lng'];
		}
		return '' !== $loc['address'] ? $loc['address'] : $loc['venue'];
	}

	public static function maps_link( array $e ) {
		$loc = self::location_data( $e );
		if ( '' !== $loc['directions_url'] ) {
			return $loc['directions_url'];
		}
		if ( '' !== $loc['lat'] && '' !== $loc['lng'] ) {
			return 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode( $loc['lat'] . ',' . $loc['lng'] );
		}
		$q = '' !== $loc['address'] ? $loc['address'] : $loc['venue'];
		return '' === $q ? '' : 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( $q );
	}

	public static function maps_embed( array $e ) {
		$q = self::map_query( $e );
		return '' === $q ? '' : 'https://www.google.com/maps?q=' . rawurlencode( $q ) . '&output=embed';
	}

	public static function location_details_html( array $e ) {
		$loc = self::location_data( $e );
		if ( '' === $loc['details'] ) {
			return '';
		}
		return '<p class="nld-location-details" style="color:#6c757d;font-size:0.875rem;font-style:italic;margin-top:0.5rem;">Location details: ' . esc_html( $loc['details'] ) . '</p>';
	}

	/** Buttons for one event: Register (until it is over), custom buttons (including label-only disabled buttons), Results, and Photos. Each is [label, url, type]. */
	public static function buttons( array $e ) {
		$b = array();

		// Legacy fallback if an older event still has registration_url saved.
		if ( ! empty( $e['registration_url'] ) && ! self::is_past( $e ) ) {
			$b[] = array( 'Register', $e['registration_url'], 'register' );
		}

		if ( ! empty( $e['custom_buttons'] ) && is_array( $e['custom_buttons'] ) ) {
			foreach ( $e['custom_buttons'] as $idx => $row ) {
				$label = isset( $row['label'] ) ? trim( (string) $row['label'] ) : '';
				$url   = isset( $row['url'] ) ? trim( (string) $row['url'] ) : '';

				if ( '' === $label && '' === $url ) {
					continue;
				}

				// Label with no URL -> gray, unclickable button.
				if ( '' === $url ) {
					$b[] = array( $label, '', 'disabled' );
					continue;
				}

				$display_label = '' !== $label ? $label : 'More info';
				$is_primary    = ( 0 === strcasecmp( $display_label, 'Register' ) || ( 0 === $idx && empty( $b ) ) );
				$b[]           = array( $display_label, $url, $is_primary ? 'register' : 'custom' );
			}
		}

		$link_btns = NLD_Util::link_buttons(
			is_array( $e['results'] ?? null ) ? $e['results'] : array(),
			is_array( $e['photos'] ?? null ) ? $e['photos'] : array()
		);
		$b = array_merge( $b, $link_btns );

		$results_page = self::results_page_url( $e );
		if ( '' !== $results_page && ( ! empty( $e['results'] ) || ! empty( $e['photos'] ) ) ) {
			$b[] = array( 'Results & Photos', $results_page, 'results-page' );
		}

		// Append " 1", " 2", etc. if two or more buttons have the exact same label.
		$counts = array();
		foreach ( $b as $item ) {
			$key            = strtolower( (string) $item[0] );
			$counts[ $key ] = isset( $counts[ $key ] ) ? $counts[ $key ] + 1 : 1;
		}
		$seen = array();
		foreach ( $b as &$item ) {
			$key = strtolower( (string) $item[0] );
			if ( $counts[ $key ] > 1 ) {
				$seen[ $key ] = isset( $seen[ $key ] ) ? $seen[ $key ] + 1 : 1;
				$item[0]     .= ' ' . $seen[ $key ];
			}
		}
		unset( $item );

		return $b;
	}

	public static function buttons_html( array $e ) {
		$html = '';
		foreach ( self::buttons( $e ) as $b ) {
			if ( 'disabled' === $b[2] || '' === $b[1] ) {
				$html .= '<span class="nld-btn nld-btn--disabled leaguePrimaryBtn" aria-disabled="true">' . esc_html( $b[0] ) . '</span>';
				continue;
			}
			$class = 'register' === $b[2] ? 'leaguePrimaryBtn nld-btn' : 'nld-btn nld-btn--outline';
			$html .= '<a class="' . esc_attr( $class ) . '" href="' . esc_url( $b[1] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $b[0] ) . '</a>';
		}
		return $html;
	}

	public static function results_page_url( array $e = array() ) {
		$url = (string) apply_filters( 'nld_results_url', (string) get_option( 'nld_results_url', '' ), $e );
		$url = NLD_Util::clean_url( $url );
		if ( '' === $url ) {
			return '';
		}
		// Optional: if an event has a start_date year, pass ?yr=YYYY when linking to the [event-results] page.
		if ( ! empty( $e['start_date'] ) && preg_match( '/^(20\d{2})/', (string) $e['start_date'], $m ) ) {
			$url = add_query_arg( 'yr', $m[1], $url );
		}
		return $url;
	}

	public static function icon( $name ) {
		$icons = array(
			'pin'      => '<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><path fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" d="M12 21s-6.5-5.7-6.5-11a6.5 6.5 0 0 1 13 0c0 5.3-6.5 11-6.5 11z"/><circle cx="12" cy="10" r="2.4" fill="none" stroke="currentColor" stroke-width="1.8"/></svg>',
			'calendar' => '<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><rect x="3.5" y="5" width="17" height="15" rx="2" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M3.5 10h17M8 3v4M16 3v4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>',
			'share'    => '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><g fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="18" cy="5.5" r="2.5"/><circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="18.5" r="2.5"/><path d="M8.2 10.8l7.6-4M8.2 13.2l7.6 4"/></g></svg>',
		);
		return isset( $icons[ $name ] ) ? $icons[ $name ] : '';
	}

	/** Opens/closes a full page. Classic themes use get_header()/get_footer(); block themes use their header/footer template parts. */
	public static function page_open() {
		if ( function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() ) {
			?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php
			wp_body_open();
			echo '<div class="wp-site-blocks">';
			echo do_blocks( '<!-- wp:template-part {"slug":"header","tagName":"header"} /-->' ); // phpcs:ignore WordPress.Security.EscapeOutput
			return;
		}
		get_header();
	}

	public static function page_close() {
		if ( function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() ) {
			echo do_blocks( '<!-- wp:template-part {"slug":"footer","tagName":"footer"} /-->' ); // phpcs:ignore WordPress.Security.EscapeOutput
			echo '</div>';
			wp_footer();
			echo '</body></html>';
			return;
		}
		get_footer();
	}
}
