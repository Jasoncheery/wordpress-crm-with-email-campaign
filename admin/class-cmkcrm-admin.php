<?php
/**
 * Admin Interface for CRM & Email Campaign
 */

if (!defined('ABSPATH')) {
    exit;
}

class CMKCRM_Admin {
    
    /**
     * Initialize hooks
     */
    public static function init() {
        add_action('admin_menu', array(__CLASS__, 'add_admin_menu'));
        add_action('admin_init', array(__CLASS__, 'register_settings'));
        add_action('admin_post_cmkcrm_test_smtp', array(__CLASS__, 'handle_test_smtp'));
        add_action('admin_post_cmkcrm_send_campaign', array(__CLASS__, 'handle_send_campaign'));
        add_action('admin_post_cmkcrm_save_campaign', array(__CLASS__, 'handle_save_campaign'));
        add_action('admin_post_cmkcrm_import_subscribers', array(__CLASS__, 'handle_import_subscribers'));
        add_action('admin_enqueue_scripts', array(__CLASS__, 'enqueue_admin_assets'));
    }
    
    /**
     * Add admin menu
     */
    public static function add_admin_menu() {
        add_menu_page(
            __('CRM & Email', 'cing-muk-crm-email'),
            __('CRM & Email', 'cing-muk-crm-email'),
            'manage_options',
            'cmkcrm-dashboard',
            array(__CLASS__, 'dashboard_page'),
            'dashicons-email-alt',
            30
        );
        
        add_submenu_page(
            'cmkcrm-dashboard',
            __('Dashboard', 'cing-muk-crm-email'),
            __('Dashboard', 'cing-muk-crm-email'),
            'manage_options',
            'cmkcrm-dashboard',
            array(__CLASS__, 'dashboard_page')
        );
        
        add_submenu_page(
            'cmkcrm-dashboard',
            __('Subscribers', 'cing-muk-crm-email'),
            __('Subscribers', 'cing-muk-crm-email'),
            'manage_options',
            'cmkcrm-subscribers',
            array(__CLASS__, 'subscribers_page')
        );
        
        add_submenu_page(
            'cmkcrm-dashboard',
            __('Campaigns', 'cing-muk-crm-email'),
            __('Campaigns', 'cing-muk-crm-email'),
            'manage_options',
            'cmkcrm-campaigns',
            array(__CLASS__, 'campaigns_page')
        );
        
        add_submenu_page(
            'cmkcrm-dashboard',
            __('Automations', 'cing-muk-crm-email'),
            __('Automations', 'cing-muk-crm-email'),
            'manage_options',
            'cmkcrm-automations',
            array(__CLASS__, 'automations_page')
        );
        
        add_submenu_page(
            'cmkcrm-dashboard',
            __('SMTP Settings', 'cing-muk-crm-email'),
            __('SMTP Settings', 'cing-muk-crm-email'),
            'manage_options',
            'cmkcrm-smtp',
            array(__CLASS__, 'smtp_page')
        );
        
        add_submenu_page(
            'cmkcrm-dashboard',
            __('Email Logs', 'cing-muk-crm-email'),
            __('Email Logs', 'cing-muk-crm-email'),
            'manage_options',
            'cmkcrm-logs',
            array(__CLASS__, 'logs_page')
        );
    }
    
    /**
     * Register settings
     */
    public static function register_settings() {
        // SMTP settings
        register_setting('cmkcrm_smtp', 'cmkcrm_smtp_enabled');
        register_setting('cmkcrm_smtp', 'cmkcrm_smtp_host');
        register_setting('cmkcrm_smtp', 'cmkcrm_smtp_port');
        register_setting('cmkcrm_smtp', 'cmkcrm_smtp_encryption');
        register_setting('cmkcrm_smtp', 'cmkcrm_smtp_auth');
        register_setting('cmkcrm_smtp', 'cmkcrm_smtp_username');
        register_setting('cmkcrm_smtp', 'cmkcrm_smtp_password');
        register_setting('cmkcrm_smtp', 'cmkcrm_smtp_from_email');
        register_setting('cmkcrm_smtp', 'cmkcrm_smtp_from_name');
        register_setting('cmkcrm_smtp', 'cmkcrm_smtp_debug');
        
        // Email template settings
        register_setting('cmkcrm_smtp', 'cmkcrm_email_logo');
        register_setting('cmkcrm_smtp', 'cmkcrm_email_color');
        
        // Welcome email settings
        register_setting('cmkcrm_automations', 'cmkcrm_welcome_enabled');
        register_setting('cmkcrm_automations', 'cmkcrm_welcome_delay');
        register_setting('cmkcrm_automations', 'cmkcrm_welcome_subject');
        register_setting('cmkcrm_automations', 'cmkcrm_welcome_body');
        
        // Abandoned cart settings
        register_setting('cmkcrm_automations', 'cmkcrm_abandoned_cart_enabled');
        register_setting('cmkcrm_automations', 'cmkcrm_abandoned_cart_threshold');
        register_setting('cmkcrm_automations', 'cmkcrm_abandoned_cart_subject');
        register_setting('cmkcrm_automations', 'cmkcrm_abandoned_cart_body');
    }
    
    /**
     * Enqueue admin assets
     */
    public static function enqueue_admin_assets($hook) {
        if (strpos($hook, 'cmkcrm') === false) {
            return;
        }
        
        wp_enqueue_editor();
        wp_enqueue_media();
    }
    
    /**
     * Dashboard page
     */
    public static function dashboard_page() {
        $subscriber_count = CMKCRM_Subscriber::get_count('subscribed');
        $total_subscribers = CMKCRM_Subscriber::get_count();
        $campaigns = CMKCRM_Campaign::get_all(null, 5);
        $stats = CMKCRM_Mailer::get_stats(30);
        $smtp_status = CMKCRM_SMTP::get_status();
        
        ?>
        <div class="wrap">
            <h1><?php _e('CRM & Email Campaign Dashboard', 'cing-muk-crm-email'); ?></h1>
            
            <div class="cmkcrm-dashboard-stats" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin: 20px 0;">
                <div class="cmkcrm-stat-card" style="background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                    <h3 style="margin: 0 0 10px 0; color: #666;"><?php _e('Active Subscribers', 'cing-muk-crm-email'); ?></h3>
                    <div style="font-size: 36px; font-weight: bold; color: #667eea;"><?php echo number_format($subscriber_count); ?></div>
                </div>
                
                <div class="cmkcrm-stat-card" style="background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                    <h3 style="margin: 0 0 10px 0; color: #666;"><?php _e('Emails Sent (30 days)', 'cing-muk-crm-email'); ?></h3>
                    <div style="font-size: 36px; font-weight: bold; color: #48bb78;"><?php echo number_format($stats['sent']); ?></div>
                </div>
                
                <div class="cmkcrm-stat-card" style="background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                    <h3 style="margin: 0 0 10px 0; color: #666;"><?php _e('Success Rate', 'cing-muk-crm-email'); ?></h3>
                    <div style="font-size: 36px; font-weight: bold; color: #ed8936;"><?php echo $stats['success_rate']; ?>%</div>
                </div>
                
                <div class="cmkcrm-stat-card" style="background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                    <h3 style="margin: 0 0 10px 0; color: #666;"><?php _e('SMTP Status', 'cing-muk-crm-email'); ?></h3>
                    <div style="font-size: 18px; font-weight: bold; color: <?php echo $smtp_status['enabled'] && $smtp_status['configured'] ? '#48bb78' : '#f56565'; ?>;">
                        <?php echo $smtp_status['enabled'] && $smtp_status['configured'] ? __('Configured', 'cing-muk-crm-email') : __('Not Configured', 'cing-muk-crm-email'); ?>
                    </div>
                </div>
            </div>
            
            <h2><?php _e('Recent Campaigns', 'cing-muk-crm-email'); ?></h2>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th><?php _e('Name', 'cing-muk-crm-email'); ?></th>
                        <th><?php _e('Status', 'cing-muk-crm-email'); ?></th>
                        <th><?php _e('Sent', 'cing-muk-crm-email'); ?></th>
                        <th><?php _e('Created', 'cing-muk-crm-email'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($campaigns)): ?>
                        <tr><td colspan="4"><?php _e('No campaigns yet.', 'cing-muk-crm-email'); ?></td></tr>
                    <?php else: ?>
                        <?php foreach ($campaigns as $campaign): ?>
                            <tr>
                                <td><strong><?php echo esc_html($campaign->name); ?></strong></td>
                                <td><?php echo esc_html(ucfirst($campaign->status)); ?></td>
                                <td><?php echo number_format($campaign->sent_count); ?></td>
                                <td><?php echo date_i18n(get_option('date_format'), strtotime($campaign->created_at)); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
            
            <p><a href="<?php echo admin_url('admin.php?page=cmkcrm-campaigns'); ?>" class="button button-primary"><?php _e('View All Campaigns', 'cing-muk-crm-email'); ?></a></p>
        </div>
        <?php
    }
    
    /**
     * Subscribers page
     */
    public static function subscribers_page() {
        $action = isset($_GET['action']) ? $_GET['action'] : 'list';
        
        if ($action === 'import') {
            self::subscribers_import_page();
            return;
        }
        
        $subscribers = CMKCRM_Subscriber::get_all('subscribed', 100);
        $count = CMKCRM_Subscriber::get_count('subscribed');
        
        ?>
        <div class="wrap">
            <h1>
                <?php _e('Subscribers', 'cing-muk-crm-email'); ?>
                <a href="<?php echo admin_url('admin.php?page=cmkcrm-subscribers&action=import'); ?>" class="page-title-action"><?php _e('Import CSV', 'cing-muk-crm-email'); ?></a>
            </h1>
            
            <p><?php printf(__('Total active subscribers: %s', 'cing-muk-crm-email'), '<strong>' . number_format($count) . '</strong>'); ?></p>
            
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th><?php _e('Email', 'cing-muk-crm-email'); ?></th>
                        <th><?php _e('Name', 'cing-muk-crm-email'); ?></th>
                        <th><?php _e('Source', 'cing-muk-crm-email'); ?></th>
                        <th><?php _e('Subscribed', 'cing-muk-crm-email'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($subscribers)): ?>
                        <tr><td colspan="4"><?php _e('No subscribers yet.', 'cing-muk-crm-email'); ?></td></tr>
                    <?php else: ?>
                        <?php foreach ($subscribers as $sub): ?>
                            <tr>
                                <td><strong><?php echo esc_html($sub->email); ?></strong></td>
                                <td><?php echo esc_html($sub->name); ?></td>
                                <td><?php echo esc_html(ucfirst($sub->source)); ?></td>
                                <td><?php echo date_i18n(get_option('date_format'), strtotime($sub->subscribed_at)); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php
    }
    
    /**
     * Subscribers import page
     */
    private static function subscribers_import_page() {
        ?>
        <div class="wrap">
            <h1><?php _e('Import Subscribers from CSV', 'cing-muk-crm-email'); ?></h1>
            
            <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" enctype="multipart/form-data">
                <input type="hidden" name="action" value="cmkcrm_import_subscribers" />
                <?php wp_nonce_field('cmkcrm_import', 'cmkcrm_import_nonce'); ?>
                
                <table class="form-table">
                    <tr>
                        <th scope="row"><label for="csv_file"><?php _e('CSV File', 'cing-muk-crm-email'); ?></label></th>
                        <td>
                            <input type="file" name="csv_file" id="csv_file" accept=".csv" required />
                            <p class="description"><?php _e('CSV format: email, name (optional). First row should be headers.', 'cing-muk-crm-email'); ?></p>
                        </td>
                    </tr>
                </table>
                
                <?php submit_button(__('Import Subscribers', 'cing-muk-crm-email')); ?>
            </form>
        </div>
        <?php
    }
    
    /**
     * Handle import subscribers
     */
    public static function handle_import_subscribers() {
        check_admin_referer('cmkcrm_import', 'cmkcrm_import_nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('Unauthorized', 'cing-muk-crm-email'));
        }
        
        if (empty($_FILES['csv_file'])) {
            wp_redirect(add_query_arg('error', 'no_file', admin_url('admin.php?page=cmkcrm-subscribers&action=import')));
            exit;
        }
        
        $file = $_FILES['csv_file'];
        $result = CMKCRM_Subscriber::import_csv($file['tmp_name']);
        
        if (is_wp_error($result)) {
            wp_redirect(add_query_arg('error', 'import_failed', admin_url('admin.php?page=cmkcrm-subscribers&action=import')));
            exit;
        }
        
        wp_redirect(add_query_arg(array(
            'imported' => $result['imported'],
            'skipped' => $result['skipped']
        ), admin_url('admin.php?page=cmkcrm-subscribers')));
        exit;
    }
    
    /**
     * Campaigns page - Continued in next part
     */
    public static function campaigns_page() {
        $action = isset($_GET['action']) ? $_GET['action'] : 'list';
        
        if ($action === 'new' || $action === 'edit') {
            self::campaign_editor_page();
            return;
        }
        
        $campaigns = CMKCRM_Campaign::get_all();
        
        ?>
        <div class="wrap">
            <h1>
                <?php _e('Email Campaigns', 'cing-muk-crm-email'); ?>
                <a href="<?php echo admin_url('admin.php?page=cmkcrm-campaigns&action=new'); ?>" class="page-title-action"><?php _e('Create Campaign', 'cing-muk-crm-email'); ?></a>
            </h1>
            
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th><?php _e('Name', 'cing-muk-crm-email'); ?></th>
                        <th><?php _e('Subject', 'cing-muk-crm-email'); ?></th>
                        <th><?php _e('Segment', 'cing-muk-crm-email'); ?></th>
                        <th><?php _e('Status', 'cing-muk-crm-email'); ?></th>
                        <th><?php _e('Sent', 'cing-muk-crm-email'); ?></th>
                        <th><?php _e('Actions', 'cing-muk-crm-email'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($campaigns)): ?>
                        <tr><td colspan="6"><?php _e('No campaigns yet.', 'cing-muk-crm-email'); ?></td></tr>
                    <?php else: ?>
                        <?php foreach ($campaigns as $campaign): ?>
                            <tr>
                                <td><strong><?php echo esc_html($campaign->name); ?></strong></td>
                                <td><?php echo esc_html($campaign->subject); ?></td>
                                <td><?php echo esc_html(ucfirst($campaign->segment)); ?></td>
                                <td><?php echo esc_html(ucfirst($campaign->status)); ?></td>
                                <td><?php echo number_format($campaign->sent_count); ?></td>
                                <td>
                                    <?php if ($campaign->status === 'draft'): ?>
                                        <a href="<?php echo admin_url('admin.php?page=cmkcrm-campaigns&action=edit&id=' . $campaign->id); ?>" class="button button-small"><?php _e('Edit', 'cing-muk-crm-email'); ?></a>
                                        <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="display:inline;">
                                            <input type="hidden" name="action" value="cmkcrm_send_campaign" />
                                            <input type="hidden" name="campaign_id" value="<?php echo $campaign->id; ?>" />
                                            <?php wp_nonce_field('cmkcrm_send_' . $campaign->id); ?>
                                            <button type="submit" class="button button-primary button-small"><?php _e('Send Now', 'cing-muk-crm-email'); ?></button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php
    }
    
    /**
     * Campaign editor page
     */
    private static function campaign_editor_page() {
        $campaign_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
        $campaign = $campaign_id ? CMKCRM_Campaign::get($campaign_id) : null;
        
        ?>
        <div class="wrap">
            <h1><?php echo $campaign ? __('Edit Campaign', 'cing-muk-crm-email') : __('Create Campaign', 'cing-muk-crm-email'); ?></h1>
            
            <form method="post" action="<?php echo admin_url('admin-post.php'); ?>">
                <input type="hidden" name="action" value="cmkcrm_save_campaign" />
                <?php if ($campaign): ?>
                    <input type="hidden" name="campaign_id" value="<?php echo $campaign->id; ?>" />
                <?php endif; ?>
                <?php wp_nonce_field('cmkcrm_save_campaign'); ?>
                
                <table class="form-table">
                    <tr>
                        <th scope="row"><label for="campaign_name"><?php _e('Campaign Name', 'cing-muk-crm-email'); ?></label></th>
                        <td><input type="text" id="campaign_name" name="campaign_name" class="regular-text" value="<?php echo $campaign ? esc_attr($campaign->name) : ''; ?>" required /></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="campaign_subject"><?php _e('Email Subject', 'cing-muk-crm-email'); ?></label></th>
                        <td><input type="text" id="campaign_subject" name="campaign_subject" class="regular-text" value="<?php echo $campaign ? esc_attr($campaign->subject) : ''; ?>" required /></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="campaign_segment"><?php _e('Segment', 'cing-muk-crm-email'); ?></label></th>
                        <td>
                            <select id="campaign_segment" name="campaign_segment">
                                <option value="all" <?php selected($campaign ? $campaign->segment : 'all', 'all'); ?>><?php _e('All Subscribers', 'cing-muk-crm-email'); ?></option>
                                <option value="customers" <?php selected($campaign ? $campaign->segment : '', 'customers'); ?>><?php _e('Customers Only', 'cing-muk-crm-email'); ?></option>
                                <option value="members" <?php selected($campaign ? $campaign->segment : '', 'members'); ?>><?php _e('Members Only', 'cing-muk-crm-email'); ?></option>
                                <option value="gold" <?php selected($campaign ? $campaign->segment : '', 'gold'); ?>><?php _e('Gold Tier', 'cing-muk-crm-email'); ?></option>
                                <option value="silver" <?php selected($campaign ? $campaign->segment : '', 'silver'); ?>><?php _e('Silver Tier', 'cing-muk-crm-email'); ?></option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="campaign_body"><?php _e('Email Body', 'cing-muk-crm-email'); ?></label></th>
                        <td>
                            <?php
                            wp_editor(
                                $campaign ? $campaign->body : '',
                                'campaign_body',
                                array(
                                    'textarea_name' => 'campaign_body',
                                    'textarea_rows' => 15,
                                    'teeny' => false,
                                    'media_buttons' => true
                                )
                            );
                            ?>
                            <p class="description"><?php _e('Available variables: {name}, {email}, {site_name}, {site_url}', 'cing-muk-crm-email'); ?></p>
                        </td>
                    </tr>
                </table>
                
                <?php submit_button($campaign ? __('Update Campaign', 'cing-muk-crm-email') : __('Create Campaign', 'cing-muk-crm-email')); ?>
            </form>
        </div>
        <?php
    }
    
    /**
     * Handle save campaign
     */
    public static function handle_save_campaign() {
        check_admin_referer('cmkcrm_save_campaign');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('Unauthorized', 'cing-muk-crm-email'));
        }
        
        $campaign_id = isset($_POST['campaign_id']) ? intval($_POST['campaign_id']) : 0;
        $name = sanitize_text_field($_POST['campaign_name']);
        $subject = sanitize_text_field($_POST['campaign_subject']);
        $body = wp_kses_post($_POST['campaign_body']);
        $segment = sanitize_text_field($_POST['campaign_segment']);
        
        if ($campaign_id) {
            CMKCRM_Campaign::update($campaign_id, array(
                'name' => $name,
                'subject' => $subject,
                'body' => $body,
                'segment' => $segment
            ));
        } else {
            $campaign_id = CMKCRM_Campaign::create($name, $subject, $body, $segment);
        }
        
        wp_redirect(admin_url('admin.php?page=cmkcrm-campaigns'));
        exit;
    }
    
    /**
     * Handle send campaign
     */
    public static function handle_send_campaign() {
        $campaign_id = intval($_POST['campaign_id']);
        check_admin_referer('cmkcrm_send_' . $campaign_id);
        
        if (!current_user_can('manage_options')) {
            wp_die(__('Unauthorized', 'cing-muk-crm-email'));
        }
        
        CMKCRM_Campaign::send_now($campaign_id);
        
        wp_redirect(add_query_arg('sent', '1', admin_url('admin.php?page=cmkcrm-campaigns')));
        exit;
    }
    
    /**
     * Automations page - Continued in next file due to length
     */
    public static function automations_page() {
        ?>
        <div class="wrap">
            <h1><?php _e('Email Automations', 'cing-muk-crm-email'); ?></h1>
            
            <form method="post" action="options.php">
                <?php settings_fields('cmkcrm_automations'); ?>
                
                <h2><?php _e('Welcome Email', 'cing-muk-crm-email'); ?></h2>
                <table class="form-table">
                    <tr>
                        <th scope="row"><?php _e('Enable Welcome Email', 'cing-muk-crm-email'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="cmkcrm_welcome_enabled" value="1" <?php checked(get_option('cmkcrm_welcome_enabled'), 1); ?> />
                                <?php _e('Send welcome email to new users and subscribers', 'cing-muk-crm-email'); ?>
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cmkcrm_welcome_delay"><?php _e('Delay (minutes)', 'cing-muk-crm-email'); ?></label></th>
                        <td>
                            <input type="number" id="cmkcrm_welcome_delay" name="cmkcrm_welcome_delay" value="<?php echo esc_attr(get_option('cmkcrm_welcome_delay', 0)); ?>" min="0" step="1" />
                            <p class="description"><?php _e('Delay before sending welcome email (0 = immediate)', 'cing-muk-crm-email'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cmkcrm_welcome_subject"><?php _e('Subject', 'cing-muk-crm-email'); ?></label></th>
                        <td>
                            <input type="text" id="cmkcrm_welcome_subject" name="cmkcrm_welcome_subject" class="regular-text" value="<?php echo esc_attr(get_option('cmkcrm_welcome_subject', __('Welcome to {site_name}!', 'cing-muk-crm-email'))); ?>" />
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cmkcrm_welcome_body"><?php _e('Body', 'cing-muk-crm-email'); ?></label></th>
                        <td>
                            <?php
                            wp_editor(
                                get_option('cmkcrm_welcome_body', '<p>Hi {name},</p><p>Welcome to {site_name}! We\'re excited to have you.</p>'),
                                'cmkcrm_welcome_body',
                                array('textarea_rows' => 10)
                            );
                            ?>
                        </td>
                    </tr>
                </table>
                
                <h2><?php _e('Abandoned Cart Reminder', 'cing-muk-crm-email'); ?></h2>
                <table class="form-table">
                    <tr>
                        <th scope="row"><?php _e('Enable Abandoned Cart', 'cing-muk-crm-email'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="cmkcrm_abandoned_cart_enabled" value="1" <?php checked(get_option('cmkcrm_abandoned_cart_enabled'), 1); ?> />
                                <?php _e('Send reminder for abandoned carts', 'cing-muk-crm-email'); ?>
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cmkcrm_abandoned_cart_threshold"><?php _e('Threshold (minutes)', 'cing-muk-crm-email'); ?></label></th>
                        <td>
                            <input type="number" id="cmkcrm_abandoned_cart_threshold" name="cmkcrm_abandoned_cart_threshold" value="<?php echo esc_attr(get_option('cmkcrm_abandoned_cart_threshold', 60)); ?>" min="15" step="15" />
                            <p class="description"><?php _e('Time before cart is considered abandoned', 'cing-muk-crm-email'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cmkcrm_abandoned_cart_subject"><?php _e('Subject', 'cing-muk-crm-email'); ?></label></th>
                        <td>
                            <input type="text" id="cmkcrm_abandoned_cart_subject" name="cmkcrm_abandoned_cart_subject" class="regular-text" value="<?php echo esc_attr(get_option('cmkcrm_abandoned_cart_subject', __('You left items in your cart!', 'cing-muk-crm-email'))); ?>" />
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cmkcrm_abandoned_cart_body"><?php _e('Body', 'cing-muk-crm-email'); ?></label></th>
                        <td>
                            <?php
                            wp_editor(
                                get_option('cmkcrm_abandoned_cart_body', '<p>Hi {name},</p><p>You left some items in your cart. Complete your purchase now!</p>'),
                                'cmkcrm_abandoned_cart_body',
                                array('textarea_rows' => 10)
                            );
                            ?>
                        </td>
                    </tr>
                </table>
                
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }
    
    /**
     * SMTP settings page
     */
    public static function smtp_page() {
        ?>
        <div class="wrap">
            <h1><?php _e('SMTP Settings', 'cing-muk-crm-email'); ?></h1>
            
            <?php if (isset($_GET['test']) && $_GET['test'] === 'success'): ?>
                <div class="notice notice-success"><p><?php _e('Test email sent successfully!', 'cing-muk-crm-email'); ?></p></div>
            <?php elseif (isset($_GET['test']) && $_GET['test'] === 'failed'): ?>
                <div class="notice notice-error"><p><?php _e('Test email failed. Please check your settings.', 'cing-muk-crm-email'); ?></p></div>
            <?php endif; ?>
            
            <form method="post" action="options.php">
                <?php settings_fields('cmkcrm_smtp'); ?>
                
                <h2><?php _e('SMTP Configuration', 'cing-muk-crm-email'); ?></h2>
                <table class="form-table">
                    <tr>
                        <th scope="row"><?php _e('Enable SMTP', 'cing-muk-crm-email'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="cmkcrm_smtp_enabled" value="1" <?php checked(get_option('cmkcrm_smtp_enabled'), 1); ?> />
                                <?php _e('Use SMTP for sending emails', 'cing-muk-crm-email'); ?>
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cmkcrm_smtp_host"><?php _e('SMTP Host', 'cing-muk-crm-email'); ?></label></th>
                        <td><input type="text" id="cmkcrm_smtp_host" name="cmkcrm_smtp_host" class="regular-text" value="<?php echo esc_attr(get_option('cmkcrm_smtp_host')); ?>" /></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cmkcrm_smtp_port"><?php _e('SMTP Port', 'cing-muk-crm-email'); ?></label></th>
                        <td><input type="number" id="cmkcrm_smtp_port" name="cmkcrm_smtp_port" value="<?php echo esc_attr(get_option('cmkcrm_smtp_port', 587)); ?>" /></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cmkcrm_smtp_encryption"><?php _e('Encryption', 'cing-muk-crm-email'); ?></label></th>
                        <td>
                            <select id="cmkcrm_smtp_encryption" name="cmkcrm_smtp_encryption">
                                <option value="tls" <?php selected(get_option('cmkcrm_smtp_encryption', 'tls'), 'tls'); ?>>TLS</option>
                                <option value="ssl" <?php selected(get_option('cmkcrm_smtp_encryption'), 'ssl'); ?>>SSL</option>
                                <option value="" <?php selected(get_option('cmkcrm_smtp_encryption'), ''); ?>><?php _e('None', 'cing-muk-crm-email'); ?></option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php _e('Authentication', 'cing-muk-crm-email'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="cmkcrm_smtp_auth" value="1" <?php checked(get_option('cmkcrm_smtp_auth'), 1); ?> />
                                <?php _e('Use SMTP authentication', 'cing-muk-crm-email'); ?>
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cmkcrm_smtp_username"><?php _e('Username', 'cing-muk-crm-email'); ?></label></th>
                        <td><input type="text" id="cmkcrm_smtp_username" name="cmkcrm_smtp_username" class="regular-text" value="<?php echo esc_attr(get_option('cmkcrm_smtp_username')); ?>" autocomplete="off" /></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cmkcrm_smtp_password"><?php _e('Password', 'cing-muk-crm-email'); ?></label></th>
                        <td><input type="password" id="cmkcrm_smtp_password" name="cmkcrm_smtp_password" class="regular-text" value="<?php echo esc_attr(get_option('cmkcrm_smtp_password')); ?>" autocomplete="off" /></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cmkcrm_smtp_from_email"><?php _e('From Email', 'cing-muk-crm-email'); ?></label></th>
                        <td><input type="email" id="cmkcrm_smtp_from_email" name="cmkcrm_smtp_from_email" class="regular-text" value="<?php echo esc_attr(get_option('cmkcrm_smtp_from_email')); ?>" /></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cmkcrm_smtp_from_name"><?php _e('From Name', 'cing-muk-crm-email'); ?></label></th>
                        <td><input type="text" id="cmkcrm_smtp_from_name" name="cmkcrm_smtp_from_name" class="regular-text" value="<?php echo esc_attr(get_option('cmkcrm_smtp_from_name')); ?>" /></td>
                    </tr>
                </table>
                
                <h2><?php _e('Email Template', 'cing-muk-crm-email'); ?></h2>
                <table class="form-table">
                    <tr>
                        <th scope="row"><label for="cmkcrm_email_logo"><?php _e('Logo URL', 'cing-muk-crm-email'); ?></label></th>
                        <td><input type="url" id="cmkcrm_email_logo" name="cmkcrm_email_logo" class="regular-text" value="<?php echo esc_attr(get_option('cmkcrm_email_logo')); ?>" /></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cmkcrm_email_color"><?php _e('Primary Color', 'cing-muk-crm-email'); ?></label></th>
                        <td><input type="color" id="cmkcrm_email_color" name="cmkcrm_email_color" value="<?php echo esc_attr(get_option('cmkcrm_email_color', '#667eea')); ?>" /></td>
                    </tr>
                </table>
                
                <?php submit_button(); ?>
            </form>
            
            <hr />
            
            <h2><?php _e('Test SMTP Connection', 'cing-muk-crm-email'); ?></h2>
            <form method="post" action="<?php echo admin_url('admin-post.php'); ?>">
                <input type="hidden" name="action" value="cmkcrm_test_smtp" />
                <?php wp_nonce_field('cmkcrm_test_smtp'); ?>
                <table class="form-table">
                    <tr>
                        <th scope="row"><label for="test_email"><?php _e('Send Test Email To', 'cing-muk-crm-email'); ?></label></th>
                        <td>
                            <input type="email" id="test_email" name="test_email" class="regular-text" value="<?php echo esc_attr(wp_get_current_user()->user_email); ?>" required />
                        </td>
                    </tr>
                </table>
                <?php submit_button(__('Send Test Email', 'cing-muk-crm-email'), 'secondary'); ?>
            </form>
        </div>
        <?php
    }
    
    /**
     * Handle test SMTP
     */
    public static function handle_test_smtp() {
        check_admin_referer('cmkcrm_test_smtp');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('Unauthorized', 'cing-muk-crm-email'));
        }
        
        $test_email = sanitize_email($_POST['test_email']);
        $result = CMKCRM_SMTP::send_test_email($test_email);
        
        wp_redirect(add_query_arg('test', $result ? 'success' : 'failed', admin_url('admin.php?page=cmkcrm-smtp')));
        exit;
    }
    
    /**
     * Logs page
     */
    public static function logs_page() {
        $logs = CMKCRM_Mailer::get_logs(100);
        
        ?>
        <div class="wrap">
            <h1><?php _e('Email Logs', 'cing-muk-crm-email'); ?></h1>
            
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th><?php _e('Date', 'cing-muk-crm-email'); ?></th>
                        <th><?php _e('To', 'cing-muk-crm-email'); ?></th>
                        <th><?php _e('Subject', 'cing-muk-crm-email'); ?></th>
                        <th><?php _e('Type', 'cing-muk-crm-email'); ?></th>
                        <th><?php _e('Status', 'cing-muk-crm-email'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($logs)): ?>
                        <tr><td colspan="5"><?php _e('No email logs yet.', 'cing-muk-crm-email'); ?></td></tr>
                    <?php else: ?>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <td><?php echo date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($log->sent_at)); ?></td>
                                <td><?php echo esc_html($log->to_email); ?></td>
                                <td><?php echo esc_html($log->subject); ?></td>
                                <td><?php echo esc_html(ucfirst($log->type)); ?></td>
                                <td>
                                    <span style="color: <?php echo $log->status === 'sent' ? 'green' : 'red'; ?>;">
                                        <?php echo esc_html(ucfirst($log->status)); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php
    }
}
