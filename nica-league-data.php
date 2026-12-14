<?php
/**
 * Plugin Name: NICA League Data
 * Description: Teams, staff, sponsors and events (with optional event pages, results and photos) managed in the WordPress admin, with CSV export and display shortcodes. Separate from NICA HubSpot Events.
 * Version:     0.6.3
 * Author:      NICA
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'NLD_VERSION', '0.6.2' );
define( 'NLD_FILE', __FILE__ );
define( 'NLD_DIR', plugin_dir_path( __FILE__ ) );
define( 'NLD_URL', plugin_dir_url( __FILE__ ) );
define( 'NLD_HUBDB_SPONSORS_TABLE', '267961518' );
define( 'NLD_HUBDB_ASSETS_TABLE', '208568964' );
define( 'NLD_HUBSPOT_PORTAL_ID', '45405801' );
<<<<<<< HEAD
define( 'NLD_HUBDB_FRU_TABLE', '655896653' );
=======
define( 'NLD_HUBDB_WEB_ASSETS_TABLE', '655896653' );
>>>>>>> 48e9f57 (Update plugin to v0.6.3)

require_once NLD_DIR . 'includes/class-nld-util.php';
require_once NLD_DIR . 'includes/class-nld-fields.php';
require_once NLD_DIR . 'includes/class-nld-admin.php';
require_once NLD_DIR . 'includes/class-nld-export.php';
require_once NLD_DIR . 'includes/class-nld-import.php';
require_once NLD_DIR . 'includes/class-nld-profile.php';
require_once NLD_DIR . 'includes/class-nld-cli.php';
require_once NLD_DIR . 'includes/class-nld-pages.php';
require_once NLD_DIR . 'includes/class-nld-display.php';

/*
 * Updates from GitHub. Fill in the repository once here (or in wp-config.php) and every site that has this plugin
 * shows "Update available" when you publish a new Release on GitHub. The repo's top level must hold nica-league-data.php.
 *   define( 'NLD_GITHUB_REPO', 'https://github.com/YOUR-ORG/nica-league-data/' );
 *   define( 'NLD_GITHUB_TOKEN', 'read-only token' ); // only for a private repo
 */
if ( ! defined( 'NLD_GITHUB_REPO' ) ) {
	define( 'NLD_GITHUB_REPO', 'https://github.com/NICA-MTB/nica-league-data' );
}
if ( '' !== NLD_GITHUB_REPO && ( is_admin() || wp_doing_cron() || defined( 'WP_CLI' ) ) ) {
	require_once NLD_DIR . 'lib/plugin-update-checker/plugin-update-checker.php';
	$nld_updater = \YahnisElsts\PluginUpdateChecker\v6\PucFactory::buildUpdateChecker( NLD_GITHUB_REPO, NLD_FILE, 'nica-league-data' );
	if ( defined( 'NLD_GITHUB_TOKEN' ) && '' !== NLD_GITHUB_TOKEN ) {
		$nld_updater->setAuthentication( NLD_GITHUB_TOKEN );
	}
}

if ( ! defined( 'NLD_HUBDB_STAFF_TABLE' ) ) {
	define( 'NLD_HUBDB_STAFF_TABLE', '740653692' );
}

NLD_Admin::init();
NLD_Export::init();
NLD_Import::init();
NLD_Profile::init();
NLD_Pages::init();
NLD_Display::init();
