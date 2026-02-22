<?php
/**
 * Subscriber Management
 */

if (!defined('ABSPATH')) {
    exit;
}

class CMKCRM_Subscriber {
    
    /**
     * Add or update subscriber
     */
    public static function subscribe($email, $name = '', $source = 'manual', $user_id = 0) {
        global $wpdb;
        $table = $wpdb->prefix . 'cing_subscribers';
        
        // Validate email
        if (!is_email($email)) {
            return new WP_Error('invalid_email', __('Invalid email address', 'cing-muk-crm-email'));
        }
        
        // Check if already exists
        $existing = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table WHERE email = %s",
            $email
        ));
        
        if ($existing) {
            // Re-subscribe if unsubscribed
            if ($existing->status === 'unsubscribed') {
                $wpdb->update(
                    $table,
                    array(
                        'status' => 'subscribed',
                        'subscribed_at' => current_time('mysql'),
                        'unsubscribed_at' => null
                    ),
                    array('id' => $existing->id),
                    array('%s', '%s', '%s'),
                    array('%d')
                );
                
                do_action('cmkcrm_subscriber_resubscribed', $existing->id, $email);
                
                return $existing->id;
            }
            
            return $existing->id;
        }
        
        // Insert new subscriber
        $result = $wpdb->insert(
            $table,
            array(
                'email' => $email,
                'name' => $name,
                'status' => 'subscribed',
                'source' => $source,
                'user_id' => $user_id,
                'subscribed_at' => current_time('mysql')
            ),
            array('%s', '%s', '%s', '%s', '%d', '%s')
        );
        
        if ($result === false) {
            return new WP_Error('db_error', __('Failed to add subscriber', 'cing-muk-crm-email'));
        }
        
        $subscriber_id = $wpdb->insert_id;
        
        do_action('cmkcrm_subscriber_added', $subscriber_id, $email, $source);
        
        return $subscriber_id;
    }
    
    /**
     * Unsubscribe
     */
    public static function unsubscribe($email) {
        global $wpdb;
        $table = $wpdb->prefix . 'cing_subscribers';
        
        $result = $wpdb->update(
            $table,
            array(
                'status' => 'unsubscribed',
                'unsubscribed_at' => current_time('mysql')
            ),
            array('email' => $email),
            array('%s', '%s'),
            array('%s')
        );
        
        if ($result !== false) {
            do_action('cmkcrm_subscriber_unsubscribed', $email);
        }
        
        return $result !== false;
    }
    
    /**
     * Get subscriber by email
     */
    public static function get_by_email($email) {
        global $wpdb;
        $table = $wpdb->prefix . 'cing_subscribers';
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table WHERE email = %s",
            $email
        ));
    }
    
    /**
     * Get all subscribers
     */
    public static function get_all($status = 'subscribed', $limit = 100, $offset = 0) {
        global $wpdb;
        $table = $wpdb->prefix . 'cing_subscribers';
        
        $query = "SELECT * FROM $table";
        
        if ($status) {
            $query .= $wpdb->prepare(" WHERE status = %s", $status);
        }
        
        $query .= " ORDER BY subscribed_at DESC";
        $query .= $wpdb->prepare(" LIMIT %d OFFSET %d", $limit, $offset);
        
        return $wpdb->get_results($query);
    }
    
    /**
     * Get subscriber count
     */
    public static function get_count($status = 'subscribed') {
        global $wpdb;
        $table = $wpdb->prefix . 'cing_subscribers';
        
        if ($status) {
            return $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM $table WHERE status = %s",
                $status
            ));
        }
        
        return $wpdb->get_var("SELECT COUNT(*) FROM $table");
    }
    
    /**
     * Get subscribers by segment
     */
    public static function get_by_segment($segment) {
        global $wpdb;
        $table = $wpdb->prefix . 'cing_subscribers';
        
        switch ($segment) {
            case 'all':
                return self::get_all('subscribed', 10000, 0);
                
            case 'customers':
                // Subscribers who are WooCommerce customers
                $query = "
                    SELECT s.* FROM $table s
                    INNER JOIN {$wpdb->users} u ON s.user_id = u.ID
                    INNER JOIN {$wpdb->usermeta} um ON u.ID = um.user_id
                    WHERE s.status = 'subscribed'
                    AND um.meta_key = 'paying_customer'
                    AND um.meta_value = '1'
                ";
                return $wpdb->get_results($query);
                
            case 'members':
                // Subscribers with membership
                $query = "
                    SELECT s.* FROM $table s
                    INNER JOIN {$wpdb->users} u ON s.user_id = u.ID
                    INNER JOIN {$wpdb->usermeta} um ON u.ID = um.user_id
                    WHERE s.status = 'subscribed'
                    AND um.meta_key = '_cmkmem_status'
                    AND um.meta_value = 'active'
                ";
                return $wpdb->get_results($query);
                
            case 'gold':
                // Gold tier members
                $query = "
                    SELECT s.* FROM $table s
                    INNER JOIN {$wpdb->users} u ON s.user_id = u.ID
                    INNER JOIN {$wpdb->usermeta} um ON u.ID = um.user_id
                    WHERE s.status = 'subscribed'
                    AND um.meta_key = '_cmkpr_tier'
                    AND um.meta_value = 'gold'
                ";
                return $wpdb->get_results($query);
                
            case 'silver':
                // Silver tier members
                $query = "
                    SELECT s.* FROM $table s
                    INNER JOIN {$wpdb->users} u ON s.user_id = u.ID
                    INNER JOIN {$wpdb->usermeta} um ON u.ID = um.user_id
                    WHERE s.status = 'subscribed'
                    AND um.meta_key = '_cmkpr_tier'
                    AND um.meta_value = 'silver'
                ";
                return $wpdb->get_results($query);
                
            default:
                return array();
        }
    }
    
    /**
     * Sync WooCommerce customers as subscribers
     */
    public static function sync_woocommerce_customers() {
        $customers = get_users(array(
            'role' => 'customer',
            'number' => -1
        ));
        
        $synced = 0;
        
        foreach ($customers as $customer) {
            $result = self::subscribe(
                $customer->user_email,
                $customer->display_name,
                'woocommerce_sync',
                $customer->ID
            );
            
            if (!is_wp_error($result)) {
                $synced++;
            }
        }
        
        return $synced;
    }
    
    /**
     * Delete subscriber
     */
    public static function delete($email) {
        global $wpdb;
        $table = $wpdb->prefix . 'cing_subscribers';
        
        return $wpdb->delete($table, array('email' => $email), array('%s'));
    }
    
    /**
     * Bulk import from CSV
     */
    public static function import_csv($file_path) {
        if (!file_exists($file_path)) {
            return new WP_Error('file_not_found', __('CSV file not found', 'cing-muk-crm-email'));
        }
        
        $handle = fopen($file_path, 'r');
        if (!$handle) {
            return new WP_Error('file_error', __('Could not open CSV file', 'cing-muk-crm-email'));
        }
        
        $imported = 0;
        $skipped = 0;
        $header = fgetcsv($handle);
        
        while (($data = fgetcsv($handle)) !== false) {
            if (empty($data[0])) {
                continue;
            }
            
            $email = sanitize_email($data[0]);
            $name = isset($data[1]) ? sanitize_text_field($data[1]) : '';
            
            if (!is_email($email)) {
                $skipped++;
                continue;
            }
            
            $result = self::subscribe($email, $name, 'csv_import');
            
            if (!is_wp_error($result)) {
                $imported++;
            } else {
                $skipped++;
            }
        }
        
        fclose($handle);
        
        return array(
            'imported' => $imported,
            'skipped' => $skipped
        );
    }
}
