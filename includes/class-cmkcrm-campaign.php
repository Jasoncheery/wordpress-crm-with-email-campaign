<?php
/**
 * Email Campaign Management
 */

if (!defined('ABSPATH')) {
    exit;
}

class CMKCRM_Campaign {
    
    /**
     * Create campaign
     */
    public static function create($name, $subject, $body, $segment = 'all') {
        global $wpdb;
        $table = $wpdb->prefix . 'cing_campaigns';
        
        $result = $wpdb->insert(
            $table,
            array(
                'name' => $name,
                'subject' => $subject,
                'body' => $body,
                'status' => 'draft',
                'segment' => $segment,
                'created_by' => get_current_user_id(),
                'created_at' => current_time('mysql')
            ),
            array('%s', '%s', '%s', '%s', '%s', '%d', '%s')
        );
        
        if ($result === false) {
            return new WP_Error('db_error', __('Failed to create campaign', 'cing-muk-crm-email'));
        }
        
        return $wpdb->insert_id;
    }
    
    /**
     * Update campaign
     */
    public static function update($campaign_id, $data) {
        global $wpdb;
        $table = $wpdb->prefix . 'cing_campaigns';
        
        $allowed_fields = array('name', 'subject', 'body', 'segment', 'scheduled_at');
        $update_data = array();
        $format = array();
        
        foreach ($allowed_fields as $field) {
            if (isset($data[$field])) {
                $update_data[$field] = $data[$field];
                $format[] = '%s';
            }
        }
        
        if (empty($update_data)) {
            return false;
        }
        
        return $wpdb->update(
            $table,
            $update_data,
            array('id' => $campaign_id),
            $format,
            array('%d')
        );
    }
    
    /**
     * Get campaign
     */
    public static function get($campaign_id) {
        global $wpdb;
        $table = $wpdb->prefix . 'cing_campaigns';
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table WHERE id = %d",
            $campaign_id
        ));
    }
    
    /**
     * Get all campaigns
     */
    public static function get_all($status = null, $limit = 50, $offset = 0) {
        global $wpdb;
        $table = $wpdb->prefix . 'cing_campaigns';
        
        $query = "SELECT * FROM $table";
        
        if ($status) {
            $query .= $wpdb->prepare(" WHERE status = %s", $status);
        }
        
        $query .= " ORDER BY created_at DESC";
        $query .= $wpdb->prepare(" LIMIT %d OFFSET %d", $limit, $offset);
        
        return $wpdb->get_results($query);
    }
    
    /**
     * Schedule campaign
     */
    public static function schedule($campaign_id, $scheduled_at = null) {
        global $wpdb;
        $table = $wpdb->prefix . 'cing_campaigns';
        
        if (!$scheduled_at) {
            $scheduled_at = current_time('mysql');
        }
        
        $result = $wpdb->update(
            $table,
            array(
                'status' => 'scheduled',
                'scheduled_at' => $scheduled_at
            ),
            array('id' => $campaign_id),
            array('%s', '%s'),
            array('%d')
        );
        
        return $result !== false;
    }
    
    /**
     * Send campaign immediately
     */
    public static function send_now($campaign_id) {
        $campaign = self::get($campaign_id);
        
        if (!$campaign) {
            return new WP_Error('not_found', __('Campaign not found', 'cing-muk-crm-email'));
        }
        
        if ($campaign->status === 'sent') {
            return new WP_Error('already_sent', __('Campaign already sent', 'cing-muk-crm-email'));
        }
        
        // Get recipients based on segment
        $subscribers = CMKCRM_Subscriber::get_by_segment($campaign->segment);
        
        if (empty($subscribers)) {
            return new WP_Error('no_recipients', __('No recipients found for this segment', 'cing-muk-crm-email'));
        }
        
        // Mark as sending
        global $wpdb;
        $table = $wpdb->prefix . 'cing_campaigns';
        $wpdb->update(
            $table,
            array('status' => 'sending'),
            array('id' => $campaign_id),
            array('%s'),
            array('%d')
        );
        
        // Send emails
        $sent_count = 0;
        $failed_count = 0;
        
        foreach ($subscribers as $subscriber) {
            $result = CMKCRM_Mailer::send_campaign_email(
                $subscriber->email,
                $campaign->subject,
                $campaign->body,
                $subscriber->name
            );
            
            if ($result) {
                $sent_count++;
            } else {
                $failed_count++;
            }
            
            // Small delay to avoid overwhelming SMTP server
            usleep(100000); // 0.1 second
        }
        
        // Mark as sent
        $wpdb->update(
            $table,
            array(
                'status' => 'sent',
                'sent_at' => current_time('mysql'),
                'sent_count' => $sent_count
            ),
            array('id' => $campaign_id),
            array('%s', '%s', '%d'),
            array('%d')
        );
        
        do_action('cmkcrm_campaign_sent', $campaign_id, $sent_count, $failed_count);
        
        return array(
            'sent' => $sent_count,
            'failed' => $failed_count
        );
    }
    
    /**
     * Process scheduled campaigns
     */
    public static function process_scheduled() {
        global $wpdb;
        $table = $wpdb->prefix . 'cing_campaigns';
        
        $campaigns = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $table 
             WHERE status = 'scheduled' 
             AND scheduled_at <= %s
             LIMIT 10",
            current_time('mysql')
        ));
        
        foreach ($campaigns as $campaign) {
            self::send_now($campaign->id);
        }
    }
    
    /**
     * Delete campaign
     */
    public static function delete($campaign_id) {
        global $wpdb;
        $table = $wpdb->prefix . 'cing_campaigns';
        
        return $wpdb->delete($table, array('id' => $campaign_id), array('%d'));
    }
    
    /**
     * Get campaign statistics
     */
    public static function get_stats($campaign_id) {
        $campaign = self::get($campaign_id);
        
        if (!$campaign) {
            return null;
        }
        
        global $wpdb;
        $logs_table = $wpdb->prefix . 'cing_mail_logs';
        
        // Get sent/failed counts from logs
        $sent = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $logs_table 
             WHERE type = 'campaign' 
             AND status = 'sent'
             AND subject = %s",
            $campaign->subject
        ));
        
        $failed = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $logs_table 
             WHERE type = 'campaign' 
             AND status = 'failed'
             AND subject = %s",
            $campaign->subject
        ));
        
        return array(
            'campaign' => $campaign,
            'sent' => $sent,
            'failed' => $failed,
            'total' => $sent + $failed
        );
    }
}
