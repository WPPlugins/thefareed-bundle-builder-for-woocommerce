<?php
/**
 * Clean up on uninstall.
 *
 * Only the plugin's settings are removed. Bundle products, their items and order
 * history stay in place so that past orders keep their details.
 *
 * @package TFBundles
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'tf_bundles_settings' );
