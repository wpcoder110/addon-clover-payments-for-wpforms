# Clover Hosted Checkout for WPForms - Developer Documentation

## Overview

This plugin integrates Clover payment processing with WPForms, supporting both Hosted Checkout (redirect) and iFrame (embedded) payment modes with automatic tax calculation.

## File Structure

```
clover-wpforms/
├── assets/
│   ├── css/
│   │   ├── clover-admin.css      # Admin settings page styles
│   │   └── clover-iframe.css     # Frontend iframe field styles
│   └── js/
│       ├── clover-admin.js        # Admin settings toggle logic
│       ├── clover-frontend-tax.js # Frontend tax calculation
│       └── clover-iframe.js       # Clover SDK integration
├── includes/
│   ├── class-field.php            # WPForms field class
│   ├── class-helpers.php          # Helper functions and API calls
│   ├── class-process.php          # Payment processing logic
│   └── class-settings.php         # Plugin settings registration
├── clover-wpforms.php             # Main plugin file
└── readme.txt                     # WordPress.org readme

```

## Key Classes

### Clover_WPForms_Field
Registers the custom "Clover Credit Card" field type with WPForms.

**Methods:**
- `init()` - Registers field type and hooks
- `field_options()` - Defines field options in form builder
- `field_preview()` - Shows field preview in builder
- `field_display()` - Renders field on frontend
- `format()` - Formats field data for storage
- `enqueue_frontend_assets()` - Loads CSS/JS based on payment mode

### Clover_WPForms_Helpers
Static helper methods for API interactions and configuration.

**Methods:**
- `get_api_key()` - Returns API key based on mode
- `get_public_token()` - Returns public token for iFrame
- `get_private_token()` - Returns private token for iFrame
- `get_merchant_id()` - Returns merchant ID based on payment mode
- `has_clover_keys()` - Validates configuration
- `get_mode()` - Returns 'test' or 'live'
- `get_payment_mode()` - Returns 'hosted' or 'iframe'
- `create_checkout()` - Creates Clover hosted checkout session
- `get_api_url()` - Returns API URL based on mode
- `get_api_url_iframe()` - Returns iFrame API URL based on mode

### Clover_WPForms_Process
Handles payment processing and form submission.

**Methods:**
- `process_payment()` - Main payment processing hook
- `create_charge()` - Creates charge using token (iFrame mode)
- `handle_return()` - Handles return from hosted checkout
- `get_payment_data()` - Extracts payment items from form
- `get_customer_email()` - Gets customer email from form
- `get_customer_name()` - Gets customer name from form
- `clover_inject_payment_result()` - Injects payment info into entry

### Clover_WPForms_Settings
Registers plugin settings in WPForms.

**Methods:**
- `register_settings()` - Adds settings fields to WPForms
- `enqueue_assets()` - Loads admin assets

## Payment Flow

### Hosted Checkout Mode
1. User submits form
2. `process_payment()` extracts payment data
3. `create_checkout()` creates Clover session
4. User redirected to Clover payment page
5. After payment, Clover redirects back with session ID
6. `handle_return()` retrieves transaction data
7. Entry saved with payment information
8. Notifications sent

### iFrame Mode
1. User fills form and card details in iFrames
2. On submit, JavaScript creates token using Clover SDK
3. Token injected into hidden field
4. `process_payment()` receives token
5. `create_charge()` processes payment server-side
6. Entry saved with payment information
7. Notifications sent

## Tax Calculation

Tax is calculated on the frontend (JavaScript) and backend (PHP):

**Frontend:** `clover-frontend-tax.js` displays tax breakdown in real-time

**Backend:** 
- Hosted mode: Tax rate passed to Clover API
- iFrame mode: Tax calculated and included in charge amount

## Hooks and Filters

### Actions
- `plugins_loaded` - Initializes plugin (priority 20)
- `wp` - Handles return from hosted checkout (priority 5)
- `wpforms_process` - Processes payment (priority 10)
- `wp_enqueue_scripts` - Enqueues frontend assets
- `wpforms_settings_enqueue` - Enqueues admin assets

### Filters
- `wpforms_settings_defaults` - Registers settings
- `wpforms_field_new_required` - Sets field as not required by default
- `wpforms_builder_field_button_attributes` - Limits to one Clover field per form
- `wpforms_process_after_filter` - Injects payment result into entry

## Security Features

1. **Nonce Verification:** All AJAX requests use WordPress nonces
2. **Data Sanitization:** All inputs sanitized with `sanitize_text_field()`, `esc_url_raw()`, etc.
3. **Data Escaping:** All outputs escaped with `esc_html()`, `esc_attr()`, `esc_js()`
4. **Prepared Statements:** Database queries use `$wpdb->prepare()`
5. **No Credit Card Storage:** Card data never touches the server
6. **HTTPS Required:** Clover API requires SSL/TLS
7. **Token Expiration:** Payment tokens expire after 14 minutes

## API Endpoints

### Hosted Checkout
- **Sandbox:** `https://apisandbox.dev.clover.com/invoicingcheckoutservice/v1/checkouts`
- **Production:** `https://api.clover.com/invoicingcheckoutservice/v1/checkouts`

### iFrame
- **Sandbox:** `https://scl-sandbox.dev.clover.com/v1/charges`
- **Production:** `https://scl.clover.com/v1/charges`

### SDK
- **Sandbox:** `https://checkout.sandbox.dev.clover.com/sdk.js`
- **Production:** `https://checkout.clover.com/sdk.js`

## Configuration

Settings are stored in WPForms settings under the 'payments' tab:

- `clover-mode` - Payment mode (hosted/iframe)
- `clover-test-mode` - Test mode toggle
- `clover-enable-logs` - Debug logging toggle
- `clover-hosted-{mode}-merchant-id` - Hosted merchant IDs
- `clover-iframe-{mode}-merchant-id` - iFrame merchant IDs
- `clover-{mode}-api-key` - Hosted API keys
- `clover-{mode}-public-key` - iFrame public tokens
- `clover-{mode}-private-key` - iFrame private tokens
- `clover-tax-enabled` - Tax toggle
- `clover-tax-type` - Tax type (percentage/fixed)
- `clover-tax-rate` - Tax rate or amount
- `clover-tax-label` - Frontend tax label
- `clover-tax-name` - Hosted mode tax name

## Logging

When debug logging is enabled, logs are written to:
`/wp-content/plugins/clover-wpforms/logs/clover-YYYY-MM-DD.log`

Use the `clover_wpforms_log()` function:
```php
clover_wpforms_log( 'Your debug message' );
clover_wpforms_log( $array_or_object ); // Automatically formatted
```

## Testing

1. Enable Test Mode in settings
2. Use Clover sandbox credentials
3. Use test card numbers from Clover documentation
4. Check debug logs for API responses

## Support

For issues or questions:
- WordPress.org support forums
- GitHub issues (if repository available)

## Contributing

Contributions are welcome! Please ensure:
- Code follows WordPress coding standards
- All inputs are sanitized
- All outputs are escaped
- Functions are documented
- Changes are tested in both modes

## License

GPL v2 or later
