<?php
/**
 * Email Automation (Welcome Emails, Abandoned Cart)
 */

if (!defined('ABSPATH')) {
    exit;
}

class CMKCRM_Automation {
    
    /**
     * Initialize hooks
     */
    public static function init() {
        // Welcome email on new user registration
        add_action('user_register', array(__CLASS__, 'schedule_welcome_email'));
        add_action('cmkcrm_subscriber_added', array(__CLASS__, 'schedule_welcome_email_subscriber'), 10, 3);
        
        // Abandoned cart tracking
        add_action('woocommerce_add_to_cart', array(__CLASS__, 'track_cart_activity'), 10, 6);
        add_action('woocommerce_cart_updated', array(__CLASS__, 'track_cart_activity'));
        add_action('woocommerce_thankyou', array(__CLASS__, 'clear_abandoned_cart'));
        
        // Process automation jobs
        add_action('cmkcrm_process_automations', array(__CLASS__, 'process_pending_jobs'));
        add_action('cmkcrm_check_abandoned_carts', array(__CLASS__, 'check_abandoned_carts'));
    }
    
    /**
     * Schedule welcome email for new user
     */
    public static function schedule_welcome_email($user_id) {
        if (!get_option('cmkcrm_welcome_enabled')) {
            return;
        }
        
        $user = get_user_by('id', $user_id);
        if (!$user) {
            return;
        }
        
        // Auto-subscribe new users
        CMKCRM_Subscriber::subscribe($user->user_email, $user->display_name, 'registration', $user_id);
        
        // Schedule welcome email
        $delay_minutes = get_option('cmkcrm_welcome_delay', 0);
        $scheduled_at = date('Y-m-d H:i:s', strtotime("+$delay_minutes minutes"));
        
        self::create_job('welcome', $user->user_email, $user_id, null, null, $scheduled_at);
    }
    
    /**
     * Schedule welcome email for new subscriber
     */
    public static function schedule_welcome_email_subscriber($subscriber_id, $email, $source) {
        if (!get_option('cmkcrm_welcome_enabled')) {
            return;
        }
        
        // Don't send welcome if from registration (already handled)
        if ($source === 'registration') {
            return;
        }
        
        $delay_minutes = get_option('cmkcrm_welcome_delay', 0);
        $scheduled_at = date('Y-m-d H:i:s', strtotime("+$delay_minutes minutes"));
        
        self::create_job('welcome', $email, 0, null, null, $scheduled_at);
    }
    
    /**
     * Track cart activity for abandoned cart detection
     */
    public static function track_cart_activity() {
        if (!is_user_logged_in()) {
            return;
        }
        
        $user_id = get_current_user_id();
        $cart = WC()->cart;
        
        if ($cart->is_empty()) {
            delete_user_meta($user_id, '_cmkcrm_cart_tracked');
            return;
        }
        
        // Store cart timestamp
        update_user_meta($user_id, '_cmkcrm_cart_tracked', time());
        update_user_meta($user_id, '_cmkcrm_cart_items', $cart->get_cart_contents_count());
    }
    
    /**
     * Clear abandoned cart tracking on order completion
     */
    public static function clear_abandoned_cart($order_id) {
        $order = wc_get_order($order_id);
        if (!$order) {
            return;
        }
        
        $user_id = $order->get_customer_id();
        if ($user_id) {
            delete_user_meta($user_id, '_cmkcrm_cart_tracked');
            delete_user_meta($user_id, '_cmkcrm_cart_items');
            delete_user_meta($user_id, '_cmkcrm_cart_reminded');
        }
    }
    
    /**
     * Check for abandoned carts and schedule reminders
     */
    public static function check_abandoned_carts() {
        if (!get_option('cmkcrm_abandoned_cart_enabled')) {
            return;
        }
        
        global $wpdb;
        
        $abandon_threshold = get_option('cmkcrm_abandoned_cart_threshold', 60); // minutes
        $cutoff_time = time() - ($abandon_threshold * 60);
        
        // Find users with abandoned carts
        $users = $wpdb->get_results($wpdb->prepare(
            "SELECT user_id, meta_value as cart_time 
             FROM {$wpdb->usermeta} 
             WHERE meta_key = '_cmkcrm_cart_tracked'
             AND meta_value < %d",
            $cutoff_time
        ));
        
        foreach ($users as $row) {
            $user_id = $row->user_id;
            
            // Check if already reminded
            if (get_user_meta($user_id, '_cmkcrm_cart_reminded', true)) {
                continue;
            }
            
            // Check if cart still has items
            $cart_items = get_user_meta($user_id, '_cmkcrm_cart_items', true);
            if (!$cart_items || $cart_items <= 0) {
                continue;
            }
            
            $user = get_user_by('id', $user_id);
            if (!$user) {
                continue;
            }
            
            // Schedule abandoned cart reminder
            self::create_job('abandoned_cart', $user->user_email, $user_id, 'cart', $user_id, current_time('mysql'));
            
            // Mark as reminded
            update_user_meta($user_id, '_cmkcrm_cart_reminded', time());
        }
    }
    
    /**
     * Create automation job
     */
    public static function create_job($type, $email, $user_id = 0, $ref_type = null, $ref_id = null, $scheduled_at = null) {
        global $wpdb;
        $table = $wpdb->prefix . 'cing_automation_jobs';
        
        if (!$scheduled_at) {
            $scheduled_at = current_time('mysql');
        }
        
        // Check for duplicate pending jobs
        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM $table 
             WHERE type = %s 
             AND email = %s 
             AND status = 'pending'
             LIMIT 1",
            $type,
            $email
        ));
        
        if ($existing) {
            return $existing; // Job already scheduled
        }
        
        $result = $wpdb->insert(
            $table,
            array(
                'type' => $type,
                'email' => $email,
                'user_id' => $user_id,
                'ref_type' => $ref_type,
                'ref_id' => $ref_id,
                'status' => 'pending',
                'scheduled_at' => $scheduled_at,
                'created_at' => current_time('mysql')
            ),
            array('%s', '%s', '%d', '%s', '%d', '%s', '%s', '%s')
        );
        
        return $result ? $wpdb->insert_id : false;
    }
    
    /**
     * Process pending automation jobs
     */
    public static function process_pending_jobs() {
        global $wpdb;
        $table = $wpdb->prefix . 'cing_automation_jobs';
        
        // Get pending jobs that are due
        $jobs = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $table 
             WHERE status = 'pending' 
             AND scheduled_at <= %s
             AND attempts < 3
             ORDER BY scheduled_at ASC
             LIMIT 20",
            current_time('mysql')
        ));
        
        foreach ($jobs as $job) {
            self::process_job($job);
        }
    }
    
    /**
     * Process single automation job
     */
    private static function process_job($job) {
        global $wpdb;
        $table = $wpdb->prefix . 'cing_automation_jobs';
        
        // Increment attempts
        $wpdb->update(
            $table,
            array('attempts' => $job->attempts + 1),
            array('id' => $job->id),
            array('%d'),
            array('%d')
        );
        
        $result = false;
        
        switch ($job->type) {
            case 'welcome':
                $result = self::send_welcome_email($job->email, $job->user_id);
                break;
                
            case 'abandoned_cart':
                $result = self::send_abandoned_cart_email($job->email, $job->user_id);
                break;
        }
        
        if ($result) {
            // Mark as completed
            $wpdb->update(
                $table,
                array(
                    'status' => 'completed',
                    'sent_at' => current_time('mysql')
                ),
                array('id' => $job->id),
                array('%s', '%s'),
                array('%d')
            );
        } else {
            // Mark as failed if max attempts reached
            if ($job->attempts >= 2) {
                $wpdb->update(
                    $table,
                    array(
                        'status' => 'failed',
                        'last_error' => __('Max attempts reached', 'cing-muk-crm-email')
                    ),
                    array('id' => $job->id),
                    array('%s', '%s'),
                    array('%d')
                );
            }
        }
    }
    
    /**
     * Send welcome email
     */
    private static function send_welcome_email($email, $user_id) {
        $subject = get_option('cmkcrm_welcome_subject', __('Welcome to {site_name}!', 'cing-muk-crm-email'));
        $body = get_option('cmkcrm_welcome_body', __('Thank you for joining {site_name}!', 'cing-muk-crm-email'));
        
        $user = $user_id ? get_user_by('id', $user_id) : null;
        $name = $user ? $user->display_name : '';
        
        return CMKCRM_Mailer::send_automation_email($email, $subject, $body, 'welcome', $name);
    }
    
    /**
     * Send abandoned cart reminder
     */
    private static function send_abandoned_cart_email($email, $user_id) {
        $subject = get_option('cmkcrm_abandoned_cart_subject', __('You left items in your cart!', 'cing-muk-crm-email'));
        $body = get_option('cmkcrm_abandoned_cart_body', __('Complete your purchase now!', 'cing-muk-crm-email'));
        
        $user = get_user_by('id', $user_id);
        $name = $user ? $user->display_name : '';
        
        // Add cart recovery link
        $cart_url = wc_get_cart_url();
        $body .= sprintf('<p><a href="%s" style="background: #667eea; color: white; padding: 12px 24px; text-decoration: none; border-radius: 4px; display: inline-block;">%s</a></p>', 
            esc_url($cart_url),
            __('Return to Cart', 'cing-muk-crm-email')
        );
        
        return CMKCRM_Mailer::send_automation_email($email, $subject, $body, 'abandoned_cart', $name);
    }
}
