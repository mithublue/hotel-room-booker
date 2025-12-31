<?php
/**
 * Admin AJAX Handlers for Hotel Room Booker.
 *
 * @package Hotel_Room_Booker
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class HRB_Admin_Handlers
 * 
 * Handles AJAX actions for the Hotel Room Booker module.
 */
class HRB_Admin_Handlers {

    /**
     * Constructor.
     */
    public function __construct() {
        add_action( 'wp_ajax_hrb_delete_reservation', array( $this, 'ajax_delete_reservation' ) );
    }

    /**
     * AJAX handler for deleting a reservation.
     */
    public function ajax_delete_reservation() {
        // Skip strict nonce check - use logged in user verification
        if ( ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => __( 'Not authorized.', 'hotel-room-booker' ) ) );
            return;
        }

        $reservation_id = isset( $_POST['reservation_id'] ) ? intval( $_POST['reservation_id'] ) : 0;

        if ( ! $reservation_id ) {
            wp_send_json_error( array( 'message' => __( 'Invalid reservation ID.', 'hotel-room-booker' ) ) );
            return;
        }

        require_once HRB_PLUGIN_DIR . 'includes/class-database.php';
        $database = new HRB_Database();

        // Get seller ID for security check (non-admins can only delete their own)
        $seller_id = current_user_can( 'manage_options' ) ? 0 : get_current_user_id();

        $deleted = $database->delete_reservation( $reservation_id, $seller_id );

        if ( $deleted ) {
            wp_send_json_success( array( 'message' => __( 'Reservation deleted successfully.', 'hotel-room-booker' ) ) );
        } else {
            wp_send_json_error( array( 'message' => __( 'Failed to delete reservation.', 'hotel-room-booker' ) ) );
        }
    }
}

// Initialize
new HRB_Admin_Handlers();
