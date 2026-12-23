<?php
/**
 * Interfaces with the WordPress customization API.
 *
 * @link https://developer.wordpress.org/themes/customize-api/customizer-objects/
 * @link https://maddisondesigns.com/2017/05/the-wordpress-customizer-a-developers-guide-part-1/
 *
 * @package MikeThicke\WPMuseum
 */

namespace MikeThicke\WPMuseum;

defined( 'ABSPATH' ) || exit;

/**
 * Default values for the customizer settings.
 */
const STYLE_DEFAULTS = [
	WPM_PREFIX . 'mobject_style'    => [
		'collections_breadcrumbs'   => true,
		'collections_separator'     => ' &middot; ',
		'field_label_font_weight'   => 'bold',           // Can be bold|normal.
		'field_label_color'         => '',
		'field_text_color'          => '',
		'yes_no_display'            => 'list',           // Can be list|normal.
		'field_description_display' => 'inline',         // Can be none|inline|expander|tooltip.
		'display_image_gallery'     => true,
		'image_gallery_position'    => 'right',          // Can be top|bottom|left|right.
		'image_gallery_margin'      => 20,
		'image_margin'              => 10,
		'image_border_width'        => 10,
		'image_border_color'        => '',
		'image_max_width'           => 200,
		'image_max_height'          => 200,
	],
	WPM_PREFIX . 'collection_style' => [
		'posts_per_page' => 50,
	],
];

/**
 * Retrieves customizer settings if existing. Missing values are filled in from
 * STYLE_DEFAULTS.
 *
 * @return [string=>[string=>bool|int|string]] Array in same format as STYLE_DEFAULTS.
 */
function get_customizer_settings() {
	$styles                                     = [];
	$styles [ WPM_PREFIX . 'mobject_style' ]    = get_option(
		WPM_PREFIX . 'mobject_style',
		STYLE_DEFAULTS[ WPM_PREFIX . 'mobject_style' ]
	);
	$styles [ WPM_PREFIX . 'collection_style' ] = get_option(
		WPM_PREFIX . 'collection_style',
		STYLE_DEFAULTS[ WPM_PREFIX . 'collection_style' ]
	);

	foreach ( STYLE_DEFAULTS as $group_name => $group ) {
		foreach ( $group as $setting => $default ) {
			if ( ! isset( $styles[ $group_name ][ $setting ] ) ) {
				$styles[ $group_name ][ $setting ] = STYLE_DEFAULTS[ $group_name ][ $setting ];
			}
		}
	}

	return $styles;
}

/**
 * Add customizer settings as options.
 *
 * @param WP_CUSTOMIZE_MANAGER $wp_customize The customizer manager.
 */
function add_settings( $wp_customize ) {
	foreach ( STYLE_DEFAULTS as $style_setting_group_name => $style_setting_group ) {
		foreach ( $style_setting_group as $style_setting_name => $style_setting_default ) {
			switch ( gettype( $style_setting_default ) ) {
				case 'boolean':
					$sanitizer = function ( $x ) {
						return (bool) intval( $x );
					};
					break;
				case 'integer':
					$sanitizer = function ( $x ) {
						return intval( $x );
					};
					break;
				case 'string':
					$sanitizer = 'sanitize_text_field';
					break;
				case 'double':
					$sanitizer = function ( $x ) {
						if ( is_numeric( $x ) ) {
							return $x;
						}
						return 0.0;
					};
					break;
			}
			$wp_customize->add_setting(
				$style_setting_group_name . '[' . $style_setting_name . ']',
				[
					'type'              => 'option',
					'default'           => $style_setting_default,
					'sanitize_callback' => $sanitizer,
				]
			);
		}
	}
}

/**
 * Add customizer sections.
 *
 * @param WP_CUSTOMIZE_MANAGER $wp_customize The customizer manager.
 */
function add_sections( $wp_customize ) {
	$wp_customize->add_panel(
		WPM_PREFIX . 'customization_panel',
		[
			'title' => __( 'Museum', 'wp-museum' ),
		]
	);
	$wp_customize->add_section(
		WPM_PREFIX . 'mobject_style_section',
		[
			'title' => __( 'Museum Objects', 'wp-museum' ),
			'panel' => WPM_PREFIX . 'customization_panel',
		]
	);
	$wp_customize->add_section(
		WPM_PREFIX . 'collection_style_section',
		[
			'title' => __( 'Collections', 'wp-museum' ),
			'panel' => WPM_PREFIX . 'customization_panel',
		]
	);
}

/**
 * Add customizer controls.
 *
 * @param WP_CUSTOMIZE_MANAGER $wp_customize The customizer manager.
 */
function add_controls( $wp_customize ) {
	/*
	 * Museum Objects
	 */
	$wp_customize->add_control(
		WPM_PREFIX . 'mobject_style[collections_breadcrumbs]',
		[
			'label'   => __( 'Show collections breadcrumbs', 'wp-museum' ),
			'setting' => WPM_PREFIX . 'mobject_style[collections_breadcrumbs]',
			'section' => WPM_PREFIX . 'mobject_style_section',
			'type'    => 'checkbox',
		]
	);
	$wp_customize->add_control(
		WPM_PREFIX . 'mobject_style[collections_separator]',
		[
			'label'   => __( 'Collections separator', 'wp-museum' ),
			'setting' => WPM_PREFIX . 'mobject_style[collections_separator]',
			'section' => WPM_PREFIX . 'mobject_style_section',
			'type'    => 'select',
			'choices' =>
				[
					'&nbsp;'               => ' ',
					'&nbsp;&middot;&nbsp;' => '&middot;',
					'&nbsp;&bull;&nbsp;'   => '&bull;',
					'&nbsp;|&nbsp;'        => '|',
					'&nbsp;-&nbsp;'        => '-',
				],
		]
	);
	$wp_customize->add_control(
		WPM_PREFIX . 'mobject_style[field_label_font_weight]',
		[
			'label'   => __( 'Field label font weight', 'wp-museum' ),
			'setting' => WPM_PREFIX . 'mobject_style[field_label_font_weight]',
			'section' => WPM_PREFIX . 'mobject_style_section',
			'type'    => 'radio',
			'choices' =>
				[
					'bold'   => __( 'Bold', 'wp-museum' ),
					'normal' => __( 'Normal', 'wp-museum' ),
				],
		]
	);
	$wp_customize->add_control(
		new \WP_Customize_Color_Control(
			$wp_customize,
			WPM_PREFIX . 'mobject_style[field_label_color]',
			[
				'label'   => __( 'Field label color', 'wp-museum' ),
				'setting' => WPM_PREFIX . 'mobject_style[field_label_color]',
				'section' => WPM_PREFIX . 'mobject_style_section',
			]
		)
	);
	$wp_customize->add_control(
		new \WP_Customize_Color_Control(
			$wp_customize,
			WPM_PREFIX . 'mobject_style[field_text_color]',
			[
				'label'   => __( 'Field text color', 'wp-museum' ),
				'setting' => WPM_PREFIX . 'mobject_style[field_text_color]',
				'section' => WPM_PREFIX . 'mobject_style_section',
			]
		)
	);
	$wp_customize->add_control(
		WPM_PREFIX . 'mobject_style[yes_no_display]',
		[
			'label'   => __( 'Display yes/no fields as', 'wp-museum' ),
			'setting' => WPM_PREFIX . 'mobject_style[yes_no_display]',
			'section' => WPM_PREFIX . 'mobject_style_section',
			'type'    => 'radio',
			'choices' =>
				[
					'list'   => __( 'List', 'wp-museum' ),
					'normal' => __( 'Normal', 'wp-museum' ),
				],
		]
	);
	$wp_customize->add_control(
		WPM_PREFIX . 'mobject_style[field_description_display]',
		[
			'label'       => __( 'Show field descriptions to readers', 'wp-museum' ),
			'description' => __( 'How the "Public Description" set on each field is shown on the public object page.', 'wp-museum' ),
			'setting'     => WPM_PREFIX . 'mobject_style[field_description_display]',
			'section'     => WPM_PREFIX . 'mobject_style_section',
			'type'        => 'radio',
			'choices'     =>
				[
					'none'     => __( 'Don\'t show', 'wp-museum' ),
					'inline'   => __( 'Inline above the value', 'wp-museum' ),
					'expander' => __( 'Collapsible "What\'s this?" expander', 'wp-museum' ),
					'tooltip'  => __( 'Tooltip on hover of the field label', 'wp-museum' ),
				],
		]
	);
	$wp_customize->add_control(
		WPM_PREFIX . 'mobject_style[display_image_gallery]',
		[
			'label'   => __( 'Display image gallery', 'wp-museum' ),
			'setting' => WPM_PREFIX . 'mobject_style[display_image_gallery]',
			'section' => WPM_PREFIX . 'mobject_style_section',
			'type'    => 'checkbox',
		]
	);
	$wp_customize->add_control(
		WPM_PREFIX . 'mobject_style[image_gallery_position]',
		[
			'label'   => __( 'Image gallery position', 'wp-museum' ),
			'setting' => WPM_PREFIX . 'mobject_style[image_gallery_position]',
			'section' => WPM_PREFIX . 'mobject_style_section',
			'type'    => 'select',
			'choices' =>
				[
					'top'    => __( 'Top', 'wp-museum' ),
					'bottom' => __( 'Bottom', 'wp-museum' ),
					'left'   => __( 'Left', 'wp-museum' ),
					'right'  => __( 'Right', 'wp-museum' ),
				],
		]
	);
	$wp_customize->add_control(
		WPM_PREFIX . 'mobject_style[image_gallery_margin]',
		[
			'label'   => __( 'Image gallery margin (px)', 'wp-museum' ),
			'setting' => WPM_PREFIX . 'mobject_style[image_gallery_margin]',
			'section' => WPM_PREFIX . 'mobject_style_section',
			'type'    => 'number',
		]
	);
	$wp_customize->add_control(
		WPM_PREFIX . 'mobject_style[image_margin]',
		[
			'label'   => __( 'Image margin (px)', 'wp-museum' ),
			'setting' => WPM_PREFIX . 'mobject_style[image_margin]',
			'section' => WPM_PREFIX . 'mobject_style_section',
			'type'    => 'number',
		]
	);
	$wp_customize->add_control(
		WPM_PREFIX . 'mobject_style[image_border_width]',
		[
			'label'   => __( 'Image border width (px)', 'wp-museum' ),
			'setting' => WPM_PREFIX . 'mobject_style[image_border_width]',
			'section' => WPM_PREFIX . 'mobject_style_section',
			'type'    => 'number',
		]
	);
	$wp_customize->add_control(
		new \WP_Customize_Color_Control(
			$wp_customize,
			WPM_PREFIX . 'mobject_style[image_border_color]',
			[
				'label'   => __( 'Image border color', 'wp-museum' ),
				'setting' => WPM_PREFIX . 'mobject_style[image_border_color]',
				'section' => WPM_PREFIX . 'mobject_style_section',
			]
		)
	);
	$wp_customize->add_control(
		WPM_PREFIX . 'mobject_style[image_max_width]',
		[
			'label'   => __( 'Image maximum width (px)', 'wp-museum' ),
			'setting' => WPM_PREFIX . 'mobject_style[image_max_width]',
			'section' => WPM_PREFIX . 'mobject_style_section',
			'type'    => 'number',
		]
	);
	$wp_customize->add_control(
		WPM_PREFIX . 'mobject_style[image_max_height]',
		[
			'label'   => __( 'Image maximum height (px)', 'wp-museum' ),
			'setting' => WPM_PREFIX . 'mobject_style[image_max_height]',
			'section' => WPM_PREFIX . 'mobject_style_section',
			'type'    => 'number',
		]
	);

	/*
	 * Collections
	 */
	$wp_customize->add_control(
		WPM_PREFIX . 'collection_style[posts_per_page]',
		[
			'label'   => __( 'Objects to load for a Collection block', 'wp-museum' ),
			'setting' => WPM_PREFIX . 'collection_style[posts_per_page]',
			'section' => WPM_PREFIX . 'collection_style_section',
			'type'    => 'number',
		]
	);
}

/**
 * Callback to register all customization settings.
 *
 * @param WP_CUSTOMIZE_MANAGER $wp_customize The customizer manager.
 */
function register_customization( $wp_customize ) {
	add_settings( $wp_customize );
	add_sections( $wp_customize );
	add_controls( $wp_customize );
}
