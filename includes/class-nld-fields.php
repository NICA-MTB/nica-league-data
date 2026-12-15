<?php
/**
 * The field system: what each kind of record stores, how it is edited, saved and read back.
 * No ACF. Add or change fields with the nld_schema filter.
 *
 * @package NICA_League_Data
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class NLD_Fields {

	const META = '_nld_';

	/** Field helper. Types: text, textarea, url, email, number, date, select, checkbox, term (a dropdown of a managed list), image, links, geocode (a button, stores nothing). */
	private static function f( $key, $label, $type = 'text', array $more = array() ) {
		return array_merge( array( 'key' => $key, 'label' => $label, 'type' => $type ), $more );
	}

	public static function schema() {
		$sort = self::f( 'sort', 'Display order', 'number', array( 'help' => 'Lower numbers show first. Leave blank to go last (alphabetical).', 'min' => 0 ) );
		$schema = array(
			'nld_team'    => array(
				'singular' => 'Team', 'plural' => 'Teams', 'icon' => 'dashicons-groups', 'content' => '',
				'fields'   => array(
					self::f( 'logo', 'Logo', 'image' ),
					self::f( 'city', 'City' ),
					self::f( 'season', 'Season', 'select', array( 'options' => array( 'Fall', 'Spring', 'Fall & Spring' ) ) ),
					self::f( 'address', 'Address or meeting place', 'text', array( 'help' => 'Used to find the map pin.', 'geocode' => true ) ),
					self::f( 'latitude', 'Latitude', 'number', array( 'min' => -90, 'max' => 90, 'step' => 'any', 'half' => true ) ),
					self::f( 'longitude', 'Longitude', 'number', array( 'min' => -180, 'max' => 180, 'step' => 'any', 'half' => true ) ),
					self::f( 'coach_role', 'Contact 1 role', 'text', array( 'placeholder' => 'Head Coach', 'half' => true ) ),
					self::f( 'coach_name', 'Contact 1 name', 'text', array( 'half' => true ) ),
					self::f( 'coach_email', 'Contact 1 email', 'email' ),
					self::f( 'coach2_role', 'Contact 2 role', 'text', array( 'half' => true ) ),
					self::f( 'coach2_name', 'Contact 2 name', 'text', array( 'half' => true ) ),
					self::f( 'coach2_email', 'Contact 2 email', 'email' ),
					self::f( 'facebook', 'Facebook link', 'url' ),
					self::f( 'instagram', 'Instagram link', 'url' ),
					self::f( 'url', 'Website', 'url' ),
					$sort,
				),
			),
			'nld_staff'   => array(
				'singular' => 'Staff member', 'plural' => 'Staff', 'icon' => 'dashicons-businessperson', 'content' => 'bio', 'content_label' => 'Bio (shown in the pop-up when someone clicks their photo)',
				'fields'   => array(
					self::f( 'title', 'Title / role', 'text', array( 'placeholder' => 'League Director' ) ),
					self::f( 'email', 'Email', 'email' ),
					self::f( 'photo', 'Photo', 'image', array( 'help' => 'Square photos look best.' ) ),
					$sort,
				),
			),
			'nld_sponsor' => array(
				'singular' => 'Sponsor', 'plural' => 'Sponsors', 'icon' => 'dashicons-awards', 'content' => '',
				'fields'   => array(
					self::f( 'logo', 'Logo', 'image' ),
					self::f( 'logo_url', 'Website', 'url' ),
					self::f( 'tier', 'Tier', 'select', array( 'options' => array( 'Foundation', 'Gold', 'Silver', 'Bronze' ), 'help' => 'Shown under the logo.' ) ),
					$sort,
				),
			),
			'nld_event'   => array(
				'singular' => 'Event', 'plural' => 'Events', 'icon' => 'dashicons-calendar-alt', 'content' => 'description', 'content_label' => 'Description',
				'fields'   => array(
					self::f( 'start_date', 'Start date', 'date', array( 'half' => true ) ),
					self::f( 'end_date', 'End date', 'date', array( 'half' => true, 'help' => 'Leave blank for a one-day event.' ) ),
					self::f( 'event_type', 'Event type', 'term', array( 'taxonomy' => 'nld_event_type', 'help' => 'Pick from the list. Add or rename types under Events > Event categories.' ) ),
					self::f( 'has_page', 'Event page', 'checkbox', array( 'check_label' => 'Give this event its own page', 'help' => 'Checked: the event gets a page with the description, map and buttons, and its title links to it. Unchecked: it only appears in lists.' ) ),
					self::f( 'image', 'Header image', 'image', array( 'help' => 'Optional. Shown behind the title on the event page.' ) ),
					self::f( 'venue', 'Location', 'venue', array( 'help' => 'Pick a saved location or add a new one. Manage addresses, coordinates, and details under Events > Event locations.' ) ),
					self::f( 'custom_buttons', 'Event buttons', 'links', array( 'add_label' => 'Add a button', 'label_placeholder' => 'Button text (e.g. Register)', 'help' => 'Add buttons like Event Flyer, Register, Volunteer, etc.' ) ),
					self::f( 'results', 'Results links', 'links', array( 'help' => 'Add after the event. Shows on the Results & Photos page.' ) ),
					self::f( 'photos', 'Photo links', 'links', array( 'help' => 'One row per album. A short label like "Saturday" helps when there is more than one.' ) ),
				),
			),
			self::f( 'custom_buttons', 'Custom buttons', 'links', array(
				'help' => 'Optional extra buttons on the event page/card. Add a label and URL (or paste the URL to your [event-results] page).',
			) ),
		);
		$schema = apply_filters( 'nld_schema', $schema );
		return is_array( $schema ) ? $schema : array();
	}

	const VENUES_OPT = 'nld_saved_venues';

	public static function saved_venues() {
		$venues = get_option( self::VENUES_OPT, array() );
		if ( ! is_array( $venues ) ) {
			$venues = array();
		}
		ksort( $venues, SORT_NATURAL | SORT_FLAG_CASE );
		return $venues;
	}

	public static function remember_venue( $venue, $address = '' ) {
		$venue   = sanitize_text_field( (string) $venue );
		$address = sanitize_text_field( (string) $address );
		if ( '' === $venue ) {
			return;
		}
		$venues         = self::saved_venues();
		$key            = strtolower( $venue );
		$existing_addr  = isset( $venues[ $key ]['address'] ) ? (string) $venues[ $key ]['address'] : '';
		$venues[ $key ] = array(
			'venue'   => $venue,
			'address' => '' !== $address ? $address : $existing_addr,
		);
		update_option( self::VENUES_OPT, $venues, false );
	}

	/** Field list of one type, without display-only items. */
	public static function stored_fields( $type ) {
		$s = self::schema();
		if ( empty( $s[ $type ] ) ) {
			return array();
		}
		return array_values( array_filter( $s[ $type ]['fields'], function ( $f ) { return 'geocode' !== $f['type']; } ) );
	}

	/* ------------------------------------------------------------ cleaning */

	public static function clean( array $f, $raw ) {
		switch ( $f['type'] ) {
			case 'textarea':
				return sanitize_textarea_field( (string) $raw );
			case 'url':
				return NLD_Util::clean_url( $raw );
			case 'email':
				return sanitize_email( (string) $raw );
			case 'number':
				return NLD_Util::clean_number( $raw, isset( $f['min'] ) ? $f['min'] : null, isset( $f['max'] ) ? $f['max'] : null );
			case 'date':
				return NLD_Util::clean_date( $raw );
			case 'select':
				$raw = sanitize_text_field( (string) $raw );
				return in_array( $raw, (array) $f['options'], true ) ? $raw : '';
			case 'checkbox':
				return ( '1' === (string) $raw || 'on' === (string) $raw ) ? '1' : '';
			case 'term':
				$id = absint( $raw );
				return ( $id && term_exists( $id, $f['taxonomy'] ) ) ? $id : '';
			case 'image':
				$id = absint( $raw );
				return ( $id && wp_attachment_is_image( $id ) ) ? $id : '';
			case 'links':
				return NLD_Util::clean_links( $raw );
			default:
				return sanitize_text_field( (string) $raw );
		}
	}

	/** $only: field keys to touch (an import that has some columns leaves the other fields alone). Null = all. */
	public static function save( $post_id, $type, array $input, $only = null ) {
		foreach ( self::stored_fields( $type ) as $f ) {
			if ( null !== $only && ! in_array( $f['key'], $only, true ) ) {
				continue;
			}
			$v = self::clean( $f, isset( $input[ $f['key'] ] ) ? wp_unslash( $input[ $f['key'] ] ) : '' );
			if ( 'term' === $f['type'] ) { // kept as a term, not as a meta value
				wp_set_object_terms( $post_id, '' === $v ? array() : array( (int) $v ), $f['taxonomy'] );
				continue;
			}
			if ( '' === $v || array() === $v ) {
				delete_post_meta( $post_id, self::META . $f['key'] );
			} else {
				update_post_meta( $post_id, self::META . $f['key'], $v );
			}
		}

		if ( 'nld_event' === $type ) {
			$saved_venue = trim( (string) get_post_meta( $post_id, self::META . 'venue', true ) );
			if ( '' === $saved_venue ) {
				wp_set_object_terms( $post_id, array(), 'nld_event_location' );
			} else {
				$term = term_exists( $saved_venue, 'nld_event_location' );
				if ( ! $term ) {
					$term = wp_insert_term( $saved_venue, 'nld_event_location' );
				}
				if ( ! is_wp_error( $term ) && ! empty( $term['term_id'] ) ) {
					wp_set_object_terms( $post_id, array( (int) $term['term_id'] ), 'nld_event_location' );
				}
			}
		}
	}

	/* ------------------------------------------------------------ reading */

	/**
	 * One record as a flat array: name, content, status, every stored field. Images come back as a URL under the
	 * field key and as an attachment id under key_id. Links come back as a list of [label, url].
	 */
	public static function record( $post ) {
		$post = get_post( $post );
		if ( ! $post ) {
			return array();
		}
		$r = array( 'id' => $post->ID, 'name' => get_the_title( $post ), 'status' => $post->post_status, 'content' => $post->post_content );
		foreach ( self::stored_fields( $post->post_type ) as $f ) {
			$v = get_post_meta( $post->ID, self::META . $f['key'], true );
			if ( 'term' === $f['type'] ) {
				$t                         = wp_get_object_terms( $post->ID, $f['taxonomy'], array( 'number' => 1 ) );
				$t                         = ( ! is_wp_error( $t ) && $t ) ? $t[0] : null;
				$r[ $f['key'] ]            = $t ? $t->name : '';
				$r[ $f['key'] . '_slug' ]  = $t ? $t->slug : '';
			} elseif ( 'image' === $f['type'] ) {
				$r[ $f['key'] . '_id' ] = $v ? (int) $v : 0;
				$r[ $f['key'] ]         = $v ? (string) wp_get_attachment_image_url( (int) $v, 'large' ) : '';
				$r[ $f['key'] . '_full' ] = $v ? (string) wp_get_attachment_url( (int) $v ) : '';
			} elseif ( 'links' === $f['type'] ) {
				$r[ $f['key'] ] = is_array( $v ) ? $v : array();
			} else {
				$r[ $f['key'] ] = is_scalar( $v ) ? (string) $v : '';
			}
		}
		return $r;
	}

	/* ------------------------------------------------------------ editing screen */

	public static function render_box( $post ) {
		$schema = self::schema();
		$type   = $post->post_type;
		$current_venue   = (string) get_post_meta( $post->ID, self::META . 'venue', true );
		$current_address = (string) get_post_meta( $post->ID, self::META . 'address', true );	
		wp_nonce_field( 'nld_save_' . $type, 'nld_nonce' );
		echo '<div class="nld-fields">';
		foreach ( $schema[ $type ]['fields'] as $f ) {
			$v = 'geocode' === $f['type'] ? '' : get_post_meta( $post->ID, self::META . $f['key'], true );
			if ( 'has_page' === $f['key'] && ( 'auto-draft' === $post->post_status || ( ! $post->ID && '' === $v ) ) ) {
				$v = '1';
			}
			if ( 'term' === $f['type'] ) {
				$t = wp_get_object_terms( $post->ID, $f['taxonomy'], array( 'number' => 1 ) );
				$v = ( ! is_wp_error( $t ) && $t ) ? (int) $t[0]->term_id : 0;
			}
			self::render_field( $f, $v );
		}
		echo '</div>';
	}

	private static function render_field( array $f, $v ) {
		$name = 'nld[' . $f['key'] . ']';
		$id   = 'nld-' . $f['key'];
		echo '<div class="nld-field' . ( ! empty( $f['half'] ) ? ' nld-field--half' : '' ) . '">';
		echo '<label class="nld-label" for="' . esc_attr( $id ) . '">' . esc_html( $f['label'] ) . '</label>';
		switch ( $f['type'] ) {
			case 'checkbox':
				echo '<label class="nld-check"><input type="checkbox" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="1"' . checked( (string) $v, '1', false ) . ' /> ' . esc_html( isset( $f['check_label'] ) ? $f['check_label'] : $f['label'] ) . '</label>';
				break;
			case 'term':
				$terms = get_terms( array( 'taxonomy' => $f['taxonomy'], 'hide_empty' => false ) );
				$terms = is_wp_error( $terms ) ? array() : $terms;
				echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '"><option value="">&mdash;</option>';
				foreach ( $terms as $t ) {
					echo '<option value="' . (int) $t->term_id . '"' . selected( (int) $v, (int) $t->term_id, false ) . '>' . esc_html( $t->name ) . '</option>';
				}
				echo '</select> <a href="' . esc_url( admin_url( 'edit-tags.php?taxonomy=' . $f['taxonomy'] . '&post_type=nld_event' ) ) . '" target="_blank" rel="noopener">Edit the list</a>';
				break;
			case 'select':
				echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '"><option value="">&mdash;</option>';
				foreach ( (array) $f['options'] as $o ) {
					echo '<option value="' . esc_attr( $o ) . '"' . selected( $v, $o, false ) . '>' . esc_html( $o ) . '</option>';
				}
				echo '</select>';
				break;
			case 'textarea':
				echo '<textarea id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" rows="4">' . esc_textarea( (string) $v ) . '</textarea>';
				break;
			case 'image':
				$url = $v ? wp_get_attachment_image_url( (int) $v, 'thumbnail' ) : '';
				echo '<div class="nld-image" data-nld-image>';
				echo '<input type="hidden" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $v ) . '" />';
				echo '<span class="nld-image__preview">' . ( $url ? '<img src="' . esc_url( $url ) . '" alt="" />' : '' ) . '</span>';
				echo '<button type="button" class="button" data-nld-pick>' . ( $url ? 'Change image' : 'Choose image' ) . '</button> ';
				echo '<button type="button" class="button-link" data-nld-clear' . ( $url ? '' : ' hidden' ) . '>Remove</button>';
				echo '</div>';
				break;
			case 'links':
				$rows = is_array( $v ) && $v ? array_values( $v ) : array();
				echo '<div class="nld-links" data-nld-links data-name="' . esc_attr( $name ) . '">';
				foreach ( $rows as $i => $row ) {
					self::link_row( $name, $i, isset( $row['label'] ) ? $row['label'] : '', isset( $row['url'] ) ? $row['url'] : '' );
				}
				echo '</div><button type="button" class="button" data-nld-add-link>Add a link</button>';
				echo '<template data-nld-link-template>';
				self::link_row( $name, '__i__', '', '' );
				echo '</template>';
				break;
			case 'geocode':
				echo '<button type="button" class="button" data-nld-geocode>Find map pin from the address (or city)</button> <span class="nld-geocode-status" role="status"></span>';
				break;
			case 'venue':
				$terms      = get_terms( array( 'taxonomy' => 'nld_event_location', 'hide_empty' => false ) );
				$terms      = is_wp_error( $terms ) ? array() : $terms;
				$matched_id = 0;
				foreach ( $terms as $t ) {
					if ( 0 === strcasecmp( $t->name, (string) $v ) ) {
						$matched_id = (int) $t->term_id;
						break;
					}
				}
				$is_new_mode = ( '' !== (string) $v && 0 === $matched_id );

				echo '<div class="nld-venue-picker" data-nld-venue-picker>';
				echo '<div class="nld-venue-select-wrap"' . ( $is_new_mode ? ' hidden' : '' ) . '>';
				echo '<select id="' . esc_attr( $id ) . '_select" data-nld-venue-select>';
				echo '<option value="">— Select a saved location —</option>';
				foreach ( $terms as $t ) {
					$t_addr    = (string) get_term_meta( $t->term_id, '_nld_address', true );
					$t_lat     = (string) get_term_meta( $t->term_id, '_nld_latitude', true );
					$t_lng     = (string) get_term_meta( $t->term_id, '_nld_longitude', true );
					$t_dir     = (string) get_term_meta( $t->term_id, '_nld_directions_url', true );
					$t_details = trim( (string) $t->description );
					$edit_url  = (string) get_edit_term_link( $t->term_id, 'nld_event_location', 'nld_event' );
					echo '<option value="' . esc_attr( $t->name ) . '"'
						. ' data-term-id="' . (int) $t->term_id . '"'
						. ' data-address="' . esc_attr( $t_addr ) . '"'
						. ' data-coords="' . esc_attr( ( '' !== $t_lat && '' !== $t_lng ) ? $t_lat . ', ' . $t_lng : '' ) . '"'
						. ' data-directions="' . esc_attr( $t_dir ) . '"'
						. ' data-details="' . esc_attr( $t_details ) . '"'
						. ' data-edit-url="' . esc_attr( $edit_url ) . '"'
						. selected( $matched_id, (int) $t->term_id, false ) . '>'
						. esc_html( $t->name ) . '</option>';
				}
				echo '</select> ';
				echo '<button type="button" class="button" data-nld-add-venue>Add new location</button>';
				echo '<div class="nld-venue-preview" data-nld-venue-preview style="margin-top:8px;padding:10px 12px;background:#f6f7f7;border-left:3px solid #2271b1;display:none;"></div>';
				echo '</div>';

				echo '<div class="nld-venue-custom-wrap"' . ( $is_new_mode ? '' : ' hidden' ) . '>';
				echo '<input type="text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $v ) . '" placeholder="New venue name" /> ';
				echo '<button type="button" class="button-link" data-nld-pick-existing>Choose saved location</button>';
				echo '</div>';
				echo '</div>';
				break;
			default:
				$t    = in_array( $f['type'], array( 'email', 'number', 'date' ), true ) ? $f['type'] : 'text'; // url stays text so "www.site.com" is accepted and fixed on save.
				$attr = 'url' === $f['type'] ? ' inputmode="url" autocomplete="off"' : '';
				if ( 'number' === $t ) {
					$attr .= ' step="' . esc_attr( isset( $f['step'] ) ? $f['step'] : '1' ) . '"';
					$attr .= isset( $f['min'] ) ? ' min="' . esc_attr( $f['min'] ) . '"' : '';
					$attr .= isset( $f['max'] ) ? ' max="' . esc_attr( $f['max'] ) . '"' : '';
				}
				echo '<input type="' . esc_attr( $t ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $v ) . '"' . ( ! empty( $f['placeholder'] ) ? ' placeholder="' . esc_attr( $f['placeholder'] ) . '"' : '' ) . $attr . ' />'; // phpcs:ignore WordPress.Security.EscapeOutput
				if ( ! empty( $f['geocode'] ) ) {
					echo ' <button type="button" class="button" data-nld-geocode>Find map pin</button> <span class="nld-geocode-status" role="status"></span>';
				}
		}
		if ( ! empty( $f['help'] ) ) {
			echo '<p class="description">' . esc_html( $f['help'] ) . '</p>';
		}
		echo '</div>';
	}

	private static function link_row( $name, $i, $label, $url ) {
		echo '<div class="nld-link-row">';
		echo '<input type="text" name="' . esc_attr( $name ) . '[' . esc_attr( (string) $i ) . '][label]" value="' . esc_attr( (string) $label ) . '" placeholder="Label (optional)" aria-label="Link label" />';
		echo '<input type="text" inputmode="url" name="' . esc_attr( $name ) . '[' . esc_attr( (string) $i ) . '][url]" value="' . esc_attr( (string) $url ) . '" placeholder="https://..." aria-label="Link address" />';
		echo '<button type="button" class="button-link nld-link-remove" data-nld-remove-link aria-label="Remove this link">Remove</button>';
		echo '</div>';
	}
}
