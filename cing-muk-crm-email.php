<?php
/**
 * Plugin Name: Cing Muk CRM with Email Campaign
 * Plugin URI: https://github.com/Jasoncheery/wordpress-crm-with-email-campaign
 * Description: CRM system with built-in SMTP, email campaigns, and marketing automation (welcome emails, abandoned cart reminders).
 * Version: 1.0.0
 * Author: Cing Muk Team
 * Author URI: https://cingmuk.com
 * Text Domain: cing-muk-crm-email
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * WC requires at least: 5.0
 * WC tested up to: 8.0
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

// Define plugin constants
define('CMKCRM_VERSION', '1.0.0');
define('CMKCRM_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('CMKCRM_PLUGIN_URL', plugin_dir_url(__FILE__));
define('CMKCRM_PLUGIN_FILE', __FILE__);

/**
 * Plugin activation hook
 */
register_activation_hook(__FILE__, 'cmkcrm_activate');
function cmkcrm_activate() {
    cmkcrm_create_tables();
    
    // Schedule automation checks
    if (!wp_next_scheduled('cmkcrm_process_automations')) {
        wp_schedule_event(time(), 'hourly', 'cmkcrm_process_automations');
    }
    
    if (!wp_next_scheduled('cmkcrm_check_abandoned_carts')) {
        wp_schedule_event(time(), 'hourly', 'cmkcrm_check_abandoned_carts');
    }
    
    flush_rewrite_rules();
}

/**
 * Plugin deactivation hook
 */
register_deactivation_hook(__FILE__, 'cmkcrm_deactivate');
function cmkcrm_deactivate() {
    wp_clear_scheduled_hook('cmkcrm_process_automations');
    wp_clear_scheduled_hook('cmkcrm_check_abandoned_carts');
    flush_rewrite_rules();
}

/**
 * Create database tables
 */
function cmkcrm_create_tables() {
    global $wpdb;
    $charset_collate = $wpdb->get_charset_collate();
    
    // Subscribers table
    $table_subscribers = $wpdb->prefix . 'cing_subscribers';
    $sql_subscribers = "CREATE TABLE $table_subscribers (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        email varchar(100) NOT NULL,
        name varchar(200),
        status varchar(20) NOT NULL DEFAULT 'subscribed',
        source varchar(50),
        user_id bigint(20),
        subscribed_at datetime DEFAULT CURRENT_TIMESTAMP,
        unsubscribed_at datetime,
        PRIMARY KEY  (id),
        UNIQUE KEY email (email),
        KEY user_id (user_id),
        KEY status (status)
    ) $charset_collate;";
    
    // Campaigns table
    $table_campaigns = $wpdb->prefix . 'cing_campaigns';
    $sql_campaigns = "CREATE TABLE $table_campaigns (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        name varchar(200) NOT NULL,
        subject varchar(300) NOT NULL,
        body longtext NOT NULL,
        status varchar(20) NOT NULL DEFAULT 'draft',
        segment varchar(100),
        scheduled_at datetime,
        sent_at datetime,
        sent_count int(11) DEFAULT 0,
        created_by bigint(20),
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY  (id),
        KEY status (status),
        KEY scheduled_at (scheduled_at)
    ) $charset_collate;";
    
    // Automation jobs table
    $table_automations = $wpdb->prefix . 'cing_automation_jobs';
    $sql_automations = "CREATE TABLE $table_automations (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        type varchar(50) NOT NULL,
        email varchar(100) NOT NULL,
        user_id bigint(20),
        ref_type varchar(50),
        ref_id bigint(20),
        status varchar(20) NOT NULL DEFAULT 'pending',
        scheduled_at datetime NOT NULL,
        sent_at datetime,
        attempts int(11) DEFAULT 0,
        last_error text,
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY  (id),
        KEY type (type),
        KEY status (status),
        KEY scheduled_at (scheduled_at),
        KEY email (email)
    ) $charset_collate;";
    
    // Mail logs table
    $table_logs = $wpdb->prefix . 'cing_mail_logs';
    $sql_logs = "CREATE TABLE $table_logs (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        to_email varchar(100) NOT NULL,
        subject varchar(300) NOT NULL,
        type varchar(50),
        status varchar(20) NOT NULL DEFAULT 'sent',
        error_message text,
        sent_at datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY  (id),
        KEY to_email (to_email),
        KEY type (type),
        KEY status (status),
        KEY sent_at (sent_at)
    ) $charset_collate;";
    
    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql_subscribers);
    dbDelta($sql_campaigns);
    dbDelta($sql_automations);
    dbDelta($sql_logs);
}

/**
 * Initialize the plugin
 */
add_action('plugins_loaded', 'cmkcrm_init');
function cmkcrm_init() {
    // Load text domain
    load_plugin_textdomain('cing-muk-crm-email', false, dirname(plugin_basename(__FILE__)) . '/languages');
    
    // Include required files
    require_once CMKCRM_PLUGIN_DIR . 'includes/class-cmkcrm-smtp.php';
    require_once CMKCRM_PLUGIN_DIR . 'includes/class-cmkcrm-subscriber.php';
    require_once CMKCRM_PLUGIN_DIR . 'includes/class-cmkcrm-campaign.php';
    require_once CMKCRM_PLUGIN_DIR . 'includes/class-cmkcrm-automation.php';
    require_once CMKCRM_PLUGIN_DIR . 'includes/class-cmkcrm-mailer.php';
    require_once CMKCRM_PLUGIN_DIR . 'admin/class-cmkcrm-admin.php';
    
    // Initialize classes
    CMKCRM_Admin::init();
    CMKCRM_SMTP::init();
    CMKCRM_Automation::init();
}

/**
 * Add settings link on plugin page
 */
add_filter('plugin_action_links_' . plugin_basename(__FILE__), 'cmkcrm_plugin_action_links');
function cmkcrm_plugin_action_links($links) {
    $settings_link = '<a href="' . admin_url('admin.php?page=cmkcrm-smtp') . '">' . __('Settings', 'cing-muk-crm-email') . '</a>';
    array_unshift($links, $settings_link);
    return $links;
}
