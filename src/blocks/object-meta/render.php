<?php
/**
 * Registers a Gutenberg block for entering data into Objects.
 *
 * @package MikeThicke\WPMuseum
 */

namespace MikeThicke\WPMuseum;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- WordPress includes this file inside a function, so these variables are local.

global $post;

if ( ! in_the_loop() || ! is_singular( get_object_type_names() ) ) {
	return '';
}

$display_options = get_customizer_settings()[ WPM_PREFIX . 'mobject_style' ];
$object_kind     = kind_from_type( $post->post_type );
$fields          = get_mobject_fields( $object_kind->kind_id );

// Custom fields.
$custom_fields_html = '';
$bool_yes_fields    = [];
foreach ( $fields as $field ) {
	$meta_value = get_post_meta( $post->ID, $field->slug, true );
	// Public can only view fields marked as "public".
	if ( ! $field->public && ! can_view_unpublished_objects() ) {
		continue;
	}
	if ( ! $field->public ) {
		$priv = ' ' . WPM_PREFIX . 'obj-private-field';
	} else {
		$priv = '';
	}
	$custom_fields_html .= "<div class='" . WPM_PREFIX . "field-text $priv'>";
	if (
			'flag' === $field->type &&
			'list' === $display_options['yes_no_display']
		) {
		if ( '1' === $meta_value ) {
			$bool_yes_fields[] = [ $field->name, $priv ];
		}
	} else {
		$description_mode = $display_options['field_description_display'] ?? 'none';
		$has_description  = ! empty( $field->public_description );
		$label_title_attr = '';
		if ( 'tooltip' === $description_mode && $has_description ) {
			$label_title_attr = ' title="' . esc_attr( $field->public_description ) . '"';
		}
		if ( ! is_string( $meta_value ) || strlen( $meta_value ) > 39 ) {
			$field_text = '<div class="' . WPM_PREFIX . 'field-label-div"' . $label_title_attr . '>' . esc_html( $field->name ) . ':</div>';
		} else {
			$field_text = '<span class="' . WPM_PREFIX . 'field-label"' . $label_title_attr . '>' . esc_html( $field->name ) . ':</span> ';
		}
		if ( 'flag' === $field->type ) {
			if ( '1' === $meta_value ) {
				$field_text .= esc_html__( 'Yes', 'wp-museum' );
			} else {
				$field_text .= esc_html__( 'No', 'wp-museum' );
			}
		} elseif ( 'multiple' === $field->type ) {
			$field_text .= implode( '; ', array_filter( (array) $meta_value, 'is_scalar' ) );
		} elseif ( 'measure' === $field->type ) {
			// Unset until the field has been saved at least once.
			if ( is_array( $meta_value ) && count( $meta_value ) > 0 ) {
				$dimension_count = intval( $field->dimensions['n'] ?? 1 );
				if ( $dimension_count <= 1 ) {
					$field_text .= trim( ( $meta_value[0] ?? '' ) . ' ' . $field->units );
				} else {
					for ( $i = 0; $i < $dimension_count; $i++ ) {
						if ( ! isset( $meta_value[ $i ] ) ) {
							continue;
						}
						$field_text .= ( $field->dimensions['labels'][ $i ] ?? '' ) . ': ' . $meta_value[ $i ] . ' ' . $field->units . ' ';
					}
				}
			}
		} elseif ( 'links' === $field->type ) {
			$field_text .= render_links_field( $meta_value );
		} else {
			$field_text .= $meta_value;
		}
		if ( $has_description && 'inline' === $description_mode ) {
			$custom_fields_html .=
				'<div class="' . WPM_PREFIX . 'field-description">' .
				esc_html( $field->public_description ) .
				'</div>';
		} elseif ( $has_description && 'expander' === $description_mode ) {
			$custom_fields_html .=
				'<details class="' . WPM_PREFIX . 'field-description">' .
				'<summary>' . esc_html__( "What's this?", 'wp-museum' ) . '</summary>' .
				esc_html( $field->public_description ) .
				'</details>';
		}
		// Don't html_entity_decode here: rich-text values may contain
		// HTML attributes (most notably anchor hrefs) that were correctly
		// entity-escaped by the editor. Decoding turns "&lt;" inside a
		// URL back into a literal "<", which the browser then parses as
		// the start of a new tag and the anchor blows up (#116).
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress's own filter, applied on purpose.
		$custom_fields_html .= apply_filters( 'the_content', $field_text, true );
	}
	$custom_fields_html .= '</div>';
}
if ( count( $bool_yes_fields ) > 0 ) {
	$custom_fields_html .= '<div class="' . WPM_PREFIX . 'field-label-div">' . esc_html__( 'Flags:', 'wp-museum' ) . '</div>';
	$custom_fields_html .= '<ul>';
	foreach ( $bool_yes_fields as [ $flag_name, $flag_class ] ) {
		$custom_fields_html .= "<li class='" . esc_attr( trim( $flag_class ) ) . "'>" . esc_html( $flag_name ) . '</li>';
	}
	$custom_fields_html .= '</ul>';
}

// Object children.
$object_children_html = '';
$child_kinds          = $object_kind->get_children();
$child_ids            = get_post_meta( $post->ID, WPM_PREFIX . 'child_objects', true );
if ( $child_kinds && is_array( $child_ids ) ) {
	foreach ( $child_kinds as $child_kind ) {
		if (
			isset( $child_ids[ $child_kind->kind_id ] ) &&
			count( $child_ids[ $child_kind->kind_id ] ) > 0
		) {
			$object_children_html .= "<div class='child-kind'>";
			$object_children_html .= '<h2>' . esc_html( $child_kind->label_plural ) . '</h2>';
			foreach ( $child_ids[ $child_kind->kind_id ] as $child_id ) {
				$child_post = get_post( $child_id );
				if ( ! can_read_museum_post( $child_post, [ $child_kind->type_name ] ) ) {
					continue; // Unpublished, or deleted since it was linked.
				}
				$thumbnail = get_object_thumbnail( $child_post->ID );
				$link      = get_permalink( $child_post );
				$title     = get_the_title( $child_post );

				ob_start();
				?>
				<div class='child-object'>
					<?php if ( $thumbnail ) : ?>
						<img class='child-object-thumb' src='<?php echo esc_url( $thumbnail[0] ); ?>' alt='<?php echo esc_attr( $title ); ?>' />
					<?php endif; ?>
					<div class='child-object-content'>
						<h3><?php echo esc_html( $title ); ?></h3>
						<?php echo wp_kses_post( get_the_excerpt( $child_post ) ); ?>
						<div class='child-view-link'>
							<a href='<?php echo esc_url( $link ); ?>' aria-label='<?php /* translators: %s: object title. */ echo esc_attr( sprintf( __( 'View %s', 'wp-museum' ), $title ) ); ?>'><?php esc_html_e( 'View', 'wp-museum' ); ?></a>
						</div>
					</div>
				</div>
				<?php
				$object_children_html .= ob_get_contents();
				ob_end_clean();
			}
			$object_children_html .= '</div>';
		}
	}
}

?>
<div class='wpm-objectposttype-block'>
	<div class='wpm-objectposttype-content'>
		<?php if ( $display_options['display_image_gallery'] ) : ?>
		<div
			class='wpm-objectposttype-image-gallery <?php echo esc_attr( $display_options['image_gallery_position'] ); ?>'
			data-post-ID='<?php echo intval( $post->ID ); ?>'
		>
		</div>
		<?php endif; ?>
		<?php echo wp_kses_post( $custom_fields_html ); ?>
		<?php echo wp_kses_post( $object_children_html ); ?>
	</div>
</div>
<?php
