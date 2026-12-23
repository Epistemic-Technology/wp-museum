<?php
/**
 * Export museum objects as CSV.
 *
 * @package MikeThicke\WPMuseum
 */

namespace MikeThicke\WPMuseum;

defined( 'ABSPATH' ) || exit;

/**
 * Output csv to save. This is called by setting the GET parameter wpm_ot_csv to
 * the ID of an object kind.
 *
 * @link https://www.virendrachandak.com/techtalk/creating-csv-file-using-php-and-mysql/
 */
function export_csv() {
	if ( ! isset( $_GET[ WPM_PREFIX . 'ot_csv' ] ) ) {
		return;
	}

	check_admin_referer( 'wpm_export_csv', 'wpm-objects-admin-nonce' );
	// The export includes unpublished objects and non-public fields.
	if ( ! can_view_unpublished_objects() || ! current_user_can( WPM_PREFIX . 'read_private_objects' ) ) {
		wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'wp-museum' ) );
	}
	$kind_id  = intval( $_GET[ WPM_PREFIX . 'ot_csv' ] );
	$sort_col = isset( $_GET['sort_col'] ) ? sanitize_text_field( wp_unslash( $_GET['sort_col'] ) ) : 'post_title';
	$sort_dir = isset( $_GET['sort_dir'] ) ? sanitize_text_field( wp_unslash( $_GET['sort_dir'] ) ) : 'asc';
	$kind     = get_kind( $kind_id );

	if ( ! $kind ) {
		wp_die( esc_html__( 'Invalid object kind.', 'wp-museum' ) );
	}

	$args   = [
		'post_type'   => $kind->type_name,
		'post_status' => 'any',
		'numberposts' => -1,
	];
	$posts  = get_posts( $args );
	$fields = get_mobject_fields( $kind_id );

	// Sort posts using the sophisticated wpm_sort_by_field function
	wpm_sort_by_field( $posts, $sort_col, $sort_dir );

	$rows = [];
	foreach ( $posts as $the_post ) {
		$row          = get_post_custom( $the_post->ID );
		$sorted_row   = sort_row_by_fields( $row, $fields );
		$sorted_row[] = get_permalink( $the_post );
		$sorted_row[] = $the_post->post_status;
		array_unshift( $sorted_row, wp_strip_all_tags( $the_post->post_content ) );
		array_unshift( $sorted_row, html_entity_decode( $the_post->post_title ) );
		$rows[] = $sorted_row;
	}

	$header_row = [ 'Title', 'Content' ];
	$slug_row   = [ 'post_title', 'post_content' ];
	foreach ( $fields as $field ) {
		$header_row[] = $field->name;
		$slug_row[]   = $field->slug;
	}
	array_push( $header_row, 'Permalink', 'Publication Status' );
	array_push( $slug_row, 'permalink', 'post_status' );

	// Skip headers during unit tests
	if ( ! defined( 'WP_TESTS_DOMAIN' ) && ! defined( 'WPM_TESTING' ) ) {
		header( 'Content-type: text/csv' );
		$filename = $kind->name . '_export.csv';
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		header( 'Pragma: no-cache' );
		header( 'Expires: 0' );
	}

	// Streaming to the browser, not writing to the filesystem.
	$file = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
	fputcsv( $file, $header_row, ',', '"', '\\' );
	fputcsv( $file, $slug_row, ',', '"', '\\' );
	foreach ( $rows as $row ) {
		fputcsv( $file, array_map( __NAMESPACE__ . '\csv_safe_cell', $row ), ',', '"', '\\' );
	}

	// Allow tests to prevent exit
	if ( defined( 'WP_TESTS_DOMAIN' ) || defined( 'WPM_TESTING' ) ) {
		return;
	}

	exit();
}

/**
 * Stop a spreadsheet from running a cell as a formula.
 *
 * @link https://owasp.org/www-community/attacks/CSV_Injection
 *
 * @param mixed $value Cell value.
 * @return string The value, quoted if it starts like a formula. Plain numbers
 *                such as -5 are left alone.
 */
function csv_safe_cell( $value ): string {
	$value = (string) $value;
	if ( '' !== $value && ! is_numeric( $value ) && in_array( $value[0], [ '=', '+', '-', '@', "\t", "\r" ], true ) ) {
		return "'" . $value;
	}
	return $value;
}

/**
 * Outputs a link for exporting a kind type to CSV.
 *
 * @param   int/string $kind_id  The object's ID (a number).
 */
function export_csv_button( int $kind_id, string $sort_col = 'post_title', string $sort_dir = 'asc' ) {
	if ( isset( $_SERVER['PHP_SELF'] ) ) {
		$url = esc_url(
			add_query_arg(
				[
					WPM_PREFIX . 'ot_csv'     => $kind_id,
					'sort_col'                => $sort_col,
					'sort_dir'                => $sort_dir,
					'wpm-objects-admin-nonce' => wp_create_nonce( 'wpm_export_csv' ),
				],
				sanitize_url( wp_unslash( $_SERVER['PHP_SELF'] ) )
			)
		);
	} else {
		$url = '';
	}
	echo "<a class='button' href='" . esc_url( $url ) . "'>" . esc_html__( 'Export CSV', 'wp-museum' ) . '</a>';
}
