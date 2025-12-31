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

/**
 * Initialize admin page.
 */
add_action( 'plugins_loaded', 'hrb_init_plugin' );

function hrb_init_plugin() {
    // Check if database needs update (for seller_id column)
    $db_version = get_option( 'hrb_db_version', '1.0' );
    if ( version_compare( $db_version, '1.1', '<' ) ) {
        require_once HRB_PLUGIN_DIR . 'includes/class-database.php';
        $database = new HRB_Database();
        $database->create_table(); // dbDelta will add new column
        update_option( 'hrb_db_version', '1.1' );
    }

    // Include admin page controller (only in admin)
    if ( is_admin() ) {
        require_once HRB_PLUGIN_DIR . 'includes/class-admin-page.php';
        
        // Include settings tab for UAD Settings integration
        require_once HRB_PLUGIN_DIR . 'includes/class-settings-tab.php';
        new HRB_Settings_Tab();
    }
}

/**
 * AJAX handler for testing Slack webhook.
 */
add_action( 'wp_ajax_hrb_test_slack', 'hrb_test_slack_webhook' );

function hrb_test_slack_webhook() {
    check_ajax_referer( 'hrb_test_slack', 'nonce' );

    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( array( 'message' => 'Not authorized' ) );
        return;
    }

    $webhook_url = isset( $_POST['webhook_url'] ) ? esc_url_raw( $_POST['webhook_url'] ) : '';

    if ( empty( $webhook_url ) ) {
        wp_send_json_error( array( 'message' => 'No webhook URL provided' ) );
        return;
    }

    // Send test message
    $payload = array(
        'text' => ':test_tube: *Test Notification from Hotel Room Booker*',
        'attachments' => array(
            array(
                'color'  => '#3b82f6',
                'title'  => 'Slack Integration Test',
                'text'   => 'If you see this message, your Slack webhook is working correctly!',
                'footer' => 'Sent from Hotel Room Booker WordPress Plugin',
                'ts'     => time(),
            ),
        ),
    );

    $response = wp_remote_post(
        $webhook_url,
        array(
            'timeout' => 15,
            'headers' => array( 'Content-Type' => 'application/json' ),
            'body'    => wp_json_encode( $payload ),
        )
    );

    if ( is_wp_error( $response ) ) {
        wp_send_json_error( array( 'message' => $response->get_error_message() ) );
        return;
    }

    $code = wp_remote_retrieve_response_code( $response );

    if ( 200 !== $code ) {
        wp_send_json_error( array( 'message' => 'Slack returned error code: ' . $code ) );
        return;
    }

    wp_send_json_success( array( 'message' => 'Test notification sent!' ) );
}
