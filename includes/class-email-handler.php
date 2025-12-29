<?php
/**
 * Email handler for Hotel Room Booker plugin.
 *
 * @package Hotel_Room_Booker
 */

class HRB_Email_Handler {

    /**
     * Send tentative PDF via email.
     *
     * @param string $to_email Recipient email address.
     * @param array  $reservation_data Reservation data.
     * @param string $pdf_content Base64 encoded PDF content.
     * @return bool Success status.
     */
    public function send_tentative_pdf( $to_email, $reservation_data, $pdf_content = null ) {
        if ( ! is_email( $to_email ) ) {
            return false;
        }

        $subject = sprintf(
            __( 'Hotel Reservation Tentative - %s', 'hotel-room-booker' ),
            sanitize_text_field( $reservation_data['guest_name'] )
        );

        $message = $this->get_email_template( $reservation_data );
        
        $headers = array(
            'Content-Type: text/html; charset=UTF-8',
            'From: Hotel Room Booker <noreply@' . $_SERVER['HTTP_HOST'] . '>'
        );

        $attachments = array();

        // Handle PDF attachment if provided
        if ( ! empty( $pdf_content ) ) {
            $upload_dir = wp_upload_dir();
            $temp_dir = $upload_dir['basedir'] . '/hotel-reservations-temp/';
            
            // Create temp directory if it doesn't exist
            if ( ! file_exists( $temp_dir ) ) {
                wp_mkdir_p( $temp_dir );
            }

            $filename = 'reservation-' . $reservation_data['uuid'] . '-' . time() . '.pdf';
            $filepath = $temp_dir . $filename;

            // Decode base64 and save
            $pdf_decoded = base64_decode( $pdf_content );
            if ( file_put_contents( $filepath, $pdf_decoded ) ) {
                $attachments[] = $filepath;
            }
        }

        // Send email
        $sent = wp_mail( $to_email, $subject, $message, $headers, $attachments );
            
        // Clean up temporary PDF file
        if ( ! empty( $attachments ) ) {
            foreach ( $attachments as $file ) {
                if ( file_exists( $file ) ) {
                    @unlink( $file );
                }
            }
        }

        return $sent;
    }

    /**
     * Get HTML email template.
     *
     * @param array $data Reservation data.
     * @return string HTML email template.
     */
    private function get_email_template( $data ) {
        $template = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px; text-align: center; border-radius: 8px 8px 0 0; }
        .content { background: #f7f7f7; padding: 30px; border-radius: 0 0 8px 8px; }
        .info-table { width: 100%; background: white; padding: 20px; border-radius: 6px; margin: 20px 0; }
        .info-table td { padding: 10px; border-bottom: 1px solid #eee; }
        .info-table td:first-child { font-weight: bold; color: #555; width: 40%; }
        .footer { text-align: center; margin-top: 30px; color: #888; font-size: 12px; }
        .button { background: #667eea; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; display: inline-block; margin-top: 20px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1 style="margin: 0;">🏨 Hotel Reservation</h1>
            <p style="margin: 10px 0 0; opacity: 0.9;">Tentative Booking Confirmation</p>
        </div>
        <div class="content">
            <p>Dear <strong>' . esc_html( $data['guest_name'] ) . '</strong>,</p>
            
            <p>Your tentative hotel reservation has been created successfully.</p>
            
            <table class="info-table">
                <tr>
                    <td>Reservation ID</td>
                    <td><strong>' . esc_html( $data['uuid'] ) . '</strong></td>
                </tr>
                <tr>
                    <td>Hotel</td>
                    <td>' . esc_html( $data['hotel_name'] ) . '</td>
                </tr>
                <tr>
                    <td>Check-In Date</td>
                    <td>' . esc_html( date( 'F j, Y', strtotime( $data['check_in'] ) ) ) . '</td>
                </tr>
                <tr>
                    <td>Check-Out Date</td>
                    <td>' . esc_html( date( 'F j, Y', strtotime( $data['check_out'] ) ) ) . '</td>
                </tr>
                <tr>
                    <td>Number of Rooms</td>
                    <td>' . esc_html( $data['num_rooms'] ) . '</td>
                </tr>
                <tr style="border-bottom: none;">
                    <td>Total Nights</td>
                    <td>' . esc_html( $data['total_nights'] ) . '</td>
                </tr>
            </table>
            
            <p>Please find your complete reservation details in the attached PDF document.</p>
            
            <p><strong>Important:</strong> This is a tentative reservation. Please confirm your booking to finalize the reservation.</p>
        </div>
        <div class="footer">
            <p>This is an automated email from Hotel Room Booker.</p>
            <p>Generated by CyberCraft & Mithu A Quayium</p>
        </div>
    </div>
</body>
</html>';

        return $template;
    }
}
