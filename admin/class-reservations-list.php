<?php
/**
 * Reservations List Table extending WP_List_Table.
 *
 * @package Hotel_Room_Booker
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( 'WP_List_Table' ) ) {
    require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * Class HRB_Reservations_List_Table
 */
class HRB_Reservations_List_Table extends WP_List_Table {

    /**
     * Database instance.
     *
     * @var HRB_Database
     */
    private $database;

    /**
     * Seller ID for filtering.
     *
     * @var int
     */
    private $seller_id;

    /**
     * Constructor.
     *
     * @param HRB_Database $database  Database instance.
     * @param int          $seller_id Seller ID (0 for all).
     */
    public function __construct( $database, $seller_id = 0 ) {
        $this->database = $database;
        $this->seller_id = $seller_id;

        parent::__construct( array(
            'singular' => 'reservation',
            'plural'   => 'reservations',
            'ajax'     => false,
        ) );
    }

    /**
     * Get columns.
     *
     * @return array
     */
    public function get_columns() {
        return array(
            'cb'           => '<input type="checkbox" />',
            'uuid'         => __( 'ID', 'hotel-room-booker' ),
            'guest_name'   => __( 'Guest', 'hotel-room-booker' ),
            'hotel_name'   => __( 'Hotel', 'hotel-room-booker' ),
            'check_in'     => __( 'Check-In', 'hotel-room-booker' ),
            'check_out'    => __( 'Check-Out', 'hotel-room-booker' ),
            'total_amount' => __( 'Amount', 'hotel-room-booker' ),
            'is_confirmed' => __( 'Status', 'hotel-room-booker' ),
            'created_at'   => __( 'Created', 'hotel-room-booker' ),
        );
    }

    /**
     * Get sortable columns.
     *
     * @return array
     */
    public function get_sortable_columns() {
        return array(
            'uuid'         => array( 'uuid', false ),
            'guest_name'   => array( 'guest_name', false ),
            'hotel_name'   => array( 'hotel_name', false ),
            'check_in'     => array( 'check_in', false ),
            'check_out'    => array( 'check_out', false ),
            'total_amount' => array( 'total_amount', false ),
            'is_confirmed' => array( 'is_confirmed', false ),
            'created_at'   => array( 'created_at', true ),
        );
    }

    /**
     * Checkbox column.
     *
     * @param object $item Item.
     * @return string
     */
    public function column_cb( $item ) {
        return sprintf( '<input type="checkbox" name="reservation[]" value="%s" />', esc_attr( $item->id ) );
    }

    /**
     * UUID column with row actions.
     *
     * @param object $item Item.
     * @return string
     */
    public function column_uuid( $item ) {
        $actions = array(
            'view'   => sprintf(
                '<a href="#" class="hrb-view" data-id="%d">%s</a>',
                $item->id,
                __( 'View', 'hotel-room-booker' )
            ),
            'delete' => sprintf(
                '<a href="#" class="hrb-delete" data-id="%d" style="color:#b32d2e;">%s</a>',
                $item->id,
                __( 'Delete', 'hotel-room-booker' )
            ),
        );

        return sprintf(
            '<strong>%s</strong>%s',
            esc_html( $item->uuid ),
            $this->row_actions( $actions )
        );
    }

    /**
     * Guest name column.
     *
     * @param object $item Item.
     * @return string
     */
    public function column_guest_name( $item ) {
        $email = ! empty( $item->guest_email ) ? '<br><small>' . esc_html( $item->guest_email ) . '</small>' : '';
        return esc_html( $item->guest_name ) . $email;
    }

    /**
     * Hotel name column.
     *
     * @param object $item Item.
     * @return string
     */
    public function column_hotel_name( $item ) {
        return esc_html( $item->hotel_name );
    }

    /**
     * Check-in column.
     *
     * @param object $item Item.
     * @return string
     */
    public function column_check_in( $item ) {
        return esc_html( date_i18n( 'M j, Y', strtotime( $item->check_in ) ) );
    }

    /**
     * Check-out column.
     *
     * @param object $item Item.
     * @return string
     */
    public function column_check_out( $item ) {
        return esc_html( date_i18n( 'M j, Y', strtotime( $item->check_out ) ) );
    }

    /**
     * Total amount column.
     *
     * @param object $item Item.
     * @return string
     */
    public function column_total_amount( $item ) {
        return '$' . number_format( $item->total_amount, 2 );
    }

    /**
     * Status column.
     *
     * @param object $item Item.
     * @return string
     */
    public function column_is_confirmed( $item ) {
        if ( $item->is_confirmed ) {
            return '<span style="color:#46b450;font-weight:600;">&#10003; ' . __( 'Confirmed', 'hotel-room-booker' ) . '</span>';
        }
        return '<span style="color:#ffb900;font-weight:600;">&#9679; ' . __( 'Tentative', 'hotel-room-booker' ) . '</span>';
    }

    /**
     * Created at column.
     *
     * @param object $item Item.
     * @return string
     */
    public function column_created_at( $item ) {
        return esc_html( date_i18n( 'M j, Y g:i a', strtotime( $item->created_at ) ) );
    }

    /**
     * Default column handler.
     *
     * @param object $item        Item.
     * @param string $column_name Column name.
     * @return string
     */
    public function column_default( $item, $column_name ) {
        return isset( $item->$column_name ) ? esc_html( $item->$column_name ) : '';
    }

    /**
     * Get bulk actions.
     *
     * @return array
     */
    public function get_bulk_actions() {
        return array(
            'delete' => __( 'Delete', 'hotel-room-booker' ),
        );
    }

    /**
     * Extra table navigation (filters).
     *
     * @param string $which Top or bottom.
     */
    public function extra_tablenav( $which ) {
        if ( 'top' !== $which ) {
            return;
        }

        $hotels = $this->database->get_unique_hotels( $this->seller_id );
        $current_hotel = isset( $_GET['hotel'] ) ? sanitize_text_field( $_GET['hotel'] ) : '';
        $current_date_range = isset( $_GET['date_range'] ) ? sanitize_text_field( $_GET['date_range'] ) : '';
        ?>
        <div class="alignleft actions">
            <select name="hotel" id="filter-by-hotel">
                <option value=""><?php esc_html_e( 'All Hotels', 'hotel-room-booker' ); ?></option>
                <?php foreach ( $hotels as $hotel ) : ?>
                    <option value="<?php echo esc_attr( $hotel ); ?>" <?php selected( $current_hotel, $hotel ); ?>>
                        <?php echo esc_html( $hotel ); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="date_range" id="filter-by-date">
                <option value=""><?php esc_html_e( 'All Dates', 'hotel-room-booker' ); ?></option>
                <option value="today" <?php selected( $current_date_range, 'today' ); ?>><?php esc_html_e( 'Today', 'hotel-room-booker' ); ?></option>
                <option value="week" <?php selected( $current_date_range, 'week' ); ?>><?php esc_html_e( 'This Week', 'hotel-room-booker' ); ?></option>
                <option value="month" <?php selected( $current_date_range, 'month' ); ?>><?php esc_html_e( 'This Month', 'hotel-room-booker' ); ?></option>
            </select>

            <?php submit_button( __( 'Filter', 'hotel-room-booker' ), '', 'filter_action', false ); ?>
        </div>
        <?php
    }

    /**
     * Get views (status filter tabs).
     *
     * @return array
     */
    public function get_views() {
        $counts = $this->database->get_reservation_counts( $this->seller_id );
        $current_status = isset( $_GET['status'] ) ? sanitize_text_field( $_GET['status'] ) : 'all';
        $base_url = admin_url( 'admin.php?page=hotel-room-booker' );

        $views = array(
            'all' => sprintf(
                '<a href="%s" class="%s">%s <span class="count">(%d)</span></a>',
                esc_url( $base_url ),
                'all' === $current_status ? 'current' : '',
                __( 'All', 'hotel-room-booker' ),
                $counts['all']
            ),
            'tentative' => sprintf(
                '<a href="%s" class="%s">%s <span class="count">(%d)</span></a>',
                esc_url( add_query_arg( 'status', 'tentative', $base_url ) ),
                'tentative' === $current_status ? 'current' : '',
                __( 'Tentative', 'hotel-room-booker' ),
                $counts['tentative']
            ),
            'confirmed' => sprintf(
                '<a href="%s" class="%s">%s <span class="count">(%d)</span></a>',
                esc_url( add_query_arg( 'status', 'confirmed', $base_url ) ),
                'confirmed' === $current_status ? 'current' : '',
                __( 'Confirmed', 'hotel-room-booker' ),
                $counts['confirmed']
            ),
        );

        return $views;
    }

    /**
     * Prepare items for display.
     */
    public function prepare_items() {
        $per_page = 20;
        $current_page = $this->get_pagenum();

        // Build query args from filters
        $args = array(
            'status'   => isset( $_GET['status'] ) ? sanitize_text_field( $_GET['status'] ) : 'all',
            'hotel'    => isset( $_GET['hotel'] ) ? sanitize_text_field( $_GET['hotel'] ) : '',
            'search'   => isset( $_GET['s'] ) ? sanitize_text_field( $_GET['s'] ) : '',
            'per_page' => $per_page,
            'page'     => $current_page,
            'orderby'  => isset( $_GET['orderby'] ) ? sanitize_text_field( $_GET['orderby'] ) : 'created_at',
            'order'    => isset( $_GET['order'] ) ? sanitize_text_field( $_GET['order'] ) : 'DESC',
        );

        // Handle date range
        if ( isset( $_GET['date_range'] ) ) {
            $date_range = sanitize_text_field( $_GET['date_range'] );
            switch ( $date_range ) {
                case 'today':
                    $args['date_from'] = date( 'Y-m-d' );
                    $args['date_to'] = date( 'Y-m-d' );
                    break;
                case 'week':
                    $args['date_from'] = date( 'Y-m-d', strtotime( 'monday this week' ) );
                    $args['date_to'] = date( 'Y-m-d', strtotime( 'sunday this week' ) );
                    break;
                case 'month':
                    $args['date_from'] = date( 'Y-m-01' );
                    $args['date_to'] = date( 'Y-m-t' );
                    break;
            }
        }

        // Get data
        $data = $this->database->get_reservations_by_seller( $this->seller_id, $args );

        $this->items = $data['items'];

        $this->set_pagination_args( array(
            'total_items' => $data['total'],
            'per_page'    => $per_page,
            'total_pages' => ceil( $data['total'] / $per_page ),
        ) );

        $this->_column_headers = array(
            $this->get_columns(),
            array(),
            $this->get_sortable_columns(),
        );
    }
}
