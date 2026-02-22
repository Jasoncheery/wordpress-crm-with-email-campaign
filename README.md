# Cing Muk CRM with Email Campaign

Complete CRM system with built-in SMTP, email campaigns, and marketing automation for WordPress and WooCommerce.

## Features

### Subscriber Management
- Subscriber database with status tracking
- Automatic sync with WooCommerce customers
- CSV import for bulk subscriber addition
- Segmentation by customer type, membership, and tier
- Unsubscribe handling with one-click links

### Email Campaigns
- Visual campaign composer with WordPress editor
- Segment targeting (All, Customers, Members, Gold/Silver tiers)
- Personalization variables ({name}, {email}, {site_name}, etc.)
- Draft, scheduled, and sent campaign management
- Campaign statistics and tracking
- Batch sending with throttling

### Built-in SMTP
- Full SMTP configuration (host, port, authentication)
- TLS/SSL encryption support
- Custom from address and name
- Test email functionality
- Email template customization (logo, colors)
- Comprehensive email logging

### Marketing Automation
- **Welcome Emails**: Automatic welcome emails for new users/subscribers
  - Configurable delay
  - Custom subject and body
  - Personalization support
  
- **Abandoned Cart Reminders**: Recover lost sales
  - Configurable abandonment threshold
  - Cart recovery links
  - One-time reminder per cart
  - Automatic clearing on purchase

### Email Logging & Analytics
- Complete email history
- Success/failure tracking
- Email type categorization
- 30-day statistics dashboard
- Error message logging

## Installation

1. Upload the plugin folder to `/wp-content/plugins/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Go to **CRM & Email → SMTP Settings** to configure email sending
4. Configure automations in **CRM & Email → Automations**

## Usage

### Configuring SMTP

Go to **CRM & Email → SMTP Settings**:

1. Enable SMTP
2. Enter your SMTP host and port
3. Select encryption (TLS/SSL)
4. Enable authentication and enter credentials
5. Set from email and name
6. Save and send a test email

**Common SMTP Providers:**
- Gmail: smtp.gmail.com, port 587, TLS
- SendGrid: smtp.sendgrid.net, port 587, TLS
- Mailgun: smtp.mailgun.org, port 587, TLS
- Amazon SES: email-smtp.[region].amazonaws.com, port 587, TLS

### Managing Subscribers

**Add Subscribers:**
- Automatic: Users and WooCommerce customers are auto-subscribed
- Manual: Go to **CRM & Email → Subscribers → Import CSV**
- CSV format: `email,name` (first row = headers)

**Segments:**
- **All**: All active subscribers
- **Customers**: WooCommerce paying customers
- **Members**: Active membership holders
- **Gold/Silver**: Specific tier members

### Creating Campaigns

1. Go to **CRM & Email → Campaigns → Create Campaign**
2. Enter campaign name and email subject
3. Select target segment
4. Compose email body using WordPress editor
5. Use personalization variables:
   - `{name}` - Subscriber name
   - `{email}` - Subscriber email
   - `{site_name}` - Your site name
   - `{site_url}` - Your site URL
   - `{first_name}` - First name only
6. Save as draft or send immediately

### Setting Up Automations

**Welcome Email:**
1. Go to **CRM & Email → Automations**
2. Enable "Welcome Email"
3. Set delay (0 = immediate)
4. Customize subject and body
5. Save settings

**Abandoned Cart:**
1. Enable "Abandoned Cart Reminder"
2. Set threshold (e.g., 60 minutes)
3. Customize subject and body
4. Save settings

Reminders are sent automatically via WP-Cron.

## Database Tables

### `wp_cing_subscribers`
Stores subscriber information:
- Email, name, status (subscribed/unsubscribed)
- Source (registration, manual, CSV import, etc.)
- Subscription and unsubscription timestamps

### `wp_cing_campaigns`
Stores email campaigns:
- Name, subject, body, segment
- Status (draft, scheduled, sending, sent)
- Sent count and timestamps

### `wp_cing_automation_jobs`
Stores automation tasks:
- Type (welcome, abandoned_cart)
- Email, user ID, reference data
- Status (pending, completed, failed)
- Scheduled time and attempts

### `wp_cing_mail_logs`
Stores email sending history:
- To email, subject, type
- Status (sent, failed)
- Error messages and timestamps

## Hooks & Filters

### Actions
- `cmkcrm_subscriber_added` - Fired when subscriber is added
  - Parameters: `$subscriber_id`, `$email`, `$source`
  
- `cmkcrm_subscriber_resubscribed` - Fired when subscriber resubscribes
  - Parameters: `$subscriber_id`, `$email`
  
- `cmkcrm_subscriber_unsubscribed` - Fired when subscriber unsubscribes
  - Parameter: `$email`
  
- `cmkcrm_campaign_sent` - Fired when campaign is sent
  - Parameters: `$campaign_id`, `$sent_count`, `$failed_count`

### Scheduled Events
- `cmkcrm_process_automations` - Processes pending automation jobs (hourly)
- `cmkcrm_check_abandoned_carts` - Checks for abandoned carts (hourly)

## Requirements

- WordPress 5.8 or higher
- WooCommerce 5.0 or higher (for abandoned cart feature)
- PHP 7.4 or higher
- SMTP server credentials (Gmail, SendGrid, Mailgun, etc.)

## Integration with Other Plugins

This plugin integrates seamlessly with:
- **Cing Muk Membership**: Target members in campaigns
- **Cing Muk Points & Rewards**: Target tiers (Gold/Silver) in campaigns
- **WooCommerce**: Abandoned cart tracking, customer segmentation

## Troubleshooting

**Emails not sending:**
1. Check SMTP settings are correct
2. Send a test email from SMTP Settings page
3. Check Email Logs for error messages
4. Verify SMTP credentials with your provider
5. Check firewall/hosting allows outbound SMTP connections

**Automations not running:**
1. Verify WP-Cron is working: `wp cron event list`
2. Check automation is enabled in settings
3. Look for pending jobs in database
4. Check PHP error logs

**Abandoned cart not triggering:**
1. Ensure user is logged in when adding to cart
2. Check threshold setting (default 60 minutes)
3. Verify WP-Cron is running hourly
4. Check automation jobs table for pending reminders

## Changelog

### Version 1.0.0
- Initial release
- Subscriber management with CSV import
- Email campaign composer and sender
- Built-in SMTP configuration
- Welcome email automation
- Abandoned cart reminder automation
- Email logging and analytics
- Segmentation by customer type and tier

## License

GPL v2 or later

## Support

For issues and feature requests, please use the GitHub repository.
