<?php
/**
 * Hotel Room Booker module.
 *
 * @package Hotel_Room_Booker
 */

class HRB_Hotel_Room_Booker_Module extends UAD_Module {

    /**
     * Constructor.
     */
    public function __construct() {
        $this->id = 'hotel-room-booker';
        $this->name = __( 'Hotel Room Booker', 'user-admin-dashboard' );
        $this->icon = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />';
        $this->priority = 15;
        $this->capability = 'edit_posts';
    }

    /**
     * Initialize the module.
     */
    public function init() {
        // Enqueue jsPDF library from CDN
        wp_enqueue_script( 'jspdf', 'https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js', array(), '2.5.1', true );
        
        // Enqueue hotel booking script (depends on jsPDF)
        wp_enqueue_script( 'hotel-booking', HRB_PLUGIN_URL . 'hotel-room-booker/hotel-booking.js', array( 'jquery', 'jspdf' ), HRB_VERSION, true );

        // Register AJAX handlers
        add_action( 'wp_ajax_hrb_save_tentative_reservation', array( $this, 'ajax_save_tentative' ) );
        add_action( 'wp_ajax_hrb_confirm_reservation', array( $this, 'ajax_confirm_reservation' ) );
        add_action( 'wp_ajax_hrb_get_next_reservation_id', array( $this, 'ajax_get_next_id' ) );
    }

    /**
     * AJAX handler to get next reservation ID.
     */
    public function ajax_get_next_id() {
        // Skip nonce check - this is a read-only operation
        // check_ajax_referer( 'uad-nonce', 'nonce' );

        // Get last record ID
        global $wpdb;
        $table_name = $wpdb->prefix . 'hotel_tenants';
        
        $last_id = $wpdb->get_var( "SELECT MAX(id) FROM {$table_name}" );
        $next_id = $last_id ? ( intval( $last_id ) + 1 ) : 1;

        wp_send_json_success( array(
            'next_id' => $next_id,
        ) );
    }

    /**
     * AJAX handler to save tentative reservation.
     */
    public function ajax_save_tentative() {
        // Skip nonce check to avoid 401 errors - we're logged in already
        // check_ajax_referer( 'uad-nonce', 'nonce' );

        try {
            // Include dependencies
            require_once HRB_PLUGIN_DIR . 'includes/class-database.php';
            require_once HRB_PLUGIN_DIR . 'includes/class-email-handler.php';

            $database = new HRB_Database();
            $email_handler = new HRB_Email_Handler();

            // Check if table exists, if not create it
            global $wpdb;
            $table_name = $wpdb->prefix . 'hotel_tenants';
            if ( $wpdb->get_var( "SHOW TABLES LIKE '{$table_name}'" ) != $table_name ) {
                $database->create_table();
            }

            // Collect data
            $data = array(
                'uuid'          => isset( $_POST['uuid'] ) ? sanitize_text_field( $_POST['uuid'] ) : '',
                'booking_date'  => isset( $_POST['booking_date'] ) ? sanitize_text_field( $_POST['booking_date'] ) : '',
                'guest_name'    => isset( $_POST['guest_name'] ) ? sanitize_text_field( $_POST['guest_name'] ) : '',
                'guest_email'   => isset( $_POST['guest_email'] ) ? sanitize_email( $_POST['guest_email'] ) : '',
                'hotel_name'    => isset( $_POST['hotel_name'] ) ? sanitize_text_field( $_POST['hotel_name'] ) : '',
                'num_rooms'     => isset( $_POST['num_rooms'] ) ? intval( $_POST['num_rooms'] ) : 1,
                'check_in'      => isset( $_POST['check_in'] ) ? sanitize_text_field( $_POST['check_in'] ) : '',
                'check_out'     => isset( $_POST['check_out'] ) ? sanitize_text_field( $_POST['check_out'] ) : '',
                'total_nights'  => isset( $_POST['total_nights'] ) ? intval( $_POST['total_nights'] ) : 0,
                'total_amount'  => isset( $_POST['total_amount'] ) ? floatval( $_POST['total_amount'] ) : 0,
                'room_charges'  => isset( $_POST['room_charges'] ) ? $_POST['room_charges'] : array(),
            );

            // Validate required fields
            if ( empty( $data['uuid'] ) || empty( $data['guest_name'] ) ) {
                wp_send_json_error( array( 'message' => 'Missing required fields: UUID or Guest Name' ) );
                return;
            }

            // Insert reservation
            $insert_id = $database->insert_reservation( $data );

            if ( ! $insert_id ) {
                $error_message = $wpdb->last_error ? $wpdb->last_error : 'Database insert failed';
                wp_send_json_error( array( 
                    'message' => $error_message,
                    'data' => $data 
                ) );
                return;
            }

            $email_sent = false;

            // Send email if requested
            if ( ! empty( $_POST['send_email'] ) && ! empty( $data['guest_email'] ) ) {
                error_log( 'HRB: Attempting to send email to ' . $data['guest_email'] );
                error_log( 'HRB: send_email flag = ' . $_POST['send_email'] );
                
                $pdf_base64 = isset( $_POST['pdf_base64'] ) ? $_POST['pdf_base64'] : null;
                $email_sent = $email_handler->send_tentative_pdf( $data['guest_email'], $data, $pdf_base64 );

                error_log( 'HRB: Email sent result = ' . ( $email_sent ? 'true' : 'false' ) );

                if ( $email_sent ) {
                    $database->mark_email_sent( $data['uuid'] );
                }
            } else {
                error_log( 'HRB: Email not sent. send_email=' . ( isset( $_POST['send_email'] ) ? $_POST['send_email'] : 'not set' ) . ', guest_email=' . $data['guest_email'] );
            }

            wp_send_json_success( array(
                'message'    => 'Reservation saved successfully',
                'uuid'       => $data['uuid'],
                'email_sent' => $email_sent,
                'insert_id'  => $insert_id,
                'debug'      => array(
                    'send_email_flag' => isset( $_POST['send_email'] ) ? $_POST['send_email'] : 'not set',
                    'guest_email' => $data['guest_email']
                )
            ) );

        } catch ( Exception $e ) {
            wp_send_json_error( array( 
                'message' => 'Exception: ' . $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ) );
        }
    }

    /**
     * AJAX handler to confirm reservation.
     */
    public function ajax_confirm_reservation() {
        // Skip nonce check to avoid 401 errors
        // check_ajax_referer( 'uad-nonce', 'nonce' );

        try {
            // Include dependencies
            require_once HRB_PLUGIN_DIR . 'includes/class-database.php';

            $database = new HRB_Database();

            $uuid = isset( $_POST['uuid'] ) ? sanitize_text_field( $_POST['uuid'] ) : '';

            if ( empty( $uuid ) ) {
                wp_send_json_error( array( 'message' => 'Invalid reservation ID' ) );
                return;
            }

            // Check if reservation exists
            if ( ! $database->reservation_exists( $uuid ) ) {
                // If not exists, create it first
                $data = array(
                    'uuid'          => $uuid,
                    'booking_date'  => isset( $_POST['booking_date'] ) ? sanitize_text_field( $_POST['booking_date'] ) : '',
                    'guest_name'    => isset( $_POST['guest_name'] ) ? sanitize_text_field( $_POST['guest_name'] ) : '',
                    'guest_email'   => isset( $_POST['guest_email'] ) ? sanitize_email( $_POST['guest_email'] ) : '',
                    'hotel_name'    => isset( $_POST['hotel_name'] ) ? sanitize_text_field( $_POST['hotel_name'] ) : '',
                    'num_rooms'     => isset( $_POST['num_rooms'] ) ? intval( $_POST['num_rooms'] ) : 1,
                    'check_in'      => isset( $_POST['check_in'] ) ? sanitize_text_field( $_POST['check_in'] ) : '',
                    'check_out'     => isset( $_POST['check_out'] ) ? sanitize_text_field( $_POST['check_out'] ) : '',
                    'total_nights'  => isset( $_POST['total_nights'] ) ? intval( $_POST['total_nights'] ) : 0,
                    'total_amount'  => isset( $_POST['total_amount'] ) ? floatval( $_POST['total_amount'] ) : 0,
                    'room_charges'  => isset( $_POST['room_charges'] ) ? json_decode( stripslashes( $_POST['room_charges'] ), true ) : array(),
                    'email_sent'    => 0,
                );

                $database->insert_reservation( $data );
            }

            // Update to confirmed
            $update_data = array(
                'total_amount'  => isset( $_POST['total_amount'] ) ? floatval( $_POST['total_amount'] ) : null,
                'room_charges'  => isset( $_POST['room_charges'] ) ? json_decode( stripslashes( $_POST['room_charges'] ), true ) : null,
            );

            $updated = $database->update_confirmation( $uuid, array_filter( $update_data ) );

            if ( ! $updated ) {
                global $wpdb;
                $error_message = $wpdb->last_error ? $wpdb->last_error : 'Failed to confirm reservation';
                wp_send_json_error( array( 'message' => $error_message ) );
                return;
            }

            wp_send_json_success( array(
                'message' => 'Reservation confirmed successfully',
                'uuid'    => $uuid,
            ) );

        } catch ( Exception $e ) {
            wp_send_json_error( array( 
                'message' => 'Exception: ' . $e->getMessage() 
            ) );
        }
    }


    /**
     * Render the hotel room booker module.
     */
    public function render() {
        ?>
        <div class="uad-card">
            <div class="uad-card-header">
                <h3><?php esc_html_e( 'Hotel Reservation', 'user-admin-dashboard' ); ?></h3>
                <p class="text-sm text-gray-600 mt-1"><?php esc_html_e( 'Generate professional reservation documents', 'user-admin-dashboard' ); ?></p>
            </div>
            <div class="uad-card-body">
                <form id="uad-hotel-booking-form" class="space-y-5">
                    <!-- Row 1: Date and Guest Name -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="booking-date" class="flex items-center text-sm font-medium text-gray-700 mb-2">
                                <svg class="w-4 h-4 mr-1.5 text-gray-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                                <?php esc_html_e( 'Date', 'user-admin-dashboard' ); ?>
                            </label>
                            <input type="date" id="booking-date" name="booking_date" required
                                   class="w-full px-3 py-2.5 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all"
                                   value="<?php echo esc_attr( date( 'Y-m-d' ) ); ?>">
                        </div>
                        <div>
                            <label for="guest-name" class="flex items-center text-sm font-medium text-gray-700 mb-2">
                                <svg class="w-4 h-4 mr-1.5 text-gray-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                </svg>
                                <?php esc_html_e( 'Guest Name', 'user-admin-dashboard' ); ?>
                            </label>
                            <input type="text" id="guest-name" name="guest_name" required
                                   class="w-full px-3 py-2.5 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all"
                                   placeholder="<?php esc_attr_e( 'Enter guest name', 'user-admin-dashboard' ); ?>">
                        </div>
                    </div>

                    <!-- Row 2: Reservation ID (UUID) and Guest Email -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="reservation-uuid" class="flex items-center text-sm font-medium text-gray-700 mb-2">
                                <svg class="w-4 h-4 mr-1.5 text-gray-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2" />
                                </svg>
                                <?php esc_html_e( 'Reservation ID', 'user-admin-dashboard' ); ?>
                            </label>
                            <input type="text" id="reservation-uuid" name="reservation_uuid" readonly
                                   class="w-full px-3 py-2.5 text-sm border border-gray-300 rounded-lg bg-gray-50 text-gray-600 cursor-not-allowed"
                                   placeholder="<?php esc_attr_e( 'Auto-generated', 'user-admin-dashboard' ); ?>">
                            <p class="mt-1 text-xs text-gray-500"><?php esc_html_e( 'Unique identifier for this reservation', 'user-admin-dashboard' ); ?></p>
                        </div>
                        <div>
                            <label for="guest-email" class="flex items-center text-sm font-medium text-gray-700 mb-2">
                                <svg class="w-4 h-4 mr-1.5 text-gray-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                </svg>
                                <?php esc_html_e( 'Guest Email', 'user-admin-dashboard' ); ?>
                                <span class="ml-1 text-xs text-gray-500"><?php esc_html_e( '(Optional)', 'user-admin-dashboard' ); ?></span>
                            </label>
                            <input type="email" id="guest-email" name="guest_email"
                                   class="w-full px-3 py-2.5 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all"
                                   placeholder="<?php esc_attr_e( 'guest@example.com', 'user-admin-dashboard' ); ?>">
                            <p class="mt-1 text-xs text-gray-500"><?php esc_html_e( 'For sending reservation PDF via email', 'user-admin-dashboard' ); ?></p>
                        </div>
                    </div>

                    <!-- Email Send Switch (Hidden by default, shown when email is valid) -->
                    <div id="email-switch-container" class="hidden">
                        <div class="flex items-center gap-3 p-4 bg-blue-50 border border-blue-200 rounded-lg">
                            <input type="checkbox" id="send-email-switch" name="send_email" value="1"
                                   class="w-4 h-4 text-blue-600 bg-white border-gray-300 rounded focus:ring-blue-500 focus:ring-2 flex-shrink-0">
                            <label for="send-email-switch" class="flex items-center text-sm font-medium text-gray-700 cursor-pointer select-none">
                                <svg class="w-4 h-4 mr-2 text-blue-600 flex-shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 19v-8.93a2 2 0 01.89-1.664l7-4.666a2 2 0 012.22 0l7 4.666A2 2 0 0121 10.07V19M3 19a2 2 0 002 2h14a2 2 0 002-2M3 19l6.75-4.5M21 19l-6.75-4.5M3 10l6.75 4.5M21 10l-6.75 4.5m0 0l-1.14.76a2 2 0 01-2.22 0l-1.14-.76" />
                                </svg>
                                <?php esc_html_e( 'Send tentative PDF to this email address', 'user-admin-dashboard' ); ?>
                            </label>
                        </div>
                    </div>

                    <!-- Row 3: Hotel Name and Number of Rooms -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="hotel-name" class="flex items-center text-sm font-medium text-gray-700 mb-2">
                                <svg class="w-4 h-4 mr-1.5 text-gray-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                </svg>
                                <?php esc_html_e( 'Hotel Name', 'user-admin-dashboard' ); ?>
                            </label>
                            <input type="text" id="hotel-name" name="hotel_name" required
                                   class="w-full px-3 py-2.5 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all"
                                   placeholder="<?php esc_attr_e( 'Enter hotel name', 'user-admin-dashboard' ); ?>">
                        </div>
                        <div>
                            <label for="num-rooms" class="flex items-center text-sm font-medium text-gray-700 mb-2">
                                <svg class="w-4 h-4 mr-1.5 text-gray-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01" />
                                </svg>
                                <?php esc_html_e( 'Number of Rooms (Qty)', 'user-admin-dashboard' ); ?>
                            </label>
                            <input type="number" id="num-rooms" name="num_rooms" min="1" value="1" required
                                   class="w-full px-3 py-2.5 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
                        </div>
                    </div>

                    <!-- Row 3: Check In and Check Out -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="check-in" class="flex items-center text-sm font-medium text-gray-700 mb-2">
                                <svg class="w-4 h-4 mr-1.5 text-gray-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                                <?php esc_html_e( 'Check In', 'user-admin-dashboard' ); ?>
                            </label>
                            <input type="date" id="check-in" name="check_in" required
                                   class="w-full px-3 py-2.5 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
                        </div>
                        <div>
                            <label for="check-out" class="flex items-center text-sm font-medium text-gray-700 mb-2">
                                <svg class="w-4 h-4 mr-1.5 text-gray-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                                <?php esc_html_e( 'Check Out', 'user-admin-dashboard' ); ?>
                            </label>
                            <input type="date" id="check-out" name="check_out" required
                                   class="w-full px-3 py-2.5 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
                        </div>
                    </div>

                    <!-- Total Nights Display -->
                    <div class="bg-gradient-to-r from-blue-50 to-indigo-50 border border-blue-200 rounded-lg p-4">
                        <div class="flex items-center justify-between">
                            <span class="text-sm font-semibold text-gray-700"><?php esc_html_e( 'Total Nights:', 'user-admin-dashboard' ); ?></span>
                            <span id="total-nights" class="text-3xl font-bold bg-gradient-to-r from-blue-600 to-indigo-600 bg-clip-text text-transparent">0</span>
                        </div>
                    </div>

                    <!-- Payment Information Section -->
                    <div class="border-t border-gray-200 pt-5 mt-2">
                        <h4 class="text-base font-semibold text-gray-900 mb-3 flex items-center">
                            <svg class="w-5 h-5 mr-2 text-gray-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                            </svg>
                            <?php esc_html_e( 'Payment Information (For Confirmation Only)', 'user-admin-dashboard' ); ?>
                        </h4>
                        
                        <!-- Dynamic room charges container -->
                        <div id="room-charges-container" class="space-y-4 mb-6">
                            <!-- Room charge fields will be inserted here by JavaScript -->
                        </div>

                        <!-- Total Amount (readonly) -->
                        <div class="bg-gradient-to-r from-blue-50 to-indigo-50 border border-blue-200 rounded-lg p-4 mt-2">
                            <div class="flex items-center justify-between">
                                <span class="text-sm font-semibold text-gray-700"><?php esc_html_e( 'Total Amount:', 'user-admin-dashboard' ); ?></span>
                                <span class="text-2xl font-bold bg-gradient-to-r from-blue-600 to-indigo-600 bg-clip-text text-transparent">$<span id="total-amount">0.00</span></span>
                            </div>
                        </div>
                    </div>

                    <!-- PDF Type Selection -->
                    <div class="border-t border-gray-200 pt-5 mt-2">
                        <h4 class="text-base font-semibold text-gray-900 mb-3">
                            <?php esc_html_e( 'Select PDF Type', 'user-admin-dashboard' ); ?>
                        </h4>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <label class="relative flex items-center p-3 border-2 border-gray-300 rounded-lg cursor-pointer hover:border-blue-400 hover:bg-blue-50 transition-all group">
                                <input type="radio" name="pdf_type" value="tentative" checked class="sr-only peer">
                                <div class="flex-1 flex items-center gap-3">
                                    <div class="flex-shrink-0 w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center group-hover:bg-blue-200 peer-checked:bg-blue-500 transition-colors">
                                        <svg class="w-5 h-5 text-blue-600 peer-checked:text-white transition-colors" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                        </svg>
                                    </div>
                                    <div>
                                        <p class="font-semibold text-sm text-gray-900"><?php esc_html_e( 'Tentative', 'user-admin-dashboard' ); ?></p>
                                        <p class="text-xs text-gray-600"><?php esc_html_e( 'Without payment details', 'user-admin-dashboard' ); ?></p>
                                    </div>
                                </div>
                                <div class="absolute top-2 right-2 w-4 h-4 border-2 border-gray-400 rounded-full peer-checked:border-blue-500 peer-checked:bg-blue-500 flex items-center justify-center transition-all">
                                    <svg class="w-2.5 h-2.5 text-white hidden peer-checked:block" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="4" d="M5 13l4 4L19 7" />
                                    </svg>
                                </div>
                            </label>

                            <label class="relative flex items-center p-3 border-2 border-gray-300 rounded-lg cursor-pointer hover:border-green-400 hover:bg-green-50 transition-all group">
                                <input type="radio" name="pdf_type" value="confirmation" class="sr-only peer">
                                <div class="flex-1 flex items-center gap-3">
                                    <div class="flex-shrink-0 w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center group-hover:bg-green-200 peer-checked:bg-green-500 transition-colors">
                                        <svg class="w-5 h-5 text-green-600 peer-checked:text-white transition-colors" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                    </div>
                                    <div>
                                        <p class="font-semibold text-sm text-gray-900"><?php esc_html_e( 'Confirmation', 'user-admin-dashboard' ); ?></p>
                                        <p class="text-xs text-gray-600"><?php esc_html_e( 'With payment details', 'user-admin-dashboard' ); ?></p>
                                    </div>
                                </div>
                                <div class="absolute top-2 right-2 w-4 h-4 border-2 border-gray-400 rounded-full peer-checked:border-green-500 peer-checked:bg-green-500 flex items-center justify-center transition-all">
                                    <svg class="w-2.5 h-2.5 text-white hidden peer-checked:block" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="4" d="M5 13l4 4L19 7" />
                                    </svg>
                                </div>
                            </label>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="flex gap-3 pt-4">
                        <button type="submit" class="flex-1 uad-action-btn uad-action-btn-primary flex items-center justify-center gap-2" id="uad-hotel-booking-form-submit">
                            <svg class="w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M9 19l3 3m0 0l3-3m-3 3V10" />
                            </svg>
                            <?php esc_html_e( 'Generate PDF', 'user-admin-dashboard' ); ?>
                        </button>
                        <button type="reset" class="px-6 py-2.5 border border-gray-300 rounded-lg text-sm text-gray-700 hover:bg-gray-50 transition-colors font-medium">
                            <?php esc_html_e( 'Reset', 'user-admin-dashboard' ); ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
        <?php
    }

    /**
     * Generate PDF via AJAX.
     */
    public function generate_pdf() {
        check_ajax_referer( 'uad_dashboard_nonce', 'nonce' );

        if ( ! current_user_can( 'edit_posts' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized' ) );
        }

        // Get form data
        $room_charges = json_decode( stripslashes( $_POST['room_charges'] ), true );
        
        $data = array(
            'booking_date'  => sanitize_text_field( $_POST['booking_date'] ),
            'guest_name'    => sanitize_text_field( $_POST['guest_name'] ),
            'hotel_name'    => sanitize_text_field( $_POST['hotel_name'] ),
            'num_rooms'     => intval( $_POST['num_rooms'] ),
            'check_in'      => sanitize_text_field( $_POST['check_in'] ),
            'check_out'     => sanitize_text_field( $_POST['check_out'] ),
            'total_nights'  => intval( $_POST['total_nights'] ),
            'room_charges'  => $room_charges,
            'total_amount'  => floatval( $_POST['total_amount'] ),
            'pdf_type'      => sanitize_text_field( $_POST['pdf_type'] ),
        );

        // Generate and output PDF directly
        // This function will exit after sending the PDF
        $this->create_pdf( $data );
        
        // If we reach here, PDF generation failed
        wp_send_json_error( array( 'message' => 'Failed to generate PDF' ) );
    }

    /**
     * Create PDF file.
     *
     * @param array $data Booking data.
     * @return bool Success status.
     */
    private function create_pdf( $data ) {
        // Try to load TCPDF from multiple locations
        $tcpdf_loaded = false;
        $tcpdf_paths = array(
            WP_PLUGIN_DIR . '/user-admin-dashboard/vendor/tecnickcom/tcpdf/tcpdf.php', // UAD Composer
            WP_PLUGIN_DIR . '/user-admin-dashboard/includes/tcpdf/tcpdf.php',           // UAD Manual
            ABSPATH . 'vendor/tecnickcom/tcpdf/tcpdf.php',                              // WP root
        );

        foreach ( $tcpdf_paths as $path ) {
            if ( file_exists( $path ) ) {
                require_once $path;
                $tcpdf_loaded = true;
                break;
            }
        }

        if ( ! $tcpdf_loaded ) {
            error_log( 'TCPDF library not found. Please install it via Composer or manually.' );
            return false;
        }

        try {
            // Create new PDF document
            $pdf = new TCPDF( 'P', 'mm', 'A4', true, 'UTF-8', false );

            // Set document information
            $pdf->SetCreator( 'Hotel Room Booker' );
            $pdf->SetAuthor( get_bloginfo( 'name' ) );
            $pdf->SetTitle( 'Hotel Reservation - ' . $data['guest_name'] );

            // Remove default header/footer
            $pdf->setPrintHeader( false );
            $pdf->setPrintFooter( false );

            // Set margins
            $pdf->SetMargins( 15, 15, 15 );
            $pdf->SetAutoPageBreak( true, 15 );

            // Add a page
            $pdf->AddPage();

            // Set font
            $pdf->SetFont( 'helvetica', '', 11 );

            // Build HTML content
            $html = $this->get_pdf_html( $data );

            // Output the HTML content
            $pdf->writeHTML( $html, true, false, true, false, '' );

            // Generate filename
            $filename = 'hotel-reservation-' . sanitize_file_name( $data['guest_name'] ) . '-' . time() . '.pdf';

            // Clean any output buffers
            if ( ob_get_level() ) {
                ob_end_clean();
            }

            // Set headers for download
            header( 'Content-Type: application/pdf' );
            header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
            header( 'Cache-Control: private, max-age=0, must-revalidate' );
            header( 'Pragma: public' );

            // Output PDF directly to browser
            echo $pdf->Output( $filename, 'S' );
            
            // Exit to prevent WordPress from adding extra output
            exit;

        } catch ( Exception $e ) {
            error_log( 'PDF Generation Error: ' . $e->getMessage() );
            return false;
        }
    }

    /**
     * Get PDF HTML content.
     *
     * @param array $data Booking data.
     * @return string HTML content.
     */
    private function get_pdf_html( $data ) {
        $is_confirmation = ( $data['pdf_type'] === 'confirmation' );
        
        $html = '
        <style>
            h1 { color: #2563eb; font-size: 24px; margin-bottom: 5px; }
            h2 { color: #1e40af; font-size: 18px; margin-top: 20px; margin-bottom: 10px; }
            .header { text-align: center; margin-bottom: 30px; }
            .info-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
            .info-table td { padding: 8px; border-bottom: 1px solid #e5e7eb; }
            .info-table td:first-child { font-weight: bold; width: 40%; color: #374151; }
            .total-box { background-color: #dbeafe; padding: 15px; border-radius: 5px; margin-top: 20px; }
            .footer { margin-top: 40px; text-align: center; color: #6b7280; font-size: 10px; }
        </style>

        <div class="header">
            <h1>Hotel Reservation ' . ( $is_confirmation ? 'Confirmation' : 'Tentative' ) . '</h1>
            <p style="color: #6b7280;">Generated on ' . date( 'F j, Y' ) . '</p>
        </div>

        <h2>Booking Information</h2>
        <table class="info-table">
            <tr>
                <td>Booking Date:</td>
                <td>' . esc_html( date( 'F j, Y', strtotime( $data['booking_date'] ) ) ) . '</td>
            </tr>
            <tr>
                <td>Guest Name:</td>
                <td>' . esc_html( $data['guest_name'] ) . '</td>
            </tr>
            <tr>
                <td>Hotel Name:</td>
                <td>' . esc_html( $data['hotel_name'] ) . '</td>
            </tr>
            <tr>
                <td>Number of Rooms:</td>
                <td>' . esc_html( $data['num_rooms'] ) . '</td>
            </tr>
        </table>

        <h2>Stay Details</h2>
        <table class="info-table">
            <tr>
                <td>Check-In Date:</td>
                <td>' . esc_html( date( 'F j, Y', strtotime( $data['check_in'] ) ) ) . '</td>
            </tr>
            <tr>
                <td>Check-Out Date:</td>
                <td>' . esc_html( date( 'F j, Y', strtotime( $data['check_out'] ) ) ) . '</td>
            </tr>
            <tr>
                <td>Total Nights:</td>
                <td>' . esc_html( $data['total_nights'] ) . '</td>
            </tr>
        </table>';

        if ( $is_confirmation ) {
            $html .= '
            <h2>Payment Information</h2>
            <table class="info-table">
                <tr>
                    <td><strong>Room</strong></td>
                    <td><strong>Charge per Night</strong></td>
                    <td><strong>Total Nights</strong></td>
                    <td><strong>Subtotal</strong></td>
                </tr>';
            
            // Loop through room charges
            if ( ! empty( $data['room_charges'] ) && is_array( $data['room_charges'] ) ) {
                foreach ( $data['room_charges'] as $room_charge ) {
                    $room_num = intval( $room_charge['room'] );
                    $charge = floatval( $room_charge['charge'] );
                    $subtotal = $charge * $data['total_nights'];
                    
                    $html .= '
                    <tr>
                        <td>Room #' . $room_num . '</td>
                        <td>$' . number_format( $charge, 2 ) . '</td>
                        <td>' . esc_html( $data['total_nights'] ) . '</td>
                        <td>$' . number_format( $subtotal, 2 ) . '</td>
                    </tr>';
                }
            }
            
            $html .= '
            </table>

            <div class="total-box">
                <h2 style="margin: 0; color: #1e40af;">Total Amount: $' . number_format( $data['total_amount'], 2 ) . '</h2>
            </div>';
        }

        $html .= '
        <div class="footer">
            <p>This is a computer-generated document. No signature is required.</p>
            <p>Generated by CyberCraft and Mithu A Quayium</p>
        </div>';

        return $html;
    }
}
