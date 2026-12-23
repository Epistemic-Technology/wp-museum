<?php
/**
 * All actions and filters should go here, except those that are part of classes
 * (@see class-customposttype.php for example) or where it would cause unnessessary
 * complication (@see collection-post-type.php).
 *
 * @link https://developer.wordpress.org/reference/functions/add_action/
 * @link https://developer.wordpress.org/reference/functions/add_filter/
 * @link https://codex.wordpress.org/Plugin_API/Action_Reference Actions
 * @link https://codex.wordpress.org/Plugin_API/Filter_Reference Filters
 *
 * @package MikeThicke\WPMuseum
 */

namespace MikeThicke\WPMuseum;

defined( 'ABSPATH' ) || exit;

/*****************************************************************************
 *
 * Global Actions
 */

/**
 * Rewrite rules depend on the museum's object types, so they are rebuilt after
 * activation and whenever an object type is added, changed or removed.
 *
 * @see object-post-types.php::maybe_flush_rewrite_rules()
 */
add_action( 'init', __NAMESPACE__ . '\maybe_flush_rewrite_rules', 100 );

/**
 * Remove capabilities upon plugin deactivation (cleans up db).
 *
 * @see capabilities.php::remove_museum_capabilities()
 */
register_deactivation_hook(
	PLUGIN_FILE,
	__NAMESPACE__ . '\remove_museum_capabilities'
);

/**
 * Delete options and tables on plugin deletion.
 *
 * (If wpm_clear_data_on_uninstall is false, will not delete any data on uninstall.)
 *
 * @see cleanup.php:do_cleanup()
 */
register_uninstall_hook( PLUGIN_FILE, __NAMESPACE__ . '\do_cleanup' );

/**
 * Creates and registers museum object post types from database.
 *
 * @see object-post-types.php::create_mobject_post_types()
 */
add_action( 'init', __NAMESPACE__ . '\create_mobject_post_types', 1 );

/**
 * Check database version and update table schemas if necessary
 *
 * @see database-functions.php::db_version_check()
 */
add_action( 'plugins_loaded', __NAMESPACE__ . '\db_version_check', 10 );

/**
 * Register REST routes.
 *
 * @see rest.php::rest_routes()
 */
add_action( 'rest_api_init', __NAMESPACE__ . '\rest_routes' );

/**
 * Register object fields for users WordPress identifies late.
 *
 * @see object-post-types.php::register_fields_for_rest_user()
 */
add_filter( 'rest_pre_dispatch', __NAMESPACE__ . '\register_fields_for_rest_user', 1 );

/**
 * Keep lists of objects in the same order from page to page.
 *
 * @see object-functions.php::stable_object_order()
 */
add_filter( 'posts_orderby', __NAMESPACE__ . '\stable_object_order', 10, 2 );

/**
 * Register widgets
 *
 * @see widgets/class-associated-collection-widget.php
 * @see widget/class-collection-tree-widget.php
 */
add_action(
	'widgets_init',
	__NAMESPACE__ . '\register_associated_collection_widget'
);
add_action( 'widgets_init', __NAMESPACE__ . '\register_collection_tree_widget' );

/**
 * Register OAI-PMH meta fields.
 * Priority 2 ensures this runs after object post types are created (priority 1).
 *
 * @see oai-pmh.php::register_oai_pmh_meta()
 */
add_action( 'init', __NAMESPACE__ . "\\register_oai_pmh_meta", 2 );

/**
 * Add OAI-PMH rewrite rules.
 *
 * @see oai-pmh.php::add_oai_pmh_rewrite_rules()
 */
add_action( 'init', __NAMESPACE__ . '\\add_oai_pmh_rewrite_rules' );

/**
 * Add OAI-PMH query vars.
 *
 * @see oai-pmh.php::add_oai_pmh_query_vars()
 */
add_filter( 'query_vars', __NAMESPACE__ . '\\add_oai_pmh_query_vars' );

/**
 * Handle OAI-PMH requests.
 *
 * @see oai-pmh.php::handle_oai_pmh_request()
 */
add_action( 'template_redirect', __NAMESPACE__ . '\\handle_oai_pmh_request' );

/*****************************************************************************
 *
 * Global Filters
 */

/**
 * Allows for targetted searches of post_title and post_content.
 *
 * @see custom-post-type-functions.php::post_search_filter()
 */
add_filter( 'posts_where', __NAMESPACE__ . '\post_search_filter', 10, 2 );

/**
 * Extend search to also match catalogue ID fields on museum objects so
 * LinkControl and core's /wp/v2/search find objects by ID, not just title.
 *
 * @see object-functions.php::extend_object_search_to_cat_fields()
 */
add_filter( 'posts_search', __NAMESPACE__ . '\extend_object_search_to_cat_fields', 10, 2 );

add_filter(
	'posts_results',
	__NAMESPACE__ . '\add_object_results_to_main_search_query',
	10,
	2
);

/*****************************************************************************
 *
 * Admin Actions
 */

/**
 * Add appropriate capabilities for museum object post types.
 *
 * @see capabilities.php::add_museum_capabilities()
 */
add_action( 'admin_init', __NAMESPACE__ . '\add_museum_capabilities' );

/**
 * Adds a link to the parent post for child posts.
 *
 * @see object-post-types.php::add_object_parent_link
 */
add_action( 'edit_form_top', __NAMESPACE__ . '\add_object_parent_link' );

/**
 * Adds quick browse page to all museum object post types.
 *
 * @see quick-browse.php::add_quick_browse()
 */
add_action( 'admin_menu', __NAMESPACE__ . '\add_quick_browse' );

/**
 * Output csv to save.
 *
 * @see import-export.php::export_csv
 */
add_action( 'admin_menu', __NAMESPACE__ . '\export_csv' );

/**
 * Filter object admin lists by dashboard health check results.
 *
 * @see health-list-filters.php::filter_object_list_by_health
 * @see health-list-filters.php::health_filter_admin_notice
 */
add_filter( 'posts_clauses', __NAMESPACE__ . '\filter_object_list_by_health', 10, 2 );
add_action( 'admin_notices', __NAMESPACE__ . '\health_filter_admin_notice' );

/**
 * Creates settings for customizer.
 */
add_action( 'customize_register', __NAMESPACE__ . '\register_customization' );

add_action( 'admin_enqueue_scripts', __NAMESPACE__ . '\enqueue_admin_react' );

add_action( 'admin_menu', __NAMESPACE__ . '\create_admin_react_pages' );

/**
 * Enqueues admin scripts
 *
 * @see admin/admin-style.css
 */
add_action(
	'admin_enqueue_scripts',
	function () {
		wp_enqueue_style(
			WPM_PREFIX . 'admin-styles',
			WPM_BASE_URL . 'admin/admin-style.css',
			[],
			PLUGIN_VERSION
		);
	}
);

/*****************************************************************************
 *
 * Admin Filters
 */

/**
 * Add 'Museum' category to Gutenberg block categories.
 *
 * @see blocks.php::add_museum_block_category()
 */
add_filter(
	'block_categories_all',
	__NAMESPACE__ . '\add_museum_block_category'
);

/*****************************************************************************
 *
 * Frontend Actions
 */

/**
 * Load general css for frontend, plus the styles set in the customizer.
 *
 * @see display-functions.php::object_css()
 */
add_action(
	'wp_enqueue_scripts',
	function () {
		wp_enqueue_style(
			WPM_PREFIX . 'frontend-styles',
			WPM_BASE_URL . 'style.css',
			[],
			PLUGIN_VERSION
		);
		wp_add_inline_style( WPM_PREFIX . 'frontend-styles', object_css() );
	}
);

/**
 * Add post status and visibility indiccator to the WP admin bar.
 *
 * @see display.php::post_status_indicator()
 */
add_action( 'admin_bar_menu', __NAMESPACE__ . '\post_status_indicator', 50, 1 );

/*****************************************************************************
 *
 * Frontend Filters
 */

/**
 * Filter to add link text to content containing text patterns matching
 * schema (regular expression) of object's id field as set in object
 * admin page.
 *
 * @see object-post-types.php::link_objects_by_id()
 */
add_filter( 'the_content', __NAMESPACE__ . '\link_objects_by_id' );

/**
 * Generates excerpts for museum objects.
 *
 * @see display.php::mobject_excerpt_filter()
 */
add_filter( 'get_the_excerpt', __NAMESPACE__ . '\mobject_excerpt_filter', 10, 2 );

/**
 * Adds collection breadcrumbs to museum object posts.
 *
 * @see display.php::mobject_collection_breadcrumbs()
 */
add_filter(
	'the_content',
	__NAMESPACE__ . '\mobject_collection_breadcrumbs',
	10,
	2
);

add_filter(
	'post_thumbnail_id',
	__NAMESPACE__ . '\filter_object_thumbnail_id',
	10,
	2
);

/**
 * Redirects collection taxonomy archives to collection pages.
 *
 * @see collection-functions.php::collection_redirect()
 */
add_action( 'template_redirect', __NAMESPACE__ . '\collection_redirect' );
