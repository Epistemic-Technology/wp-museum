<?php
/**
 * React for Museum Administration screens.
 *
 * @package MikeThicke\WPMuseum
 */

namespace MikeThicke\WPMuseum;

defined( 'ABSPATH' ) || exit;

/**
 * Enqueue script and style.
 *
 * @param string $hook_suffix The current admin page.
 */
function enqueue_admin_react( $hook_suffix ) {
	if ( ! strpos( $hook_suffix, 'wpm-react-admin' ) ) {
		return;
	}

	$asset_file = include WPM_BUILD_DIR . 'admin-react.asset.php';
	wp_enqueue_script(
		WPM_PREFIX . 'admin-react',
		WPM_BUILD_URL . 'admin-react.js',
		$asset_file['dependencies'],
		$asset_file['version'],
		true
	);

	wp_set_script_translations( WPM_PREFIX . 'admin-react', 'wp-museum' );

	wp_localize_script(
		WPM_PREFIX . 'admin-react',
		'wpmAdminData',
		array(
			'csvExportNonce' => wp_create_nonce( 'wpm_export_csv' ),
			'ajaxUrl'        => admin_url( 'admin-ajax.php' ),
			'pluginVersion'  => PLUGIN_VERSION,
			'wpVersion'      => get_bloginfo( 'version' ),
			'phpVersion'     => phpversion(),
			'phpMemoryLimit' => ini_get( 'memory_limit' ),
			'dbTablesOk'     => count( missing_museum_tables() ) === 0,
		)
	);

	wp_enqueue_style(
		WPM_PREFIX . 'admin-react-style',
		WPM_BUILD_URL . 'admin.css',
		[],
		filemtime( WPM_BUILD_DIR . 'admin.css' )
	);
}

/**
 * Create Admin pages with hooks for React apps.
 */
function create_admin_react_pages() {
	add_menu_page(
		__( 'Museum Administration', 'wp-museum' ),
		__( 'Museum Administration', 'wp-museum' ),
		'manage_options',
		'wpm-react-admin',
		__NAMESPACE__ . '\react_admin_dashboard',
		museum_icon(),
		78
	);

	add_submenu_page(
		'wpm-react-admin',
		__( 'Dashboard', 'wp-museum' ),
		__( 'Dashboard', 'wp-museum' ),
		'manage_options',
		'wpm-react-admin',
		__NAMESPACE__ . '\react_admin_dashboard'
	);

	add_submenu_page(
		'wpm-react-admin',
		__( 'General', 'wp-museum' ),
		__( 'General', 'wp-museum' ),
		'manage_options',
		'wpm-react-admin-general',
		__NAMESPACE__ . '\react_admin_general'
	);

	add_submenu_page(
		'wpm-react-admin',
		__( 'Objects', 'wp-museum' ),
		__( 'Objects', 'wp-museum' ),
		'manage_options',
		'wpm-react-admin-objects',
		__NAMESPACE__ . '\react_admin_objects'
	);

	add_submenu_page(
		'wpm-react-admin',
		__( 'Remote Access', 'wp-museum' ),
		__( 'Remote Access', 'wp-museum' ),
		'manage_options',
		'wpm-react-admin-museum-remote',
		__NAMESPACE__ . '\react_admin_remote'
	);

	add_submenu_page(
		'wpm-react-admin',
		__( 'OAI-PMH', 'wp-museum' ),
		__( 'OAI-PMH', 'wp-museum' ),
		'manage_options',
		'wpm-react-admin-oai-pmh',
		__NAMESPACE__ . '\react_admin_omi_pmh'
	);
}

/**
 * Render the component for the admin dashboard.
 */
function react_admin_dashboard() {
	echo "<div id='wpm-react-admin-app-container-dashboard'></div>";
}

/**
 * Render the component for the general admin page.
 */
function react_admin_general() {
	echo "<div id='wpm-react-admin-app-container-general'></div>";
}

/**
 * Render the component for the objects admin page.
 */
function react_admin_objects() {
	echo "<div id='wpm-react-admin-app-container-objects'></div>";
}

/**
 * Render the component for the museum remote admin page.
 */
function react_admin_remote() {
	echo "<div id='wpm-react-admin-app-container-remote'></div>";
}

/**
 * Render the component for the OAI-PMH admin page.
 */
function react_admin_omi_pmh() {
	echo "<div id='wpm-react-admin-app-container-oai-pmh'></div>";
}
