=== Clover Hosted Checkout for WPForms ===
Contributors: ahmerhassan110
Donate link: https://profiles.wordpress.org/ahmerhassan110/
Tags: clover, payment, wpforms, checkout, credit card
Requires at least: 5.2
Tested up to: 6.4
Stable tag: 1.0.0
Requires PHP: 7.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Accept secure Clover payments through WPForms with support for both hosted checkout and embedded iFrame modes, including automatic tax calculation.

== Description ==

Clover Hosted Checkout for WPForms seamlessly integrates Clover's payment processing into your WPForms, allowing you to accept credit card payments securely and efficiently.

= Key Features =

* **Dual Payment Modes**: Choose between Hosted Checkout (redirect) or iFrame (embedded) payment forms
* **Automatic Tax Calculation**: Built-in support for percentage-based or fixed-amount tax
* **Secure Processing**: PCI-compliant payment processing through Clover
* **Live and Test Modes**: Easily switch between sandbox testing and live payments
* **Custom Payment Fields**: Add Clover payment fields to any WPForms form
* **Real-time Total Display**: Show customers subtotal, tax, and total before payment
* **Email Notifications**: Automatically send payment receipts and notifications
* **WPForms Integration**: Works seamlessly with WPForms' existing payment features

= Payment Modes =

**Hosted Checkout Mode**
Customers are redirected to Clover's secure payment page to complete their transaction. This mode requires minimal setup and is ideal for simple payment collection.

**iFrame Mode**
Embed Clover's secure payment fields directly into your WordPress forms. Customers never leave your site, providing a seamless checkout experience.

= Tax Calculation =

The plugin includes flexible tax calculation options:

* **Percentage Tax**: Apply a percentage-based tax rate (e.g., 8.5% sales tax)
* **Fixed Tax**: Add a fixed dollar amount as tax (iFrame mode only)
* **Custom Labels**: Customize tax labels for different regions (Sales Tax, VAT, GST, etc.)
* **Frontend Display**: Show customers a detailed breakdown with subtotal, tax, and total

= Requirements =

* WPForms plugin (Lite or Pro)
* Clover merchant account
* PHP 7.2 or higher
* WordPress 5.2 or higher

= Getting Started =

1. Install and activate WPForms
2. Install and activate this plugin
3. Navigate to WPForms > Settings > Payments
4. Configure your Clover API credentials
5. Add a Clover Credit Card field to your forms
6. Start accepting payments!

= Support =

For support inquiries, please use the WordPress.org support forums. For feature requests or bug reports, please visit the plugin's development page.

== Installation ==

= Automatic Installation =

1. Log in to your WordPress dashboard
2. Navigate to Plugins > Add New
3. Search for "Clover Hosted Checkout for WPForms"
4. Click "Install Now" and then "Activate"

= Manual Installation =

1. Download the plugin ZIP file
2. Log in to your WordPress dashboard
3. Navigate to Plugins > Add New > Upload Plugin
4. Choose the ZIP file and click "Install Now"
5. Activate the plugin

= Configuration =

1. Go to WPForms > Settings > Payments
2. Scroll to the "Clover Payment Gateway" section
3. Choose your payment mode (Hosted or iFrame)
4. Enable Test Mode if testing
5. Enter your Merchant IDs and API keys
6. Configure tax settings if needed
7. Save your settings

== Frequently Asked Questions ==

= Do I need a Clover merchant account? =

Yes, you need an active Clover merchant account to use this plugin. You can sign up at clover.com.

= What's the difference between Hosted and iFrame modes? =

Hosted mode redirects customers to Clover's payment page, while iFrame mode embeds the payment form directly on your site. Both are secure and PCI-compliant.

= Can I test payments before going live? =

Yes! Enable Test Mode in the settings and use Clover's sandbox credentials to test payments without processing real transactions.

= Does this work with WPForms Lite? =

Yes, this plugin works with both WPForms Lite and WPForms Pro.

= How do I get my Clover API credentials? =

Log in to your Clover dashboard, navigate to Setup > API Tokens, and generate the required tokens for your chosen payment mode.

= Can I charge tax on payments? =

Yes! The plugin includes built-in tax calculation with support for both percentage-based and fixed-amount tax.

= What happens if a payment fails? =

If a payment fails, the form will display an error message and allow the customer to try again. Failed payments are logged for your review.

= Is the plugin PCI compliant? =

Yes, by using Clover's secure payment processing, your site remains PCI compliant as sensitive payment data never touches your server.

== Screenshots ==

1. Plugin settings page showing payment mode selection
2. Clover Credit Card field in form builder
3. iFrame payment fields embedded in a form
4. Tax calculation display on frontend
5. Payment success confirmation

== Changelog ==

= 1.0.0 =
* Initial release
* Support for Hosted Checkout mode
* Support for iFrame payment mode
* Automatic tax calculation (percentage and fixed)
* Live and test mode support
* Debug logging toggle
* Integration with WPForms email notifications
* Support for multiple payment field types
* Detailed payment information in entries

== Upgrade Notice ==

= 1.0.0 =
Initial release of Clover Hosted Checkout for WPForms.

== Privacy Policy ==

This plugin integrates with Clover's payment processing services. When customers make payments:

* Payment data is transmitted securely to Clover's servers
* Customer email and name may be shared with Clover for payment processing
* Transaction data is stored in your WordPress database
* Clover's privacy policy applies to all payment processing: https://www.clover.com/privacy-policy

The plugin does not collect any additional personal data beyond what is necessary for payment processing.

== Credits ==

* Developed by ahmerhassan110
* Clover API integration
* Built for WPForms by WPForms team
