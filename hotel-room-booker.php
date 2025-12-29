<?php
/**
 * Plugin Name: Hotel Room Booker
 * Plugin URI: https://example.com/hotel-room-booker
 * Description: Adds a Hotel Room Booking module to the User Admin Dashboard with PDF generation capabilities.
 * Version: 1.0.0
 * Author: CyberCraft and Mithu A Quayium
 * Author URI: https://example.com
 * License: GPL-2.0+
 * License URI: http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain: hotel-room-booker
 * Domain Path: /languages
 * Requires Plugins: user-admin-dashboard
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
    die;
}

/**
 * Current plugin version.
 */
define( 'HRB_VERSION', '1.0.0' );

/**
 * Plugin directory path.
 */
define( 'HRB_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );

/**
 * Plugin directory URL.
 */
define( 'HRB_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * Register the Hotel Room Booker module with User Admin Dashboard.
 * This uses the external module registration system.
 */
add_filter( 'uad_register_modules', 'hrb_register_module' );

function hrb_register_module( $modules ) {
    // Check if UAD_Module class exists (User Admin Dashboard is active)
    if ( ! class_exists( 'UAD_Module' ) ) {
        return $modules;
    }

    // Include the module file
    require_once HRB_PLUGIN_DIR . 'hotel-room-booker/module.php';

    // Add the module instance to the modules array
    $modules[] = new HRB_Hotel_Room_Booker_Module();

    return $modules;
}

/**
 * Plugin activation hook.
 * Creates the database table for hotel reservations.
 */
register_activation_hook( __FILE__, 'hrb_activate_plugin' );

function hrb_activate_plugin() {
    // Include database class
    require_once HRB_PLUGIN_DIR . 'includes/class-database.php';
    
    // Create table
    $database = new HRB_Database();
    $database->create_table();
    
    // Set plugin version
    update_option( 'hrb_version', HRB_VERSION );
}
