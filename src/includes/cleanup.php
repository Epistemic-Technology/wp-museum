<?php
/**
 * Deletes museum data when the plugin is deleted, if the site has asked for it.
 *
 * @package MikeThicke\WPMuseum
 */

namespace MikeThicke\WPMuseum;

defined( 'ABSPATH' ) || exit;

/**
 * Uninstall callback. Cleans up each site of a network according to that
 * site's own setting.
 */
function do_cleanup() {
	if ( ! is_multisite() ) {
		clean_up_site();
		return;
	}
	foreach ( get_sites(
		[
			'fields' => 'ids',
			'number' => 0,
		]
	) as $site_id ) {
		switch_to_blog( $site_id );
		clean_up_site();
		restore_current_blog();
	}
}

/**
 * Delete the current site's museum objects, collections, settings and tables.
 *
 * Images stay in the media library, where they may be used by other content.
 *
 * @return bool True if data has been cleared, false if the site keeps its data.
 */
function clean_up_site(): bool {
	global $wpdb;

	if ( ! get_option( WPM_PREFIX . 'clear_data_on_uninstall', false ) ) {
		return false;
	}

	// `init` has already run by the time the plugin is loaded for uninstall,
	// so the taxonomies have to be registered before terms can be deleted.
	register_collection_taxonomy();
	register_collection_tag_taxonomy();

	$post_types   = get_object_type_names();
	$post_types[] = WPM_PREFIX . 'collection';
	foreach ( $post_types as $post_type ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- runs once, on uninstall.
		$post_ids = $wpdb->get_col(
			$wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s", $post_type )
		);
		foreach ( $post_ids as $post_id ) {
			wp_delete_post( (int) $post_id, true );
		}
	}

	foreach ( [ WPM_PREFIX . 'collection_tax', WPM_PREFIX . 'collection_tag' ] as $taxonomy ) {
		$term_ids = get_terms(
			[
				'taxonomy'   => $taxonomy,
				'hide_empty' => false,
				'fields'     => 'ids',
			]
		);
		if ( is_array( $term_ids ) ) {
			foreach ( $term_ids as $term_id ) {
				wp_delete_term( (int) $term_id, $taxonomy );
			}
		}
	}

	delete_mobject_kinds_table();
	delete_mobject_fields_table();
	delete_remote_clients_table();

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- runs once, on uninstall.
	$option_names = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s",
			$wpdb->esc_like( WPM_PREFIX ) . '%',
			$wpdb->esc_like( '_transient_' . WPM_PREFIX ) . '%',
			$wpdb->esc_like( 'widget_' . WPM_PREFIX ) . '%'
		)
	);
	foreach ( $option_names as $option_name ) {
		delete_option( $option_name );
	}

	return true;
}
