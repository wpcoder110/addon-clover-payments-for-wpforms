# Changelog

All notable changes to Clover Hosted Checkout for WPForms will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.0] - 2025-01-31

### Added
- Initial release of the plugin
- Support for Clover Hosted Checkout payment mode
- Support for Clover iFrame embedded payment mode
- Dual merchant ID support (separate for Hosted and iFrame modes)
- Automatic tax calculation with percentage and fixed-amount options
- Live and Test mode support
- Debug logging toggle in settings
- Integration with WPForms email notifications
- Support for multiple WPForms payment field types:
  - Payment Single
  - Payment Multiple
  - Payment Checkbox
  - Payment Select
- Detailed payment information in form entries
- Real-time tax and total display on frontend forms
- Secure token-based payment processing for iFrame mode
- PCI-compliant payment handling
- Session-based payment data management
- Customizable tax labels and names
- Support for WPForms Lite and Pro

### Security
- All user inputs properly sanitized and escaped
- Secure API credential storage using WordPress password fields
- CSRF protection using WordPress nonces
- PCI-compliant payment processing (no credit card data stored locally)
- Secure HTTP_REFERER handling with esc_url_raw()
- Prepared SQL statements for database queries
