<?php
/**
 * Plugin Name:       Glass HEIC Converter
 * Plugin URI:        https://www.facebook.com/share/1CJkZsQtna/
 * Description:       iPhone photos (HEIC/HEIF) are converted to JPEG automatically when uploaded to the Media Library, so they show in every browser. No setup. Created by Dulal Das.
 * Version:           1.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Dulal Das
 * Author URI:        https://www.facebook.com/share/1CJkZsQtna/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       glass-heic-converter
 *
 * @package GlassHeicConverter
 */

defined( 'ABSPATH' ) || exit;

define( 'GHEIC_VERSION', '1.0.0' );
define( 'GHEIC_DIR', plugin_dir_path( __FILE__ ) );
define( 'GHEIC_URL', plugin_dir_url( __FILE__ ) );

require_once GHEIC_DIR . 'includes/class-gheic-converter.php';
require_once GHEIC_DIR . 'includes/class-gheic-admin.php';

add_action( 'plugins_loaded', array( 'GHEIC_Converter', 'init' ) );
add_action( 'plugins_loaded', array( 'GHEIC_Admin', 'init' ) );
