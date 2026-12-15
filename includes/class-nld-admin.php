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

	/** URL base for event pages: /events/event-title/. Set under League Data > Export & settings, or with the nld_event_slug filter. */
	public static function event_slug() {
		$slug = sanitize_title( (string) get_option( 'nld_event_slug', 'events' ) );
		return sanitize_title( (string) apply_filters( 'nld_event_slug', '' !== $slug ? $slug : 'events' ) );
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
		foreach ( (array) apply_filters( 'nld_default_event_types', array( 'Race', 'Camp', 'Clinic', 'Group Ride', 'Coach Training', 'Team Event', 'Volunteer Day', 'Meeting', 'Other' ) ) as $name ) {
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
			if (descHelp) { descHelp.textContent = 'Shown in small italic text under the map on the event page (prefixed with "Location details:").'; }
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
		register_setting( 'nld_settings', 'nld_event_slug', array( 'type' => 'string', 'sanitize_callback' => function ( $v ) { $v = sanitize_title( (string) $v ); return '' === $v ? 'events' : $v; } ) );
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
	}

	public static function sanitize_event_styling( $input ) {
		$input = is_array( $input ) ? $input : array();
		$keys  = array( 'accent_color', 'sticker_bg', 'sticker_text', 'button_bg', 'button_text' );
		$out   = array();
		foreach ( $keys as $key ) {
			$raw         = isset( $input[ $key ] ) ? sanitize_text_field( wp_unslash( (string) $input[ $key ] ) ) : '';
			$hex         = '' !== $raw ? sanitize_hex_color( $raw ) : '';
			$out[ $key ] = $hex ? $hex : '';
		}
		return $out;
	}

	public static function styling_page() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( 'You do not have access to this page.' );
		}
		$opts = get_option( 'nld_event_styling', array() );
		$opts = is_array( $opts ) ? $opts : array();
		$rows = array(
			'accent_color' => array( 'Accent color', 'Primary highlight color for event pages and accents.' ),
			'sticker_bg'   => array( 'Theme sticker background', 'Background color for event theme stickers/badges.' ),
			'sticker_text' => array( 'Theme sticker text', 'Text color for event theme stickers/badges.' ),
			'button_bg'    => array( 'Event button background', 'Background color for event action buttons.' ),
			'button_text'  => array( 'Event button text', 'Text color for event action buttons.' ),
		);
		echo '<div class="wrap"><h1>Event styling</h1><form method="post" action="options.php">';
		settings_fields( 'nld_event_styling' );
		echo '<table class="form-table"><tbody>';
		foreach ( $rows as $key => list( $label, $desc ) ) {
			$val = isset( $opts[ $key ] ) ? (string) $opts[ $key ] : '';
			echo '<tr><th scope="row"><label for="nld-ev-' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label></th><td>';
			echo '<input type="text" id="nld-ev-' . esc_attr( $key ) . '" name="nld_event_styling[' . esc_attr( $key ) . ']" class="nld-ev-color" value="' . esc_attr( $val ) . '" />';
			echo '<p class="description">' . esc_html( $desc ) . '</p></td></tr>';
		}
		echo '</tbody></table>';
		submit_button( 'Save styling' );
		echo '</form></div>';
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
		echo '<tr><th scope="row"><label for="nld_event_slug">Event page URL</label></th><td><code>' . esc_html( home_url( '/' ) ) . '</code><input type="text" id="nld_event_slug" name="nld_event_slug" class="regular-text" style="width:160px" value="' . esc_attr( self::event_slug() ) . '" /><code>/event-name/</code>'
			. '<p class="description">Only events with &ldquo;Give this event its own page&rdquo; checked get a page.</p></td></tr>';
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

	public static function assets( $hook ) {
		$screen = get_current_screen();
		if ( ! $screen ) {
			return;
		}
		$is_nld_cpt     = isset( NLD_Fields::schema()[ $screen->post_type ] );
		$is_styling_pg  = ( 'nld-events_page_nld-event-styling' === $screen->id );
		if ( ! $is_nld_cpt && ! $is_styling_pg ) {
			return;
		}
		if ( $is_nld_cpt && in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			wp_enqueue_media();
			wp_enqueue_script( 'nld-admin', NLD_URL . 'assets/admin.js', array(), NLD_VERSION, true );
		}
		if ( $is_styling_pg ) {
			wp_enqueue_style( 'wp-color-picker' );
			wp_enqueue_script( 'wp-color-picker' );
			wp_add_inline_script(
				'wp-color-picker',
				'jQuery(function($){ $(".nld-ev-color").wpColorPicker(); });'
			);
		}
		wp_enqueue_style( 'nld-admin', NLD_URL . 'assets/admin.css', array(), NLD_VERSION );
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