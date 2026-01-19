<?php
/**
 * Settings Tab: Refund Form
 * Loads the Refund Form settings section in the plugin settings page.
 * 
 * @package Advanced_Refunds_For_WooCommerce
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Retrieve the form settings fields from the ARWC_Setting_Fields class.
 * @var array $fields Array of refund form settings fields.
 * 
 */
$fields = ARWC_Setting_Fields::form_field();

/**
 * Fetch the saved settings from the WordPress options table.
 * @var array|false $options Retrieved settings or false if not set.
 * 
 */
$options = get_option( 'arwc_settings', true );

/**
 * Load the settings form template for the Refund Form settings tab.
 */
wc_get_template(
	'fields/setting-forms.php',
	array(
		'title'   => 'Refund Form Settings', // Section title.
		'metaKey' => 'arwc_settings',        // Option meta key.
		'fields'  => $fields,                // Field definitions.
		'options' => $options,               // Saved option values.
	),
	'advanced-refunds-for-woocommerce/fields/',     // Relative path inside the plugin.
	ARWC_TEMPLATE_PATH                     // Absolute template directory constant.
);
