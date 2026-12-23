<?php
/**
 * Class representing a single museum object field.
 *
 * @package MikeThicke\WPMuseum
 */

namespace MikeThicke\WPMuseum;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- fields live in the plugin's own table. These queries write it, or check it just before writing, which needs current data.

/**
 * Class representing a single museum object field.
 */
class MObjectField {

	/**
	 * Database primary key of field.
	 *
	 * @var int $field_id
	 */
	public $field_id;

	/**
	 * WordPress identifier for the field. Used as name for saving and retrieving
	 * field's value from the database.
	 *
	 * @var string $slug
	 */
	public $slug;

	/**
	 * Primary key of the ObjectKind associated with this field.
	 *
	 * @var int $kind_id
	 */
	public $kind_id;

	/**
	 * Label of this field for user display.
	 *
	 * @var string $name
	 */
	public $name;

	/**
	 * Datatype of the field: plain|rich|date|factor|multiple|measure|flag|links.
	 *
	 * @var string $type
	 */
	public $type;

	/**
	 * Order in which to display this field in forms and the front end
	 * (ascending order).
	 *
	 * @var int $display_order
	 */
	public $display_order;

	/**
	 * Whether this field is publicly-viewable on the front end.
	 *
	 * @var bool $public
	 */
	public $public;

	/**
	 * Whether this field is required to be filled in when posts are published.
	 *
	 * @var bool $required
	 */
	public $required;

	/**
	 * Whether this field is displayed in the Quick Browse table.
	 *
	 * @var bool $quick_browse
	 */
	public $quick_browse;

	/**
	 * Help text for users filling in this field.
	 *
	 * @var string $help_text
	 */
	public $help_text;

	/**
	 * Detailed instructions for editng the field.
	 *
	 * @var string $detailed_instructions
	 */
	public $detailed_instructions;

	/**
	 * Description of the field for visitors, to be displayed on the front end.
	 *
	 * @var string $public_description
	 */
	public $public_description;

	/**
	 * Regular expression that this field must conform to. Also used for sorting.
	 *
	 * Capture groups can be named for sort order purposes.
	 * Eg: (?<C>\d+)\.(?<A>\w+)\.(?<B>\d+)(?:\.([^.]*))*
	 *
	 * @var string $field_schema
	 */
	public $field_schema;

	/**
	 * Maximum length of field. Only applies to plain or rich type. 0 = no limit.
	 *
	 * @var int $max_length
	 */
	public $max_length;

	/**
	 * Labels for each dimension (eg. Length, Width, Height). Only applies to measure type.
	 *
	 * @var Array $dimensions
	 */
	public $dimensions;

	/**
	 * Measurement units (kg, cm, m, lbs, g, etc). Only applies to measure type.
	 *
	 * @var string $units
	 */
	public $units;

	/**
	 * List of allowed factors for the field. Only applies to factor and
	 * multiple factor types.
	 *
	 * @var [string] $factors
	 */
	public $factors;

	/**
	 * Default constructor.
	 */
	public function __construct() {}

	/**
	 * Create a new instance of MObjectField from a database row.
	 *
	 * @param Object $row A raw row fetched from the database.
	 * @return MObjectField A new instance of MObjectField.
	 */
	public static function from_database( $row ) {
		$instance = new self();

		$instance->field_id              = ! empty( $row->field_id )
			? intval( $row->field_id )
			: 0;
		$instance->kind_id               = ! empty( $row->kind_id ) ? intval( $row->kind_id ) : 0;
		$instance->name                  = ! empty( $row->name )
			? trim( wp_unslash( $row->name ) )
			: '';
		$instance->type                  = ! empty( $row->type )
			? trim( wp_unslash( $row->type ) )
			: '';
		$instance->display_order         = ! empty( $row->display_order )
			? intval( $row->display_order )
			: 0;
		$instance->public                = ! empty( $row->public )
			? (bool) intval( $row->public )
			: false;
		$instance->required              = ! empty( $row->required )
			? (bool) intval( $row->required )
			: false;
		$instance->quick_browse          = ! empty( $row->quick_browse )
			? (bool) intval( $row->quick_browse )
			: false;
		$instance->help_text             = ! empty( $row->help_text )
			? trim( wp_unslash( $row->help_text ) )
			: '';
		$instance->detailed_instructions = ! empty( $row->detailed_instructions )
			? trim( wp_unslash( $row->detailed_instructions ) )
			: '';
		$instance->public_description    = ! empty( $row->public_description )
			? trim( wp_unslash( $row->public_description ) )
			: '';
		$instance->field_schema          = ! empty( $row->field_schema )
			? $row->field_schema
			: '';
		$instance->max_length            = ! empty( $row->max_length )
			? intval( $row->max_length )
			: 0;
		$instance->units                 = ! empty( $row->units )
			? trim( wp_unslash( $row->units ) )
			: '';
		$instance->factors               = $row->factors
			? json_decode( $row->factors, false, 2 )
			: [];

		if ( is_null( $instance->factors ) ) {
			$instance->factors = [];
		}

		$instance->slug = $row->slug ?? '';
		if ( ! $instance->slug ) {
			$instance->set_field_slug_from_name();
		}

		// Clean dimensions object.
		$instance->set_dimensions(
			$row->dimensions ? json_decode( $row->dimensions, true, 4 ) : ''
		);

		return $instance;
	}

	/**
	 * Create a new instance of MObjectField from a REST POST request.
	 *
	 * Note: Call json_decode with assoc parameter set to true.
	 *
	 * @param Array $field_data Data from REST request as associative array.
	 * @return MObjectField A new instance of MObjectField.
	 */
	public static function from_rest( $field_data ) {
		$instance = new self();

		$instance->field_id              = isset( $field_data['field_id'] )
			? intval( $field_data['field_id'] )
			: -1;
		$instance->kind_id               = isset( $field_data['kind_id'] )
			? intval( $field_data['kind_id'] )
			: 0;
		$instance->name                  = isset( $field_data['name'] )
			? trim( wp_unslash( $field_data['name'] ) )
			: '';
		$instance->type                  = isset( $field_data['type'] )
			? trim( wp_unslash( $field_data['type'] ) )
			: '';
		$instance->display_order         = isset( $field_data['display_order'] )
			? intval( $field_data['display_order'] )
			: 0;
		$instance->public                = isset( $field_data['public'] )
			? (bool) intval( $field_data['public'] )
			: false;
		$instance->required              = isset( $field_data['required'] )
			? (bool) intval( $field_data['required'] )
			: false;
		$instance->quick_browse          = isset( $field_data['quick_browse'] )
			? (bool) intval( $field_data['quick_browse'] )
			: false;
		$instance->help_text             = isset( $field_data['help_text'] )
			? trim( wp_unslash( $field_data['help_text'] ) )
			: '';
		$instance->detailed_instructions = isset(
			$field_data['detailed_instructions']
		)
			? trim( wp_unslash( $field_data['detailed_instructions'] ) )
			: '';
		$instance->public_description    = isset( $field_data['public_description'] )
			? trim( wp_unslash( $field_data['public_description'] ) )
			: '';
		$instance->field_schema          = isset( $field_data['field_schema'] )
			? $field_data['field_schema']
			: '';
		$instance->max_length            = isset( $field_data['max_length'] )
			? intval( $field_data['max_length'] )
			: 0;
		$instance->units                 = isset( $field_data['units'] )
			? trim( wp_unslash( $field_data['units'] ) )
			: '';
		$instance->factors               = isset( $field_data['factors'] )
			? $field_data['factors']
			: [];

		if ( is_null( $instance->factors ) ) {
			$instance->factors = [];
		}

		$instance->slug = $instance->saved_slug();
		if ( ! $instance->slug ) {
			$instance->set_field_slug_from_name();
		}
		$instance->set_dimensions(
			isset( $field_data['dimensions'] ) ? $field_data['dimensions'] : []
		);

		return $instance;
	}

	/**
	 * The slug this field has in the database, if it has to be kept.
	 *
	 * It is the meta key the field's values are stored under, so it is fixed
	 * once any object has a value. Until then it follows the field's name: the
	 * admin screen first saves a new field with a placeholder name.
	 */
	private function saved_slug(): string {
		global $wpdb;
		if ( $this->field_id <= 0 ) {
			return '';
		}
		$saved = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT slug, name, kind_id FROM %i WHERE field_id = %d',
				$wpdb->prefix . WPM_PREFIX . 'mobject_fields',
				$this->field_id
			)
		);
		if ( ! $saved || ! $saved->slug ) {
			return '';
		}
		if ( $saved->name === $this->name ) {
			return $saved->slug;
		}
		$kind      = get_kind( (int) $saved->kind_id );
		$has_value = $kind && $wpdb->get_var(
			$wpdb->prepare(
				"SELECT 1 FROM {$wpdb->postmeta} pm
				INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
				WHERE pm.meta_key = %s AND p.post_type = %s LIMIT 1",
				$saved->slug,
				$kind->type_name
			)
		);
		return $has_value ? $saved->slug : '';
	}

	/**
	 * Sets the field slug based on the name.
	 *
     * phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	 */
	private function set_field_slug_from_name() {
		global $wpdb;
		$table_name = $wpdb->prefix . WPM_PREFIX . 'mobject_fields';

		if ( is_null( $this->name ) ) {
			return;
		}

		$name = preg_replace( '/[^A-Za-z0-9 ]/', '', remove_accents( $this->name ) );
		$name = preg_replace( '/\s+/', '-', $name );
		$name = substr( trim( strtolower( $name ) ), 0, 255 );
		if ( '' === trim( $name, '-' ) && '' !== $this->name ) {
			// Nothing usable, eg. a name in a non-Latin script.
			$name = 'field-' . substr( md5( $this->name ), 0, 8 );
		}

		$duplicates        = true;
		$duplicate_counter = 0;
		$slug              = $name;
		while ( $duplicates ) {
			if ( $this->field_id < 0 ) {
				$results = $wpdb->get_results(
					$wpdb->prepare(
						'SELECT slug FROM %i WHERE slug = %s',
						$table_name,
						$slug
					)
				);
			} else {
				$results = $wpdb->get_results(
					$wpdb->prepare(
						'SELECT slug FROM %i WHERE slug = %s AND field_id != %s',
						$table_name,
						$slug,
						$this->field_id
					)
				);
			}
			if ( 0 < count( $results ) ) {
				$slug = $name . '_' . $duplicate_counter;
				++$duplicate_counter;
			} else {
				$duplicates = false;
			}
		}
		$this->slug = $slug;
	}

	/**
	 * Verifies, cleans, and sets new $dimension value.
	 *
	 * @param Array|Object $new_dimensions New dimensions value.
	 */
	public function set_dimensions( $new_dimensions ) {
		$clean_dimensions = [
			'n'      => null,
			'labels' => [],
		];

		if ( is_object( $new_dimensions ) ) {
			if (
				! isset( $new_dimensions->n ) ||
				! isset( $new_dimensions->labels ) ||
				! is_array( $new_dimensions->labels )
			) {
				return;
			}
			$clean_dimensions['n']      = intval( $new_dimensions->n );
			$clean_dimensions['labels'] = $new_dimensions->labels;
		} elseif ( is_array( $new_dimensions ) ) {
			if (
				! isset( $new_dimensions['n'] ) ||
				! isset( $new_dimensions['labels'] ) ||
				! is_array( $new_dimensions['labels'] )
			) {
				return;
			}
			$clean_dimensions['n']      = intval( $new_dimensions['n'] );
			$clean_dimensions['labels'] = $new_dimensions['labels'];
		}
		$this->dimensions = $clean_dimensions;
	}

	/**
	 * Return properties as associative array.
	 */
	public function to_array() {
		$arr                          = [];
		$arr['field_id']              = $this->field_id;
		$arr['slug']                  = $this->slug;
		$arr['kind_id']               = $this->kind_id;
		$arr['name']                  = $this->name;
		$arr['type']                  = $this->type;
		$arr['display_order']         = $this->display_order;
		$arr['public']                = $this->public;
		$arr['required']              = $this->required;
		$arr['quick_browse']          = $this->quick_browse;
		$arr['help_text']             = $this->help_text;
		$arr['detailed_instructions'] = $this->detailed_instructions;
		$arr['public_description']    = $this->public_description;
		$arr['field_schema']          = $this->field_schema;
		$arr['max_length']            = $this->max_length;
		$arr['dimensions']            = $this->dimensions;
		$arr['units']                 = $this->units;
		$arr['factors']               = $this->factors;

		return $arr;
	}

	/**
	 * Return properties as associative array with array items encoded as JSON.
	 */
	public function to_json_array() {
		$arr = $this->to_array();
		foreach ( $arr as &$item ) {
			if ( is_array( $item ) ) {
				$item = wp_json_encode( $item );
			}
		}
		return $arr;
	}

	/**
	 * Saves the field to db, inserting if new, updating otherwise.
	 */
	public function save_to_db() {
		global $wpdb;
		$table_name = $wpdb->prefix . WPM_PREFIX . 'mobject_fields';

		$field_array = $this->to_json_array();

		$field_exists = $this->field_id >= 0;
		if ( $field_exists ) {
			$existing_field = $wpdb->get_row(
				$wpdb->prepare(
					'SELECT * FROM %i WHERE field_id = %d',
					$table_name,
					$this->field_id
				)
			);
			if ( ! $existing_field ) {
				$field_exists = false;
			}
		}

		if ( ! $field_exists ) {
			// New field, so unset field_id placeholder.
			unset( $field_array['field_id'] );
			return $wpdb->insert( $table_name, $field_array );
		} else {
			return $wpdb->update(
				$table_name,
				$field_array,
				[
					'field_id' => $this->field_id,
				]
			);
		}
	}

	/**
	 * Deletes the field from the db.
	 */
	public function delete_from_db() {
		global $wpdb;
		$table_name = $wpdb->prefix . WPM_PREFIX . 'mobject_fields';
		if ( is_null( $this->field_id ) || 0 > $this->field_id ) {
			return false;
		}
		return $wpdb->delete( $table_name, [ 'field_id' => $this->field_id ] );
	}
}
