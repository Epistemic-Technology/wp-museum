<?php
/**
 * Adds quick browse tables to all museum object types. Quick browse tables allow administrators
 * to quickly see all objects of a particular type along with publication status and summary
 * data. The quick browse page is accessed through the <Object Type>|Quick Browse menu.
 *
 * @package MikeThicke\WPMuseum
 */

namespace MikeThicke\WPMuseum;

defined( 'ABSPATH' ) || exit;

/**
 * Adds quick browse page to all object types.
 *
 * @return void
 */
function add_quick_browse(): void {
	$mobject_kinds = get_mobject_kinds();

	foreach ( $mobject_kinds as $object_type ) {
		$type_name = $object_type->type_name;
		add_submenu_page(
			"edit.php?post_type=$type_name",
			__( 'Quick Browse', 'wp-museum' ),
			__( 'Quick Browse', 'wp-museum' ),
			WPM_PREFIX . 'edit_others_objects',
			$object_type->name . '-quick-browse',
			__NAMESPACE__ . '\quick_browse'
		);
	}
}

/**
 * Display the quick browse table.
 *
 * @return void
 */
function quick_browse(): void {
	// A menu page only reads these to choose what to show, so there is no nonce.
	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$type_name = isset( $_GET['post_type'] ) ? sanitize_key( $_GET['post_type'] ) : '';
	$sort_col  = isset( $_GET['sort_col'] ) ? sanitize_key( $_GET['sort_col'] ) : 'post_title';
	$sort_dir  = isset( $_GET['sort_dir'] ) && 'desc' === $_GET['sort_dir'] ? 'desc' : 'asc';
	// phpcs:enable WordPress.Security.NonceVerification.Recommended

	$object_type = kind_from_type( $type_name );
	if ( ! $object_type ) {
		wp_die( esc_html__( 'Unknown museum object type.', 'wp-museum' ) );
	}

	$fields   = get_mobject_fields( $object_type->kind_id );
	$self_url = add_query_arg(
		[
			'post_type' => $type_name,
			'page'      => $object_type->name . '-quick-browse',
		],
		admin_url( 'edit.php' )
	);

	echo "<div class='wrap'><h1>";
	/* translators: %s: plural name of an object type, eg. Instruments. */
	echo esc_html( sprintf( __( 'Quick Browse: %s', 'wp-museum' ), $object_type->label_plural ) );
	echo '</h1><p>';
	export_csv_button( $object_type->kind_id, $sort_col, $sort_dir );
	echo "</p><table class='widefat'><thead><tr>";

	$columns = [ 'post_title' => __( 'Name', 'wp-museum' ) ];
	foreach ( $fields as $field ) {
		if ( $field->quick_browse ) {
			$columns[ $field->slug ] = $field->name;
		}
	}
	foreach ( $columns as $column => $label ) {
		$is_sorted = $column === $sort_col;
		$sort_url  = add_query_arg(
			[
				'sort_col' => $column,
				'sort_dir' => $is_sorted && 'asc' === $sort_dir ? 'desc' : 'asc',
			],
			$self_url
		);
		echo "<th><a href='" . esc_url( $sort_url ) . "'>" . esc_html( $label );
		if ( $is_sorted ) {
			echo "<span class='dashicons dashicons-arrow-" . ( 'asc' === $sort_dir ? 'down' : 'up' ) . "'></span>";
		}
		echo '</a></th>';
	}
	echo '<th></th><th></th></tr></thead><tbody>';

	$args = [
		'posts_per_page' => 50,
		'post_type'      => $type_name,
		'post_status'    => 'any',
		'paged'          => 1,
	];

	$objects = [];
	$page    = 1;
	do {
		$args['paged'] = $page;
		$batch         = get_posts( $args );
		$objects       = array_merge( $objects, $batch );
		++$page;
	} while ( count( $batch ) === 50 );
	wpm_sort_by_field( $objects, $sort_col, $sort_dir );

	foreach ( $objects as $object ) {
		$custom = get_post_custom( $object->ID );

		$edit_url  = get_edit_post_link( $object->ID, 'raw' ) ?? '';
		$view_url  = get_permalink( $object->ID );
		$row_class = 'wpm-quick-row-' . $object->post_status;
		echo "<tr class='" . esc_attr( $row_class ) . "'>";
		echo "<td><a href='" . esc_url( $edit_url ) . "'>" . esc_html( $object->post_title ) . '</a></td>';
		foreach ( $fields as $field ) {
			if ( $field->quick_browse ) {
				$field_value = $custom[ $field->slug ][0] ?? __( '(none)', 'wp-museum' );
				echo "<td><a href='" . esc_url( $edit_url ) . "'>" . esc_html( $field_value ) . '</a></td>';
			}
		}
		echo "<td><a href='" . esc_url( $view_url ) . "'>" . esc_html__( 'View', 'wp-museum' ) . '</a></td>';
		echo '<td>';
		if ( count( get_object_image_attachments( $object->ID ) ) > 0 ) {
			echo '<span class="dashicons dashicons-format-gallery"></span>';
		}
		echo '</td>';
		echo '</tr>';
	}
	echo '</tbody></table></div>';
}
