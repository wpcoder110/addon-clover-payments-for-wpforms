<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Clover_WPForms_Settings {
	
	public function __construct() {
		add_filter( 'wpforms_settings_defaults', array( $this, 'register_settings' ), 10, 1 );
		add_action( 'wpforms_settings_enqueue', array( $this, 'enqueue_assets' ) );
	}
	
	/**
	 * Register settings fields
	 */
	public function register_settings( $settings ) {
		
		if ( ! isset( $settings['payments'] ) ) {
			return $settings;
		}
		
		$settings['payments']['clover-heading'] = array(
			'id'       => 'clover-heading',
			'content'  => '<h4>' . esc_html__( 'Clover Payment Gateway', 'clover-wpforms' ) . '</h4>',
			'type'     => 'content',
			'no_label' => true,
			'class'    => array( 'section-heading' ),
		);
		
		$settings['payments']['clover-mode'] = array(
			'id'      => 'clover-mode',
			'name'    => esc_html__( 'Payment Mode', 'clover-wpforms' ),
			'type'    => 'radio',
			'default' => 'hosted',
			'options' => array(
				'hosted' => esc_html__( 'Hosted Checkout (Redirect to Clover)', 'clover-wpforms' ),
				'iframe'  => esc_html__( 'iFrame Credit Card (Embed on site)', 'clover-wpforms' ),
			),
			'desc'    => esc_html__( 'Choose how customers will pay: redirect to Clover or stay on your site.', 'clover-wpforms' ),
		);
		
		$settings['payments']['clover-test-mode'] = array(
			'id'      => 'clover-test-mode',
			'name'    => esc_html__( 'Test Mode', 'clover-wpforms' ),
			'type'    => 'toggle',
			'default' => false,
			'desc'    => esc_html__( 'Enable to use Clover sandbox for testing.', 'clover-wpforms' ),
		);
		
		$settings['payments']['clover-hosted-merchant-heading'] = array(
			'id'       => 'clover-hosted-merchant-heading',
			'content'  => '<h5>' . esc_html__( 'Hosted Checkout - Merchant IDs', 'clover-wpforms' ) . '</h5>',
			'type'     => 'content',
			'no_label' => true,
		);
		
		$settings['payments']['clover-hosted-live-merchant-id'] = array(
			'id'   => 'clover-hosted-live-merchant-id',
			'name' => esc_html__( 'Live Merchant ID (Hosted)', 'clover-wpforms' ),
			'type' => 'text',
		);
		
		$settings['payments']['clover-hosted-test-merchant-id'] = array(
			'id'   => 'clover-hosted-test-merchant-id',
			'name' => esc_html__( 'Test Merchant ID (Hosted)', 'clover-wpforms' ),
			'type' => 'text',
		);
		
		$settings['payments']['clover-hosted-heading'] = array(
			'id'       => 'clover-hosted-heading',
			'content'  => '<h5>' . esc_html__( 'Hosted Checkout - API Keys', 'clover-wpforms' ) . '</h5>',
			'type'     => 'content',
			'no_label' => true,
		);
		
		$settings['payments']['clover-live-api-key'] = array(
			'id'   => 'clover-live-api-key',
			'name' => esc_html__( 'Live API Key', 'clover-wpforms' ),
			'type' => 'password',
			'desc' => esc_html__( 'For Hosted Checkout redirect mode', 'clover-wpforms' ),
		);
		
		$settings['payments']['clover-test-api-key'] = array(
			'id'   => 'clover-test-api-key',
			'name' => esc_html__( 'Test API Key', 'clover-wpforms' ),
			'type' => 'password',
			'desc' => esc_html__( 'For Hosted Checkout redirect mode', 'clover-wpforms' ),
		);
		
		$settings['payments']['clover-iframe-merchant-heading'] = array(
			'id'       => 'clover-iframe-merchant-heading',
			'content'  => '<h5>' . esc_html__( 'iFrame - Merchant IDs', 'clover-wpforms' ) . '</h5>',
			'type'     => 'content',
			'no_label' => true,
		);
		
		$settings['payments']['clover-iframe-live-merchant-id'] = array(
			'id'   => 'clover-iframe-live-merchant-id',
			'name' => esc_html__( 'Live Merchant ID (iFrame)', 'clover-wpforms' ),
			'type' => 'text',
		);
		
		$settings['payments']['clover-iframe-test-merchant-id'] = array(
			'id'   => 'clover-iframe-test-merchant-id',
			'name' => esc_html__( 'Test Merchant ID (iFrame)', 'clover-wpforms' ),
			'type' => 'text',
		);
		
		$settings['payments']['clover-iframe-heading'] = array(
			'id'       => 'clover-iframe-heading',
			'content'  => '<h5>' . esc_html__( 'iFrame Keys (Pakms Tokens)', 'clover-wpforms' ) . '</h5>',
			'type'     => 'content',
			'no_label' => true,
		);
		
		$settings['payments']['clover-live-public-key'] = array(
			'id'   => 'clover-live-public-key',
			'name' => esc_html__( 'Live Public Token (pakms_...)', 'clover-wpforms' ),
			'type' => 'text',
			'desc' => esc_html__( 'For iFrame embed mode - starts with pakms_', 'clover-wpforms' ),
		);
		
		$settings['payments']['clover-live-private-key'] = array(
			'id'   => 'clover-live-private-key',
			'name' => esc_html__( 'Live Private Token', 'clover-wpforms' ),
			'type' => 'password',
			'desc' => esc_html__( 'For iFrame embed mode', 'clover-wpforms' ),
		);
		
		$settings['payments']['clover-test-public-key'] = array(
			'id'   => 'clover-test-public-key',
			'name' => esc_html__( 'Test Public Token (pakms_...)', 'clover-wpforms' ),
			'type' => 'text',
			'desc' => esc_html__( 'For iFrame embed mode - starts with pakms_', 'clover-wpforms' ),
		);
		
		$settings['payments']['clover-test-private-key'] = array(
			'id'   => 'clover-test-private-key',
			'name' => esc_html__( 'Test Private Token', 'clover-wpforms' ),
			'type' => 'password',
			'desc' => esc_html__( 'For iFrame embed mode', 'clover-wpforms' ),
		);
		
		$settings['payments']['clover-tax-heading'] = array(
			'id'       => 'clover-tax-heading',
			'content'  => '<h4>' . esc_html__( 'Clover Tax Settings', 'clover-wpforms' ) . '</h4>',
			'type'     => 'content',
			'no_label' => true,
			'class'    => array( 'section-heading' ),
		);
		
		$settings['payments']['clover-tax-enabled'] = array(
			'id'      => 'clover-tax-enabled',
			'name'    => esc_html__( 'Enable Tax', 'clover-wpforms' ),
			'type'    => 'toggle',
			'default' => false,
			'desc'    => esc_html__( 'Enable automatic tax calculation for Clover payments.', 'clover-wpforms' ),
		);
		
		$settings['payments']['clover-tax-type'] = array(
			'id'      => 'clover-tax-type',
			'name'    => esc_html__( 'Tax Type (iFrame Mode)', 'clover-wpforms' ),
			'type'    => 'radio',
			'default' => 'percentage',
			'options' => array(
				'percentage' => esc_html__( 'Percentage', 'clover-wpforms' ),
				'fixed'      => esc_html__( 'Fixed Amount', 'clover-wpforms' ),
			),
			'desc'    => esc_html__( 'iFrame mode supports both percentage and fixed tax. Hosted mode only supports percentage.', 'clover-wpforms' ),
			'class'   => array( 'clover-iframe-only' ),
		);
		
		$settings['payments']['clover-tax-rate'] = array(
			'id'   => 'clover-tax-rate',
			'name' => esc_html__( 'Tax Rate/Amount', 'clover-wpforms' ),
			'type' => 'text',
			'desc' => '<span class="clover-tax-rate-desc-percentage">' . esc_html__( 'Enter tax rate as a number (e.g., 10 for 10%). Note: Hosted mode only supports percentage.', 'clover-wpforms' ) . '</span><span class="clover-tax-rate-desc-fixed" style="display:none;">' . esc_html__( 'Enter fixed tax amount in dollars (e.g., 10 for $10.00). Note: Fixed tax only works in iFrame mode.', 'clover-wpforms' ) . '</span>',
		);
		
		$settings['payments']['clover-tax-label'] = array(
			'id'      => 'clover-tax-label',
			'name'    => esc_html__( 'Tax Label', 'clover-wpforms' ),
			'type'    => 'text',
			'default' => 'Sales Tax',
			'desc'    => esc_html__( 'Label shown to customers on the payment form (e.g., "Sales Tax", "VAT", "GST").', 'clover-wpforms' ),
		);
		
		$settings['payments']['clover-tax-name'] = array(
			'id'      => 'clover-tax-name',
			'name'    => esc_html__( 'Tax Name (Hosted Mode)', 'clover-wpforms' ),
			'type'    => 'text',
			'default' => 'Sales Tax',
			'desc'    => esc_html__( 'Tax name passed to Clover hosted checkout (e.g., "CO state tax", "CA sales tax").', 'clover-wpforms' ),
			'class'   => array( 'clover-hosted-only' ),
		);
		
		$settings['payments']['clover-enable-logs'] = array(
			'id'      => 'clover-enable-logs',
			'name'    => esc_html__( 'Enable Debug Logs', 'clover-wpforms' ),
			'type'    => 'toggle',
			'default' => false,
			'desc'    => esc_html__( 'Enable debug logging for troubleshooting. Logs are stored in /wp-content/plugins/clover-wpforms/logs/', 'clover-wpforms' ),
		);
		
		return $settings;
	}
	
	/**
	 * Enqueue assets
	 */
	public function enqueue_assets() {
		
		// Only on WPForms settings page
		$screen = get_current_screen();
		if ( ! $screen || strpos( $screen->id, 'wpforms-settings' ) === false ) {
			return;
		}
		
		// Enqueue admin CSS
		wp_enqueue_style(
			'clover-admin',
			CLOVER_WPFORMS_URL . 'assets/css/clover-admin.css',
			array(),
			CLOVER_WPFORMS_VERSION
		);
		
		// Enqueue admin JS
		wp_enqueue_script(
			'clover-admin',
			CLOVER_WPFORMS_URL . 'assets/js/clover-admin.js',
			array( 'jquery' ),
			CLOVER_WPFORMS_VERSION,
			true
		);
	}
}