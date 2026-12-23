<?php
/**
 * Functions for interfacing with object post types.
 *
 * @package MikeThicke\WPMuseum
 * @see object_post_types.php
 */

namespace MikeThicke\WPMuseum;

defined( 'ABSPATH' ) || exit;

/**
 * List of WordPress type names for all objects in database.
 *
 * @return Array List of WordPress custom post type names.
 */
function get_object_type_names(): array {
	$mobject_kinds = get_mobject_kinds();
	$type_names    = [];
	foreach ( $mobject_kinds as $kind ) {
		$type_names[] = $kind->type_name;
	}
	return $type_names;
}

/**
 * Get all Museum Object posts.
 *
 * @param string|null $type Retrieve objects of a specific type.
 * @param string      $post_status Publication status of posts to retrieve.
 *
 * @return [WP_POST] Array of posts with object post types.
 */
function get_object_posts( $type = null, $post_status = 'any' ) {
	if ( $type ) {
		$post_types = [ $type ];
	} else {
		$post_types = get_object_type_names();
	}
	return get_posts(
		[
			'numberposts' => -1,
			'post_type'   => $post_types,
			'post_status' => $post_status,
		]
	);
}

/**
 * Whether the current user may see unpublished objects and non-public fields.
 *
 * Tied to the museum capabilities rather than core's `edit_posts`, which
 * contributors hold even though they have no access to museum objects.
 */
function can_view_unpublished_objects(): bool {
	return current_user_can( WPM_PREFIX . 'edit_others_objects' );
}

/**
 * Meta `auth_callback`: whoever may edit an object may edit its fields.
 *
 * @param bool   $allowed  Unused.
 * @param string $meta_key Unused.
 * @param int    $post_id  The object.
 */
function can_edit_object_meta( $allowed, $meta_key, $post_id ): bool {
	return current_user_can( 'edit_post', $post_id );
}

/**
 * Post statuses of museum objects that the current user may list.
 *
 * @return string|string[] A value for WP_Query's `post_status`.
 */
function viewable_object_statuses() {
	if ( ! can_view_unpublished_objects() ) {
		return 'publish';
	}
	if ( current_user_can( WPM_PREFIX . 'read_private_objects' ) ) {
		return 'any';
	}
	return [ 'publish', 'future', 'draft', 'pending' ];
}

/**
 * Whether the current user may read a museum post.
 *
 * @param \WP_Post|int|null $post       The post or its ID.
 * @param string[]          $post_types Post types the caller is willing to show.
 */
function can_read_museum_post( $post, array $post_types ): bool {
	$post = $post ? get_post( $post ) : null;
	if ( ! $post || ! in_array( $post->post_type, $post_types, true ) ) {
		return false;
	}
	if ( 'publish' === $post->post_status && '' === $post->post_password ) {
		return true;
	}
	return current_user_can( 'publish' === $post->post_status ? 'edit_post' : 'read_post', $post->ID );
}

/**
 * Finds custom post object for a WordPress custom post type name.
 *
 * @param string $type_name The WordPress custom post type name.
 *
 * @return ObjectKind An object representing the museum object kind.
 */
function kind_from_type( $type_name ) {
	$mobject_kinds = get_mobject_kinds();
	foreach ( $mobject_kinds as $object_kind ) {
		if ( $object_kind->type_name === $type_name ) {
			return $object_kind;
		}
	}
	return false;
}

/**
 * Finds museum object kind from a particular post.
 *
 * @param WP_Post $post_type A WordPress post with a custom post type.
 *
 * @return ObjectKind The kind of that object.
 */
function kind_from_post( $post_type ) {
	return kind_from_type( $post_type->post_type );
}

/**
 * Save object image gallery array.
 *
 * This function used to take an associative array of image_id => sort_order
 * but now just takes a simple ordered array.
 *
 * @param array $attached_image_array Ordered array of image ids.
 * @param int   $post_id The id of post containing the image gallery.
 *
 * @return bool  True if successful.
 */
function set_object_image_box_attachments( $attached_image_array, $post_id ) {
	if ( ! is_array( $attached_image_array ) ) {
		return false;
	}
	update_post_meta( $post_id, 'wpm_gallery_attach_ids', $attached_image_array );

	return true;
}

/**
 * Get image gallery array for an object.
 *
 * @param int $post_id The id of the post containing the image gallery.
 *
 * @return [int=>int] An array of image_id => sort_order
 */
function get_object_image_attachments( $post_id ) {
	$attached_image_array = [];
	$attach_ids           = get_post_meta( $post_id, 'wpm_gallery_attach_ids', true );
	if ( ! is_array( $attach_ids ) ) {
		return [];
	}
	$attach_ids = array_map(
		function ( $item ) {
			return intval( $item );
		},
		$attach_ids
	);
	return array_flip( $attach_ids );
}


/**
 * Gets all descendent posts (recursive children) of a post.
 *
 * @param int    $post_id        A post.
 * @param string $post_status    The publication status of descendent posts to retrieve.
 *
 * @return [WP_Post] Array of descendent posts.
 */
function get_post_descendants( $post_id, $post_status = 'publish' ) {
	$parent_post = get_post( $post_id );
	$descendants = [];
	$children    = get_posts(
		[
			'numberposts' => -1,
			'post_status' => $post_status,
			'post_type'   => $parent_post->post_type,
			'post_parent' => $post_id,
		]
	);
	foreach ( $children as $child ) {
		$grand_children = get_post_descendants( $child->ID, $post_status );
		$descendants    = array_merge( $descendants, $grand_children );
	}
	$descendants = array_merge( $descendants, $children );
	return $descendants;
}

/**
 * Returns an object post from cat_id.
 *
 * @param ObjectKind / int $kind    Kind or kind id corresponding to the object.
 * @param string           $cat_id  The post's catalog id field.
 * @param string           $post_status The post's status.
 *
 * @return WP_Post|null A WordPress post matching that id, or null.
 */
function get_object_post_from_id( $kind, $cat_id, $post_status = 'any' ) {
	if ( is_int( $kind ) ) {
		$kind = get_kind( $kind );
	}
	$id_field = get_mobject_field( $kind->kind_id, $kind->cat_field_id );

	if ( ! $id_field ) {
		return null;
	}

	$args  = [
		'post_type'   => $kind->type_name,
		'post_status' => $post_status,
		// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- looks up objects or collections by a value kept in post meta.
		'meta_key'    => $id_field->slug,
		// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- looks up objects or collections by a value kept in post meta.
		'meta_value'  => $cat_id,
	];
	$posts = get_posts( $args );
	if ( 1 === count( $posts ) ) {
		return $posts[0];
	} else {
		return null;
	}
}

/**
 * Gets thumbnail for object if there is one, or first image if not.
 *
 * @param int $post_id WordPress post_id of object.
 *
 * @return Array Array of image data [url, height, width] or [] if none.
 */
function get_object_thumbnail( int $post_id ): array {
	$attach_id = get_object_thumbnail_id( $post_id );

	if ( $attach_id !== false ) {
		$img_data = wp_get_attachment_image_src( $attach_id, 'thumbnail' );
	} else {
		$img_data = [];
	}

	// The attachment may have been deleted from the media library.
	return $img_data ? $img_data : [];
}

/**
 * Gets thumbnail ID for object if there is one, or first image ID if not.
 *
 * @param int $post_id WordPress post_id of object.
 *
 * @return int Thumbnail ID or 0 if none.
 */
function get_object_thumbnail_id( int $post_id ): int|false {
	$attach_id = false;

	$thumbnail_id = (int) get_post_meta( $post_id, '_thumbnail_id', true );
	if ( $thumbnail_id !== 0 ) {
		$attach_id = $thumbnail_id;
	} else {
		$attachments = get_object_image_attachments( $post_id );
		if ( count( $attachments ) > 0 ) {
			reset( $attachments );
			$attach_id = key( $attachments );
		}
	}

	return $attach_id;
}

/**
 * Adds filters that alter the WordPress query to search meta fields.
 *
 * Search has do deal with post meta in three ways:
 *     (1) If not searching just the title, does meta value match search text?
 *     (2) Filter against checked flags.
 *     (3) Filter against search fields.
 *
 * The standard meta_query parameter only filters results, so it cannot
 * handle (1). Therefore we use WP_Meta_Query to generate the WHERE and
 * JOIN clauses for the meta query and then add them to the final query
 * using filters.
 *
 * First, if ! only_title, we construct (1), OR it to the existing WHERE clause,
 * and put parentheses around it.
 *
 * Then, we construct (2) and (3) with a different WP_Meta_Query object, and
 * AND that to the WHERE clause.
 *
 * Finally, we add the postmeta table to the JOIN clause.
 *
 * @param array       $search_terms     Associative array of search terms.
 *        boolean     ['onlyTitle']     If true, don't search fields for main search text.
 *                                      (But will search boolean search terms.)
 *        string      ['searchText']    The main search text.
 *        [string]    ['selectedFlags'] Array of keys of meta fields that must be true.
 *        Array       ['searchFields']  Associative array of fields and values that filter search
 *                                      results.
 * @param Object_Kind $kind             Museum object kind to be searched, or array of kinds.
 *        [Object_Kind]
 *
 * Note: this function adds filters that alter the WordPress query, so it
 * shouldn't be called on any page that queries standard WordPress posts. It is
 * intended to support REST requests and should only be used in that context.
 */
function add_object_meta_query_filter( $search_terms, $kind ): ?callable {
	$public_fields_only = ! can_view_unpublished_objects();
	$searchable_slugs   = [];
	foreach ( is_array( $kind ) ? $kind : [ $kind ] as $single_kind ) {
		foreach ( get_mobject_fields( $single_kind->kind_id, $public_fields_only ) as $field ) {
			$searchable_slugs[] = $field->slug;
		}
	}

	// (1) Does any of the object's field values match the search text? These
	// are OR'd into WordPress's own title/excerpt/content search, so a post
	// that matches on title alone has to survive them.
	$search_all_fields_sql = '';
	if (
		empty( $search_terms['onlyTitle'] ) &&
		! empty( $search_terms['searchText'] )
	) {
		$field_clauses = [];
		foreach ( array_unique( $searchable_slugs ) as $slug ) {
			$field_clauses[] = meta_value_exists_sql(
				$slug,
				$search_terms['searchText'],
				'LIKE'
			);
		}
		if ( ! empty( $field_clauses ) ) {
			$search_all_fields_sql = '(' . implode( ' OR ', $field_clauses ) . ')';
		}
	}

	// (2) Flags that must be set and (3) per-field filters. Unlike (1) these
	// narrow the result set, so they are AND'd on.
	$meta_filter_clauses = [];
	// Only fields the visitor may see can be searched: anything else would let
	// them guess at private values, or at unrelated post meta.
	if ( ! empty( $search_terms['selectedFlags'] ) && is_array( $search_terms['selectedFlags'] ) ) {
		foreach ( $search_terms['selectedFlags'] as $set_flag ) {
			if ( ! in_array( $set_flag, $searchable_slugs, true ) ) {
				$meta_filter_clauses[] = '1 = 0';
				continue;
			}
			$meta_filter_clauses[] = meta_value_exists_sql( $set_flag, '1', '=' );
		}
	}
	if ( ! empty( $search_terms['searchFields'] ) && is_array( $search_terms['searchFields'] ) ) {
		foreach ( $search_terms['searchFields'] as $search_field ) {
			if ( ! isset( $search_field['field'], $search_field['search'] ) || '' === $search_field['search'] ) {
				continue; // A row the visitor hasn't filled in.
			}
			if (
				! is_string( $search_field['search'] ) ||
				! in_array( $search_field['field'], $searchable_slugs, true )
			) {
				$meta_filter_clauses[] = '1 = 0';
				continue;
			}
			$date_range = json_decode( $search_field['search'], true );
			if ( is_array( $date_range ) ) {
				$meta_filter_clauses[] = meta_date_range_sql( $search_field['field'], $date_range );
				continue;
			}
			$meta_filter_clauses[] = meta_value_exists_sql(
				$search_field['field'],
				$search_field['search'],
				'LIKE'
			);
		}
	}
	$meta_filter_sql = empty( $meta_filter_clauses )
		? ''
		: ' AND ' . implode( ' AND ', $meta_filter_clauses );

	if ( '' === $search_all_fields_sql && '' === $meta_filter_sql ) {
		return null;
	}

	$where_filter = function (
		$where,
		$query
	) use (
		$search_all_fields_sql,
		$meta_filter_sql
	) {
		if ( ! is_object_query( $query ) ) {
			return $where;
		}
		global $wpdb;
		$new_where = $where;
		if ( '' !== $search_all_fields_sql ) {
			/*
			 * Splice the field clauses into WordPress's search
			 * parenthetical, just ahead of its post_title comparison, so
			 * they join that OR chain.
			 */
			$start_index = strpos( $where, $wpdb->posts . '.post_title' );
			if ( false === $start_index ) {
				return $where;
			}
			$new_where =
				substr( $where, 0, $start_index ) .
				$search_all_fields_sql .
				' OR ' .
				substr( $where, $start_index );
		}
		return $new_where . $meta_filter_sql;
	};

	add_filter( 'posts_where', $where_filter, 10, 2 );

	// Returned so a caller that runs one query inside a page render can take
	// the filter off again; the REST handler is the whole request and leaves
	// it in place.
	return $where_filter;
}

/**
 * Translate search parameters into WP_Query arguments for museum objects.
 *
 * Shared by the REST search route and the server-rendered blocks, so both
 * answer a search the same way. Recognised keys in $params: `page`,
 * `per_page`, `status`, `onlyTitle`, `searchText` (or `s`), `post_title`,
 * `post_content`, `selectedCollections`, `selectedTags`, and any field slug
 * (an exact match, or a substring match when the value starts with `~`).
 *
 * @param array        $params Search parameters, eg. WP_REST_Request::get_params().
 * @param ObjectKind[] $kinds  Kinds to search.
 * @return array {
 *     @type array         $args         Arguments for WP_Query.
 *     @type callable|null $where_filter The posts_where filter that was added
 *                                       for full-text field matching, if any.
 * }
 */
function prepare_object_search( array $params, array $kinds ): array {
	$kind_type_list = array_map( fn( $x ) => $x->type_name, $kinds );

	$paged = intval( $params['page'] ?? 0 );
	if ( empty( $paged ) ) {
		$paged = 1;
	}
	$per_page = intval( $params['per_page'] ?? 0 );
	if ( empty( $per_page ) ) {
		$per_page = DEFAULT_NUMBERPOSTS;
	}

	$post_status        = viewable_object_statuses();
	$public_fields_only = ! can_view_unpublished_objects();
	if ( 'publish' === ( $params['status'] ?? '' ) ) {
		$post_status = 'publish';
	}

	$only_title = ! empty( $params['onlyTitle'] );

	$query_args = [
		'post_type'        => $kind_type_list,
		'post_status'      => $post_status,
		'paged'            => $paged,
		'posts_per_page'   => $per_page,
		'suppress_filters' => false,
	];

	if ( ! $only_title ) {
		$kinds_field_slugs = [];
		foreach ( $kinds as $kind ) {
			$kind_fields       = get_mobject_fields( $kind->kind_id, $public_fields_only );
			$kinds_field_slugs = array_merge(
				$kinds_field_slugs,
				array_map( fn( $x ) => $x->slug, $kind_fields )
			);
		}
		$meta_query = [ 'relation' => 'AND' ];
		foreach ( $kinds_field_slugs as $slug ) {
			$field_query = $params[ $slug ] ?? '';
			$field_query = is_scalar( $field_query ) ? sanitize_text_field( (string) $field_query ) : '';
			if ( substr( $field_query, 0, 1 ) === '~' ) {
				$comparator  = 'LIKE';
				$field_query = substr( $field_query, 1 );
			} else {
				$comparator = '=';
			}
			if ( ! empty( $field_query ) ) {
				$meta_query[] = [
					'key'     => $slug,
					'value'   => $field_query,
					'compare' => $comparator,
				];
			}
		}
		if ( count( $meta_query ) > 1 ) {
			//phpcs:ignore WordPress.DB.SlowDBQuery --Slow query is not avoidable.
			$query_args['meta_query'] = $meta_query;
		}
	}

	$where_filter  = null;
	$search_string = sanitize_text_field( (string) ( $params['searchText'] ?? '' ) );
	if ( ! $search_string ) {
		$search_string = sanitize_text_field( (string) ( $params['s'] ?? '' ) );
	}
	if ( $search_string ) {
		$query_args['s'] = $search_string;
		$where_filter    = add_object_meta_query_filter(
			[
				'searchText' => $search_string,
				'onlyTitle'  => $only_title,
			],
			$kinds
		);
	}
	if ( $only_title ) {
		$query_args['search_columns'] = [ 'post_title' ];
		$query_args['wpm_only_title'] = true; // Leave catalogue IDs out of it.
	}
	$title_query = sanitize_text_field( (string) ( $params['post_title'] ?? '' ) );
	if ( ! empty( $title_query ) ) {
		$query_args['post_title'] = $title_query;
	}
	$content_query = sanitize_text_field( (string) ( $params['post_content'] ?? '' ) );
	if ( ! empty( $content_query ) && ! $only_title ) {
		$query_args['post_content'] = $content_query;
	}

	// Filter by collection. Collections flagged to include sub-collections
	// match descendants of their term as well.
	$selected_collections = $params['selectedCollections'] ?? null;
	$tax_query            = false;
	if ( ! empty( $selected_collections ) && is_array( $selected_collections ) ) {
		$include_children_terms = [];
		$regular_terms          = [];

		foreach ( $selected_collections as $collection_id ) {
			$collection_id = intval( $collection_id );
			$term_id       = get_collection_term_id( $collection_id );
			if ( ! $term_id ) {
				continue;
			}
			if ( get_post_meta( $collection_id, 'wpm_include_sub_collections', true ) ) {
				$include_children_terms[] = intval( $term_id );
			} else {
				$regular_terms[] = intval( $term_id );
			}
		}

		$children_clause = [
			'taxonomy'         => WPM_PREFIX . 'collection_tax',
			'field'            => 'term_id',
			'terms'            => $include_children_terms,
			'include_children' => true,
		];
		$regular_clause  = [
			'taxonomy'         => WPM_PREFIX . 'collection_tax',
			'field'            => 'term_id',
			'terms'            => $regular_terms,
			'include_children' => false,
		];
		if ( ! empty( $include_children_terms ) && ! empty( $regular_terms ) ) {
			$tax_query = [
				'relation' => 'OR',
				$children_clause,
				$regular_clause,
			];
		} elseif ( ! empty( $include_children_terms ) ) {
			$tax_query = $children_clause;
		} elseif ( ! empty( $regular_terms ) ) {
			$tax_query = $regular_clause;
		}
	}
	if ( $tax_query ) {
		$query_args['tax_query'] = [ $tax_query ]; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
	}

	$tags = $params['selectedTags'] ?? null;
	if ( ! empty( $tags ) && is_array( $tags ) ) {
		$query_args['tag_slug__in'] = $tags;
	}

	return [
		'args'         => $query_args,
		'where_filter' => $where_filter,
	];
}

/**
 * SQL condition for an object having a date field within a range.
 *
 * Date fields are stored as YYYY-MM-DD, which sorts as text.
 *
 * @param string $meta_key   Slug of the field.
 * @param array  $date_range Optional `fromDate` and `toDate`, both inclusive.
 * @return string SQL that is always true if neither date is given.
 */
function meta_date_range_sql( $meta_key, array $date_range ) {
	global $wpdb;

	$conditions = '';
	foreach ( [
		'fromDate' => '>=',
		'toDate'   => '<=',
	] as $bound => $operator ) {
		$date = $date_range[ $bound ] ?? '';
		if ( is_string( $date ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
			$conditions .= $wpdb->prepare( " AND wpm_match.meta_value {$operator} %s", $date ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}
	}
	if ( '' === $conditions ) {
		return '1 = 1';
	}

	return $wpdb->prepare(
		"EXISTS ( SELECT 1 FROM {$wpdb->postmeta} AS wpm_match
			WHERE wpm_match.post_id = {$wpdb->posts}.ID
			AND wpm_match.meta_value <> ''
			AND wpm_match.meta_key = %s",
		$meta_key
	) . $conditions . ' )';
}

/**
 * Builds an EXISTS clause matching one meta key/value against the post the
 * outer query is considering.
 *
 * Correlated subqueries rather than a join: the field clauses for a full-text
 * search are OR'd against the title and content comparisons, and a join would
 * decide membership before that OR was ever evaluated — an object with no
 * postmeta rows would be dropped however well its title matched. Subqueries
 * also keep one row per post, so the query needs no DISTINCT.
 *
 * @param string $meta_key   The meta key to match.
 * @param string $meta_value The value to match against.
 * @param string $compare    Either '=' for an exact match or 'LIKE' for a
 *                           substring match.
 * @return string A SQL fragment, already prepared.
 */
function meta_value_exists_sql( $meta_key, $meta_value, $compare = '=' ) {
	global $wpdb;

	if ( 'LIKE' === strtoupper( $compare ) ) {
		//phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared --Table names are not parameterizable.
		return $wpdb->prepare(
			"EXISTS ( SELECT 1 FROM {$wpdb->postmeta} AS wpm_match
				WHERE wpm_match.post_id = {$wpdb->posts}.ID
				AND wpm_match.meta_key = %s
				AND wpm_match.meta_value LIKE %s )",
			$meta_key,
			'%' . $wpdb->esc_like( $meta_value ) . '%'
		);
	}

	//phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared --Table names are not parameterizable.
	return $wpdb->prepare(
		"EXISTS ( SELECT 1 FROM {$wpdb->postmeta} AS wpm_match
			WHERE wpm_match.post_id = {$wpdb->posts}.ID
			AND wpm_match.meta_key = %s
			AND wpm_match.meta_value = %s )",
		$meta_key,
		$meta_value
	);
}

function is_object_query( \WP_Query $query ): bool {
	$type         = $query->query_vars['post_type'];
	$object_types = get_object_type_names();
	if ( is_array( $type ) ) {
		return count( array_intersect( $type, $object_types ) ) > 0;
	}
	return in_array( $type, $object_types, true );
}

function add_object_results_to_main_search_query(
	array $posts,
	\WP_Query $query
): array {
	// Only the public site search. Admin list tables and searches limited to
	// one post type (eg. a shop's product search) are left alone.
	if ( is_admin() || ! $query->is_main_query() || ! $query->is_search() ) {
		return $posts;
	}
	if ( empty( $query->query['s'] ) || ! is_string( $query->query['s'] ) || ! empty( $query->query['post_type'] ) ) {
		return $posts;
	}
	// Results are appended once, after the site's own first page.
	$kinds = array_filter( get_mobject_kinds(), fn( $kind ) => ! $kind->exclude_from_search );
	if ( $query->is_paged() || ! $kinds ) {
		return $posts;
	}
	// Prevent infinite recursion
	if (
		isset( $query->query_vars['post_type'] ) &&
		is_array( $query->query_vars['post_type'] )
	) {
		foreach ( $query->query_vars['post_type'] as $type ) {
			if ( in_array( $type, get_object_type_names(), true ) ) {
				return $posts;
			}
		}
	}
	$where_filter = add_object_meta_query_filter(
		[ 'searchText' => $query->query['s'] ],
		$kinds
	);
	$new_posts    = get_posts(
		[
			'post_type'        => array_values( wp_list_pluck( $kinds, 'type_name' ) ),
			's'                => $query->query['s'],
			'suppress_filters' => false,
		]
	);
	if ( $where_filter ) {
		remove_filter( 'posts_where', $where_filter, 10 );
	}
	$found_ids = wp_list_pluck( $posts, 'ID' );
	foreach ( $new_posts as $new_post ) {
		if ( ! in_array( $new_post->ID, $found_ids, true ) ) {
			$posts[] = $new_post;
		}
	}
	return $posts;
}

/**
 * Callback function for sorting arrays of posts by a column.
 *
 * @param array  $target_array   The posts to be sorted.
 * @param string $sort_col       Slug of field to sort by.
 * @param string $sort_dir       The direction to sort by (asc or desc).
 * @return void
 */
function wpm_sort_by_field(
	array &$target_array,
	string $sort_col,
	string $sort_dir
): void {
	if ( empty( $target_array ) ) {
		return;
	}

	if ( 'post_title' === $sort_col ) {
		$sort_field = null;
	} else {
		$fields     = get_mobject_fields( kind_from_post( $target_array[0] )->kind_id );
		$sort_field = null;
		foreach ( $fields as $field ) {
			if ( $field->slug === $sort_col ) {
				$sort_field = $field;
				break;
			}
		}
	}
	if ( 'asc' === $sort_dir ) {
		$rv = 1;
	} else {
		$rv = -1;
	}
	usort(
		$target_array,
		function ( $a, $b ) use ( $sort_field, $rv, $sort_col ) {
			if ( 'post_title' === $sort_col ) {
				$a_field_val = $a->post_title;
				$b_field_val = $b->post_title;
			} else {
				$a_custom = get_post_custom( $a->ID );
				$b_custom = get_post_custom( $b->ID );

				if ( isset( $a_custom[ $sort_col ] ) ) {
					$a_field_val = $a_custom[ $sort_col ][0];
				} else {
					return -1 * $rv;
				}

				if ( isset( $b_custom[ $sort_col ] ) ) {
					$b_field_val = $b_custom[ $sort_col ][0];
				} else {
					return $rv;
				}

				if (
				$sort_field &&
				isset( $sort_field->field_schema ) &&
				! empty( $sort_field->field_schema )
				) {
					$a_matches = [];
					$b_matches = [];
					$pattern   = '/' . $sort_field->field_schema . '/';
					if (
					preg_match( $pattern, $a_field_val, $a_matches ) &&
					preg_match( $pattern, $b_field_val, $b_matches )
					) {
						$a_named_capture_keys = array_filter(
							array_keys( $a_matches ),
							'is_string'
						);
						$b_named_capture_keys = array_filter(
							array_keys( $b_matches ),
							'is_string'
						);
						$named_capture_keys   = array_intersect(
							$a_named_capture_keys,
							$b_named_capture_keys
						);
						if ( count( $named_capture_keys ) > 0 ) {
								// Named capture groups.
								sort( $named_capture_keys );
							foreach ( $named_capture_keys as $key ) {
								if (
								is_numeric( $a_matches[ $key ] ) &&
								is_numeric( $b_matches[ $key ] )
								) {
									if (
											intval( $a_matches[ $key ] ) >
											intval( $b_matches[ $key ] )
										) {
										return $rv;
									} elseif (
											intval( $a_matches[ $key ] ) <
											intval( $b_matches[ $key ] )
										) {
										return -1 * $rv;
									}
								} elseif (
								strcasecmp( $a_matches[ $key ], $b_matches[ $key ] ) >
								0
								) {
									return $rv;
								} elseif (
								strcasecmp( $a_matches[ $key ], $b_matches[ $key ] ) <
								0
								) {
									return -1 * $rv;
								}
							}
						} else {
							// Sequential capture groups.
							$limit = min( count( $a_matches ), count( $b_matches ) );
							for ( $i = 1; $i < $limit; $i++ ) {
								if (
									is_numeric( $a_matches[ $i ] ) &&
									is_numeric( $b_matches[ $i ] )
								) {
									if (
										intval( $a_matches[ $i ] ) >
										intval( $b_matches[ $i ] )
									) {
											return $rv;
									} elseif (
										intval( $a_matches[ $i ] ) <
										intval( $b_matches[ $i ] )
									) {
										return -1 * $rv;
									}
								} elseif (
								strcasecmp( $a_matches[ $i ], $b_matches[ $i ] ) > 0
								) {
									return $rv;
								} elseif (
								strcasecmp( $a_matches[ $i ], $b_matches[ $i ] ) < 0
								) {
									return -1 * $rv;
								}
							}
						}
						if ( count( $a_matches ) > count( $b_matches ) ) {
							return 1 * $rv;
						} elseif ( count( $a_matches ) < count( $b_matches ) ) {
							return -1 * $rv;
						} else {
							return 0;
						}
					}
				}
			}

			if ( is_numeric( $a_field_val ) && is_numeric( $b_field_val ) ) {
				if ( intval( $a_field_val ) > intval( $b_field_val ) ) {
					return $rv;
				} elseif ( $a_field_val > $b_field_val ) {
					return -1 * $rv;
				} else {
					return 0;
				}
			} elseif ( strcasecmp( $a_field_val, $b_field_val ) > 0 ) {
				return $rv;
			} elseif ( strcasecmp( $a_field_val, $b_field_val ) < 0 ) {
				return -1 * $rv;
			} else {
				return 0;
			}
		}
	);
}

/**
 * Extend the SQL search clause to also match each museum kind's catalogue
 * ID field (#115). Without this, `LinkControl` (and any other consumer of
 * core's `/wp/v2/search` or a plain `s=` query) finds objects only by
 * title/excerpt/content. With this filter, typing a cat ID like "T.123"
 * also surfaces the matching object.
 *
 * Only kicks in when the query touches at least one registered museum
 * object post type, so generic searches keep their default cost.
 *
 * @param string    $search   Existing SQL search clause (e.g., " AND ((...))").
 * @param \WP_Query $wp_query The current query.
 * @return string Modified search clause.
 */
function extend_object_search_to_cat_fields( $search, $wp_query ) {
	global $wpdb;

	if ( empty( $search ) || $wp_query->get( 'wpm_only_title' ) ) {
		return $search;
	}
	$search_term = $wp_query->get( 's' );
	if ( empty( $search_term ) || ! is_string( $search_term ) ) {
		return $search;
	}

	$object_types = get_object_type_names();
	if ( empty( $object_types ) ) {
		return $search;
	}

	$query_types = (array) $wp_query->get( 'post_type' );
	// Only matters when the query touches museum object post types.
	if ( ! empty( $query_types ) && ! in_array( 'any', $query_types, true ) ) {
		if ( empty( array_intersect( $query_types, $object_types ) ) ) {
			return $search;
		}
	}

	// Collect the cat field slug for every museum kind that has one set.
	$cat_slugs = [];
	foreach ( get_mobject_kinds() as $kind ) {
		if ( empty( $kind->cat_field_id ) ) {
			continue;
		}
		$cat_field = get_mobject_field( $kind->kind_id, $kind->cat_field_id );
		if ( $cat_field && ! empty( $cat_field->slug ) && ( $cat_field->public || can_view_unpublished_objects() ) ) {
			$cat_slugs[ $cat_field->slug ] = true;
		}
	}
	if ( empty( $cat_slugs ) ) {
		return $search;
	}

	$like    = '%' . $wpdb->esc_like( $search_term ) . '%';
	$clauses = [];
	foreach ( array_keys( $cat_slugs ) as $slug ) {
		// EXISTS subquery — no JOIN, so doesn't disturb other postmeta joins
		// elsewhere in the query.
		$clauses[] = $wpdb->prepare(
			"EXISTS (SELECT 1 FROM {$wpdb->postmeta} WHERE post_id = {$wpdb->posts}.ID AND meta_key = %s AND meta_value LIKE %s)",
			$slug,
			$like
		);
	}
	$cat_match = '(' . implode( ' OR ', $clauses ) . ')';

	// $search is shaped like ` AND ((title LIKE …) OR (excerpt LIKE …) OR (content LIKE …))`,
	// optionally followed by ` AND (wp_posts.post_password = '')` for
	// unauthenticated queries. We must inject OR <cat_match> inside the
	// title-group's outermost parens — not after the password clause,
	// which would let every published row match.
	$password_marker = ' AND (' . $wpdb->posts . '.post_password';
	$password_pos    = strpos( $search, $password_marker );
	$scan_end        = ( false === $password_pos ) ? strlen( $search ) : $password_pos;

	$title_close_pos = strrpos( substr( $search, 0, $scan_end ), ')' );
	if ( false === $title_close_pos ) {
		return $search;
	}
	return substr( $search, 0, $title_close_pos ) . ' OR ' . $cat_match . substr( $search, $title_close_pos );
}

/**
 * Makes the order of museum objects unambiguous.
 *
 * Objects added together share a date, and the database may order ties
 * differently for each page, repeating some objects and leaving others out.
 *
 * @param string    $orderby  The query's ORDER BY clause.
 * @param \WP_Query $wp_query The query.
 * @return string
 */
function stable_object_order( $orderby, $wp_query ) {
	global $wpdb;
	$types = array_filter( (array) $wp_query->get( 'post_type' ) );
	if (
		! $orderby || ! $types || str_contains( $orderby, "{$wpdb->posts}.ID" ) ||
		array_diff( $types, get_object_type_names() )
	) {
		return $orderby;
	}
	return $orderby . ", {$wpdb->posts}.ID DESC";
}
