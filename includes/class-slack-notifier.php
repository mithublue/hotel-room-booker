<?php
/**
 * Slack Notification Handler for Hotel Room Booker.
 *
 * @package Hotel_Room_Booker
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class HRB_Slack_Notifier
 * 
 * Handles Slack webhook notifications for reservation events.
 */
class HRB_Slack_Notifier {

    /**
     * Slack webhook URL.
     *
     * @var string
     */
    private $webhook_url;

    /**
     * Constructor.
     * 
     * Priority: Database settings > wp-config.php constant
     */
    public function __construct() {
        // First check database settings (from UAD Settings page)
        $options = get_option( 'hrb_settings', array() );
        
        if ( ! empty( $options['slack_enabled'] ) && ! empty( $options['slack_webhook_url'] ) ) {
            $this->webhook_url = $options['slack_webhook_url'];
        } elseif ( defined( 'HRB_SLACK_WEBHOOK_URL' ) ) {
            // Fallback to constant if defined (for backwards compatibility)
            $this->webhook_url = HRB_SLACK_WEBHOOK_URL;
        } else {
            $this->webhook_url = '';
        }
    }

    /**
     * Check if Slack notifications are enabled.
     *
     * @return bool
     */
    public function is_enabled() {
        return ! empty( $this->webhook_url );
    }

    /**
     * Send notification for new reservation created.
     *
     * @param array $reservation Reservation data.
     * @param int   $seller_id   Seller user ID.
     * @return bool Success status.
     */
    public function send_reservation_created( $reservation, $seller_id ) {
        if ( ! $this->is_enabled() ) {
            return false;
        }

        $seller_info = $this->get_seller_info( $seller_id );
        $confirmed_count = $this->get_confirmed_count( $seller_id );

        $message = $this->build_message(
            ':memo: *New Tentative Reservation Created*',
            $reservation,
            $seller_info,
            $confirmed_count,
            '#3b82f6' // Blue
        );

        return $this->send_to_slack( $message );
    }

    /**
     * Send notification for reservation confirmed.
     *
     * @param array $reservation Reservation data.
     * @param int   $seller_id   Seller user ID.
     * @return bool Success status.
     */
    public function send_reservation_confirmed( $reservation, $seller_id ) {
        if ( ! $this->is_enabled() ) {
            return false;
        }

        $seller_info = $this->get_seller_info( $seller_id );
        $confirmed_count = $this->get_confirmed_count( $seller_id );

        $message = $this->build_message(
            ':white_check_mark: *Reservation Confirmed*',
            $reservation,
            $seller_info,
            $confirmed_count,
            '#22c55e' // Green
        );

        return $this->send_to_slack( $message );
    }

    /**
     * Get seller information.
     *
     * @param int $seller_id Seller user ID.
     * @return array Seller info.
     */
    private function get_seller_info( $seller_id ) {
        $user = get_user_by( 'id', $seller_id );

        if ( ! $user ) {
            return array(
                'id'    => $seller_id,
                'name'  => 'Unknown',
                'email' => 'N/A',
            );
        }

        return array(
            'id'    => $seller_id,
            'name'  => $user->display_name,
            'email' => $user->user_email,
        );
    }

    /**
     * Get count of confirmed reservations for a seller.
     *
     * @param int $seller_id Seller user ID.
     * @return int Count.
     */
    private function get_confirmed_count( $seller_id ) {
        require_once HRB_PLUGIN_DIR . 'includes/class-database.php';
        $database = new HRB_Database();
        $counts = $database->get_reservation_counts( $seller_id );
        return $counts['confirmed'];
    }

    /**
     * Build Slack message payload.
     *
     * @param string $title         Message title.
     * @param array  $reservation   Reservation data.
     * @param array  $seller_info   Seller information.
     * @param int    $confirmed_count Total confirmed for seller.
     * @param string $color         Sidebar color.
     * @return array Slack message payload.
     */
    private function build_message( $title, $reservation, $seller_info, $confirmed_count, $color ) {
        $check_in = isset( $reservation['check_in'] ) && ! empty( $reservation['check_in'] ) 
            ? date( 'M j, Y', strtotime( $reservation['check_in'] ) ) 
            : 'N/A';
        $check_out = isset( $reservation['check_out'] ) && ! empty( $reservation['check_out'] )
            ? date( 'M j, Y', strtotime( $reservation['check_out'] ) ) 
            : 'N/A';
        $amount = isset( $reservation['total_amount'] ) 
            ? '$' . number_format( floatval( $reservation['total_amount'] ), 2 ) 
            : '$0.00';

        // Use simple attachment format (more reliable)
        return array(
            'text' => $title,
            'attachments' => array(
                array(
                    'color'      => $color,
                    'fallback'   => $title . ' - ' . ( $reservation['guest_name'] ?? 'Guest' ),
                    'title'      => 'Reservation Details',
                    'fields'     => array(
                        array(
                            'title' => 'Reservation ID',
                            'value' => $reservation['uuid'] ?? 'N/A',
                            'short' => true,
                        ),
                        array(
                            'title' => 'Guest Name',
                            'value' => $reservation['guest_name'] ?? 'N/A',
                            'short' => true,
                        ),
                        array(
                            'title' => 'Guest Email',
                            'value' => ! empty( $reservation['guest_email'] ) ? $reservation['guest_email'] : 'N/A',
                            'short' => true,
                        ),
                        array(
                            'title' => 'Hotel',
                            'value' => $reservation['hotel_name'] ?? 'N/A',
                            'short' => true,
                        ),
                        array(
                            'title' => 'Check-In',
                            'value' => $check_in,
                            'short' => true,
                        ),
                        array(
                            'title' => 'Check-Out',
                            'value' => $check_out,
                            'short' => true,
                        ),
                        array(
                            'title' => 'Rooms',
                            'value' => (string) ( $reservation['num_rooms'] ?? 1 ),
                            'short' => true,
                        ),
                        array(
                            'title' => 'Total Amount',
                            'value' => $amount,
                            'short' => true,
                        ),
                    ),
                    'footer'      => 'Seller: ' . $seller_info['name'] . ' (ID: ' . $seller_info['id'] . ') | Email: ' . $seller_info['email'] . ' | Total Confirmed: ' . $confirmed_count,
                    'footer_icon' => 'https://platform.slack-edge.com/img/default_application_icon.png',
                    'ts'          => time(),
                ),
            ),
        );
    }

    /**
     * Send message to Slack webhook.
     *
     * @param array $payload Message payload.
     * @return bool Success status.
     */
    private function send_to_slack( $payload ) {
        error_log( 'HRB Slack: Attempting to send notification to webhook' );
        error_log( 'HRB Slack: Webhook URL is ' . ( ! empty( $this->webhook_url ) ? 'configured' : 'EMPTY' ) );

        $response = wp_remote_post(
            $this->webhook_url,
            array(
                'timeout'     => 15,
                'redirection' => 5,
                'httpversion' => '1.1',
                'blocking'    => true,
                'headers'     => array(
                    'Content-Type' => 'application/json',
                ),
                'body'        => wp_json_encode( $payload ),
            )
        );

        if ( is_wp_error( $response ) ) {
            error_log( 'HRB Slack Notification Error: ' . $response->get_error_message() );
            return false;
        }

        $response_code = wp_remote_retrieve_response_code( $response );
        $response_body = wp_remote_retrieve_body( $response );

        error_log( 'HRB Slack: Response code = ' . $response_code );
        error_log( 'HRB Slack: Response body = ' . $response_body );

        if ( 200 !== $response_code ) {
            error_log( 'HRB Slack Notification Error: Response code ' . $response_code . ', Body: ' . $response_body );
            return false;
        }

        error_log( 'HRB Slack: Notification sent successfully!' );
        return true;
    }
}
