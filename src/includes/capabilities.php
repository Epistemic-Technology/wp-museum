<?php
/**
 * Defines capabilities for museum objects and collections.
 *
 * @package MikeThicke\WPMuseum
 */

namespace MikeThicke\WPMuseum;

defined( 'ABSPATH' ) || exit;

/**
 * Capabilities each role is given, without the plugin's prefix.
 *
 * @return array<string, string[]> Role name => capabilities.
 */
function museum_role_capabilities(): array {
	$all    = [ 'edit', 'publish', 'delete', 'edit_others', 'edit_published', 'read_private' ];
	$author = [ 'edit', 'edit_others', 'edit_published' ];
	$roles  = [];
	foreach (
		[
			'administrator' => $all,
			'editor'        => $all,
			'author'        => $author,
		] as $role => $actions
	) {
		foreach ( [ 'objects', 'collections' ] as $type ) {
			foreach ( $actions as $action ) {
				$roles[ $role ][] = $action . '_' . $type;
			}
		}
	}
	return $roles;
}

/**
 * Callback to add capabilities for custom post types.
 */
function add_museum_capabilities() {
	foreach ( museum_role_capabilities() as $role_name => $capabilities ) {
		$role = get_role( $role_name );
		if ( ! $role ) {
			continue; // The site has removed this role.
		}
		foreach ( $capabilities as $capability ) {
			if ( ! isset( $role->capabilities[ WPM_PREFIX . $capability ] ) ) {
				$role->add_cap( WPM_PREFIX . $capability );
			}
		}
	}
}

/**
 * Callback to remove capabilities. Called on plugin deactivation.
 */
function remove_museum_capabilities() {
	foreach ( array_keys( wp_roles()->roles ) as $role_name ) {
		$role = get_role( $role_name );
		foreach ( array_keys( $role->capabilities ) as $capability ) {
			if ( preg_match( '/^' . WPM_PREFIX . '.*_(objects|collections|exhibits)$/', $capability ) ) {
				$role->remove_cap( $capability );
			}
		}
	}
	flush_rewrite_rules();
}
