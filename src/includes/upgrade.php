<?php
/**
 * Activation, and data changes needed when the plugin is updated.
 *
 * @package MikeThicke\WPMuseum
 */

namespace MikeThicke\WPMuseum;

defined( 'ABSPATH' ) || exit;

/**
 * Runs when the plugin is activated.
 */
function activate_plugin() {
	db_version_check();
	install_default_kind_if_empty();
	add_museum_capabilities();
	request_rewrite_flush();
}

/**
 * Give options, a taxonomy and meta keys that had generic names the plugin's
 * prefix, so they can't collide with those of another plugin.
 *
 * Safe to run more than once: each step only acts on the old names.
 */
function migrate_unprefixed_names() {
	global $wpdb;

	$options = [
		'allow_remote_requests',
		'rest_authorized_domains',
		'clear_data_on_uninstall',
		'show_post_status',
		'collection_override_taxonomy',
	];
	foreach ( $options as $option ) {
		$value = get_option( $option, null );
		if ( null === $value ) {
			continue;
		}
		if ( null === get_option( WPM_PREFIX . $option, null ) ) {
			update_option( WPM_PREFIX . $option, $value );
		}
		delete_option( $option );
	}

	delete_option( 'allow_unregistered_requests' ); // Never had any effect.

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- runs once, when the plugin is updated.
	$wpdb->update(
		$wpdb->term_taxonomy,
		[ 'taxonomy' => WPM_PREFIX . 'collection_tag' ],
		[ 'taxonomy' => 'collection_tag' ]
	);

	$collection_keys = [
		'associated_category',
		'include_sub_collections',
		'include_child_categories',
		'single_page',
		'auto_collection',
		'object_tags',
	];
	foreach ( $collection_keys as $key ) {
		prefix_meta_key( $key, [ WPM_PREFIX . 'collection' ] );
	}
	prefix_meta_key( 'include_oai_pmh', get_object_type_names() );

	wp_cache_flush();
}

/**
 * Rename a post meta key to its prefixed form on posts of the given types.
 *
 * Very old versions stored some of these with the prefix already. Where a post
 * has both, the unprefixed one is what the editor has been showing, so it wins
 * unless it is empty.
 *
 * @param string   $key        The key without the prefix.
 * @param string[] $post_types Post types to change; other plugins may use the
 *                             same key on their own posts.
 */
function prefix_meta_key( string $key, array $post_types ) {
	global $wpdb;

	foreach ( $post_types as $post_type ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- runs once, when the plugin is updated.
		$post_ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT pm.post_id FROM {$wpdb->postmeta} pm
				INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
				WHERE pm.meta_key = %s AND p.post_type = %s",
				$key,
				$post_type
			)
		);
		foreach ( $post_ids as $post_id ) {
			$value = get_post_meta( (int) $post_id, $key, true );
			if ( '' !== $value || ! metadata_exists( 'post', (int) $post_id, WPM_PREFIX . $key ) ) {
				update_post_meta( (int) $post_id, WPM_PREFIX . $key, wp_slash( $value ) );
			}
			delete_post_meta( (int) $post_id, $key );
		}
	}
}
