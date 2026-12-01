<?php
/**
 * WP-CLI commands, for setting up a new league site from a terminal.
 *
 *   wp nld profile export > kansas-profile.json
 *   wp nld profile import kansas-profile.json
 *   wp nld import teams teams.csv [--update] [--no-images]
 *
 * @package NICA_League_Data
 */

if ( ! defined( 'ABSPATH' ) || ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	return;
}

class NLD_CLI {

	/**
	 * Save or load the league profile.
	 *
	 * ## EXAMPLES
	 *
	 *     wp nld profile export > profile.json
	 *     wp nld profile import profile.json
	 *
	 * @subcommand profile
	 */
	public function profile( $args ) {
		$action = isset( $args[0] ) ? $args[0] : '';
		if ( 'export' === $action ) {
			WP_CLI::line( wp_json_encode( NLD_Profile::export_data(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) );
			return;
		}
		if ( 'import' === $action && ! empty( $args[1] ) ) {
			if ( ! is_readable( $args[1] ) ) {
				WP_CLI::error( 'Cannot read ' . $args[1] );
			}
			$r = NLD_Profile::apply( (string) file_get_contents( $args[1] ) );
			foreach ( $r['notes'] as $n ) {
				WP_CLI::warning( $n );
			}
			$r['error'] ? WP_CLI::error( $r['msg'] ) : WP_CLI::success( $r['msg'] );
			return;
		}
		WP_CLI::error( 'Use: wp nld profile export | wp nld profile import <file.json>' );
	}

	/**
	 * Import a CSV made by the export.
	 *
	 * ## OPTIONS
	 *
	 * <category>
	 * : teams, staff, sponsors or events.
	 *
	 * <file>
	 * : Path to the CSV.
	 *
	 * [--update]
	 * : Update entries that already exist (default: skip them).
	 *
	 * [--no-images]
	 * : Do not download images that are not already in the Media Library.
	 *
	 * @subcommand import
	 */
	public function import( $args, $assoc ) {
		$map = array( 'teams' => 'nld_team', 'staff' => 'nld_staff', 'sponsors' => 'nld_sponsor', 'events' => 'nld_event' );
		if ( ! isset( $map[ $args[0] ] ) ) {
			WP_CLI::error( 'Category must be teams, staff, sponsors or events.' );
		}
		if ( ! is_readable( $args[1] ) ) {
			WP_CLI::error( 'Cannot read ' . $args[1] );
		}
		$r = NLD_Import::run( $map[ $args[0] ], (string) file_get_contents( $args[1] ), isset( $assoc['update'] ) ? 'update' : 'skip', ! isset( $assoc['no-images'] ) );
		if ( ! empty( $r['error'] ) ) {
			WP_CLI::error( $r['error'] );
		}
		foreach ( $r['notes'] as $n ) {
			WP_CLI::warning( $n );
		}
		WP_CLI::success( sprintf( '%d added, %d updated, %d skipped.', $r['created'], $r['updated'], $r['skipped'] ) );
	}
}

WP_CLI::add_command( 'nld', 'NLD_CLI' );
