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
            seller_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_uuid (uuid),
            KEY idx_guest_email (guest_email),
            KEY idx_is_confirmed (is_confirmed),
            KEY idx_seller_id (seller_id),
            KEY idx_created_at (created_at)
        ) $charset_collate;";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( $sql );
    }

    /**
     * Insert a new tentative reservation.
     *
     * @param array $data Reservation data.
     * @param int   $seller_id Optional seller ID (defaults to current user).
     * @return int|false Insert ID on success, false on failure.
     */
    public function insert_reservation( $data, $seller_id = null ) {
        // Use provided seller_id or get current user
        if ( null === $seller_id ) {
            $seller_id = get_current_user_id();
        }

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
                'seller_id'     => intval( $seller_id ),
            ),
            array(
                '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%d', '%f', '%s', '%d', '%s', '%d', '%d'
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

    /**
     * Get reservations for a specific seller with filters.
     *
     * @param int   $seller_id User ID (0 for all sellers - admin only).
     * @param array $args Query arguments.
     * @return array ['items' => [], 'total' => 0]
     */
    public function get_reservations_by_seller( $seller_id = 0, $args = array() ) {
        $defaults = array(
            'status'    => 'all',      // 'all', 'tentative', 'confirmed'
            'date_from' => '',
            'date_to'   => '',
            'hotel'     => '',
            'search'    => '',
            'per_page'  => 20,
            'page'      => 1,
            'orderby'   => 'created_at',
            'order'     => 'DESC',
        );

        $args = wp_parse_args( $args, $defaults );

        // Build WHERE clause
        $where = array( '1=1' );
        $values = array();

        // Filter by seller
        if ( $seller_id > 0 ) {
            $where[] = 'seller_id = %d';
            $values[] = $seller_id;
        }

        // Filter by status
        if ( 'tentative' === $args['status'] ) {
            $where[] = 'is_confirmed = 0';
        } elseif ( 'confirmed' === $args['status'] ) {
            $where[] = 'is_confirmed = 1';
        }

        // Filter by date range
        if ( ! empty( $args['date_from'] ) ) {
            $where[] = 'created_at >= %s';
            $values[] = sanitize_text_field( $args['date_from'] ) . ' 00:00:00';
        }
        if ( ! empty( $args['date_to'] ) ) {
            $where[] = 'created_at <= %s';
            $values[] = sanitize_text_field( $args['date_to'] ) . ' 23:59:59';
        }

        // Filter by hotel
        if ( ! empty( $args['hotel'] ) ) {
            $where[] = 'hotel_name = %s';
            $values[] = sanitize_text_field( $args['hotel'] );
        }

        // Search
        if ( ! empty( $args['search'] ) ) {
            $search_term = '%' . $this->wpdb->esc_like( sanitize_text_field( $args['search'] ) ) . '%';
            $where[] = '(guest_name LIKE %s OR guest_email LIKE %s OR hotel_name LIKE %s OR uuid LIKE %s)';
            $values[] = $search_term;
            $values[] = $search_term;
            $values[] = $search_term;
            $values[] = $search_term;
        }

        $where_clause = implode( ' AND ', $where );

        // Validate orderby
        $allowed_orderby = array( 'id', 'uuid', 'guest_name', 'hotel_name', 'check_in', 'check_out', 'total_amount', 'is_confirmed', 'created_at' );
        $orderby = in_array( $args['orderby'], $allowed_orderby, true ) ? $args['orderby'] : 'created_at';
        $order = 'ASC' === strtoupper( $args['order'] ) ? 'ASC' : 'DESC';

        // Get total count
        $count_sql = "SELECT COUNT(*) FROM {$this->full_table_name} WHERE {$where_clause}";
        if ( ! empty( $values ) ) {
            $count_sql = $this->wpdb->prepare( $count_sql, $values );
        }
        $total = (int) $this->wpdb->get_var( $count_sql );

        // Get items with pagination
        $per_page = max( 1, intval( $args['per_page'] ) );
        $page = max( 1, intval( $args['page'] ) );
        $offset = ( $page - 1 ) * $per_page;

        $items_sql = "SELECT * FROM {$this->full_table_name} WHERE {$where_clause} ORDER BY {$orderby} {$order} LIMIT %d OFFSET %d";
        $values[] = $per_page;
        $values[] = $offset;

        $items_sql = $this->wpdb->prepare( $items_sql, $values );
        $items = $this->wpdb->get_results( $items_sql );

        return array(
            'items' => $items ? $items : array(),
            'total' => $total,
        );
    }

    /**
     * Get reservation counts by status for a seller.
     *
     * @param int $seller_id User ID (0 for all sellers).
     * @return array ['all' => n, 'tentative' => n, 'confirmed' => n]
     */
    public function get_reservation_counts( $seller_id = 0 ) {
        $where = $seller_id > 0 ? $this->wpdb->prepare( 'WHERE seller_id = %d', $seller_id ) : '';

        $sql = "SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN is_confirmed = 0 THEN 1 ELSE 0 END) as tentative,
            SUM(CASE WHEN is_confirmed = 1 THEN 1 ELSE 0 END) as confirmed
            FROM {$this->full_table_name} {$where}";

        $result = $this->wpdb->get_row( $sql );

        return array(
            'all'       => (int) ( $result->total ?? 0 ),
            'tentative' => (int) ( $result->tentative ?? 0 ),
            'confirmed' => (int) ( $result->confirmed ?? 0 ),
        );
    }

    /**
     * Get unique hotel names for filter dropdown.
     *
     * @param int $seller_id User ID (0 for all sellers).
     * @return array List of hotel names.
     */
    public function get_unique_hotels( $seller_id = 0 ) {
        $where = $seller_id > 0 ? $this->wpdb->prepare( 'WHERE seller_id = %d', $seller_id ) : '';

        $sql = "SELECT DISTINCT hotel_name FROM {$this->full_table_name} {$where} ORDER BY hotel_name ASC";

        $results = $this->wpdb->get_col( $sql );

        return $results ? $results : array();
    }

    /**
     * Delete a reservation by ID.
     *
     * @param int $id Reservation ID.
     * @param int $seller_id Seller ID for ownership check (0 to skip check).
     * @return bool Success status.
     */
    public function delete_reservation( $id, $seller_id = 0 ) {
        $where = array( 'id' => intval( $id ) );
        $format = array( '%d' );

        if ( $seller_id > 0 ) {
            $where['seller_id'] = intval( $seller_id );
            $format[] = '%d';
        }

        $result = $this->wpdb->delete( $this->full_table_name, $where, $format );

        return $result !== false;
    }
}
