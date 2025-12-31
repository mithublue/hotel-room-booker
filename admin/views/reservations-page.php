<?php
/**
 * Admin page template for reservations list.
 *
 * @package Hotel_Room_Booker
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<div class="wrap hrb-admin-wrap">
    <h1 class="wp-heading-inline">
        <?php esc_html_e( 'Hotel Room Booker', 'hotel-room-booker' ); ?>
    </h1>

    <a href="#" id="hrb-create-new" class="page-title-action">
        <?php esc_html_e( '+ Create Reservation', 'hotel-room-booker' ); ?>
    </a>

    <hr class="wp-header-end">

    <!-- Status Tabs -->
    <?php $this->list_table->views(); ?>

    <form method="get">
        <input type="hidden" name="page" value="hotel-room-booker">
        
        <?php
        // Preserve status filter
        if ( isset( $_GET['status'] ) ) {
            echo '<input type="hidden" name="status" value="' . esc_attr( $_GET['status'] ) . '">';
        }

        // Search box
        $this->list_table->search_box( __( 'Search Reservations', 'hotel-room-booker' ), 'hrb-search' );

        // List table
        $this->list_table->display();
        ?>
    </form>
</div>

<!-- Create Reservation Modal -->
<div id="hrb-modal-overlay" class="hrb-modal-overlay" style="display: none;">
    <div class="hrb-modal">
        <div class="hrb-modal-header">
            <h2><?php esc_html_e( 'Create New Reservation', 'hotel-room-booker' ); ?></h2>
            <button type="button" class="hrb-modal-close" aria-label="Close">&times;</button>
        </div>
        <div class="hrb-modal-content" id="hrb-modal-content">
            <!-- Form will be loaded via AJAX -->
            <div class="hrb-loading">
                <span class="spinner is-active"></span>
                <p><?php esc_html_e( 'Loading form...', 'hotel-room-booker' ); ?></p>
            </div>
        </div>
    </div>
</div>
