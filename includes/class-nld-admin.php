<?php
/**
 * Post types, menu, edit screens, list columns and settings.
 *
 * @package NICA_League_Data
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class NLD_Admin {

	const MENU        = 'nica-league-data';
	const MENU_EVENTS = 'nld-events';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_types' ) );
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'dismiss_layout_notice' ) );
		add_action( 'admin_notices', array( __CLASS__, 'layout_notice' ) );
		add_filter( 'parent_file', array( __CLASS__, 'parent_file' ) );
		add_action( 'admin_menu', array( __CLASS__, 'sort_menu' ), 999 );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'add_meta_boxes', array( __CLASS__, 'meta_boxes' ) );
		add_action( 'save_post', array( __CLASS__, 'save' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'pre_get_posts', array( __CLASS__, 'default_order' ) );
		add_action( 'admin_footer-edit-tags.php', array( __CLASS__, 'location_term_screen_tweaks' ) );
		add_action( 'admin_footer-term.php', array( __CLASS__, 'location_term_screen_tweaks' ) );
		add_action( 'nld_event_location_add_form_fields', array( __CLASS__, 'location_add_fields' ) );
		add_action( 'nld_event_location_edit_form_fields', array( __CLASS__, 'location_edit_fields' ) );
		add_action( 'created_nld_event_location', array( __CLASS__, 'save_location_meta' ) );
		add_action( 'edited_nld_event_location', array( __CLASS__, 'save_location_meta' ) );
		add_filter( 'enter_title_here', array( __CLASS__, 'title_placeholder' ), 10, 2 );
		add_filter( 'wp_insert_post_data', array( __CLASS__, 'prefix_event_slug' ), 10, 2 );
		foreach ( array_keys( NLD_Fields::schema() ) as $type ) {
			add_filter( "manage_{$type}_posts_columns", array( __CLASS__, 'columns' ) );
			add_action( "manage_{$type}_posts_custom_column", array( __CLASS__, 'column_value' ), 10, 2 );
			add_filter( "views_edit-{$type}", array( __CLASS__, 'export_link' ) );
		}
	}

	/** The league this site belongs to. Used in the CSV export. */
	public static function league() {
		if ( defined( 'NLD_LEAGUE' ) ) {
			return (string) NLD_LEAGUE;
		}
		$set = (string) get_option( 'nld_league', '' );
		return '' !== $set ? $set : (string) NLD_Profile::get( 'name' );
	}

	/** URL base for event pages. Set on Event settings. */
	public static function event_slug() {
		// One-time carry-over: sites that had a slug on the League profile keep the same URL.
		if ( ! get_option( 'nld_slug_migrated' ) ) {
			$legacy = class_exists( 'NLD_Profile' ) ? trim( (string) NLD_Profile::get( 'event_page_slug' ), '/' ) : '';
			if ( '' !== $legacy ) {
				update_option( 'nld_event_slug', $legacy );
			}
			update_option( 'nld_slug_migrated', 1, false );
		}
		$raw      = trim( (string) get_option( 'nld_event_slug', 'events' ), '/' );
		$segments = array_filter( array_map( 'sanitize_title', explode( '/', $raw ) ) );
		return (string) apply_filters( 'nld_event_slug', $segments ? implode( '/', $segments ) : 'events' );
	}

	public static function sanitize_event_slug( $v ) {
		$segments = array_filter( array_map( 'sanitize_title', explode( '/', trim( (string) $v, " \t\n\r\0\x0B/" ) ) ) );
		return $segments ? implode( '/', $segments ) : 'events';
	}

	public static function register_types() {
		register_taxonomy(
			'nld_event_type',
			'nld_event',
			array(
				'labels'            => array(
					'name'          => 'Event categories',
					'singular_name' => 'Event category',
					'menu_name'     => 'Event categories',
					'add_new_item'  => 'Add event category',
					'edit_item'     => 'Edit event category',
					'search_items'  => 'Search event categories',
					'not_found'     => 'No event categories yet.',
					'all_items'     => 'All event categories',
				),
				'public'            => false,
				'show_ui'           => true,
				'show_in_menu'      => false, // added explicitly under Events menu in menu()
				'show_in_rest'      => false,
				'show_admin_column' => false,
				'hierarchical'      => false,
				'meta_box_cb'       => false, // chosen from the dropdown in Event details instead
				'rewrite'           => false,
			)
		);
		register_taxonomy(
			'nld_event_location',
			'nld_event',
			array(
				'labels'            => array(
					'name'          => 'Event locations',
					'singular_name' => 'Event location',
					'menu_name'     => 'Event locations',
					'add_new_item'  => 'Add event location',
					'edit_item'     => 'Edit event location',
					'search_items'  => 'Search event locations',
					'not_found'     => 'No event locations yet.',
					'all_items'     => 'All event locations',
				),
				'public'            => false,
				'show_ui'           => true,
				'show_in_menu'      => false, // added explicitly under Events menu in menu()
				'show_in_rest'      => false,
				'show_admin_column' => false,
				'hierarchical'      => false,
				'meta_box_cb'       => false,
				'rewrite'           => false,
			)
		);
		self::seed_types();
		foreach ( NLD_Fields::schema() as $type => $def ) {
			$is_event = 'nld_event' === $type;
			register_post_type(
				$type,
				array(
					'labels'              => array(
						'name' => $def['plural'], 'singular_name' => $def['singular'], 'add_new_item' => 'Add ' . $def['singular'], 'edit_item' => 'Edit ' . $def['singular'],
						'new_item' => 'New ' . $def['singular'], 'search_items' => 'Search ' . $def['plural'], 'not_found' => 'None yet.', 'all_items' => $def['plural'],
					),
					'public'              => $is_event, // only events can have front-end pages; they are switched on per event
					'publicly_queryable'  => $is_event,
					'has_archive'         => false,
					'rewrite'             => $is_event ? array( 'slug' => self::event_slug(), 'with_front' => false ) : false,
					'show_ui'             => true,
					'show_in_menu'        => $is_event ? self::MENU_EVENTS : self::MENU,
					'show_in_rest'        => false,
					'exclude_from_search' => true,
					'supports'            => '' !== $def['content'] ? array( 'title', 'editor' ) : array( 'title' ),
					'capability_type'     => 'post',
					'menu_icon'           => $def['icon'],
				)
			);
		}
		self::maybe_flush();
	}

	/** Starting list of event categories. Added once; after that the list is managed under Events > Event categories. */
	private static function seed_types() {
		if ( get_option( 'nld_types_seeded' ) ) {
			return;
		}
		$defaults = array( 'Adventure', 'GRiT', 'Racing', 'Retreats', 'TTC', 'Coach Training' );
		foreach ( (array) apply_filters( 'nld_default_event_types', $defaults ) as $name ) {
			if ( ! term_exists( $name, 'nld_event_type' ) ) {
				wp_insert_term( $name, 'nld_event_type' );
			}
		}
		update_option( 'nld_types_seeded', 1, false );
	}

	/** Rewrite rules are rebuilt after an update or a changed URL base. */
	private static function maybe_flush() {
		$key = NLD_VERSION . '|' . self::event_slug();
		if ( get_option( 'nld_rewrite_key' ) !== $key ) {
			flush_rewrite_rules( false );
			update_option( 'nld_rewrite_key', $key, false );
		}
	}

	public static function menu() {
		// Main League Data menu
		add_menu_page( 'League Data', 'League Data', 'edit_posts', self::MENU, array( __CLASS__, 'page' ), 'dashicons-database', 26 );
		add_submenu_page( self::MENU, 'Export and settings', 'Export & settings', 'edit_others_posts', self::MENU, array( __CLASS__, 'page' ) );

		// Top-level Events menu
		add_menu_page( 'Events', 'Events', 'edit_posts', self::MENU_EVENTS, null, 'dashicons-calendar-alt', 27 );
		add_submenu_page( self::MENU_EVENTS, 'All Events', 'All events', 'edit_posts', 'edit.php?post_type=nld_event' );
		add_submenu_page( self::MENU_EVENTS, 'Add New Event', 'Add new event', 'edit_posts', 'post-new.php?post_type=nld_event' );
		add_submenu_page( self::MENU_EVENTS, 'Event categories', 'Event categories', 'manage_categories', 'edit-tags.php?taxonomy=nld_event_type&post_type=nld_event' );
		add_submenu_page( self::MENU_EVENTS, 'Event locations', 'Event locations', 'manage_categories', 'edit-tags.php?taxonomy=nld_event_location&post_type=nld_event' );
		add_submenu_page( self::MENU_EVENTS, 'Event styling', 'Event settings', 'edit_posts', 'nld-event-styling', array( __CLASS__, 'styling_page' ) );
	}

	/** Order of the League Data submenu: content first, setup last. Anything not listed stays between the two groups. */
	public static function sort_menu() {
		global $submenu;
		if ( ! empty( $submenu[ self::MENU ] ) ) {
			$first = array( 'edit.php?post_type=nld_team', 'edit.php?post_type=nld_staff', 'edit.php?post_type=nld_sponsor' );
			$last  = array( 'nld-profile', self::MENU );
			$rank  = function ( $item ) use ( $first, $last ) {
				$i = array_search( $item[2], $first, true );
				if ( false !== $i ) {
					return $i;
				}
				$i = array_search( $item[2], $last, true );
				return false !== $i ? 100 + $i : 50;
			};
			$items = array_values( $submenu[ self::MENU ] );
			usort( $items, function ( $a, $b ) use ( $rank ) { return $rank( $a ) <=> $rank( $b ); } );
			$submenu[ self::MENU ] = $items; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		}

		if ( ! empty( $submenu[ self::MENU_EVENTS ] ) ) {
			$order = array(
				'edit.php?post_type=nld_event',
				'post-new.php?post_type=nld_event',
				'edit-tags.php?taxonomy=nld_event_type&post_type=nld_event',
				'edit-tags.php?taxonomy=nld_event_location&post_type=nld_event',
				'nld-event-styling',
			);
			$items = array_values( $submenu[ self::MENU_EVENTS ] );
			usort(
				$items,
				function ( $a, $b ) use ( $order ) {
					$ia = array_search( $a[2], $order, true );
					$ib = array_search( $b[2], $order, true );
					$ia = false === $ia ? 99 : $ia;
					$ib = false === $ib ? 99 : $ib;
					return $ia <=> $ib;
				}
			);
			$submenu[ self::MENU_EVENTS ] = $items; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		}
	}

	/** Keeps Events highlighted while editing events or event categories. */
	public static function parent_file( $parent ) {
		$screen = get_current_screen();
		if ( ! $screen ) {
			return $parent;
		}
		if ( 'nld_event_type' === $screen->taxonomy || 'nld_event_location' === $screen->taxonomy || 'nld_event' === $screen->post_type ) {
			return self::MENU_EVENTS;
		}
		return $parent;
	}

	public static function location_term_screen_tweaks() {
		$screen = get_current_screen();
		if ( ! $screen || 'nld_event_location' !== $screen->taxonomy ) {
			return;
		}
		?>
		<style>
			.taxonomy-nld_event_location .term-slug-wrap,
			.taxonomy-nld_event_location .column-slug { display: none; }
		</style>
		<script>
		(function () {
			var nameLabel = document.querySelector('label[for="tag-name"], label[for="name"]');
			if (nameLabel) { nameLabel.textContent = 'Venue Name'; }
			var nameDesc = document.querySelector('#tag-name ~ p, #name ~ p.description');
			if (nameDesc) { nameDesc.textContent = 'The venue name shown on event cards and event pages.'; }
			var descLabel = document.querySelector('label[for="tag-description"], label[for="description"]');
			if (descLabel) { descLabel.textContent = 'Location details (optional)'; }
			var descHelp = document.querySelector('#tag-description ~ p, #description ~ p.description');
			if (descHelp) { descHelp.textContent = 'Shown in small italic text under the map on the event page.'; }
		})();
		</script>
		<?php
	}

	public static function location_add_fields() {
	wp_nonce_field( 'nld_save_location_meta', 'nld_location_nonce' );
	?>
	<div class="form-field">
		<label for="nld-loc-address">Address</label>
		<input type="text" name="nld_loc[address]" id="nld-loc-address" value="" />
		<p>Street address or city/state for display and default directions.</p>
	</div>
	<div class="form-field">
		<label for="nld-loc-lat">Latitude (optional)</label>
		<input type="number" step="any" min="-90" max="90" name="nld_loc[latitude]" id="nld-loc-lat" value="" />
	</div>
	<div class="form-field">
		<label for="nld-loc-lng">Longitude (optional)</label>
		<input type="number" step="any" min="-180" max="180" name="nld_loc[longitude]" id="nld-loc-lng" value="" />
		<p>If set, the map pin and default Directions link use these coordinates instead of the typed address.</p>
	</div>
	<div class="form-field">
		<label for="nld-loc-directions">Custom directions link (optional)</label>
		<input type="url" name="nld_loc[directions_url]" id="nld-loc-directions" value="" placeholder="https://maps.google.com/..." />
		<p>Overrides both coordinates and address for the Directions button.</p>
	</div>
	<?php
}

public static function location_edit_fields( $term ) {
	wp_nonce_field( 'nld_save_location_meta', 'nld_location_nonce' );
	$address    = (string) get_term_meta( $term->term_id, '_nld_address', true );
	$lat        = (string) get_term_meta( $term->term_id, '_nld_latitude', true );
	$lng        = (string) get_term_meta( $term->term_id, '_nld_longitude', true );
	$directions = (string) get_term_meta( $term->term_id, '_nld_directions_url', true );
	?>
	<tr class="form-field">
		<th scope="row"><label for="nld-loc-address">Address</label></th>
		<td><input type="text" name="nld_loc[address]" id="nld-loc-address" value="<?php echo esc_attr( $address ); ?>" /></td>
	</tr>
	<tr class="form-field">
		<th scope="row"><label for="nld-loc-lat">Latitude (optional)</label></th>
		<td><input type="number" step="any" min="-90" max="90" name="nld_loc[latitude]" id="nld-loc-lat" value="<?php echo esc_attr( $lat ); ?>" /></td>
	</tr>
	<tr class="form-field">
		<th scope="row"><label for="nld-loc-lng">Longitude (optional)</label></th>
		<td>
			<input type="number" step="any" min="-180" max="180" name="nld_loc[longitude]" id="nld-loc-lng" value="<?php echo esc_attr( $lng ); ?>" />
			<p class="description">If set, the map pin and default Directions link use these coordinates instead of the typed address.</p>
		</td>
	</tr>
	<tr class="form-field">
		<th scope="row"><label for="nld-loc-directions">Custom directions link (optional)</label></th>
		<td>
			<input type="url" name="nld_loc[directions_url]" id="nld-loc-directions" value="<?php echo esc_attr( $directions ); ?>" placeholder="https://maps.google.com/..." />
			<p class="description">Overrides both coordinates and address for the Directions button.</p>
		</td>
	</tr>
	<?php
}

public static function save_location_meta( $term_id ) {
	if ( ! isset( $_POST['nld_location_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nld_location_nonce'] ) ), 'nld_save_location_meta' ) ) {
		return;
	}
	if ( ! current_user_can( 'manage_categories' ) || empty( $_POST['nld_loc'] ) || ! is_array( $_POST['nld_loc'] ) ) {
		return;
	}
	$raw = wp_unslash( $_POST['nld_loc'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput

	$fields = array(
		'address'        => sanitize_text_field( (string) ( $raw['address'] ?? '' ) ),
		'latitude'       => NLD_Util::clean_number( $raw['latitude'] ?? '', -90, 90 ),
		'longitude'      => NLD_Util::clean_number( $raw['longitude'] ?? '', -180, 180 ),
		'directions_url' => NLD_Util::clean_url( $raw['directions_url'] ?? '' ),
	);

	foreach ( $fields as $key => $val ) {
		if ( '' === $val ) {
			delete_term_meta( $term_id, '_nld_' . $key );
		} else {
			update_term_meta( $term_id, '_nld_' . $key, $val );
		}
	}
}

	/* ---------------------------------------------------------- settings + export page */

	public static function register_settings() {
		register_setting( 'nld_settings', 'nld_league', array( 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'nld_settings', 'nld_events_url', array( 'type' => 'string', 'sanitize_callback' => function ( $v ) { return NLD_Util::clean_url( $v ); } ) );

		register_setting(
			'nld_event_styling',
			'nld_event_styling',
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize_event_styling' ),
				'default'           => array(),
			)
		);

		register_setting( 'nld_event_styling', 'nld_event_slug', array(
			'type'              => 'string',
			'sanitize_callback' => array( __CLASS__, 'sanitize_event_slug' ),
			'default'           => 'events',
			) 
		);
	}

	public static function page() {
		if ( ! current_user_can( 'edit_others_posts' ) ) {
			wp_die( 'You do not have access to this page.' );
		}
		$schema = NLD_Fields::schema();
		echo '<div class="wrap"><h1>League Data</h1>';
		NLD_Import::notice();

		echo '<h2>Export to CSV</h2><p>Each file opens in Excel or Google Sheets and holds everything entered for that category, ready to import somewhere else later.</p><table class="widefat striped" style="max-width:680px"><tbody>';
		foreach ( $schema as $type => $def ) {
			$n = (int) wp_count_posts( $type )->publish + (int) wp_count_posts( $type )->draft;
			echo '<tr><td><strong>' . esc_html( $def['plural'] ) . '</strong></td><td>' . (int) $n . ' entries</td><td><a class="button" href="' . esc_url( NLD_Export::url( $type ) ) . '">Download CSV</a></td></tr>';
		}
		echo '</tbody></table>';

		NLD_Import::form();

		echo '<h2>Settings</h2><form method="post" action="options.php">';
		settings_fields( 'nld_settings' );
		echo '<table class="form-table"><tr><th scope="row"><label for="nld_league">League name</label></th><td>';
		if ( defined( 'NLD_LEAGUE' ) ) {
			echo '<input type="text" id="nld_league" class="regular-text" value="' . esc_attr( NLD_LEAGUE ) . '" disabled /> <em>(set in wp-config.php)</em>';
		} else {
			echo '<input type="text" id="nld_league" name="nld_league" class="regular-text" value="' . esc_attr( (string) get_option( 'nld_league', '' ) ) . '" placeholder="' . esc_attr( (string) NLD_Profile::get( 'name' ) ) . '" />';
		}
		echo '<p class="description">Added as a &ldquo;league&rdquo; column in every CSV, so files from different leagues can be combined later. Left blank, it uses the name from the <a href="' . esc_url( admin_url( 'admin.php?page=nld-profile' ) ) . '">League profile</a>.</p></td></tr>';
		echo '<tr><th scope="row">Plugin updates</th><td>' . ( '' !== NLD_GITHUB_REPO ? 'Checking <code>' . esc_html( NLD_GITHUB_REPO ) . '</code>. Use &ldquo;Check for updates&rdquo; on the Plugins page to look now.' : 'Not connected. Set <code>NLD_GITHUB_REPO</code> (see the top of <code>nica-league-data.php</code>) to get &ldquo;Update available&rdquo; notices.' ) . '</td></tr>';
		echo '<tr><th scope="row"><label for="nld_events_url">All events page</label></th><td><input type="text" id="nld_events_url" name="nld_events_url" class="regular-text" value="' . esc_attr( (string) get_option( 'nld_events_url', '' ) ) . '" placeholder="' . esc_attr( home_url( '/events/' ) ) . '" />'
			. '<p class="description">The page that holds <code>[league-events]</code>. An &ldquo;All events&rdquo; link back to it shows on event pages. Leave blank for no link.</p></td></tr></table>';
		submit_button();
		echo '</form>';

		echo '<h2>Shortcodes</h2><table class="widefat striped" style="max-width:680px"><tbody>';
		foreach ( array(
			'[league_name]'      => 'Profile tokens (name, state, season, email, logos...). Full list on League profile.',
			'[league-events]'    => 'Event cards with type buttons. Options: show="upcoming|past|all", type="Race", limit="6", columns="2", filter="no".',
			'[event-results]'    => 'Results & Photos page with a year dropdown. Fills itself from the Events entries.',
			'[league-teams]'     => 'Map with pins (click for details) and a team list beside it.',
			'[league-staff]'     => 'Staff photos; click one for the bio.',
			'[league-sponsors]'  => 'Sponsor logos that rotate by themselves.',
		) as $code => $what ) {
			echo '<tr><td><code>' . esc_html( $code ) . '</code></td><td>' . esc_html( $what ) . '</td></tr>';
		}
		echo '</tbody></table></div>';
	}

	public static function export_link( $views ) {
		$type  = str_replace( 'views_edit-', '', current_filter() );
		$views['nld_export'] = '<a href="' . esc_url( NLD_Export::url( $type ) ) . '">Export CSV</a>';
		return $views;
	}

	/* ---------------------------------------------------------- edit screen */

	public static function meta_boxes() {
		foreach ( NLD_Fields::schema() as $type => $def ) {
			add_meta_box( 'nld_details', $def['singular'] . ' details', array( 'NLD_Fields', 'render_box' ), $type, 'normal', 'high' );
		}
	}

	public static function save( $post_id, $post ) {
		$schema = NLD_Fields::schema();
		if ( ! isset( $schema[ $post->post_type ] ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		if ( ! isset( $_POST['nld_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nld_nonce'] ) ), 'nld_save_' . $post->post_type ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$input = isset( $_POST['nld'] ) && is_array( $_POST['nld'] ) ? $_POST['nld'] : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		NLD_Fields::save( $post_id, $post->post_type, $input );

		// Re-sync slug after meta save so start_date changes always reflect in post_name.
		if ( 'nld_event' === $post->post_type && ! in_array( $post->post_status, array( 'auto-draft', 'trash' ), true ) ) {
			remove_action( 'save_post', array( __CLASS__, 'save' ), 10 );
			wp_update_post( array( 'ID' => $post_id ) );
			add_action( 'save_post', array( __CLASS__, 'save' ), 10, 2 );
		}
	}

	/** Automatically prefixes nld_event slugs with the event's start_date year (e.g., 2026-race-name). */
	public static function prefix_event_slug( $data, $postarr ) {
		if ( 'nld_event' !== ( $data['post_type'] ?? '' ) ) {
			return $data;
		}
		if ( in_array( $data['post_status'] ?? '', array( 'auto-draft', 'trash', 'inherit' ), true ) ) {
			return $data;
		}

		$post_id = isset( $postarr['ID'] ) ? (int) $postarr['ID'] : 0;

		// 1. Resolve start_date from submitted form input first, then saved meta.
		$start_date = '';
		if (
			isset( $_POST['nld_nonce'], $_POST['nld']['start_date'] ) && // phpcs:ignore WordPress.Security.NonceVerification.Missing
			wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nld_nonce'] ) ), 'nld_save_nld_event' ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		) {
			$start_date = sanitize_text_field( wp_unslash( (string) $_POST['nld']['start_date'] ) );
		} elseif ( $post_id > 0 ) {
			$start_date = (string) get_post_meta( $post_id, NLD_Fields::META . 'start_date', true );
		}

		// 2. Extract 4-digit year from start_date (expects YYYY-MM-DD or any parseable date), or fall back to post_date.
		$year = '';
		if ( preg_match( '/\b(20\d{2})\b/', $start_date, $m ) ) {
			$year = $m[1];
		} elseif ( ! empty( $data['post_date'] ) && preg_match( '/^(20\d{2})-/', (string) $data['post_date'], $m ) ) {
			$year = $m[1];
		}

		if ( '' === $year ) {
			return $data;
		}

		// 3. Build base slug from post_name (if manually edited) or post_title, stripping any prior YYYY- prefix.
		$raw_slug = ! empty( $data['post_name'] ) ? (string) $data['post_name'] : sanitize_title( (string) ( $data['post_title'] ?? '' ) );
		$base     = (string) preg_replace( '/^\d{4}-/', '', $raw_slug );
		$base     = sanitize_title( $base );

		if ( '' === $base ) {
			return $data;
		}

		$desired = $year . '-' . $base;
		$data['post_name'] = wp_unique_post_slug(
			$desired,
			$post_id,
			$data['post_status'],
			$data['post_type'],
			(int) ( $data['post_parent'] ?? 0 )
		);

		return $data;
	}

	/** The three event colors a director can change: key => [ label, description, default hex ]. */
	public static function event_styling_fields() {
		$primary = (string) NLD_Profile::get( 'primary_color' ) ?: '#426da9';
		return array(
			'accent' => array( 'Accent color', 'Badges, race labels, timeline dots and the grid card top edge. Default: your primary league color.', $primary ),
			'btn_bg' => array( 'Button color', 'All buttons: the filled View Details button and the outlined ones. Default: same as the accent color.', $primary ),
			'card'   => array( 'Card background', 'Timeline and Grid cards. Default: white. Text and outlines adjust on their own.', '#ffffff' ),
			'dark'   => array( 'Dark card color', 'Bars cards. Text on top turns white or black on its own. Default: a deep shade of your league color.', NLD_Display::mix_hex( $primary, '#0b1020', 0.42 ) ),
			'hero'   => array( 'Event page header', 'The colored band at the top of a single event page. Default: same as the dark card color.', NLD_Display::mix_hex( $primary, '#0b1020', 0.42 ) ),
		);
	}

	/** Preset color choices: League tokens + basic neutrals + NICA brand palette. */
	public static function event_color_presets() {
		$league = NLD_Profile::colors();
		$presets = array(
			'League' => array(
				'primary'   => array( 'Primary', $league['primary'] ?? '#426da9' ),
				'secondary' => array( 'Secondary', $league['secondary'] ?? '#395382' ),
				'tertiary'  => array( 'Tertiary', $league['tertiary'] ?? '#ed9b33' ),
			),
			'Neutrals' => array(
				'#14181f' => array( 'Black', '#14181f' ),
				'#ffffff' => array( 'White', '#ffffff' ),
				'#e3e6eb' => array( 'Soft Grey', '#e3e6eb' ),
			),
			'NICA Palette' => NLD_Profile::palette(),
		);
		return $presets;
	}

	public static function sanitize_event_styling( $input ) {
		$input   = is_array( $input ) ? $input : array();
		$palette = NLD_Profile::palette();
		$tokens  = array( 'primary', 'secondary', 'tertiary' );
		$out     = array();

		$layout = isset( $input['layout'] ) ? sanitize_key( (string) $input['layout'] ) : '';
		$out['layout'] = isset( NLD_Display::event_layouts()[ $layout ] ) ? $layout : 'bars';

		foreach ( array_keys( self::event_styling_fields() ) as $key ) {
			$raw = isset( $input[ $key ] ) ? trim( sanitize_text_field( wp_unslash( (string) $input[ $key ] ) ) ) : '';
			if ( '' === $raw ) {
				continue;
			}
			if ( in_array( $raw, $tokens, true ) || isset( $palette[ $raw ] ) ) {
				$out[ $key ] = $raw;
				continue;
			}
			if ( '#' !== $raw[0] && preg_match( '/^[0-9a-fA-F]{3,8}$/', $raw ) ) {
				$raw = '#' . $raw;
			}
			$hex = sanitize_hex_color( $raw );
			if ( $hex ) {
				$out[ $key ] = $hex;
			}
		}
		return $out;
	}

	/* ---------------------------------------------------------- "new: layouts" notice */

	public static function dismiss_layout_notice() {
		if ( empty( $_GET['nld_dismiss_layout'] ) || ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		if ( isset( $_GET['_wpnonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'nld_dismiss_layout' ) ) {
			update_user_meta( get_current_user_id(), 'nld_layout_notice', '1' );
		}
		wp_safe_redirect( remove_query_arg( array( 'nld_dismiss_layout', '_wpnonce' ) ) );
		exit;
	}

	/** One-time heads-up on the dashboard and the Events screens, so directors find the layout choice. */
	public static function layout_notice() {
		if ( ! current_user_can( 'edit_posts' ) || get_user_meta( get_current_user_id(), 'nld_layout_notice', true ) ) {
			return;
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || false !== strpos( (string) $screen->id, 'nld-event-styling' ) ) {
			return;
		}
		$here = 'dashboard' === $screen->id || 'nld_event' === $screen->post_type || false !== strpos( (string) $screen->id, 'nld' );
		if ( ! $here ) {
			return;
		}
		$go      = menu_page_url( 'nld-event-styling', false );
		$dismiss = wp_nonce_url( add_query_arg( 'nld_dismiss_layout', '1' ), 'nld_dismiss_layout' );
		echo '<div class="notice notice-info"><p><strong>New: choose how your events list looks.</strong> Pick <em>Bars</em>, <em>Timeline</em> or <em>Grid</em> and set your colors under <a href="' . esc_url( $go ) . '">Events &rarr; Event settings</a>. '
			. '<a href="' . esc_url( $go ) . '" class="button button-primary" style="margin-left:8px">Choose a layout</a> '
			. '<a href="' . esc_url( $dismiss ) . '" style="margin-left:8px">Dismiss</a></p></div>';
	}

	public static function styling_page() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( 'You do not have access to this page.' );
		}
		update_user_meta( get_current_user_id(), 'nld_layout_notice', '1' ); // they found it
		$o       = NLD_Display::event_options();
		$vals    = array( 'accent' => $o['accent'], 'btn_bg' => $o['btn'], 'dark' => $o['dark'], 'hero' => $o['hero'], 'card' => $o['card'] );
		$fields  = self::event_styling_fields();
		$presets = self::event_color_presets();
		$layouts = NLD_Display::event_layouts();
		$primary = (string) NLD_Profile::get( 'primary_color' ) ?: '#426da9';

		$thumbs = array(
			'bars'     => '<svg viewBox="0 0 120 80" aria-hidden="true"><rect x="4" y="5" width="112" height="22" rx="4" fill="#3c434a"/><rect x="10" y="11" width="44" height="4" rx="2" fill="#fff"/><rect x="10" y="18" width="70" height="3" rx="1.5" fill="#fff" opacity=".6"/><rect x="4" y="30" width="112" height="22" rx="4" fill="#3c434a"/><rect x="10" y="36" width="36" height="4" rx="2" fill="#fff"/><rect x="10" y="43" width="60" height="3" rx="1.5" fill="#fff" opacity=".6"/><rect x="4" y="55" width="112" height="22" rx="4" fill="#3c434a"/><rect x="10" y="61" width="50" height="4" rx="2" fill="#fff"/><rect x="10" y="68" width="64" height="3" rx="1.5" fill="#fff" opacity=".6"/></svg>',
			'timeline' => '<svg viewBox="0 0 120 80" aria-hidden="true"><line x1="30" y1="6" x2="30" y2="76" stroke="#c3c4c7" stroke-width="2"/><circle cx="30" cy="16" r="4" fill="#3c434a"/><circle cx="30" cy="40" r="4" fill="#3c434a"/><circle cx="30" cy="64" r="4" fill="#3c434a"/><rect x="6" y="11" width="16" height="6" rx="2" fill="#8c8f94"/><rect x="6" y="35" width="16" height="6" rx="2" fill="#8c8f94"/><rect x="6" y="59" width="16" height="6" rx="2" fill="#8c8f94"/><rect x="40" y="6" width="76" height="20" rx="4" fill="#fff" stroke="#c3c4c7"/><rect x="40" y="30" width="76" height="20" rx="4" fill="#fff" stroke="#c3c4c7"/><rect x="40" y="54" width="76" height="20" rx="4" fill="#fff" stroke="#c3c4c7"/></svg>',
			'grid'     => '<svg viewBox="0 0 120 80" aria-hidden="true"><rect x="4" y="5" width="54" height="34" rx="4" fill="#fff" stroke="#c3c4c7"/><rect x="62" y="5" width="54" height="34" rx="4" fill="#fff" stroke="#c3c4c7"/><rect x="4" y="43" width="54" height="34" rx="4" fill="#fff" stroke="#c3c4c7"/><rect x="62" y="43" width="54" height="34" rx="4" fill="#fff" stroke="#c3c4c7"/><rect x="10" y="12" width="28" height="4" rx="2" fill="#8c8f94"/><rect x="68" y="12" width="28" height="4" rx="2" fill="#8c8f94"/><rect x="10" y="50" width="28" height="4" rx="2" fill="#8c8f94"/><rect x="68" y="50" width="28" height="4" rx="2" fill="#8c8f94"/></svg>',
		);
		?>
		<div class="wrap">
			<h1>Event settings</h1>
			<p>Choose how <code>[league-events]</code> looks, then set your colors. Everything else (text colors, borders) is worked out for you.</p>

			<div class="nld-ev-layout">
				<form method="post" action="options.php" class="nld-ev-form">
					<?php settings_fields( 'nld_event_styling' ); ?>

					<section class="nld-ev-sec">
						<h2>Layout</h2>
						<p>Applies to every events list on this site.</p>
						<fieldset class="nld-ev-lays">
							<legend class="screen-reader-text">Event layout</legend>
							<?php foreach ( $layouts as $key => list( $name, $desc ) ) : ?>
								<label class="nld-ev-lay">
									<input type="radio" name="nld_event_styling[layout]" value="<?php echo esc_attr( $key ); ?>"<?php checked( $o['layout'], $key ); ?> />
									<span class="nld-ev-lay__thumb"><?php echo $thumbs[ $key ]; // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
									<strong><?php echo esc_html( $name ); ?><?php echo 'bars' === $key ? ' <em class="nld-ev-lay__tag">Recommended</em>' : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?></strong>
									<small><?php echo esc_html( $desc ); ?></small>
								</label>
							<?php endforeach; ?>
						</fieldset>
						<p class="nld-ev-tip"><strong>Need a different layout on one page?</strong> Add it to the shortcode: <code>[league-events layout="bars"]</code>, <code>[league-events layout="timeline"]</code> or <code>[league-events layout="grid" columns="2"]</code>. Shortcodes that already use <code>columns="2"</code> or <code>"3"</code> keep the Grid.</p>
					</section>

					<section class="nld-ev-sec">
						<h2>Event page URL</h2>
						<p>The address individual event pages live at. Only events with &ldquo;Give this event its own page&rdquo; checked get a page.</p>
						<p>
							<code><?php echo esc_html( home_url( '/' ) ); ?></code><input type="text" id="nld_event_slug" name="nld_event_slug" class="regular-text" style="width:160px" value="<?php echo esc_attr( self::event_slug() ); ?>" /><code>/event-name/</code>
						</p>
						<p class="description">Changing this changes every event link, so update any menus or links that point to old event pages.</p>
					</section>

					<section class="nld-ev-sec">
						<h2>Colors</h2>
						<p>Leave a color on <strong>Default</strong> to use your league colors.</p>
						<div class="nld-ev-colors">
						<?php
						foreach ( $fields as $key => list( $label, $desc, $fallback ) ) :
							$val     = (string) ( $vals[ $key ] ?? '' );
							$hex_val = NLD_Display::token_to_hex( $val ) ?: $fallback;
							?>
							<div class="nld-ev-card">
								<label class="nld-ev-card__label" for="nld-ev-val-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label>
								<div class="nld-ev-control" data-key="<?php echo esc_attr( $key ); ?>" data-default="<?php echo esc_attr( $fallback ); ?>">
									<input type="hidden" class="nld-ev-value" id="nld-ev-val-<?php echo esc_attr( $key ); ?>" name="nld_event_styling[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $val ); ?>" />

									<div class="nld-ev-swatches" role="group" aria-label="<?php echo esc_attr( $label ); ?> presets">
										<button type="button" class="nld-ev-swatch nld-ev-swatch--default<?php echo '' === $val ? ' is-selected' : ''; ?>" data-token="" data-color="<?php echo esc_attr( $fallback ); ?>" title="Default">Default</button>
										<?php foreach ( $presets as $group_name => $items ) : ?>
											<span class="nld-ev-swatch-sep" aria-hidden="true"></span>
											<?php foreach ( $items as $token => list( $swatch_label, $swatch_hex ) ) : ?>
												<button type="button"
													class="nld-ev-swatch<?php echo $val === (string) $token ? ' is-selected' : ''; ?>"
													data-token="<?php echo esc_attr( (string) $token ); ?>"
													data-color="<?php echo esc_attr( $swatch_hex ); ?>"
													title="<?php echo esc_attr( $group_name . ': ' . $swatch_label . ' (' . $swatch_hex . ')' ); ?>"
													style="--swatch:<?php echo esc_attr( $swatch_hex ); ?>">
													<span class="screen-reader-text"><?php echo esc_html( $swatch_label ); ?></span>
												</button>
											<?php endforeach; ?>
										<?php endforeach; ?>
									</div>

									<div class="nld-ev-custom">
										<input type="text" class="nld-ev-color" value="<?php echo esc_attr( $hex_val ); ?>" data-default-color="<?php echo esc_attr( $fallback ); ?>" />
										<span class="nld-ev-active-label"></span>
									</div>
								</div>
								<p class="description"><?php echo esc_html( $desc ); ?></p>
							</div>
						<?php endforeach; ?>
						</div>
					</section>

					<p class="submit" style="display:flex;gap:10px;align-items:center;">
						<?php submit_button( 'Save event settings', 'primary', 'submit', false ); ?>
						<button type="button" class="button" id="nld-ev-reset-all">Reset all to defaults</button>
					</p>
				</form>

				<aside class="nld-ev-preview-col" aria-label="Live preview">
					<div class="nld-ev-preview-sticky">
						<h2 style="margin-top:0;">Live preview</h2>
						<style id="nld-ev-preview-css">#nld-ev-preview,#nld-ev-preview .nld-card{<?php echo wp_strip_all_tags( NLD_Display::event_theme_vars( $o ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>}</style>
						<div id="nld-ev-preview" class="nld-events-wrap nld-single" data-primary="<?php echo esc_attr( $primary ); ?>">
							<div class="nld-hero" style="--nld-header-offset:16px;border-radius:12px;overflow:hidden;margin-bottom:20px;">
								<div class="nld-hero__inner" style="padding:20px 22px;">
									<span class="nld-badge nld-badge--hero">Race</span>
									<div class="nld-hero__title" style="font-size:1.4rem;margin-bottom:6px;">Single event page header</div>
									<div class="nld-hero__meta" style="font-size:0.95rem;">August 15 · Trailhead Park</div>
								</div>
							</div>
							<?php echo NLD_Display::sample_markup(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						</div>
					</div>
				</aside>
			</div>
		</div>
		<?php
	}

	public static function assets( $hook ) {
		$screen = get_current_screen();
		if ( ! $screen ) {
			return;
		}
		$is_nld_cpt    = isset( NLD_Fields::schema()[ $screen->post_type ] );
		$is_styling_pg = ( false !== strpos( (string) $screen->id, 'nld-event-styling' ) );
		if ( ! $is_nld_cpt && ! $is_styling_pg ) {
			return;
		}
		if ( $is_nld_cpt && in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			wp_enqueue_media();
			wp_enqueue_script( 'nld-admin', NLD_URL . 'assets/admin.js', array(), NLD_VERSION, true );
		}
		wp_enqueue_style( 'nld-admin', NLD_URL . 'assets/admin.css', array(), NLD_VERSION );

		if ( $is_styling_pg ) {
			wp_enqueue_style( 'wp-color-picker' );
			wp_enqueue_style( 'nld-display', NLD_URL . 'assets/display.css', array(), NLD_VERSION );
			wp_enqueue_script( 'wp-color-picker' );

			$css = '
				.nld-ev-layout{display:grid;grid-template-columns:minmax(0,1.5fr) minmax(340px,1fr);gap:24px;align-items:start;margin-top:16px}
				@media(max-width:1180px){.nld-ev-layout{grid-template-columns:1fr}}
				.nld-ev-sec{background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:16px 18px;margin-bottom:16px}
				.nld-ev-sec h2{margin:0 0 4px;font-size:15px}
				.nld-ev-sec>p{margin:0 0 12px;color:#50575e}
				.nld-ev-lays{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;border:0;padding:0;margin:0}
				@media(max-width:782px){.nld-ev-lays{grid-template-columns:1fr}}
				.nld-ev-lay{position:relative;display:flex;flex-direction:column;gap:6px;border:2px solid #dcdcde;border-radius:10px;padding:10px;cursor:pointer;background:#fff}
				.nld-ev-lay input{position:absolute;opacity:0;pointer-events:none}
				.nld-ev-lay:hover{border-color:#8c8f94}
				.nld-ev-lay:has(input:checked){border-color:#2271b1;box-shadow:0 0 0 1px #2271b1}
				.nld-ev-lay:has(input:focus-visible){outline:2px solid #2271b1;outline-offset:2px}
				.nld-ev-lay__thumb{display:block;background:#f6f7f7;border-radius:6px;padding:6px}
				.nld-ev-lay__thumb svg{display:block;width:100%;height:auto}
				.nld-ev-lay strong{font-size:14px}
				.nld-ev-lay small{color:#50575e;font-size:12px;line-height:1.4}
				.nld-ev-lay__tag{font-style:normal;font-size:10px;font-weight:600;background:#2271b1;color:#fff;border-radius:999px;padding:2px 7px;margin-left:4px;vertical-align:1px}
				.nld-ev-sec .nld-ev-tip{margin:12px 0 0;padding:10px 12px;background:#f6f7f7;border-radius:6px;font-size:12px;line-height:1.5}
				.nld-ev-colors{display:grid;gap:12px}
				.nld-ev-card{background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:14px 16px}
				.nld-ev-card__label{display:block;font-weight:600;font-size:13px;color:#1d2327;margin-bottom:8px}
				.nld-ev-preview-sticky{position:sticky;top:46px;background:#f6f7f7;border:1px solid #dcdcde;border-radius:10px;padding:18px}
				.nld-ev-swatches{display:flex;flex-wrap:wrap;align-items:center;gap:6px;margin-bottom:8px}
				.nld-ev-swatch-sep{width:1px;height:18px;background:#dcdcde;margin:0 2px}
				.nld-ev-swatch{width:22px;height:22px;border-radius:50%;border:1px solid rgba(0,0,0,.25);background:var(--swatch);cursor:pointer;padding:0;transition:transform .12s,box-shadow .12s}
				.nld-ev-swatch:hover{transform:scale(1.12)}
				.nld-ev-swatch.is-selected{box-shadow:0 0 0 2px #fff,0 0 0 3.5px #2271b1;transform:scale(1.1)}
				.nld-ev-swatch--default{width:auto;height:22px;border-radius:999px;padding:0 9px;background:#fff;color:#1d2327;font-size:11px;font-weight:600}
				.nld-ev-custom{display:flex;flex-wrap:wrap;align-items:center;gap:8px}
				.nld-ev-custom .wp-picker-container{display:inline-flex;flex-wrap:wrap;align-items:center;gap:6px}
				.nld-ev-active-label{font-size:11px;color:#50575e}
				.nld-ev-card .description{margin:8px 0 0;font-size:11px}
				#nld-ev-preview .nld-events{pointer-events:none}
			';
			wp_add_inline_style( 'nld-admin', $css );
$js = <<<'JS'
jQuery(function($){
	var $pv = $('#nld-ev-preview'), $style = $('#nld-ev-preview-css');
	var primary = String($pv.data('primary') || '#426da9');
	var cur = {accent: '', btn_bg: '', dark: '', hero: '', card: ''};   // hex of what is picked, '' = default
	var syncing = false;

	function rgb(h){ h = h.replace('#',''); if (h.length === 3) { h = h.replace(/(.)/g, '$1$1'); } return [0,2,4].map(function(i){ return parseInt(h.substr(i,2),16); }); }
	function lum(h){ var c = rgb(h).map(function(v){ v /= 255; return v <= 0.03928 ? v/12.92 : Math.pow((v+0.055)/1.055, 2.4); }); return 0.2126*c[0] + 0.7152*c[1] + 0.0722*c[2]; }
	function textOn(h){ var l = lum(h); return (1.05/(l+0.05)) >= ((l+0.05)/0.059) ? '#ffffff' : '#14181f'; }

	function ratio(a, b){ var la = lum(a), lb = lum(b); return (Math.max(la, lb) + 0.05) / (Math.min(la, lb) + 0.05); }
	function mix(a, b, t){ var x = rgb(a), y = rgb(b); return '#' + [0,1,2].map(function(i){ var v = Math.round(x[i]*t + y[i]*(1-t)); return ('0'+v.toString(16)).slice(-2); }).join(''); }

	// Same rules as NLD_Display::event_theme_vars() in PHP.
	function render(){
		var acc = cur.accent, btn = cur.btn_bg || acc, d = '';
		var accHex = acc || primary, btnHex = cur.btn_bg || accHex;
		if (acc) { d += '--nld-accent:'+acc+';--nld-event-badge-bg:'+acc+';'; }
		d += '--nld-event-badge-text:'+textOn(accHex)+';';
		if (btn) { d += '--nld-event-btn-bg:'+btn+';--nld-event-btn-outline:'+btn+';'; }
		d += '--nld-event-btn-text:'+textOn(btnHex)+';';
		if (cur.dark) {
			d += '--nld-dark:'+cur.dark+';--nld-on-dark:'+textOn(cur.dark)+';';
		}
		if (cur.card) {
			var ct = textOn(cur.card), line = (btnHex && ratio(btnHex, cur.card) >= 3) ? btnHex : ct;
			d += '--nld-event-card-bg:'+cur.card+';--nld-event-card-text:'+ct+';--nld-event-card-border:'+mix(ct, cur.card, 0.16)+';--nld-event-card-line:'+line+';';
			if (btnHex && ratio(btnHex, cur.card) >= 3) { d += '--nld-event-card-solid:'+btnHex+';--nld-event-card-solid-text:'+textOn(btnHex)+';'; }
			else { d += '--nld-event-card-solid:'+ct+';--nld-event-card-solid-text:'+cur.card+';'; }
		}
		if (cur.hero) {
			d += '--nld-event-hero-bg:'+cur.hero+';--nld-event-hero-text:'+textOn(cur.hero)+';';
		} else if (cur.dark) {
			d += '--nld-event-hero-bg:'+cur.dark+';--nld-event-hero-text:'+textOn(cur.dark)+';';
		} else if (acc) {
			d += '--nld-event-hero-bg:'+acc+';--nld-event-hero-text:'+textOn(acc)+';';
		} else {
			d += '--nld-event-hero-text:'+textOn(primary)+';';
		}
		$style.text('#nld-ev-preview,#nld-ev-preview .nld-card{'+d+'}');
	}

	function syncControl($ctrl, rawVal, hex, labelText){
		$ctrl.find('.nld-ev-value').val(rawVal);
		$ctrl.find('.nld-ev-swatch').removeClass('is-selected').filter(function(){
			return String($(this).data('token')) === String(rawVal);
		}).addClass('is-selected');
		$ctrl.find('.nld-ev-active-label').text(labelText || rawVal || 'Default');
		cur[$ctrl.data('key')] = rawVal === '' ? '' : hex;
		render();
	}

	$('.nld-ev-control').each(function(){
		var $ctrl = $(this), $input = $ctrl.find('.nld-ev-color');
		var initVal = String($ctrl.find('.nld-ev-value').val() || '');
		var $b = $ctrl.find('.nld-ev-swatch').filter(function(){ return String($(this).data('token')) === initVal; });
		var initHex = initVal === '' ? '' : ($b.length ? String($b.data('color')) : initVal);
		cur[$ctrl.data('key')] = initHex;
		$ctrl.find('.nld-ev-active-label').text(initVal === '' ? 'Default' : ($b.length ? ($b.attr('title') || initVal) : 'Custom (' + initVal + ')'));

		$input.wpColorPicker({
			change: function(e, ui){
				if (syncing) { return; }
				var hex = ui && ui.color ? ui.color.toString() : $input.val();
				syncControl($ctrl, hex, hex, 'Custom (' + hex + ')');
			},
			clear: function(){
				if (syncing) { return; }
				syncControl($ctrl, '', '', 'Default');
			}
		});
		$ctrl.on('click', '.nld-ev-swatch', function(){
			var $s = $(this), token = String($s.data('token')), hex = String($s.data('color'));
			syncing = true; $input.wpColorPicker('color', hex); syncing = false;
			syncControl($ctrl, token, hex, token === '' ? 'Default' : ($s.attr('title') || token));
		});
	});

	function showLayout(){
		var v = $('input[name="nld_event_styling[layout]"]:checked').val() || 'bars';
		$pv.find('.nld-ev-sample').each(function(){ this.hidden = ($(this).data('layout') !== v); });
	}
	$('input[name="nld_event_styling[layout]"]').on('change', showLayout);

	$('#nld-ev-reset-all').on('click', function(){
		$('input[name="nld_event_styling[layout]"][value="bars"]').prop('checked', true);
		showLayout();
		$('.nld-ev-control').each(function(){
			var $ctrl = $(this);
			syncing = true; $ctrl.find('.nld-ev-color').wpColorPicker('color', $ctrl.data('default')); syncing = false;
			syncControl($ctrl, '', '', 'Default');
		});
	});

	showLayout();
	render();
});
JS;

			wp_add_inline_script( 'wp-color-picker', $js );
		}
	}

	public static function title_placeholder( $text, $post ) {
		$schema = NLD_Fields::schema();
		if ( isset( $schema[ $post->post_type ] ) ) {
			$names = array( 'nld_team' => 'Team name', 'nld_staff' => 'Name', 'nld_sponsor' => 'Sponsor name', 'nld_event' => 'Event name' );
			return isset( $names[ $post->post_type ] ) ? $names[ $post->post_type ] : $text;
		}
		return $text;
	}

	/* ---------------------------------------------------------- lists */

	public static function default_order( $q ) {
		if ( ! is_admin() || ! $q->is_main_query() || $q->get( 'orderby' ) ) {
			return;
		}
		$type = $q->get( 'post_type' );
		if ( 'nld_event' === $type ) {
			$q->set( 'meta_key', NLD_Fields::META . 'start_date' ); // phpcs:ignore WordPress.DB.SlowDBQuery
			$q->set( 'orderby', 'meta_value' );
			$q->set( 'order', 'DESC' );
		}
	}

	private static function column_defs( $type ) {
		$defs = array(
			'nld_team'    => array( 'city' => 'City', 'season' => 'Season', 'sort' => 'Order' ),
			'nld_staff'   => array( 'title' => 'Title', 'email' => 'Email', 'sort' => 'Order' ),
			'nld_sponsor' => array( 'tier' => 'Tier', 'sort' => 'Order' ),
			'nld_event'   => array( 'start_date' => 'Starts', 'event_type' => 'Category', 'has_page' => 'Page', 'results' => 'Results', 'photos' => 'Photos' ),
		);
		return isset( $defs[ $type ] ) ? $defs[ $type ] : array();
	}

	public static function columns( $cols ) {
		$type = str_replace( array( 'manage_', '_posts_columns' ), '', current_filter() );
		$out  = array( 'cb' => isset( $cols['cb'] ) ? $cols['cb'] : '', 'title' => 'Name' );
		foreach ( self::column_defs( $type ) as $k => $label ) {
			$out[ 'nld_' . $k ] = $label;
		}
		$out['date'] = isset( $cols['date'] ) ? $cols['date'] : 'Date';
		return $out;
	}

	public static function column_value( $col, $post_id ) {
		if ( 0 !== strpos( $col, 'nld_' ) ) {
			return;
		}
		$key = substr( $col, 4 );
		if ( 'event_type' === $key ) {
			$t = wp_get_object_terms( $post_id, 'nld_event_type', array( 'fields' => 'names', 'number' => 1 ) );
			echo esc_html( is_wp_error( $t ) || ! $t ? '' : $t[0] );
			return;
		}
		$v = get_post_meta( $post_id, NLD_Fields::META . $key, true );
		if ( 'has_page' === $key ) {
			echo '1' === (string) $v ? '<span title="Has its own page">&#10003;</span>' : '&mdash;';
		} elseif ( is_array( $v ) ) {
			echo (int) count( $v );
		} else {
			echo esc_html( (string) $v );
		}
	}
}