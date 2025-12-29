<?php
/**
 * Database handler for Hotel Room Booker plugin.
 *
 * @package Hotel_Room_Booker
 */

class HRB_Database {

    /**
     * Table name (without prefix).
     */
    private $table_name = 'hotel_tenants';

    /**
     * WordPress database instance.
     */
    private $wpdb;

    /**
     * Full table name with prefix.
     */
    private $full_table_name;

    /**
     * Constructor.
     */
    public function __construct() {
        global $wpdb;
        $this->wpdb = $wpdb;
        $this->full_table_name = $wpdb->prefix . $this->table_name;
    }

    /**
     * Create the hotel_tenants table.
     */
    public function create_table() {
        $charset_collate = $this->wpdb->get_charset_collate();

        $sql = "CREATE TABLE {$this->full_table_name} (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            uuid VARCHAR(36) NOT NULL UNIQUE,
            booking_date DATE NOT NULL,
            guest_name VARCHAR(255) NOT NULL,
            guest_email VARCHAR(255) DEFAULT NULL,
            hotel_name VARCHAR(255) NOT NULL,
            num_rooms INT(11) NOT NULL,
            check_in DATE NOT NULL,
            check_out DATE NOT NULL,
            total_nights INT(11) NOT NULL,
            total_amount DECIMAL(10, 2) NOT NULL,
            room_charges TEXT DEFAULT NULL,
            is_confirmed TINYINT(1) DEFAULT 0,
            pdf_type VARCHAR(20) DEFAULT 'tentative',
            email_sent TINYINT(1) DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_uuid (uuid),
            KEY idx_guest_email (guest_email),
            KEY idx_is_confirmed (is_confirmed),
            KEY idx_created_at (created_at)
        ) $charset_collate;";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( $sql );
    }

    /**
     * Insert a new tentative reservation.
     *
     * @param array $data Reservation data.
     * @return int|false Insert ID on success, false on failure.
     */
    public function insert_reservation( $data ) {
        $result = $this->wpdb->insert(
            $this->full_table_name,
            array(
                'uuid'          => sanitize_text_field( $data['uuid'] ),
                'booking_date'  => sanitize_text_field( $data['booking_date'] ),
                'guest_name'    => sanitize_text_field( $data['guest_name'] ),
                'guest_email'   => ! empty( $data['guest_email'] ) ? sanitize_email( $data['guest_email'] ) : null,
                'hotel_name'    => sanitize_text_field( $data['hotel_name'] ),
                'num_rooms'     => intval( $data['num_rooms'] ),
                'check_in'      => sanitize_text_field( $data['check_in'] ),
                'check_out'     => sanitize_text_field( $data['check_out'] ),
                'total_nights'  => intval( $data['total_nights'] ),
                'total_amount'  => floatval( $data['total_amount'] ),
                'room_charges'  => wp_json_encode( $data['room_charges'] ),
                'is_confirmed'  => 0,
                'pdf_type'      => 'tentative',
                'email_sent'    => isset( $data['email_sent'] ) ? intval( $data['email_sent'] ) : 0,
            ),
            array(
                '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%d', '%f', '%s', '%d', '%s', '%d'
            )
        );

        return $result ? $this->wpdb->insert_id : false;
    }

    /**
     * Update reservation to confirmed status.
     *
     * @param string $uuid Reservation UUID.
     * @param array  $data Updated reservation data.
     * @return bool Success status.
     */
    public function update_confirmation( $uuid, $data = array() ) {
        $update_data = array(
            'is_confirmed' => 1,
            'pdf_type'     => 'confirmation',
        );

        // If additional data provided, include it
        if ( ! empty( $data ) ) {
            if ( isset( $data['total_amount'] ) ) {
                $update_data['total_amount'] = floatval( $data['total_amount'] );
            }
            if ( isset( $data['room_charges'] ) ) {
                $update_data['room_charges'] = wp_json_encode( $data['room_charges'] );
            }
        }

        $result = $this->wpdb->update(
            $this->full_table_name,
            $update_data,
            array( 'uuid' => sanitize_text_field( $uuid ) ),
            array( '%d', '%s', '%f', '%s' ),
            array( '%s' )
        );

        return $result !== false;
    }

    /**
     * Get reservation by UUID.
     *
     * @param string $uuid Reservation UUID.
     * @return object|null Reservation object or null.
     */
    public function get_reservation_by_uuid( $uuid ) {
        $sql = $this->wpdb->prepare(
            "SELECT * FROM {$this->full_table_name} WHERE uuid = %s LIMIT 1",
            sanitize_text_field( $uuid )
        );

        return $this->wpdb->get_row( $sql );
    }

    /**
     * Check if reservation exists by UUID.
     *
     * @param string $uuid Reservation UUID.
     * @return bool True if exists, false otherwise.
     */
    public function reservation_exists( $uuid ) {
        $sql = $this->wpdb->prepare(
            "SELECT COUNT(*) FROM {$this->full_table_name} WHERE uuid = %s",
            sanitize_text_field( $uuid )
        );

        return (bool) $this->wpdb->get_var( $sql );
    }

    /**
     * Update email sent status.
     *
     * @param string $uuid Reservation UUID.
     * @return bool Success status.
     */
    public function mark_email_sent( $uuid ) {
        $result = $this->wpdb->update(
            $this->full_table_name,
            array( 'email_sent' => 1 ),
            array( 'uuid' => sanitize_text_field( $uuid ) ),
            array( '%d' ),
            array( '%s' )
        );

        return $result !== false;
    }
}
