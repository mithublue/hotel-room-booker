<?php
/**
 * Hotel Room Booker Settings Tab for User Admin Dashboard.
 *
 * @package Hotel_Room_Booker
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class HRB_Settings_Tab
 * 
 * Registers a settings tab in UAD settings page.
 */
class HRB_Settings_Tab {

    /**
     * Option name for HRB settings.
     *
     * @var string
     */
    private $option_name = 'hrb_settings';

    /**
     * Constructor.
     */
    public function __construct() {
        // Register tab
        add_filter( 'uad_settings_tabs', array( $this, 'register_tab' ) );
        
        // Register settings
        add_action( 'uad_register_settings', array( $this, 'register_settings' ), 10, 2 );
        
        // Sanitize our settings
        add_filter( 'uad_sanitize_settings', array( $this, 'sanitize_settings' ), 10, 2 );
    }

    /**
     * Register the Hotel Room Booker settings tab.
     *
     * @param array $tabs Existing tabs.
     * @return array Modified tabs.
     */
    public function register_tab( $tabs ) {
        $tabs['hotel-room-booker'] = array(
            'title'    => __( 'Hotel Room Booker', 'hotel-room-booker' ),
            'callback' => array( $this, 'render_tab' ),
            'priority' => 20,
        );

        return $tabs;
    }

    /**
     * Register settings fields.
     *
     * @param string $option_group The option group.
     * @param string $option_name The option name.
     */
    public function register_settings( $option_group, $option_name ) {
        // Register our own option for HRB settings
        register_setting(
            $option_group,
            $this->option_name,
            array(
                'sanitize_callback' => array( $this, 'sanitize_hrb_options' ),
            )
        );
    }

    /**
     * Sanitize HRB options.
     *
     * @param array $input Input values.
     * @return array Sanitized values.
     */
    public function sanitize_hrb_options( $input ) {
        $sanitized = array();

        if ( isset( $input['slack_webhook_url'] ) ) {
            $sanitized['slack_webhook_url'] = esc_url_raw( $input['slack_webhook_url'] );
        }

        if ( isset( $input['slack_enabled'] ) ) {
            $sanitized['slack_enabled'] = (bool) $input['slack_enabled'];
        }

        return $sanitized;
    }

    /**
     * Sanitize settings (for UAD options).
     *
     * @param array $sanitized Sanitized values.
     * @param array $input Raw input.
     * @return array Sanitized values.
     */
    public function sanitize_settings( $sanitized, $input ) {
        // Our settings are in a separate option, so nothing to do here
        return $sanitized;
    }

    /**
     * Render the settings tab content.
     */
    public function render_tab() {
        $options = get_option( $this->option_name, array() );
        $slack_url = isset( $options['slack_webhook_url'] ) ? $options['slack_webhook_url'] : '';
        $slack_enabled = isset( $options['slack_enabled'] ) ? $options['slack_enabled'] : false;
        
        // Check if saved successfully
        $saved = isset( $_GET['settings-updated'] ) && $_GET['settings-updated'] === 'true';
        ?>
        <form method="post" action="options.php">
            <?php settings_fields( 'uad_settings' ); ?>
            
            <?php if ( $saved ) : ?>
                <div class="uad-notice success">
                    <strong><?php esc_html_e( 'Settings saved successfully!', 'hotel-room-booker' ); ?></strong>
                </div>
            <?php endif; ?>

            <div class="uad-module-settings">
                <h3><?php esc_html_e( 'Slack Notifications', 'hotel-room-booker' ); ?></h3>
                <p><?php esc_html_e( 'Configure Slack webhook to receive notifications when reservations are created or confirmed.', 'hotel-room-booker' ); ?></p>

                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="hrb_slack_enabled"><?php esc_html_e( 'Enable Notifications', 'hotel-room-booker' ); ?></label>
                        </th>
                        <td>
                            <label>
                                <input type="checkbox" 
                                       id="hrb_slack_enabled" 
                                       name="<?php echo esc_attr( $this->option_name ); ?>[slack_enabled]" 
                                       value="1" 
                                       <?php checked( $slack_enabled, true ); ?>>
                                <?php esc_html_e( 'Send Slack notifications for reservation events', 'hotel-room-booker' ); ?>
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="hrb_slack_webhook"><?php esc_html_e( 'Slack Webhook URL', 'hotel-room-booker' ); ?></label>
                        </th>
                        <td>
                            <input type="url" 
                                   id="hrb_slack_webhook" 
                                   name="<?php echo esc_attr( $this->option_name ); ?>[slack_webhook_url]" 
                                   value="<?php echo esc_attr( $slack_url ); ?>"
                                   class="uad-input-url"
                                   placeholder="https://hooks.slack.com/services/...">
                            <p class="description">
                                <?php esc_html_e( 'Enter your Slack Incoming Webhook URL.', 'hotel-room-booker' ); ?>
                                <a href="https://api.slack.com/messaging/webhooks" target="_blank"><?php esc_html_e( 'Learn how to create a webhook', 'hotel-room-booker' ); ?></a>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e( 'Test Connection', 'hotel-room-booker' ); ?></th>
                        <td>
                            <button type="button" id="hrb-test-slack" class="button button-secondary" <?php disabled( empty( $slack_url ) ); ?>>
                                <?php esc_html_e( 'Send Test Notification', 'hotel-room-booker' ); ?>
                            </button>
                            <span id="hrb-test-result" style="margin-left: 10px;"></span>
                        </td>
                    </tr>
                </table>
            </div>

            <div class="uad-module-settings">
                <h3><?php esc_html_e( 'Notification Events', 'hotel-room-booker' ); ?></h3>
                <p><?php esc_html_e( 'Notifications are sent for the following events:', 'hotel-room-booker' ); ?></p>
                <ul style="list-style: disc; margin-left: 20px;">
                    <li><?php esc_html_e( 'New tentative reservation created', 'hotel-room-booker' ); ?></li>
                    <li><?php esc_html_e( 'Reservation confirmed', 'hotel-room-booker' ); ?></li>
                </ul>
                <p><?php esc_html_e( 'Each notification includes: Guest info, Hotel details, Check-in/out dates, Total amount, Seller info, and Total confirmed count.', 'hotel-room-booker' ); ?></p>
            </div>

            <?php submit_button( __( 'Save Settings', 'hotel-room-booker' ) ); ?>
        </form>

        <script>
        jQuery(document).ready(function($) {
            $('#hrb-test-slack').on('click', function() {
                var $btn = $(this);
                var $result = $('#hrb-test-result');
                var webhookUrl = $('#hrb_slack_webhook').val();

                if (!webhookUrl) {
                    $result.html('<span style="color: #dc2626;">Please enter a webhook URL first.</span>');
                    return;
                }

                $btn.prop('disabled', true);
                $result.html('<span style="color: #64748b;">Sending test...</span>');

                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'hrb_test_slack',
                        webhook_url: webhookUrl,
                        nonce: '<?php echo wp_create_nonce( 'hrb_test_slack' ); ?>'
                    },
                    success: function(response) {
                        if (response.success) {
                            $result.html('<span style="color: #16a34a;">✓ Test notification sent successfully!</span>');
                        } else {
                            $result.html('<span style="color: #dc2626;">✗ ' + (response.data.message || 'Failed to send') + '</span>');
                        }
                        $btn.prop('disabled', false);
                    },
                    error: function() {
                        $result.html('<span style="color: #dc2626;">✗ Request failed</span>');
                        $btn.prop('disabled', false);
                    }
                });
            });
        });
        </script>
        <?php
    }

    /**
     * Get the Slack webhook URL from settings.
     *
     * @return string Webhook URL or empty string.
     */
    public static function get_slack_webhook_url() {
        $options = get_option( 'hrb_settings', array() );
        
        // Check if enabled
        if ( empty( $options['slack_enabled'] ) ) {
            return '';
        }

        return isset( $options['slack_webhook_url'] ) ? $options['slack_webhook_url'] : '';
    }

    /**
     * Check if Slack notifications are enabled.
     *
     * @return bool
     */
    public static function is_slack_enabled() {
        $options = get_option( 'hrb_settings', array() );
        return ! empty( $options['slack_enabled'] ) && ! empty( $options['slack_webhook_url'] );
    }
}
