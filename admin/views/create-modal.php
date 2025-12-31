<?php
/**
 * Create Reservation Modal Form Content.
 *
 * This is loaded via AJAX into the modal.
 *
 * @package Hotel_Room_Booker
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Get today's date
$today = date( 'Y-m-d' );
?>

<div class="hrb-form-wrapper">
    <form id="hrb-admin-form" class="hrb-admin-form">
        <?php wp_nonce_field( 'hrb-admin-nonce', 'hrb_nonce' ); ?>

        <!-- Row 1: UUID and Guest Info -->
        <div class="hrb-form-row">
            <div class="hrb-form-group">
                <label for="hrb-uuid"><?php esc_html_e( 'Reservation ID', 'hotel-room-booker' ); ?></label>
                <input type="text" id="hrb-uuid" name="uuid" readonly class="hrb-input-readonly">
                <small><?php esc_html_e( 'Auto-generated unique identifier', 'hotel-room-booker' ); ?></small>
            </div>
            <div class="hrb-form-group">
                <label for="hrb-booking-date"><?php esc_html_e( 'Booking Date', 'hotel-room-booker' ); ?> *</label>
                <input type="date" id="hrb-booking-date" name="booking_date" value="<?php echo esc_attr( $today ); ?>" required>
            </div>
        </div>

        <!-- Row 2: Guest Name and Email -->
        <div class="hrb-form-row">
            <div class="hrb-form-group">
                <label for="hrb-guest-name"><?php esc_html_e( 'Guest Name', 'hotel-room-booker' ); ?> *</label>
                <input type="text" id="hrb-guest-name" name="guest_name" required placeholder="Enter guest name">
            </div>
            <div class="hrb-form-group">
                <label for="hrb-guest-email"><?php esc_html_e( 'Guest Email', 'hotel-room-booker' ); ?></label>
                <input type="email" id="hrb-guest-email" name="guest_email" placeholder="Optional">
            </div>
        </div>

        <!-- Row 3: Hotel and Rooms -->
        <div class="hrb-form-row">
            <div class="hrb-form-group">
                <label for="hrb-hotel-name"><?php esc_html_e( 'Hotel Name', 'hotel-room-booker' ); ?> *</label>
                <input type="text" id="hrb-hotel-name" name="hotel_name" required placeholder="Enter hotel name">
            </div>
            <div class="hrb-form-group">
                <label for="hrb-num-rooms"><?php esc_html_e( 'Number of Rooms', 'hotel-room-booker' ); ?> *</label>
                <input type="number" id="hrb-num-rooms" name="num_rooms" min="1" value="1" required>
            </div>
        </div>

        <!-- Row 4: Dates -->
        <div class="hrb-form-row">
            <div class="hrb-form-group">
                <label for="hrb-check-in"><?php esc_html_e( 'Check-In Date', 'hotel-room-booker' ); ?> *</label>
                <input type="date" id="hrb-check-in" name="check_in" required>
            </div>
            <div class="hrb-form-group">
                <label for="hrb-check-out"><?php esc_html_e( 'Check-Out Date', 'hotel-room-booker' ); ?> *</label>
                <input type="date" id="hrb-check-out" name="check_out" required>
            </div>
        </div>

        <!-- Calculated Nights -->
        <div class="hrb-form-row hrb-info-row">
            <div class="hrb-form-group">
                <label><?php esc_html_e( 'Total Nights', 'hotel-room-booker' ); ?></label>
                <span id="hrb-total-nights" class="hrb-calculated-value">0</span>
            </div>
        </div>

        <!-- Room Charges -->
        <div class="hrb-form-group hrb-full-width">
            <label><?php esc_html_e( 'Room Charges (per night)', 'hotel-room-booker' ); ?></label>
            <div id="hrb-room-charges">
                <div class="hrb-room-charge-row">
                    <span>Room #1</span>
                    <input type="number" class="hrb-room-charge" name="room_charges[]" min="0" step="0.01" value="0" data-room="1">
                </div>
            </div>
        </div>

        <!-- Total Amount -->
        <div class="hrb-form-row hrb-total-row">
            <div class="hrb-form-group">
                <label><?php esc_html_e( 'Total Amount', 'hotel-room-booker' ); ?></label>
                <span id="hrb-total-amount" class="hrb-calculated-total">$0.00</span>
            </div>
        </div>

        <!-- PDF Type -->
        <div class="hrb-form-group hrb-full-width hrb-pdf-type">
            <label><?php esc_html_e( 'PDF Type', 'hotel-room-booker' ); ?></label>
            <div class="hrb-radio-group">
                <label class="hrb-radio-label">
                    <input type="radio" name="pdf_type" value="tentative" checked>
                    <span><?php esc_html_e( 'Tentative', 'hotel-room-booker' ); ?></span>
                </label>
                <label class="hrb-radio-label">
                    <input type="radio" name="pdf_type" value="confirmation">
                    <span><?php esc_html_e( 'Confirmation', 'hotel-room-booker' ); ?></span>
                </label>
            </div>
        </div>

        <!-- Email Switch -->
        <div id="hrb-email-switch-container" class="hrb-form-group hrb-email-switch" style="display: none;">
            <label class="hrb-checkbox-label">
                <input type="checkbox" id="hrb-send-email" name="send_email" value="1">
                <span><?php esc_html_e( 'Send PDF to guest email', 'hotel-room-booker' ); ?></span>
            </label>
        </div>

        <!-- Submit Button -->
        <div class="hrb-form-actions">
            <button type="button" id="hrb-cancel-btn" class="button"><?php esc_html_e( 'Cancel', 'hotel-room-booker' ); ?></button>
            <button type="submit" id="hrb-submit-btn" class="button button-primary"><?php esc_html_e( 'Generate PDF & Save', 'hotel-room-booker' ); ?></button>
        </div>
    </form>
</div>

<style>
.hrb-form-wrapper {
    max-width: 100%;
}

.hrb-form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin-bottom: 20px;
}

.hrb-form-group {
    display: flex;
    flex-direction: column;
}

.hrb-form-group.hrb-full-width {
    grid-column: 1 / -1;
}

.hrb-form-group label {
    font-weight: 600;
    margin-bottom: 6px;
    color: #1d2327;
}

.hrb-form-group input,
.hrb-form-group select {
    padding: 10px 12px;
    border: 1px solid #8c8f94;
    border-radius: 4px;
    font-size: 14px;
}

.hrb-form-group input:focus,
.hrb-form-group select:focus {
    border-color: #2271b1;
    box-shadow: 0 0 0 1px #2271b1;
    outline: none;
}

.hrb-form-group small {
    font-size: 12px;
    color: #666;
    margin-top: 4px;
}

.hrb-input-readonly {
    background: #f6f7f7;
    color: #2271b1;
    font-weight: 600;
}

.hrb-calculated-value,
.hrb-calculated-total {
    font-size: 18px;
    font-weight: 700;
    color: #2271b1;
    padding: 8px 0;
}

.hrb-calculated-total {
    font-size: 24px;
    color: #00a32a;
}

.hrb-info-row {
    background: #f6f7f7;
    padding: 15px;
    border-radius: 4px;
    margin-bottom: 20px;
}

.hrb-total-row {
    background: #e7f5ea;
    padding: 15px;
    border-radius: 4px;
    margin-bottom: 20px;
}

.hrb-room-charges {
    margin-top: 10px;
}

.hrb-room-charge-row {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 10px;
}

.hrb-room-charge-row span {
    min-width: 80px;
    font-weight: 500;
}

.hrb-room-charge {
    flex: 1;
    max-width: 150px;
}

.hrb-radio-group {
    display: flex;
    gap: 20px;
    margin-top: 8px;
}

.hrb-radio-label,
.hrb-checkbox-label {
    display: flex;
    align-items: center;
    gap: 8px;
    cursor: pointer;
}

.hrb-email-switch {
    background: #e8f4fd;
    padding: 15px;
    border-radius: 4px;
    margin-bottom: 20px;
    border: 1px solid #b8daff;
}

.hrb-form-actions {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    padding-top: 20px;
    border-top: 1px solid #ddd;
    margin-top: 20px;
}

.hrb-form-actions .button-primary {
    padding: 8px 20px;
}
</style>

<script>
(function($) {
    'use strict';

    // Generate UUID
    function generateUUID() {
        return $.ajax({
            url: hrbAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'hrb_get_next_reservation_id',
                nonce: hrbAdmin.nonce
            }
        }).then(function(response) {
            if (response.success && response.data.next_id) {
                return 'u' + response.data.next_id;
            }
            return 'u' + Date.now();
        }).catch(function() {
            return 'u' + Date.now();
        });
    }

    // Initialize form
    generateUUID().then(function(uuid) {
        $('#hrb-uuid').val(uuid);
    });

    // Calculate nights
    function calculateNights() {
        const checkIn = new Date($('#hrb-check-in').val());
        const checkOut = new Date($('#hrb-check-out').val());
        
        if (checkIn && checkOut && checkOut > checkIn) {
            const nights = Math.ceil((checkOut - checkIn) / (1000 * 60 * 60 * 24));
            $('#hrb-total-nights').text(nights);
            calculateTotal();
        } else {
            $('#hrb-total-nights').text(0);
        }
    }

    // Generate room charge fields
    function generateRoomFields() {
        const numRooms = parseInt($('#hrb-num-rooms').val()) || 1;
        let html = '';
        
        for (let i = 1; i <= numRooms; i++) {
            html += '<div class="hrb-room-charge-row">' +
                '<span>Room #' + i + '</span>' +
                '<input type="number" class="hrb-room-charge" name="room_charges[]" min="0" step="0.01" value="0" data-room="' + i + '">' +
                '</div>';
        }
        
        $('#hrb-room-charges').html(html);
    }

    // Calculate total
    function calculateTotal() {
        const nights = parseInt($('#hrb-total-nights').text()) || 0;
        let total = 0;
        
        $('.hrb-room-charge').each(function() {
            total += (parseFloat($(this).val()) || 0) * nights;
        });
        
        $('#hrb-total-amount').text('$' + total.toFixed(2));
    }

    // Event listeners
    $('#hrb-check-in, #hrb-check-out').on('change', calculateNights);
    $('#hrb-num-rooms').on('change', function() {
        generateRoomFields();
        calculateTotal();
    });
    $(document).on('input', '.hrb-room-charge', calculateTotal);

    // Show/hide email switch
    function toggleEmailSwitch() {
        const email = $('#hrb-guest-email').val();
        const pdfType = $('input[name="pdf_type"]:checked').val();
        const isValidEmail = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
        
        if (isValidEmail && pdfType === 'tentative') {
            $('#hrb-email-switch-container').slideDown(200);
        } else {
            $('#hrb-email-switch-container').slideUp(200);
            $('#hrb-send-email').prop('checked', false);
        }
    }

    $('#hrb-guest-email').on('input', toggleEmailSwitch);
    $('input[name="pdf_type"]').on('change', toggleEmailSwitch);

    // Cancel button
    $('#hrb-cancel-btn').on('click', function() {
        $('.hrb-modal-close').trigger('click');
    });

    // Form submit
    $('#hrb-admin-form').on('submit', function(e) {
        e.preventDefault();
        
        const $form = $(this);
        const $submitBtn = $('#hrb-submit-btn');
        const originalText = $submitBtn.text();
        
        // Collect room charges
        const roomCharges = [];
        $('.hrb-room-charge').each(function() {
            roomCharges.push({
                room: $(this).data('room'),
                charge: parseFloat($(this).val()) || 0
            });
        });

        const formData = {
            action: $('input[name="pdf_type"]:checked').val() === 'confirmation' 
                ? 'hrb_confirm_reservation' 
                : 'hrb_save_tentative_reservation',
            nonce: hrbAdmin.nonce,
            uuid: $('#hrb-uuid').val(),
            booking_date: $('#hrb-booking-date').val(),
            guest_name: $('#hrb-guest-name').val(),
            guest_email: $('#hrb-guest-email').val(),
            hotel_name: $('#hrb-hotel-name').val(),
            num_rooms: $('#hrb-num-rooms').val(),
            check_in: $('#hrb-check-in').val(),
            check_out: $('#hrb-check-out').val(),
            total_nights: parseInt($('#hrb-total-nights').text()) || 0,
            total_amount: parseFloat($('#hrb-total-amount').text().replace('$', '')) || 0,
            room_charges: JSON.stringify(roomCharges),
            send_email: $('#hrb-send-email').is(':checked') ? '1' : '0',
            pdf_type: $('input[name="pdf_type"]:checked').val()
        };

        $submitBtn.prop('disabled', true).text('Saving...');

        $.ajax({
            url: hrbAdmin.ajaxUrl,
            type: 'POST',
            data: formData,
            success: function(response) {
                if (response.success) {
                    // Generate PDF using jsPDF
                    generatePDF(formData);
                    
                    // Show success and reload
                    alert('Reservation saved successfully!');
                    location.reload();
                } else {
                    alert(response.data.message || 'Failed to save reservation.');
                    $submitBtn.prop('disabled', false).text(originalText);
                }
            },
            error: function() {
                alert('An error occurred. Please try again.');
                $submitBtn.prop('disabled', false).text(originalText);
            }
        });
    });

    // PDF Generation
    function generatePDF(data) {
        if (typeof jspdf === 'undefined' || !jspdf.jsPDF) {
            console.error('jsPDF not loaded');
            return;
        }

        const { jsPDF } = jspdf;
        const doc = new jsPDF();

        const isConfirmation = data.pdf_type === 'confirmation';

        // Colors
        const blue = [59, 130, 246];
        const green = [34, 197, 94];
        const white = [255, 255, 255];
        const gray = [107, 114, 128];
        const darkBlue = [30, 58, 138];
        const lightGray = [243, 244, 246];

        // Header
        doc.setFillColor(...blue);
        doc.rect(0, 0, 210, 35, 'F');

        doc.setTextColor(...white);
        doc.setFontSize(20);
        doc.setFont('helvetica', 'bold');
        const title = isConfirmation ? 'RESERVATION CONFIRMED' : 'RESERVATION TENTATIVE';
        doc.text(title, 105, 15, { align: 'center' });

        doc.setFontSize(11);
        doc.setFont('helvetica', 'normal');
        doc.text('Hotel Reservation Document', 105, 23, { align: 'center' });

        doc.setFontSize(9);
        doc.text('Generated: ' + new Date().toLocaleString(), 105, 30, { align: 'center' });

        let y = 45;

        // Reservation ID
        doc.setFillColor(245, 245, 245);
        doc.roundedRect(15, y, 180, 10, 1, 1, 'F');
        doc.setFontSize(10);
        doc.setTextColor(...gray);
        doc.setFont('helvetica', 'bold');
        doc.text('Reservation ID: ', 20, y + 6.5);
        doc.setTextColor(...darkBlue);
        doc.text(data.uuid, 60, y + 6.5);
        y += 15;

        // Status badge
        doc.setFillColor(isConfirmation ? ...green : 255, 193, 7);
        doc.roundedRect(15, y, 180, 12, 2, 2, 'F');
        doc.setFontSize(11);
        doc.setTextColor(isConfirmation ? ...white : 0, 0, 0);
        doc.setFont('helvetica', 'bold');
        doc.text('STATUS: ' + (isConfirmation ? 'CONFIRMED' : 'TENTATIVE'), 105, y + 8, { align: 'center' });
        y += 20;

        // Booking Info Section
        doc.setFillColor(...lightGray);
        doc.roundedRect(15, y, 180, 8, 1, 1, 'F');
        doc.setFontSize(12);
        doc.setTextColor(...darkBlue);
        doc.text('BOOKING INFORMATION', 20, y + 6);
        y += 13;

        doc.setTextColor(0, 0, 0);
        doc.setFontSize(10);
        doc.setFont('helvetica', 'normal');

        const info = [
            ['Booking Date', data.booking_date],
            ['Guest Name', data.guest_name],
            ['Hotel Name', data.hotel_name],
            ['Number of Rooms', data.num_rooms.toString()],
            ['Check-In', data.check_in],
            ['Check-Out', data.check_out],
            ['Total Nights', data.total_nights.toString()]
        ];

        info.forEach(function(row) {
            doc.setFont('helvetica', 'bold');
            doc.text(row[0] + ':', 20, y);
            doc.setFont('helvetica', 'normal');
            doc.text(row[1], 80, y);
            y += 7;
        });

        y += 5;

        // Total Amount
        doc.setFillColor(...green);
        doc.roundedRect(15, y, 180, 15, 2, 2, 'F');
        doc.setFontSize(14);
        doc.setFont('helvetica', 'bold');
        doc.setTextColor(...white);
        doc.text('TOTAL AMOUNT:', 20, y + 10);
        doc.setFontSize(16);
        doc.text('$' + data.total_amount.toFixed(2), 175, y + 10, { align: 'right' });

        // Footer
        y = 270;
        doc.setDrawColor(...blue);
        doc.setLineWidth(0.5);
        doc.line(15, y, 195, y);
        doc.setFontSize(8);
        doc.setTextColor(...gray);
        doc.text('Generated by Hotel Room Booker | CyberCraft & Mithu A Quayium', 105, y + 8, { align: 'center' });

        // Save
        const filename = isConfirmation ? 'Confirmation-' + data.uuid : 'Tentative-' + data.uuid;
        doc.save(filename + '.pdf');
    }

})(jQuery);
</script>
