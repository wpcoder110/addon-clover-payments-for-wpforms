<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Clover_WPForms_Field extends WPForms_Field {
	
	public function init() {
		
		// Field info
		$this->name  = esc_html__( 'Clover Credit Card', 'clover-wpforms' );
		$this->type  = 'clover-credit-card';
		$this->icon  = 'fa-credit-card';
		$this->order = 91;
		$this->group = 'payment';
		
		// Hooks
		add_filter( 'wpforms_field_new_required', array( $this, 'default_required' ), 10, 2 );
		add_filter( 'wpforms_builder_field_button_attributes', array( $this, 'field_button_attributes' ), 10, 3 );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ) );
	}
	
	/**
	 * Enqueue frontend assets
	 */
	public function enqueue_frontend_assets() {
		
		// Only enqueue if in iframe mode
		$payment_mode = Clover_WPForms_Helpers::get_payment_mode();
		
		if ( $payment_mode === 'iframe' ) {
			wp_enqueue_style(
				'clover-iframe',
				CLOVER_WPFORMS_URL . 'assets/css/clover-iframe.css',
				array(),
				CLOVER_WPFORMS_VERSION . '-' . time() // Cache busting
			);
			
			wp_enqueue_script(
				'clover-iframe',
				CLOVER_WPFORMS_URL . 'assets/js/clover-iframe.js',
				array( 'jquery' ),
				CLOVER_WPFORMS_VERSION . '-' . time(), // Cache busting
				true
			);
		}
		// Tax calculator (if tax enabled)
		if (wpforms_setting('clover-tax-enabled')) {
			wp_enqueue_script(
				'clover-frontend-tax',
				CLOVER_WPFORMS_URL . 'assets/js/clover-frontend-tax.js',
				array('jquery', 'wpforms'),
				CLOVER_WPFORMS_VERSION,
				true
			);
			
			wp_localize_script('clover-frontend-tax', 'wpforms_clover_tax', array(
				'enabled' => true,
				'type'    => wpforms_setting('clover-tax-type', 'percentage'),
				'rate'    => wpforms_setting('clover-tax-rate', 0),
				'label'   => wpforms_setting('clover-tax-label', 'Sales Tax'),
				'mode'    => wpforms_setting('clover-mode', 'hosted'),
			));
		}
	}
	
	/**
	 * Make field NOT required by default (optional)
	 */
	public function default_required( $required, $field ) {
		return $field['type'] === $this->type ? false : $required;
	}
	
	/**
	 * Field button attributes
	 */
	public function field_button_attributes( $attributes, $field, $form_data ) {
		
		if ( $field['type'] !== $this->type ) {
			return $attributes;
		}
		
		// Only allow ONE Clover field per form
		if ( Clover_WPForms_Helpers::has_clover_field( $form_data ) ) {
			$attributes['atts']['disabled'] = 'true';
		}
		
		return $attributes;
	}
	
	/**
	 * Field options in builder
	 */
	public function field_options( $field ) {
		
		$this->field_option( 'basic-options', $field, array( 'markup' => 'open' ) );
		
		// Label
		$this->field_option( 'label', $field );
		
		// Description
		$this->field_option( 'description', $field );
		
		// Required
		$this->field_option( 'required', $field );
		
		$this->field_option( 'basic-options', $field, array( 'markup' => 'close' ) );
		
		$this->field_option( 'advanced-options', $field, array( 'markup' => 'open' ) );
		
		// Size
		$this->field_option( 'size', $field );
		
		// Custom CSS
		$this->field_option( 'css', $field );
		
		$this->field_option( 'advanced-options', $field, array( 'markup' => 'close' ) );
	}
	
	/**
	 * Field preview in builder
	 */
	public function field_preview( $field ) {
		
		// Label
		$this->field_preview_option( 'label', $field );
		
		?>
		<div class="clover-field-preview">
			<div style="padding: 20px; background: #f5f5f5; border: 1px solid #ddd; border-radius: 4px; text-align: center;">
				<p style="margin: 0; color: #666;">
					<strong>Clover Hosted Checkout</strong><br>
					Customer will be redirected to Clover's secure payment page
				</p>
			</div>
		</div>
		<?php
		
		// Description
		$this->field_preview_option( 'description', $field );
	}
	
	/**
	 * Field display on frontend
	 */
	public function field_display( $field, $deprecated, $form_data ) {
		
		// Check if Clover is configured
		if ( ! Clover_WPForms_Helpers::has_clover_keys() ) {
			echo '<div class="wpforms-error-alert">';
			esc_html_e( 'Clover payment is not configured. Please add your API keys in WPForms Settings > Payments.', 'clover-wpforms' );
			echo '</div>';
			return;
		}
		
		$payment_mode = Clover_WPForms_Helpers::get_payment_mode();
		$environment  = Clover_WPForms_Helpers::get_mode() === 'test' ? 'sandbox' : 'live';
		
		?>
		<div class="wpforms-field-clover-credit-card clover-<?php echo esc_attr( $payment_mode ); ?>-mode">
			<input type="hidden" 
				   name="wpforms[clover_field_id]" 
				   value="<?php echo esc_attr( $field['id'] ); ?>" />
			<input type="hidden" 
				   name="wpforms[clover_mode]" 
				   value="<?php echo esc_attr( $payment_mode ); ?>" />
			
			<?php if ( $payment_mode === 'iframe' ): ?>
				<!-- iFrame Mode - Card Fields -->
				<div class="clover-iframe-container">
					<div class="clover-field-row">
						<label><?php esc_html_e( 'Card Number', 'clover-wpforms' ); ?></label>
						<div id="card-number" class="clover-card-field"></div>
					</div>
					<div class="clover-field-row clover-field-row-split">
						<div class="clover-field-half">
							<label><?php esc_html_e( 'Expiry Date', 'clover-wpforms' ); ?></label>
							<div id="card-date" class="clover-card-field"></div>
						</div>
						<div class="clover-field-half">
							<label><?php esc_html_e( 'CVV', 'clover-wpforms' ); ?></label>
							<div id="card-cvv" class="clover-card-field"></div>
						</div>
					</div>
					<div class="clover-field-row" style="margin-bottom: 0px!important;">
						<label><?php esc_html_e( 'Postal Code', 'clover-wpforms' ); ?></label>
						<div id="card-postal-code" class="clover-card-field"></div>
					</div>
					<div class="clover-footer" style="padding: 18px 24px; background-color: #F4F5F5; border-radius: 0 0 14px 14px; text-align: center"><div class="clover-secure-payments" style="color: #B1B6B8; font-family: Roboto; font-size: 14px; font-weight: bold; line-height: 16px;"><img style="margin: -2px 8px;max-width: 12px;" src="https://checkout.sandbox.dev.clover.com/assets/icons/lock.png">Secure Payments Powered by <b>Clover</b><img style="margin: -4px 8px;max-width: 20px;" src="https://checkout.sandbox.dev.clover.com/assets/icons/clover-symbol.png"></div><a class="clover-privacy-link" title="Privacy Policy" href="https://www.clover.com/privacy-policy" style="font-family: Roboto; font-size: 14px; font-weight: bold; line-height: 16px;">Privacy Policy</a>
					</div>
				</div>
    		<script>
            var cloverPaymentData = {
                publicToken: '<?php echo esc_js( Clover_WPForms_Helpers::get_public_token() ); ?>',
                merchantId: '<?php echo esc_js( Clover_WPForms_Helpers::get_merchant_id() ); ?>',
                environment: '<?php echo esc_js( $environment ); ?>',
                nonce: '<?php echo esc_js( wp_create_nonce( 'clover_iframe_payment' ) ); ?>'
            };
            </script>
			<?php else: ?>
				<!-- Hosted Mode -->
				<div class="clover-payment-notice">
					<p>
						<strong><?php esc_html_e( 'Clover Hosted Checkout', 'clover-wpforms' ); ?></strong><br>
						<?php esc_html_e( 'You will be redirected to Clover\'s secure payment page to complete your payment.', 'clover-wpforms' ); ?>
					</p>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}
	
	/**
	 * Format field - CRITICAL: This is called during form processing
	 */
	public function format( $field_id, $field_submit, $form_data ) {
		
		$name = ! empty( $form_data['fields'][ $field_id ]['label'] ) ? $form_data['fields'][ $field_id ]['label'] : '';
		
		// Store empty value like Stripe does
		wpforms()->obj( 'process' )->fields[ $field_id ] = array(
			'name'  => sanitize_text_field( $name ),
			'value' => '', // Empty value - payment handled separately
			'id'    => absint( $field_id ),
			'type'  => $this->type
		);
	}
	
	/**
	 * Validate field - no validation needed, handled by Clover
	 */
	public function validate( $field_id, $field_submit, $form_data ) {
		// No validation - Clover handles payment validation
	}
}
