<?php
/**
 * Remove plugin options on uninstall. Media files are never touched.
 *
 * @package GlassHeicConverter
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'gheic_options' );
delete_option( 'gheic_count' );
