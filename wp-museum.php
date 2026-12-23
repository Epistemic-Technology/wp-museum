<?php
/**
 * Museum for WordPress
 *
 * @package MikeThicke\WPMuseum
 * @author Mike Thicke
 *
 * @wordpress-plugin
 * Plugin Name: Museum for WordPress
 * Plugin URI: https://github.com/Epistemic-Technology/wp-museum
 * Description: Catalogue museum objects with your own fields and image galleries, group them into collections, and show and search them with blocks.
 * Version: 0.10.0
 * Requires at least: 6.9
 * Requires PHP: 8.2
 * Author: Mike Thicke
 * Author URI: https://www.mikethicke.com
 * Text Domain: wp-museum
 * Domain Path: /languages
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

namespace MikeThicke\WPMuseum;

defined( 'ABSPATH' ) || exit;

const WPM_PREFIX     = 'wpm_'; // Prefix for database tables.
const PLUGIN_VERSION = '0.10.0'; // Kept in step with the header above by release.sh.
const CACHE_GROUP    = 'MikeThicke\WPMuseum'; // For caching db queries.
const DB_VERSION     = '0.9.1'; // Change to update db structure.
const DB_SHOW_ERRORS = false; // Have WP report db errors (only enable during local debugging).
const REST_NAMESPACE = 'wp-museum/v1'; // Root for rest routes.

/**
 * Is this a development build of the plugin?
 *
 * The development build and release build could have different directory
 * structures, primarily for transpiled code in blocks. Running release.sh
 * automatically sets this to false.
 *
 * @see blocks/blocks.php
 */
const DEV_BUILD = true;

/**
 * Default number of posts per page to retrieve in query_associated_objects.
 *
 * @see collection-functions.php::query_associated_objects()
 */
const DEF_POSTS_PER_PAGE = 20;

/**
 * Main plugin file, for activation, deactivation and uninstall hooks.
 */
const PLUGIN_FILE = __FILE__;

/**
 * For dev builds, wp-museum.php is one directory up, so that the build
 * will be detected by WordPress as a plugin.
 */
const SOURCE_DIR = __DIR__ . ( DEV_BUILD ? '/src/' : '/' );

if ( DEV_BUILD ) {
	define( 'WPM_BASE_URL', plugin_dir_url( __FILE__ ) . 'src/' );
	define( 'WPM_BUILD_DIR', plugin_dir_path( __FILE__ ) . 'build/' );
	define( 'WPM_BUILD_URL', plugin_dir_url( __FILE__ ) . 'build/' );
} else {
	define( 'WPM_BASE_URL', plugin_dir_url( __FILE__ ) );
	define( 'WPM_BUILD_DIR', plugin_dir_path( __FILE__ ) . 'react/' );
	define( 'WPM_BUILD_URL', plugin_dir_url( __FILE__ ) . 'react/' );
}

/*
 * Classes
 */
require_once SOURCE_DIR . 'classes/class-customposttype.php';
require_once SOURCE_DIR . 'classes/class-metabox.php';
require_once SOURCE_DIR . 'classes/class-objectposttype.php';
require_once SOURCE_DIR . 'classes/class-objectkind.php';
require_once SOURCE_DIR . 'classes/class-oai-pmh-mappings.php';
require_once SOURCE_DIR . 'classes/class-mobjectfield.php';
require_once SOURCE_DIR . 'classes/class-remoteclient.php';

/*
 * Functions
 */
require_once SOURCE_DIR . 'includes/database-functions.php';
require_once SOURCE_DIR . 'includes/upgrade.php';
require_once SOURCE_DIR . 'includes/object-functions.php';
require_once SOURCE_DIR . 'includes/collection-functions.php';
require_once SOURCE_DIR . 'includes/collection-taxonomy.php';
require_once SOURCE_DIR . 'includes/custom-post-type-functions.php';
require_once SOURCE_DIR . 'includes/display-functions.php';
require_once SOURCE_DIR . 'admin/customization.php';
require_once SOURCE_DIR . 'admin/admin-icon.php';
require_once SOURCE_DIR . 'includes/remote.php';
require_once SOURCE_DIR . 'includes/cleanup.php';
require_once SOURCE_DIR . 'includes/migration.php';
require_once SOURCE_DIR . 'includes/default-kind.php';
require_once SOURCE_DIR . 'includes/cat-id-generator.php';

register_activation_hook( __FILE__, __NAMESPACE__ . '\activate_plugin' );

/*
 * Scripts
 */
require_once SOURCE_DIR . 'actions-filters.php';
require_once SOURCE_DIR . 'includes/capabilities.php';
require_once SOURCE_DIR . 'includes/object-post-types.php';
require_once SOURCE_DIR . 'includes/collection-post-type.php';
require_once SOURCE_DIR . 'admin/quick-browse.php';
require_once SOURCE_DIR . 'admin/import-export.php';
require_once SOURCE_DIR . 'admin/health-list-filters.php';
require_once SOURCE_DIR . 'admin-react/admin-react.php';

/*
 * Blocks
 */
require_once SOURCE_DIR . 'blocks/blocks.php';

/**
 * Rest
 */
require_once SOURCE_DIR . 'rest/trait-preparable-from-schema.php';
require_once SOURCE_DIR . 'rest/trait-with-id-arg.php';
require_once SOURCE_DIR . 'rest/rest.php';
require_once SOURCE_DIR . 'rest/rest-helper-functions.php';
require_once SOURCE_DIR . 'rest/class-objects-controller.php';
require_once SOURCE_DIR . 'rest/class-kinds-controller.php';
require_once SOURCE_DIR . 'rest/class-admin-options-controller.php';
require_once SOURCE_DIR . 'rest/class-collections-controller.php';
require_once SOURCE_DIR . 'rest/class-object-fields-controller.php';
require_once SOURCE_DIR . 'rest/class-object-image-controller.php';
require_once SOURCE_DIR . 'rest/class-remote-client-controller.php';
require_once SOURCE_DIR . 'rest/class-site-data-controller.php';
require_once SOURCE_DIR . 'rest/class-dashboard-health-controller.php';

/**
 * OAI-PMH
 */
require_once SOURCE_DIR . 'includes/oai-pmh.php';

/**
 * Widgets
 */
require_once SOURCE_DIR . 'widgets/class-associated-collection-widget.php';
require_once SOURCE_DIR . 'widgets/class-collection-tree-widget.php';
