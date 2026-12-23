<?php
/**
 * Creates the collection taxonomy for museum objects.
 *
 * This taxonomy replaces the previous dependency on WordPress categories
 * for associating objects with collections.
 *
 * @package MikeThicke\WPMuseum
 */

namespace MikeThicke\WPMuseum;

defined( 'ABSPATH' ) || exit;

/**
 * Register the collection taxonomy for museum objects.
 */
function register_collection_taxonomy() {
	$object_types = get_object_type_names();

	$labels = array(
		'name'                       => _x( 'Collections', 'taxonomy general name', 'wp-museum' ),
		'singular_name'              => _x( 'Collection', 'taxonomy singular name', 'wp-museum' ),
		'search_items'               => __( 'Search Collections', 'wp-museum' ),
		'popular_items'              => __( 'Popular Collections', 'wp-museum' ),
		'all_items'                  => __( 'All Collections', 'wp-museum' ),
		'parent_item'                => __( 'Parent Collection', 'wp-museum' ),
		'parent_item_colon'          => __( 'Parent Collection:', 'wp-museum' ),
		'edit_item'                  => __( 'Edit Collection', 'wp-museum' ),
		'update_item'                => __( 'Update Collection', 'wp-museum' ),
		'add_new_item'               => __( 'Add New Collection', 'wp-museum' ),
		'new_item_name'              => __( 'New Collection Name', 'wp-museum' ),
		'separate_items_with_commas' => __( 'Separate collections with commas', 'wp-museum' ),
		'add_or_remove_items'        => __( 'Add or remove collections', 'wp-museum' ),
		'choose_from_most_used'      => __( 'Choose from the most used collections', 'wp-museum' ),
		'menu_name'                  => __( 'Collections', 'wp-museum' ),
	);

	$args = array(
		'labels'            => $labels,
		'hierarchical'      => true,
		'public'            => true,
		'show_ui'           => true,
		'show_admin_column' => true,
		'show_in_nav_menus' => true,
		'show_tagcloud'     => false,
		'show_in_rest'      => true,
		'capabilities'      => array(
			'manage_terms' => WPM_PREFIX . 'edit_collections',
			'edit_terms'   => WPM_PREFIX . 'edit_collections',
			'delete_terms' => WPM_PREFIX . 'edit_collections',
			'assign_terms' => WPM_PREFIX . 'edit_objects',
		),
	);

	register_taxonomy( WPM_PREFIX . 'collection_tax', $object_types, $args );
}
add_action( 'init', __NAMESPACE__ . '\register_collection_taxonomy', 0 );

/**
 * Get collections for a museum object.
 *
 * @param int $post_id The ID of the museum object post.
 * @return array Array of collection term objects.
 */
function get_object_collection_terms( $post_id ) {
	$terms = wp_get_object_terms( $post_id, WPM_PREFIX . 'collection_tax' );
	return $terms;
}

/**
 * Get collection term links for a museum object.
 *
 * @param int    $post_id   The ID of the museum object post.
 * @param string $separator String separating each link.
 * @return string HTML string containing links to each collection.
 */
function object_collection_terms_string( $post_id, $separator = '' ) {
	$terms         = get_object_collection_terms( $post_id );
	$return_string = '';
	$hidden_terms  = unpublished_collection_term_ids();

	foreach ( $terms as $term ) {
		if ( in_array( $term->term_id, $hidden_terms, true ) ) {
			continue;
		}
		if ( '' !== $return_string ) {
			$return_string .= $separator;
		}
		// Prefer the collection post permalink so breadcrumbs land on the
		// curated collection page rather than the bare taxonomy archive
		// (#117). Fall back to the term archive if no matching post exists.
		$collection_post = get_collection_post_for_term( $term->term_id );
		$permalink       = $collection_post
			? get_permalink( $collection_post )
			: get_term_link( $term );
		$return_string  .= "<a href='" . esc_url( $permalink ) . "'>" . esc_html( $term->name ) . '</a>';
	}

	return $return_string;
}

/**
 * Get museum objects associated with a collection term.
 *
 * @param int    $term_id     The ID of the collection term.
 * @param string $post_status The publication status of the posts to retrieve.
 * @param bool   $include_children Whether to include objects from child collections.
 * @return array Array of WP_Post objects.
 */
function get_collection_term_objects( $term_id, $post_status = 'publish', $include_children = false ) {
	$mobject_kinds = get_object_type_names();

	$args = array(
		'post_type'      => $mobject_kinds,
		'post_status'    => $post_status,
		'posts_per_page' => -1,
		// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- collections are a taxonomy.
		'tax_query'      => array(
			array(
				'taxonomy'         => WPM_PREFIX . 'collection_tax',
				'field'            => 'term_id',
				'terms'            => $term_id,
				'include_children' => $include_children,
			),
		),
	);

	$query = new \WP_Query( $args );
	return $query->posts;
}

/**
 * Terms belonging to collections that have not been published.
 *
 * Every collection has a matching term from its first save, so that objects can
 * be added while it is still a draft. The taxonomy is public, though, and the
 * name of an unpublished collection shouldn't be.
 *
 * @return int[] Term IDs.
 */
function unpublished_collection_term_ids(): array {
	global $wpdb;
	return array_map(
		'intval',
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one indexed lookup, only for visitors' requests for collection terms; a stale answer could reveal an unpublished collection.
		$wpdb->get_col(
			$wpdb->prepare(
				"SELECT pm.meta_value FROM {$wpdb->postmeta} pm
				INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
				WHERE pm.meta_key = %s AND p.post_type = %s AND p.post_status <> 'publish'",
				WPM_PREFIX . 'collection_term_id',
				WPM_PREFIX . 'collection'
			)
		)
	);
}

/**
 * Leave unpublished collections out of anonymous REST requests for terms.
 *
 * @param array $args Arguments for get_terms().
 * @return array Filtered arguments.
 */
function hide_unpublished_collection_terms( $args ) {
	if ( ! current_user_can( WPM_PREFIX . 'edit_objects' ) ) {
		// phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- terms, not posts, and only the few unpublished collections.
		$args['exclude'] = array_merge(
			wp_parse_id_list( $args['exclude'] ?? [] ),
			unpublished_collection_term_ids()
		);
	}
	return $args;
}
add_filter( 'rest_' . WPM_PREFIX . 'collection_tax_query', __NAMESPACE__ . '\hide_unpublished_collection_terms' );

/**
 * Refuse anonymous REST requests for a single unpublished collection's term.
 *
 * @param \WP_REST_Response $response The response.
 * @param \WP_Term          $term     The term.
 * @return \WP_REST_Response|\WP_Error
 */
function hide_unpublished_collection_term( $response, $term ) {
	if (
		! current_user_can( WPM_PREFIX . 'edit_objects' ) &&
		in_array( $term->term_id, unpublished_collection_term_ids(), true )
	) {
		return new \WP_Error( 'rest_term_invalid', __( 'Term does not exist.', 'wp-museum' ), [ 'status' => 404 ] );
	}
	return $response;
}
add_filter( 'rest_prepare_' . WPM_PREFIX . 'collection_tax', __NAMESPACE__ . '\hide_unpublished_collection_term', 10, 2 );
