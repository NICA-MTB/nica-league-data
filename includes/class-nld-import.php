<?php
/**
 * CSV import: reads the files the export makes (or any CSV with the same column names).
 *
 * @package NICA_League_Data
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class NLD_Import {

	const MAX_BYTES = 5242880; // 5 MB
	const MAX_ROWS  = 3000;

	public static function init() {
		add_action( 'admin_post_nld_import', array( __CLASS__, 'handle' ) );
	}

	/** The upload form (shown on League Data > Export & settings). */
	public static function form() {
		$schema = NLD_Fields::schema();
		echo '<h2>Import from CSV</h2>';
		echo '<p>Use the files from <em>Download CSV</em> above (or the same columns from another site). The first row must be the column names. Columns you leave out are left alone; the <code>league</code> column is ignored.</p>';
		echo '<form method="post" enctype="multipart/form-data" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="max-width:680px">';
		echo '<input type="hidden" name="action" value="nld_import" />';
		wp_nonce_field( 'nld_import', 'nld_import_nonce' );
		echo '<table class="form-table" role="presentation">';
		echo '<tr><th scope="row"><label for="nld_import_type">Category</label></th><td><select id="nld_import_type" name="type">';
		foreach ( $schema as $type => $def ) {
			echo '<option value="' . esc_attr( $type ) . '">' . esc_html( $def['plural'] ) . '</option>';
		}
		echo '</select></td></tr>';
		echo '<tr><th scope="row"><label for="nld_import_file">CSV file</label></th><td><input type="file" id="nld_import_file" name="csv" accept=".csv,text/csv" required /></td></tr>';
		echo '<tr><th scope="row">If it already exists</th><td>'
			. '<label><input type="radio" name="mode" value="skip" checked /> Skip it (safe to run twice)</label><br />'
			. '<label><input type="radio" name="mode" value="update" /> Update it with the CSV values</label>'
			. '<p class="description">Matched by name (events: by name and start date).</p></td></tr>';
		echo '<tr><th scope="row">Images</th><td><label><input type="checkbox" name="images" value="1" checked /> Copy images from their web addresses into this site&rsquo;s Media Library</label>'
			. '<p class="description">Images already in this Media Library are reused, not copied again. The old site must still be online for new ones.</p></td></tr>';
		echo '</table>';
		submit_button( 'Import', 'primary', 'submit', false );
		echo '</form>';
	}

	/** Result of the last import, shown once after the redirect. */
	public static function notice() {
		$key = 'nld_import_result_' . get_current_user_id();
		$r   = get_transient( $key );
		if ( ! $r ) {
			return;
		}
		delete_transient( $key );
		$class = ! empty( $r['error'] ) ? 'notice-error' : 'notice-success';
		echo '<div class="notice ' . esc_attr( $class ) . '"><p>';
		if ( ! empty( $r['error'] ) ) {
			echo '<strong>Import stopped:</strong> ' . esc_html( $r['error'] );
		} else {
			echo '<strong>Import finished.</strong> ' . (int) $r['created'] . ' added, ' . (int) $r['updated'] . ' updated, ' . (int) $r['skipped'] . ' skipped.';
		}
		echo '</p>';
		if ( ! empty( $r['notes'] ) ) {
			echo '<ul style="list-style:disc;margin-left:20px">';
			foreach ( array_slice( $r['notes'], 0, 15 ) as $n ) {
				echo '<li>' . esc_html( $n ) . '</li>';
			}
			if ( count( $r['notes'] ) > 15 ) {
				echo '<li>&hellip; and ' . ( count( $r['notes'] ) - 15 ) . ' more.</li>';
			}
			echo '</ul>';
		}
		echo '</div>';
	}

	public static function handle() {
		check_admin_referer( 'nld_import', 'nld_import_nonce' );
		if ( ! current_user_can( 'edit_others_posts' ) || ! current_user_can( 'publish_posts' ) ) {
			wp_die( 'You do not have permission to import.' );
		}
		$type   = isset( $_POST['type'] ) ? sanitize_key( wp_unslash( $_POST['type'] ) ) : '';
		$mode   = ( isset( $_POST['mode'] ) && 'update' === $_POST['mode'] ) ? 'update' : 'skip';
		$images = ! empty( $_POST['images'] );
		$result = self::fail( 'Unknown category.' );
		if ( isset( NLD_Fields::schema()[ $type ] ) ) {
			if ( empty( $_FILES['csv']['tmp_name'] ) || ! is_uploaded_file( $_FILES['csv']['tmp_name'] ) || ! empty( $_FILES['csv']['error'] ) ) { // phpcs:ignore
				$result = self::fail( 'No file came through. Choose a CSV file and try again.' );
			} elseif ( (int) $_FILES['csv']['size'] > self::MAX_BYTES ) { // phpcs:ignore
				$result = self::fail( 'That file is over 5 MB.' );
			} else {
				$text   = (string) file_get_contents( $_FILES['csv']['tmp_name'] ); // phpcs:ignore
				$result = self::run( $type, $text, $mode, $images );
			}
		}
		set_transient( 'nld_import_result_' . get_current_user_id(), $result, 600 );
		wp_safe_redirect( admin_url( 'admin.php?page=' . NLD_Admin::MENU ) );
		exit;
	}

	private static function fail( $msg ) {
		return array( 'error' => $msg, 'created' => 0, 'updated' => 0, 'skipped' => 0, 'notes' => array() );
	}

	/** Parse CSV text into [ header, rows ]. Handles BOM, Excel's Windows-1252, and any line endings. */
	public static function parse( $text ) {
		$text = (string) preg_replace( '/^\xEF\xBB\xBF/', '', $text );
		if ( function_exists( 'mb_check_encoding' ) && ! mb_check_encoding( $text, 'UTF-8' ) ) {
			$text = mb_convert_encoding( $text, 'UTF-8', 'Windows-1252' );
		}
		$text = str_replace( array( "\r\n", "\r" ), "\n", $text );
		$fh   = fopen( 'php://temp', 'r+' );
		fwrite( $fh, $text );
		rewind( $fh );
		$header = null;
		$rows   = array();
		while ( false !== ( $line = fgetcsv( $fh, 0, ',', '"', '' ) ) ) {
			if ( null === $line || array( null ) === $line || ( 1 === count( $line ) && '' === trim( (string) $line[0] ) ) ) {
				continue;
			}
			if ( null === $header ) {
				$header = array_map( function ( $h ) { return strtolower( trim( (string) $h ) ); }, $line );
				continue;
			}
			$row = array();
			foreach ( $header as $i => $col ) {
				if ( '' !== $col && ! isset( $row[ $col ] ) ) {
					$row[ $col ] = isset( $line[ $i ] ) ? NLD_Util::csv_unsafe( trim( (string) $line[ $i ] ) ) : '';
				}
			}
			$rows[] = $row;
		}
		fclose( $fh );
		return array( (array) $header, $rows );
	}

	public static function run( $type, $text, $mode, $images ) {
		list( $header, $rows ) = self::parse( $text );
		if ( ! in_array( 'name', $header, true ) ) {
			return self::fail( 'The first row needs a "name" column. Check that you picked the right file and category.' );
		}
		if ( count( $rows ) > self::MAX_ROWS ) {
			return self::fail( 'That file has more than ' . self::MAX_ROWS . ' rows.' );
		}
		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 300 ); // phpcs:ignore
		}
		$schema  = NLD_Fields::schema();
		$content = $schema[ $type ]['content'];
		$fields  = NLD_Fields::stored_fields( $type );
		$known   = array_merge( array( 'name', 'league', 'show', 'location', $content ), wp_list_pluck( $fields, 'key' ), array( 'logo_full' ) );
		$res     = array( 'created' => 0, 'updated' => 0, 'skipped' => 0, 'notes' => array() );
		$unknown = array_diff( array_filter( $header ), $known );
		if ( $unknown ) {
			$res['notes'][] = 'Columns not used (not part of this category): ' . implode( ', ', $unknown );
		}
		$cache = array();

		foreach ( $rows as $n => $row ) {
			$line = $n + 2;
			$name = isset( $row['name'] ) ? sanitize_text_field( $row['name'] ) : '';
			if ( '' === $name ) {
				$res['skipped']++;
				$res['notes'][] = 'Row ' . $line . ': no name, skipped.';
				continue;
			}
			// "location" (lat,lng) fills latitude/longitude when those are empty.
			if ( ! empty( $row['location'] ) && preg_match( '/^\s*(-?\d+(?:\.\d+)?)\s*,\s*(-?\d+(?:\.\d+)?)\s*$/', $row['location'], $m ) ) {
				if ( empty( $row['latitude'] ) ) {
					$row['latitude'] = $m[1];
				}
				if ( empty( $row['longitude'] ) ) {
					$row['longitude'] = $m[2];
				}
			}
			$existing = self::find( $type, $name, $row );
			if ( $existing && 'skip' === $mode ) {
				$res['skipped']++;
				continue;
			}

			$input = array();
			$only  = array();
			foreach ( $fields as $f ) {
				if ( ! array_key_exists( $f['key'], $row ) ) {
					continue;
				}
				$only[] = $f['key'];
				$raw    = $row[ $f['key'] ];
				switch ( $f['type'] ) {
					case 'links':
						$raw = NLD_Util::text_to_links( $raw );
						break;
					case 'date':
						$raw = NLD_Util::loose_date( $raw );
						break;
					case 'checkbox':
						$raw = NLD_Util::truthy( $raw ) ? '1' : '';
						break;
					case 'select':
						$was = $raw;
						$raw = self::match_option( $raw, (array) $f['options'] );
						if ( '' === $raw && '' !== trim( (string) $was ) ) {
							$res['notes'][] = $name . ': "' . $was . '" is not a valid ' . strtolower( $f['label'] ) . ' (use ' . implode( ' / ', (array) $f['options'] ) . '), left blank.';
						}
						break;
					case 'term':
						$raw = self::term_id( $raw, $f['taxonomy'] );
						break;
					case 'image':
						$raw = self::image_id( $raw, $images, $cache, $res['notes'], $name );
						break;
				}
				$input[ $f['key'] ] = $raw;
			}

			$post = array( 'post_type' => $type, 'post_title' => $name );
			if ( array_key_exists( 'show', $row ) && '' !== $row['show'] ) {
				$post['post_status'] = NLD_Util::truthy( $row['show'] ) ? 'publish' : 'draft';
			} elseif ( ! $existing ) {
				$post['post_status'] = 'publish';
			}
			if ( array_key_exists( $content, $row ) ) {
				$post['post_content'] = wp_kses_post( $row[ $content ] );
			}
			if ( $existing ) {
				$post['ID'] = $existing;
				$id         = wp_update_post( wp_slash( $post ), true );
			} else {
				$id = wp_insert_post( wp_slash( $post ), true );
			}
			if ( is_wp_error( $id ) || ! $id ) {
				$res['skipped']++;
				$res['notes'][] = 'Row ' . $line . ' (' . $name . '): could not be saved.';
				continue;
			}
			NLD_Fields::save( $id, $type, wp_slash( $input ), $only );
			$existing ? $res['updated']++ : $res['created']++;
		}
		return $res;
	}

	/** Existing entry with this name (events: and this start date). Any status except trash. */
	private static function find( $type, $name, array $row ) {
		$q = array(
			'post_type'        => $type,
			'post_status'      => array( 'publish', 'draft', 'pending', 'private', 'future' ),
			'title'            => $name,
			'numberposts'      => 1,
			'fields'           => 'ids',
			'suppress_filters' => true,
		);
		if ( 'nld_event' === $type && ! empty( $row['start_date'] ) ) {
			$q['meta_query'] = array( array( 'key' => NLD_Fields::META . 'start_date', 'value' => NLD_Util::loose_date( $row['start_date'] ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		}
		$ids = get_posts( $q );
		return $ids ? (int) $ids[0] : 0;
	}

	private static function match_option( $raw, array $options ) {
		foreach ( $options as $o ) {
			if ( 0 === strcasecmp( trim( (string) $raw ), (string) $o ) ) {
				return $o;
			}
		}
		return '';
	}

	/** Term by name; created when it is new, so an imported type shows up in the dropdown. */
	private static function term_id( $name, $taxonomy ) {
		$name = sanitize_text_field( $name );
		if ( '' === $name ) {
			return '';
		}
		$t = get_term_by( 'name', $name, $taxonomy );
		if ( $t ) {
			return (int) $t->term_id;
		}
		$new = wp_insert_term( $name, $taxonomy );
		return is_wp_error( $new ) ? '' : (int) $new['term_id'];
	}

	/** Attachment id for an image address: an existing Media Library file, or a downloaded copy. */
	public static function image_id( $url, $download, array &$cache, array &$notes, $who ) {
		$url = NLD_Util::clean_url( $url );
		if ( '' === $url ) {
			return '';
		}
		if ( isset( $cache[ $url ] ) ) {
			return $cache[ $url ];
		}
		$id = (int) attachment_url_to_postid( $url );
		if ( ! $id && $download ) {
			require_once ABSPATH . 'wp-admin/includes/media.php';
			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/image.php';
			$got = media_sideload_image( $url, 0, null, 'id' );
			$id  = is_wp_error( $got ) ? 0 : (int) $got;
			if ( ! $id ) {
				$notes[] = $who . ': image not copied (' . $url . ').';
			}
		} elseif ( ! $id ) {
			$notes[] = $who . ': image skipped, not in the Media Library (' . $url . ').';
		}
		$cache[ $url ] = $id ? $id : '';
		return $cache[ $url ];
	}
}
