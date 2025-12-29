/**
 * Hotel Room Booker module JavaScript with jsPDF
 */
(function ($) {
    'use strict';

    $(document).ready(function () {
        // Generate room charge fields based on number of rooms
        function generateRoomChargeFields() {
            const numRooms = parseInt($('#num-rooms').val()) || 1;
            const container = $('#room-charges-container');

            container.empty();

            for (let i = 1; i <= numRooms; i++) {
                const fieldHtml = `
                    <div class="room-charge-field mb-3">
                        <label for="charge-room-${i}" class="flex items-center text-sm font-medium text-gray-700 mb-2">
                            <svg class="w-4 h-4 mr-1.5 text-gray-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            Charge per Night for Room #${i}
                        </label>
                        <input type="number" id="charge-room-${i}" name="charge_room_${i}" min="0" step="0.01" value="0" 
                               class="room-charge-input w-full px-3 py-2.5 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all"
                               placeholder="0.00" data-room="${i}">
                    </div>
                `;
                container.append(fieldHtml);
            }

            // Attach event listeners to new fields
            $('.room-charge-input').on('input change', calculateTotal);

            // Recalculate total
            calculateTotal();
        }

        // Calculate total nights
        function calculateNights() {
            const checkIn = $('#check-in').val();
            const checkOut = $('#check-out').val();

            if (checkIn && checkOut) {
                const start = new Date(checkIn);
                const end = new Date(checkOut);
                const diffTime = end - start;
                const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));

                if (diffDays > 0) {
                    $('#total-nights').text(diffDays);
                    calculateTotal();
                } else {
                    $('#total-nights').text(0);
                    $('#total-amount').text('0.00');
                }
            } else {
                $('#total-nights').text(0);
                $('#total-amount').text('0.00');
            }
        }

        // Calculate total amount from all room charges
        function calculateTotal() {
            const nights = parseInt($('#total-nights').text()) || 0;
            let totalAmount = 0;

            // Sum up all room charges
            $('.room-charge-input').each(function () {
                const chargePerNight = parseFloat($(this).val()) || 0;
                totalAmount += nights * chargePerNight;
            });

            $('#total-amount').text(totalAmount.toFixed(2));
        }

        // Event listeners
        $('#check-in, #check-out').on('change', calculateNights);
        $('#num-rooms').on('input change', function () {
            generateRoomChargeFields();
        });

        // Initialize with 1 room by default
        generateRoomChargeFields();

        // Generate Professional PDF using jsPDF
        function generatePDF(formData) {
            const { jsPDF } = window.jspdf;
            const doc = new jsPDF();

            const isConfirmation = formData.pdf_type === 'confirmation';

            // Colors
            const blue = [59, 130, 246];
            const darkBlue = [30, 64, 175];
            const green = [16, 185, 129];
            const gray = [107, 114, 128];
            const lightGray = [243, 244, 246];
            const white = [255, 255, 255];

            let y = 15;

            // HEADER BAR
            doc.setFillColor(...blue);
            doc.rect(0, 0, 210, 35, 'F');

            doc.setFontSize(24);
            doc.setTextColor(...white);
            doc.setFont('helvetica', 'bold');
            doc.text(isConfirmation ? 'RESERVATION CONFIRMED' : 'RESERVATION TENTATIVE', 105, 18, { align: 'center' });

            doc.setFontSize(11);
            doc.setFont('helvetica', 'normal');
            doc.text('Hotel Reservation Document', 105, 26, { align: 'center' });

            doc.setFontSize(9);
            const genDate = new Date().toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric', hour: '2-digit', minute: '2-digit' });
            doc.text('Generated: ' + genDate, 105, 31, { align: 'center' });

            y = 45;

            // Confirmation number
            if (isConfirmation) {
                doc.setFillColor(...green);
                doc.roundedRect(15, y, 180, 12, 2, 2, 'F');
                doc.setFontSize(11);
                doc.setTextColor(...white);
                doc.setFont('helvetica', 'bold');
                doc.text('Confirmation #: CONF-' + Date.now().toString().slice(-8), 105, y + 8, { align: 'center' });
                y += 20;
            } else {
                y += 5;
            }

            // BOOKING INFO
            doc.setFillColor(...lightGray);
            doc.roundedRect(15, y, 180, 8, 1, 1, 'F');
            doc.setFontSize(13);
            doc.setTextColor(...darkBlue);
            doc.setFont('helvetica', 'bold');
            doc.text('BOOKING INFORMATION', 20, y + 6);
            y += 13;

            const booking = [
                ['Booking Date', new Date(formData.booking_date).toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' })],
                ['Guest Name', formData.guest_name],
                ['Hotel Name', formData.hotel_name],
                ['Rooms', formData.num_rooms]
            ];

            booking.forEach(([label, value], i) => {
                if (i % 2 === 0) {
                    doc.setFillColor(252, 252, 252);
                    doc.rect(15, y - 4, 180, 8, 'F');
                }
                doc.setFontSize(10);
                doc.setFont('helvetica', 'bold');
                doc.setTextColor(...gray);
                doc.text(label, 20, y);
                doc.setFont('helvetica', 'normal');
                doc.setTextColor(0, 0, 0);
                doc.text(String(value), 85, y);
                y += 8;
            });

            doc.setDrawColor(220, 220, 220);
            doc.roundedRect(15, y - 36, 180, 32, 1, 1, 'S');
            y += 8;

            // STAY DETAILS
            doc.setFillColor(...lightGray);
            doc.roundedRect(15, y, 180, 8, 1, 1, 'F');
            doc.setFontSize(13);
            doc.setTextColor(...darkBlue);
            doc.setFont('helvetica', 'bold');
            doc.text('STAY DETAILS', 20, y + 6);
            y += 13;

            const stay = [
                ['Check-In', new Date(formData.check_in).toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric', weekday: 'short' })],
                ['Check-Out', new Date(formData.check_out).toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric', weekday: 'short' })],
                ['Duration', formData.total_nights + (formData.total_nights > 1 ? ' nights' : ' night')]
            ];

            stay.forEach(([label, value], i) => {
                if (i % 2 === 0) {
                    doc.setFillColor(252, 252, 252);
                    doc.rect(15, y - 4, 180, 8, 'F');
                }
                doc.setFontSize(10);
                doc.setFont('helvetica', 'bold');
                doc.setTextColor(...gray);
                doc.text(label, 20, y);
                doc.setFont('helvetica', 'normal');
                doc.setTextColor(0, 0, 0);
                doc.text(String(value), 85, y);
                y += 8;
            });

            doc.setDrawColor(220, 220, 220);
            doc.roundedRect(15, y - 28, 180, 24, 1, 1, 'S');

            // PAYMENT
            if (isConfirmation) {
                y += 10;
                doc.setFillColor(...lightGray);
                doc.roundedRect(15, y, 180, 8, 1, 1, 'F');
                doc.setFontSize(13);
                doc.setTextColor(...darkBlue);
                doc.setFont('helvetica', 'bold');
                doc.text('PAYMENT BREAKDOWN', 20, y + 6);
                y += 13;

                // Table header
                doc.setFillColor(...blue);
                doc.rect(15, y, 180, 10, 'F');
                doc.setFontSize(9);
                doc.setFont('helvetica', 'bold');
                doc.setTextColor(...white);
                doc.text('Room', 20, y + 6);
                doc.text('Charge/Night', 80, y + 6);
                doc.text('Nights', 125, y + 6);
                doc.text('Subtotal', 165, y + 6);
                y += 10;

                // Rows
                doc.setTextColor(0, 0, 0);
                doc.setFont('helvetica', 'normal');
                formData.room_charges.forEach((room, i) => {
                    const subtotal = room.charge * formData.total_nights;
                    if (i % 2 === 0) {
                        doc.setFillColor(252, 252, 252);
                        doc.rect(15, y - 3, 180, 8, 'F');
                    }
                    doc.setFontSize(9);
                    doc.text('Room #' + room.room, 20, y + 2);
                    doc.text('$' + room.charge.toFixed(2), 80, y + 2);
                    doc.text(String(formData.total_nights), 125, y + 2);
                    doc.setFont('helvetica', 'bold');
                    doc.text('$' + subtotal.toFixed(2), 165, y + 2);
                    doc.setFont('helvetica', 'normal');
                    y += 8;
                });

                doc.setDrawColor(220, 220, 220);
                doc.rect(15, y - (formData.room_charges.length * 8) - 13, 180, (formData.room_charges.length * 8) + 13, 'S');
                y += 5;

                // Total
                doc.setFillColor(...green);
                doc.roundedRect(15, y, 180, 15, 2, 2, 'F');
                doc.setFontSize(14);
                doc.setFont('helvetica', 'bold');
                doc.setTextColor(...white);
                doc.text('TOTAL AMOUNT:', 20, y + 10);
                doc.setFontSize(16);
                doc.text('$' + formData.total_amount, 175, y + 10, { align: 'right' });
            }

            // FOOTER
            y = 270;
            doc.setDrawColor(...blue);
            doc.setLineWidth(0.5);
            doc.line(15, y, 195, y);
            y += 5;
            doc.setFontSize(8);
            doc.setTextColor(...gray);
            doc.setFont('helvetica', 'italic');
            doc.text('This is a computer-generated document. No signature is required.', 105, y, { align: 'center' });
            y += 4;
            doc.setFont('helvetica', 'bold');
            doc.text('Generated by CyberCraft & Mithu A Quayium', 105, y, { align: 'center' });
            y += 4;
            doc.setFont('helvetica', 'normal');
            doc.setFontSize(7);
            doc.text('For inquiries: support@hotelroombooker.com', 105, y, { align: 'center' });

            // Save
            const filename = 'hotel-reservation-' + formData.guest_name.replace(/\s+/g, '-').toLowerCase() + '-' + Date.now() + '.pdf';
            doc.save(filename);
            return true;
        }

        // Form handler
        function handlePDFGeneration(e) {
            e.preventDefault();

            const roomCharges = [];
            $('.room-charge-input').each(function () {
                roomCharges.push({
                    room: $(this).data('room'),
                    charge: parseFloat($(this).val()) || 0
                });
            });

            const formData = {
                booking_date: $('#booking-date').val(),
                guest_name: $('#guest-name').val(),
                hotel_name: $('#hotel-name').val(),
                num_rooms: parseInt($('#num-rooms').val()),
                check_in: $('#check-in').val(),
                check_out: $('#check-out').val(),
                total_nights: parseInt($('#total-nights').text()),
                room_charges: roomCharges,
                total_amount: parseFloat($('#total-amount').text()),
                pdf_type: $('input[name="pdf_type"]:checked').val()
            };

            const $submitBtn = $('#uad-hotel-booking-form-submit');
            const originalText = $submitBtn.html();
            $submitBtn.prop('disabled', true).html(`
                <svg class="animate-spin w-5 h-5 mx-auto" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
            `);

            setTimeout(function () {
                try {
                    const success = generatePDF(formData);
                    if (success && typeof UADashboard !== 'undefined') {
                        UADashboard.showNotification('PDF generated successfully!', 'success');
                    }
                } catch (error) {
                    console.error('PDF Error:', error);
                    if (typeof UADashboard !== 'undefined') {
                        UADashboard.showNotification('Failed to generate PDF', 'error');
                    } else {
                        alert('Failed to generate PDF: ' + error.message);
                    }
                } finally {
                    $submitBtn.prop('disabled', false).html(originalText);
                }
            }, 300);
        }

        // Event handlers
        $('#uad-hotel-booking-form').off('submit').on('submit', function (e) {
            e.preventDefault();
            return false;
        });

        $('#uad-hotel-booking-form-submit').off('click').on('click', function (e) {
            e.preventDefault();
            e.stopImmediatePropagation();
            handlePDFGeneration(e);
        });

        $('#uad-hotel-booking-form').on('reset', function () {
            setTimeout(function () {
                $('#total-nights').text('0');
                $('#total-amount').text('0.00');
                generateRoomChargeFields();
            }, 10);
        });
    });

})(jQuery);
