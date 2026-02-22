<?php
/**
 * Email Sending and Logging
 */

if (!defined('ABSPATH')) {
    exit;
}

class CMKCRM_Mailer {
    
    /**
     * Send campaign email
     */
    public static function send_campaign_email($to_email, $subject, $body, $name = '') {
        // Personalize content
        $body = self::personalize_content($body, $to_email, $name);
        $subject = self::personalize_content($subject, $to_email, $name);
        
        // Add unsubscribe link
        $body = self::add_unsubscribe_link($body, $to_email);
        
        // Wrap in template
        $html = self::get_email_template($body);
        
        $headers = array('Content-Type: text/html; charset=UTF-8');
        
        $result = wp_mail($to_email, $subject, $html, $headers);
        
        // Log email
        self::log_email($to_email, $subject, 'campaign', $result ? 'sent' : 'failed');
        
        return $result;
    }
    
    /**
     * Send automation email
     */
    public static function send_automation_email($to_email, $subject, $body, $type, $name = '') {
        // Personalize content
        $body = self::personalize_content($body, $to_email, $name);
        $subject = self::personalize_content($subject, $to_email, $name);
        
        // Add unsubscribe link
        $body = self::add_unsubscribe_link($body, $to_email);
        
        // Wrap in template
        $html = self::get_email_template($body);
        
        $headers = array('Content-Type: text/html; charset=UTF-8');
        
        $result = wp_mail($to_email, $subject, $html, $headers);
        
        // Log email
        self::log_email($to_email, $subject, $type, $result ? 'sent' : 'failed');
        
        return $result;
    }
    
    /**
     * Personalize email content
     */
    private static function personalize_content($content, $email, $name = '') {
        $replacements = array(
            '{site_name}' => get_bloginfo('name'),
            '{site_url}' => get_site_url(),
            '{email}' => $email,
            '{name}' => $name ? $name : $email,
            '{first_name}' => $name ? explode(' ', $name)[0] : '',
            '{year}' => date('Y')
        );
        
        return str_replace(array_keys($replacements), array_values($replacements), $content);
    }
    
    /**
     * Add unsubscribe link to email
     */
    private static function add_unsubscribe_link($body, $email) {
        $unsubscribe_url = add_query_arg(
            array(
                'cmkcrm_action' => 'unsubscribe',
                'email' => base64_encode($email),
                'token' => wp_hash($email . 'unsubscribe')
            ),
            home_url()
        );
        
        $unsubscribe_html = sprintf(
            '<div style="margin-top: 40px; padding-top: 20px; border-top: 1px solid #e0e0e0; text-align: center; font-size: 12px; color: #999;">
                <p>%s</p>
                <p><a href="%s" style="color: #999;">%s</a></p>
            </div>',
            __('You received this email because you are subscribed to our mailing list.', 'cing-muk-crm-email'),
            esc_url($unsubscribe_url),
            __('Unsubscribe from this list', 'cing-muk-crm-email')
        );
        
        return $body . $unsubscribe_html;
    }
    
    /**
     * Get email template wrapper
     */
    private static function get_email_template($content) {
        $logo_url = get_option('cmkcrm_email_logo');
        $primary_color = get_option('cmkcrm_email_color', '#667eea');
        
        ob_start();
        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title><?php echo get_bloginfo('name'); ?></title>
        </head>
        <body style="margin: 0; padding: 0; font-family: Arial, sans-serif; background-color: #f5f5f5;">
            <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #f5f5f5; padding: 20px 0;">
                <tr>
                    <td align="center">
                        <table width="600" cellpadding="0" cellspacing="0" style="background-color: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                            <?php if ($logo_url): ?>
                            <tr>
                                <td style="background-color: <?php echo esc_attr($primary_color); ?>; padding: 20px; text-align: center;">
                                    <img src="<?php echo esc_url($logo_url); ?>" alt="<?php echo esc_attr(get_bloginfo('name')); ?>" style="max-width: 200px; height: auto;">
                                </td>
                            </tr>
                            <?php endif; ?>
                            <tr>
                                <td style="padding: 40px 30px;">
                                    <?php echo $content; ?>
                                </td>
                            </tr>
                            <tr>
                                <td style="background-color: #f8f9fa; padding: 20px 30px; text-align: center; font-size: 12px; color: #666;">
                                    <p style="margin: 0;">&copy; <?php echo date('Y'); ?> <?php echo get_bloginfo('name'); ?>. <?php _e('All rights reserved.', 'cing-muk-crm-email'); ?></p>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>
        </body>
        </html>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Log email
     */
    public static function log_email($to_email, $subject, $type, $status, $error_message = '') {
        global $wpdb;
        $table = $wpdb->prefix . 'cing_mail_logs';
        
        $wpdb->insert(
            $table,
            array(
                'to_email' => $to_email,
                'subject' => $subject,
                'type' => $type,
                'status' => $status,
                'error_message' => $error_message,
                'sent_at' => current_time('mysql')
            ),
            array('%s', '%s', '%s', '%s', '%s', '%s')
        );
    }
    
    /**
     * Get email logs
     */
    public static function get_logs($limit = 100, $offset = 0, $type = null) {
        global $wpdb;
        $table = $wpdb->prefix . 'cing_mail_logs';
        
        $query = "SELECT * FROM $table";
        
        if ($type) {
            $query .= $wpdb->prepare(" WHERE type = %s", $type);
        }
        
        $query .= " ORDER BY sent_at DESC";
        $query .= $wpdb->prepare(" LIMIT %d OFFSET %d", $limit, $offset);
        
        return $wpdb->get_results($query);
    }
    
    /**
     * Get email statistics
     */
    public static function get_stats($days = 30) {
        global $wpdb;
        $table = $wpdb->prefix . 'cing_mail_logs';
        
        $since = date('Y-m-d H:i:s', strtotime("-$days days"));
        
        $total = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $table WHERE sent_at >= %s",
            $since
        ));
        
        $sent = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $table WHERE sent_at >= %s AND status = 'sent'",
            $since
        ));
        
        $failed = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $table WHERE sent_at >= %s AND status = 'failed'",
            $since
        ));
        
        $by_type = $wpdb->get_results($wpdb->prepare(
            "SELECT type, COUNT(*) as count FROM $table WHERE sent_at >= %s GROUP BY type",
            $since
        ), OBJECT_K);
        
        return array(
            'total' => $total,
            'sent' => $sent,
            'failed' => $failed,
            'success_rate' => $total > 0 ? round(($sent / $total) * 100, 2) : 0,
            'by_type' => $by_type
        );
    }
}

// Handle unsubscribe requests
add_action('template_redirect', 'cmkcrm_handle_unsubscribe');
function cmkcrm_handle_unsubscribe() {
    if (!isset($_GET['cmkcrm_action']) || $_GET['cmkcrm_action'] !== 'unsubscribe') {
        return;
    }
    
    if (!isset($_GET['email']) || !isset($_GET['token'])) {
        return;
    }
    
    $email = base64_decode($_GET['email']);
    $token = $_GET['token'];
    
    // Verify token
    if ($token !== wp_hash($email . 'unsubscribe')) {
        wp_die(__('Invalid unsubscribe link.', 'cing-muk-crm-email'));
    }
    
    // Unsubscribe
    CMKCRM_Subscriber::unsubscribe($email);
    
    // Show confirmation
    wp_die(
        sprintf(__('You have been successfully unsubscribed from %s mailing list.', 'cing-muk-crm-email'), get_bloginfo('name')),
        __('Unsubscribed', 'cing-muk-crm-email'),
        array('response' => 200)
    );
}
