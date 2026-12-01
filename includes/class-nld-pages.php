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

	public static function is_past( array $e ) {
		$last = '' !== $e['end_date'] ? $e['end_date'] : $e['start_date'];
		return '' !== $last && $last < wp_date( 'Y-m-d' );
	}

	public static function where( array $e ) {
		return trim( $e['venue'] . ( '' !== $e['venue'] && '' !== $e['address'] ? ', ' : '' ) . $e['address'] );
	}

	private static function map_query( array $e ) {
		return '' !== $e['address'] ? $e['address'] : $e['venue'];
	}

	public static function maps_link( array $e ) {
		$q = self::map_query( $e );
		return '' === $q ? '' : 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( $q );
	}

	public static function maps_embed( array $e ) {
		$q = self::map_query( $e );
		return '' === $q ? '' : 'https://www.google.com/maps?q=' . rawurlencode( $q ) . '&output=embed';
	}

	/** Buttons for one event: Register (until it is over), Results, Photos. Each is [label, url]. */
	public static function buttons( array $e ) {
		$b = array();
		if ( '' !== $e['registration_url'] && ! self::is_past( $e ) ) {
			$b[] = array( 'Register', $e['registration_url'], 'register' );
		}
		return array_merge( $b, NLD_Util::link_buttons( $e['results'], $e['photos'] ) );
	}

	public static function buttons_html( array $e ) {
		$html = '';
		foreach ( self::buttons( $e ) as $b ) {
			$class = 'register' === $b[2] ? 'leaguePrimaryBtn nld-btn' : 'nld-btn nld-btn--outline'; // Register is the one filled button; Results and Photos are outlined
			$html .= '<a class="' . $class . '" href="' . esc_url( $b[1] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $b[0] ) . '</a>';
		}
		return $html;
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
