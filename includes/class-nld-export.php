<?php
/**
 * CSV export, one file per category.
 *
 * @package NICA_League_Data
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class NLD_Export {

	public static function init() {
		add_action( 'admin_post_nld_export', array( __CLASS__, 'download' ) );
	}

	public static function url( $type ) {
		return wp_nonce_url( admin_url( 'admin-post.php?action=nld_export&type=' . rawurlencode( $type ) ), 'nld_export_' . $type );
	}

	/** Columns for each category. Names match the HubDB column names planned for the later move. */
	private static function layout( $type ) {
		$layouts = array(
			'nld_team'    => array( 'name', 'logo', 'city', 'season', 'address', 'latitude', 'longitude', 'location', 'coach_role', 'coach_name', 'coach_email', 'coach2_role', 'coach2_name', 'coach2_email', 'facebook', 'instagram', 'url', 'league', 'sort', 'show' ),
			'nld_staff'   => array( 'name', 'title', 'email', 'photo', 'bio', 'league', 'sort', 'show' ),
			'nld_sponsor' => array( 'sponsor_name', 'logo', 'logo_url', 'tier', 'league', 'sort', 'active' ),
			'nld_event'   => array( 'name', 'start_date', 'end_date', 'event_type', 'has_page', 'image', 'venue', 'address', 'registration_url', 'results', 'photos', 'description', 'league', 'show' ),
		);
		return isset( $layouts[ $type ] ) ? $layouts[ $type ] : array();
	}

	/** @return array{0:array,1:array} header and rows */
	public static function table( $type ) {
		$schema = NLD_Fields::schema();
		$header = self::layout( $type );
		$league = NLD_Admin::league();
		$posts  = get_posts(
			array(
				'post_type'        => $type,
				'post_status'      => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'numberposts'      => -1,
				'orderby'          => 'title',
				'order'            => 'ASC',
				'suppress_filters' => true,
			)
		);
		$rows = array();
		foreach ( $posts as $p ) {
			$r = NLD_Fields::record( $p );
			if ( isset( $r['latitude'] ) ) {
				$r['location'] = ( '' !== $r['latitude'] && '' !== $r['longitude'] ) ? $r['latitude'] . ',' . $r['longitude'] : '';
			}
			$content_key       = $schema[ $type ]['content'];
			$r[ $content_key ] = isset( $r['content'] ) ? $r['content'] : '';
			if ( isset( $r['has_page'] ) ) {
				$r['has_page'] = '1' === $r['has_page'] ? '1' : '0';
			}
			$r['league']       = $league;
			$r['show']         = 'publish' === $p->post_status ? '1' : '0';
			$r['sponsor_name'] = $r['name'];
			$r['active']       = 'publish' === $p->post_status ? 'true' : 'false';
			$row               = array();
			foreach ( $header as $col ) {
				$row[] = NLD_Util::csv_cell( isset( $r[ $col . '_full' ] ) ? $r[ $col . '_full' ] : ( isset( $r[ $col ] ) ? $r[ $col ] : '' ) ); // images: the original file, not the resized copy
			}
			$rows[] = $row;
		}
		usort(
			$rows,
			function ( $a, $b ) use ( $header ) {
				$d = array_search( 'start_date', $header, true );
				if ( false !== $d ) { // events: newest first
					return strcmp( $b[ $d ], $a[ $d ] );
				}
				$i = array_search( 'sort', $header, true );
				if ( false === $i ) {
					return 0;
				}
				$x = '' === $a[ $i ] ? INF : (float) $a[ $i ];
				$y = '' === $b[ $i ] ? INF : (float) $b[ $i ];
				return $x === $y ? 0 : ( $x < $y ? -1 : 1 );
			}
		);
		return array( $header, $rows );
	}

	public static function download() {
		$type = isset( $_GET['type'] ) ? sanitize_key( wp_unslash( $_GET['type'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! isset( NLD_Fields::schema()[ $type ] ) ) {
			wp_die( 'Unknown category.' );
		}
		check_admin_referer( 'nld_export_' . $type );
		if ( ! current_user_can( 'edit_others_posts' ) ) {
			wp_die( 'You do not have permission to export.' );
		}
		list( $header, $rows ) = self::table( $type );
		$name                  = sanitize_file_name( ( '' !== NLD_Admin::league() ? NLD_Admin::league() . '-' : '' ) . str_replace( 'nld_', '', $type ) . '-' . gmdate( 'Y-m-d' ) . '.csv' );
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $name . '"' );
		echo NLD_Util::csv_text( $header, $rows ); // phpcs:ignore WordPress.Security.EscapeOutput
		exit;
	}
}
