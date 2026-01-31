<?php
/**
 * Plugin Name: Clover Hosted Checkout for WPForms
 * Description: Accept payments via Clover Hosted Checkout and iFrame in WPForms with tax calculation support
 * Version: 1.0.0
 * Author: ahmerhassan110
 * Author URI: https://profiles.wordpress.org/ahmerhassan110/
 * Text Domain: clover-wpforms
 * Domain Path: /languages
 * Requires at least: 5.2
 * Requires PHP: 7.2
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CLOVER_WPFORMS_VERSION', '1.0.0' );
define( 'CLOVER_WPFORMS_FILE', __FILE__ );
define( 'CLOVER_WPFORMS_PATH', plugin_dir_path( __FILE__ ) );
define( 'CLOVER_WPFORMS_URL', plugin_dir_url( __FILE__ ) );

/**
 * Load plugin functionality
 */
function clover_wpforms_load() {
	
	if ( ! function_exists( 'wpforms' ) ) {
		add_action( 'admin_notices', 'clover_wpforms_missing_wpforms' );
		return;
	}
	
	require_once CLOVER_WPFORMS_PATH . 'includes/class-helpers.php';
	require_once CLOVER_WPFORMS_PATH . 'includes/class-settings.php';
	require_once CLOVER_WPFORMS_PATH . 'includes/class-field.php';
	require_once CLOVER_WPFORMS_PATH . 'includes/class-process.php';
	
	new Clover_WPForms_Settings();
	new Clover_WPForms_Field();
	new Clover_WPForms_Process();
}
add_action( 'plugins_loaded', 'clover_wpforms_load', 20 );

/**
 * Display admin notice if WPForms is not active
 */
function clover_wpforms_missing_wpforms() {
	?>
	<div class="notice notice-error">
		<p><?php esc_html_e( 'Clover Hosted Checkout requires WPForms to be installed and activated.', 'clover-wpforms' ); ?></p>
	</div>
	<?php
}

/**
 * Log debug messages to file if logging is enabled in settings
 *
 * @param mixed $message Message to log
 */
function clover_wpforms_log( $message ) {
	
	if ( ! wpforms_setting( 'clover-enable-logs', false ) ) {
		return;
	}
	
	$logs_dir = CLOVER_WPFORMS_PATH . 'logs';
	
	if ( ! file_exists( $logs_dir ) ) {
		wp_mkdir_p( $logs_dir );
	}
	
	$log_file = $logs_dir . '/clover-' . gmdate( 'Y-m-d' ) . '.log';
	
	if ( is_array( $message ) || is_object( $message ) ) {
		$message = print_r( $message, true );
	}
	
	$log_entry = '[' . gmdate( 'Y-m-d H:i:s' ) . '] ' . $message . "\n";
	
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_put_contents_file_put_contents
	file_put_contents( $log_file, $log_entry, FILE_APPEND );
}
