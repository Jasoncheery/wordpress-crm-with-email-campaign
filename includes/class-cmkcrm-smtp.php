<?php
/**
 * SMTP Configuration and Mail Sending
 */

if (!defined('ABSPATH')) {
    exit;
}

class CMKCRM_SMTP {
    
    /**
     * Initialize hooks
     */
    public static function init() {
        // Override WordPress default mail function
        add_action('phpmailer_init', array(__CLASS__, 'configure_phpmailer'));
    }
    
    /**
     * Configure PHPMailer with SMTP settings
     */
    public static function configure_phpmailer($phpmailer) {
        // Only configure if SMTP is enabled
        if (!get_option('cmkcrm_smtp_enabled')) {
            return;
        }
        
        $phpmailer->isSMTP();
        $phpmailer->Host = get_option('cmkcrm_smtp_host', 'localhost');
        $phpmailer->Port = get_option('cmkcrm_smtp_port', 587);
        $phpmailer->SMTPSecure = get_option('cmkcrm_smtp_encryption', 'tls');
        
        // Authentication
        if (get_option('cmkcrm_smtp_auth')) {
            $phpmailer->SMTPAuth = true;
            $phpmailer->Username = get_option('cmkcrm_smtp_username', '');
            $phpmailer->Password = get_option('cmkcrm_smtp_password', '');
        }
        
        // From address
        $from_email = get_option('cmkcrm_smtp_from_email');
        $from_name = get_option('cmkcrm_smtp_from_name');
        
        if ($from_email) {
            $phpmailer->From = $from_email;
            $phpmailer->FromName = $from_name ? $from_name : get_bloginfo('name');
            $phpmailer->Sender = $from_email;
        }
        
        // Debug mode
        if (get_option('cmkcrm_smtp_debug')) {
            $phpmailer->SMTPDebug = 2;
        }
    }
    
    /**
     * Send test email
     */
    public static function send_test_email($to_email) {
        $subject = __('Test Email from Cing Muk CRM', 'cing-muk-crm-email');
        $message = sprintf(
            __('This is a test email sent from your WordPress site (%s) using the Cing Muk CRM SMTP configuration.', 'cing-muk-crm-email'),
            get_bloginfo('name')
        );
        
        $headers = array('Content-Type: text/html; charset=UTF-8');
        
        $result = wp_mail($to_email, $subject, $message, $headers);
        
        if ($result) {
            CMKCRM_Mailer::log_email($to_email, $subject, 'test', 'sent');
            return true;
        } else {
            CMKCRM_Mailer::log_email($to_email, $subject, 'test', 'failed', __('Test email failed', 'cing-muk-crm-email'));
            return false;
        }
    }
    
    /**
     * Get SMTP configuration status
     */
    public static function get_status() {
        $enabled = get_option('cmkcrm_smtp_enabled');
        $host = get_option('cmkcrm_smtp_host');
        $port = get_option('cmkcrm_smtp_port');
        $username = get_option('cmkcrm_smtp_username');
        
        $configured = !empty($host) && !empty($port);
        
        return array(
            'enabled' => $enabled,
            'configured' => $configured,
            'host' => $host,
            'port' => $port,
            'username' => $username,
            'encryption' => get_option('cmkcrm_smtp_encryption', 'tls'),
            'from_email' => get_option('cmkcrm_smtp_from_email'),
            'from_name' => get_option('cmkcrm_smtp_from_name')
        );
    }
}
