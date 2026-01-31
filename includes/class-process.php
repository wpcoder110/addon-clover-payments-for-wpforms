<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Clover_WPForms_Process {
	
	public function __construct() {
		clover_wpforms_log('CLOVER: Process class initialized');
		
		add_action ('init', array($this, 'startrltsession'), 1);
		
		// Handle hosted checkout return - CHECK EARLY before form renders
        add_action( 'wp', array( $this, 'handle_return' ), 5 ); // Priority 5, before WPForms listens at 10
		
		add_action( 'wpforms_process', array( $this, 'process_payment' ), 10, 3 );
		
		add_filter( 'wpforms_process_after_filter', array($this,'clover_inject_payment_result'), 10, 3 ); //for iframe payments, update entry field fo clover credit card
		
	}
	
	public function startrltsession(){
	    // Start session for iframe mode
		if ( ! session_id() ) {
			session_start();
		}
		
	}

   public function clover_inject_payment_result( $fields, $entry, $form_data ) {

    clover_wpforms_log('CLOVER DEBUG: clover_inject_payment_result() triggered for form ID: ' . ($form_data['id'] ?? 'unknown'));

    // Only target forms with Clover field
    if ( empty( $form_data['id'] ) ) {
        clover_wpforms_log('CLOVER DEBUG: No form ID, exiting.');
        return $fields;
    }

    $clover_token = '';

    // Look for Clover token in fields array OR POST data
    foreach ( $form_data['fields'] as $field ) {
        if ( $field['type'] === 'clover-credit-card' ) {
            $field_id = $field['id'];

            // Check if token exists in field (from POST)
            if ( ! empty( $fields[ $field_id ]['token'] ) ) {
                $clover_token = sanitize_text_field( $fields[ $field_id ]['token'] );
                clover_wpforms_log('CLOVER DEBUG: Token found in $fields array: ' . substr($clover_token,0,20) . '...');
                break;
            }

            // Fallback: check raw POST
            if ( isset( $_POST['wpforms']['fields'][ $field_id ]['token'] ) ) {
                $clover_token = sanitize_text_field( $_POST['wpforms']['fields'][ $field_id ]['token'] );
                clover_wpforms_log('CLOVER DEBUG: Token found in $_POST: ' . substr($clover_token,0,20) . '...');
                break;
            }
        }
    }

    // No token â†’ do nothing
    if ( empty( $clover_token ) ) {
        clover_wpforms_log('CLOVER DEBUG: No Clover token found, exiting.');
        return $fields;
    }

    // Get payment result from transient
    $payment = $this->clover_get_payment_result( $clover_token );

    if ( empty( $payment ) ) {
        clover_wpforms_log('CLOVER DEBUG: No transient found for token: ' . substr($clover_token,0,20) . '...');
        return $fields;
    }

    if ( empty( $payment['success'] ) ) {
        clover_wpforms_log('CLOVER DEBUG: Payment exists in transient but not successful for token: ' . substr($clover_token,0,20) . '...');
        return $fields;
    }

    clover_wpforms_log('CLOVER DEBUG: Payment found and successful for token: ' . substr($clover_token,0,20) . '... injecting into field.');

    // Inject payment info into Clover field
    foreach ( $form_data['fields'] as $field ) {
        if ( $field['type'] === 'clover-credit-card' ) {
            $fields[ $field['id'] ]['value'] = implode("\n", [
                'Status: Paid',
                'Subtotal: $' . number_format( $payment['subtotal'], 2 ),
                'Tax: $' . number_format( $payment['tax_amount'], 2 ),
                'Total: $' . number_format( $payment['total'], 2 ),
                'Method: Clover iFrame',
                'Transaction ID: ' . $payment['transaction_id'],
                'Date: ' . current_time( 'mysql' ),
            ]);
            clover_wpforms_log('CLOVER DEBUG: Clover field ' . $field['id'] . ' updated successfully.');
            break;
        }
    }

    return $fields;
}

	
	/**
     * Create a charge using token
     */
    /**
     * Create a charge using token
     */
    public static function create_charge( $token, $amount, $currency = 'usd', $email = '',  $first_name = '', $last_name = '' ) {
        
        clover_wpforms_log('CLOVER API: create_charge() called');
        clover_wpforms_log('CLOVER API: Token: ' . substr($token, 0, 20) . '...');
        clover_wpforms_log('CLOVER API: Amount: ' . $amount);
        
        $merchant_id = Clover_WPForms_Helpers::get_merchant_id();
        $api_key     = Clover_WPForms_Helpers::get_private_token(); // Use PRIVATE token for server-side
        $api_url     = Clover_WPForms_Helpers::get_api_url_iframe();
        
        if ( empty( $api_key ) ) {
            clover_wpforms_log('CLOVER API: ERROR - No private token configured');
            return array(
                'success' => false,
                'message' => 'Private token not configured',
            );
        }
        
        $url = "{$api_url}/v1/charges";
        
        clover_wpforms_log('CLOVER API: Charge URL: ' . $url);
        
        // Generate idempotency key to prevent duplicate charges
        $idempotency_key = wp_generate_uuid4();
        
        $body = array(
            'amount'      => (int) ( $amount * 100 ),
            'currency'    => $currency,
            'source'      => $token,
            'capture'     => true,
            'description' => 'WPForms Payment',
            'tax_amount'  => (int) ( $tax_amount * 100 ),  // â† NEW
            'external_reference_id' => 'wpf_' . $form_id,  // â† NEW
        );
        
        // Add customer object (like WooCommerce does)
        if ( ! empty( $email ) ) {
            $body['customer'] = array(
                'email' => $email,
            );
            
            if ( ! empty( $first_name ) ) {
                $body['customer']['first_name'] = $first_name;
            }
            
            if ( ! empty( $last_name ) ) {
                $body['customer']['last_name'] = $last_name;
            }
        }
        
        clover_wpforms_log('CLOVER API: Request body: ' . wp_json_encode($body));
        
        $response = wp_remote_post( $url, array(
            'headers' => array(
                'accept'           => 'application/json',
                'authorization'    => 'Bearer ' . $api_key,
                'idempotency-key'  => $idempotency_key,
                'content-type'     => 'application/json',
            ),
            'body'    => wp_json_encode( $body ),
            'timeout' => 30,
        ) );
        
        if ( is_wp_error( $response ) ) {
            clover_wpforms_log('CLOVER API: WP Error: ' . $response->get_error_message());
            return array(
                'success' => false,
                'message' => $response->get_error_message(),
            );
        }
        
        $code = wp_remote_retrieve_response_code( $response );
        $body_response = wp_remote_retrieve_body( $response );
        
        clover_wpforms_log('CLOVER API: Response code: ' . $code);
        clover_wpforms_log('CLOVER API: Response body: ' . $body_response);
        
        $data = json_decode( $body_response, true );
        
        if ( $code >= 200 && $code < 300 ) {
            clover_wpforms_log('CLOVER API: Charge successful!');
            clover_wpforms_log('CLOVER API: Charge ID: ' . ( isset( $data['id'] ) ? $data['id'] : 'N/A' ));
            
            return array(
                'success'   => true,
                'charge_id' => isset( $data['id'] ) ? $data['id'] : '',
                'data'      => $data,
            );
        }
        
        clover_wpforms_log('CLOVER API: Charge failed!');
        
        return array(
            'success' => false,
            'message' => isset( $data['message'] ) ? $data['message'] : 'Charge failed',
            'data'    => $data,
        );
    }
    
    private function clover_get_payment_result( $token ) {
        if ( empty( $token ) ) {
            return false;
        }
    
        return get_transient( 'clover_payment_' . $token );
    }
	
	/**
	 * Process payment - THIS IS THE KEY METHOD
	 * Called BEFORE entry is saved, just like Stripe
	 */
	public function process_payment( $fields, $entry, $form_data ) {
		
		clover_wpforms_log('CLOVER: process_payment() called');
		clover_wpforms_log('CLOVER: Form ID: ' . $form_data['id']);
		clover_wpforms_log('CLOVER: POST data: ' . print_r($_POST, true));
		clover_wpforms_log('CLOVER: Fields: ' . print_r($fields, true));
		
		// Check if form has Clover field
		if ( ! Clover_WPForms_Helpers::has_clover_field( $form_data ) ) {
			clover_wpforms_log('CLOVER: No Clover field found in form');
			return;
		}
		
		clover_wpforms_log('CLOVER: Clover field detected!');
		
		wpforms_log(
			'Clover: Processing payment',
			array( 'form_id' => $form_data['id'] ),
			array( 'type' => array( 'payment', 'info' ) )
		);
		
		// Check if Clover is configured
		if ( ! Clover_WPForms_Helpers::has_clover_keys() ) {
			clover_wpforms_log('CLOVER: Keys not configured');
			wpforms_log(
				'Clover: Keys not configured',
				'',
				array( 'type' => array( 'payment', 'error' ) )
			);
			wpforms()->obj( 'process' )->errors[ $form_data['id'] ]['header'] = esc_html__( 'Clover payment is not configured.', 'clover-wpforms' );
			return;
		}
		
		clover_wpforms_log('CLOVER: Keys configured OK');
		
		// Get payment items (line items)
		$payment_data = $this->get_payment_data( $fields, $form_data );
		
		clover_wpforms_log('CLOVER: Payment data extracted: ' . print_r($payment_data, true));
		
		$amount = $payment_data['total_amount'];
		
		$line_items = $payment_data['line_items'];
		
		wpforms_log(
			'Clover: Payment amount detected',
			array( 'amount' => $amount, 'items_count' => count($line_items) ),
			array( 'type' => array( 'payment', 'info' ) )
		);
		
		// If amount is 0 or no pricing items selected, silently skip payment processing
		// This is intentional for forms with conditional pricing fields
		if ( empty( $amount ) || $amount <= 0 ) {
			clover_wpforms_log('CLOVER: Amount is 0 or no pricing items selected - skipping payment processing (conditional form)');
			wpforms_log(
				'Clover: No payment required (amount is 0)',
				array( 'amount' => $amount ),
				array( 'type' => array( 'payment', 'info' ) )
			);
			// Silent return - no error message shown to user
			// Form will continue normal submission without payment
			return;
		}
		
		// Get customer email
		$email = $this->get_customer_email( $fields );
		
		clover_wpforms_log('CLOVER: Email: ' . $email);
		
		if ( empty( $email ) ) {
			clover_wpforms_log('CLOVER: No email found');
			wpforms_log(
				'Clover: No email found',
				'',
				array( 'type' => array( 'payment', 'error' ) )
			);
			wpforms()->obj( 'process' )->errors[ $form_data['id'] ]['header'] = esc_html__( 'Email is required for payment.', 'clover-wpforms' );
			return;
		}
		
		// Get customer name
		$customer_name = $this->get_customer_name( $fields, $form_data );
		
		clover_wpforms_log('CLOVER: Customer name: ' . print_r($customer_name, true));
		
		clover_wpforms_log('CLOVER: About to create checkout...');
		// ============================================================
		// CALCULATE TAX
		// ============================================================
		$tax_amount = 0;
		$tax_enabled = wpforms_setting('clover-tax-enabled', false);
		$subtotal = $amount; // Store original amount as subtotal
		
		if ($tax_enabled) {
			$tax_type = wpforms_setting('clover-tax-type', 'percentage');
			$tax_rate = floatval(wpforms_setting('clover-tax-rate', 0));
			
			// For hosted mode, force percentage
			if ($payment_mode === 'hosted') {
				$tax_type = 'percentage';
			}
			
			// Calculate tax
			if ($tax_type === 'percentage') {
				$tax_amount = $subtotal * ($tax_rate / 100);
			} else {
				$tax_amount = $tax_rate;
			}
			
			clover_wpforms_log('CLOVER: Tax enabled - Type: ' . $tax_type . ', Rate: ' . $tax_rate . ', Amount: $' . $tax_amount);
		}
		
		$total_with_tax = $subtotal + $tax_amount;
		
		clover_wpforms_log('CLOVER: Subtotal: $' . $subtotal);
		clover_wpforms_log('CLOVER: Tax: $' . $tax_amount);
		clover_wpforms_log('CLOVER: Total with tax: $' . $total_with_tax);
		
		$payment_mode = Clover_WPForms_Helpers::get_payment_mode();
		clover_wpforms_log('CLOVER: Payment mode: ' . $payment_mode);
		
		if ( $payment_mode === 'iframe' ) {
            // iFrame mode: Check for token, create charge
            clover_wpforms_log('CLOVER: iFrame mode - processing payment');
            
            // Get Clover field ID
            $clover_field_id = null;
            foreach ( $form_data['fields'] as $field ) {
                if ( $field['type'] === 'clover-credit-card' ) {
                    $clover_field_id = $field['id'];
                    break;
                }
            }
            
            if ( ! $clover_field_id ) {
                clover_wpforms_log('CLOVER: ERROR - Could not find Clover field ID');
                wpforms()->obj( 'process' )->errors[ $form_data['id'] ]['header'] = esc_html__( 'Payment configuration error.', 'clover-wpforms' );
                return;
            }
            
            clover_wpforms_log('CLOVER: Clover field ID: ' . $clover_field_id);
            
            // Check if token exists in the field data
            $token = '';
            if ( ! empty( $fields[ $clover_field_id ]['token'] ) ) {
                $token = sanitize_text_field( $fields[ $clover_field_id ]['token'] );
                clover_wpforms_log('CLOVER: Token found in fields array');
            }
            
            // If not in fields, check POST data directly
            if ( empty( $token ) && isset( $_POST['wpforms']['fields'][ $clover_field_id ]['token'] ) ) {
                $token = sanitize_text_field( $_POST['wpforms']['fields'][ $clover_field_id ]['token'] );
                clover_wpforms_log('CLOVER: Token found in POST data');
            }
            
            clover_wpforms_log('CLOVER: Token value: ' . ( ! empty( $token ) ? substr( $token, 0, 20 ) . '...' : 'EMPTY' ));
            
            // Validate token format
            if ( empty( $token ) || ! preg_match( '/^clv_/', $token ) ) {
                clover_wpforms_log('CLOVER: ERROR - Invalid or missing token. Token: ' . $token);
                wpforms()->obj( 'process' )->errors[ $form_data['id'] ]['header'] = esc_html__( 'Payment token missing or invalid. Please try again.', 'clover-wpforms' );
                return;
            }
            
            clover_wpforms_log('CLOVER: Valid token received: ' . substr( $token, 0, 20 ) . '...');
            clover_wpforms_log('CLOVER: Creating charge for amount: $' . $amount);
            
            // CREATE CHARGE with token
            $charge_result = self::create_charge(
                $token,
                $total_with_tax,  // â† Changed from $amount
                'usd',
                $email,
                $customer_name['first_name'],
                $customer_name['last_name'],
                $form_data['id'],
                0,
                $tax_amount  // â† NEW parameter
            );
            
            clover_wpforms_log('CLOVER: Charge result: ' . print_r( $charge_result, true ));
            
           if ( ! $charge_result['success'] ) {

                $error_message = 'Clover: Charge failed'; // default fallback
            
                if ( isset( $charge_result['data'] ) && ! empty( $charge_result['data'] ) ) {
                    $messages = [];
            
                    $data = $charge_result['data'];
            
                    // Case 1: error is a single array
                    if ( isset( $data['error'] ) && is_array( $data['error'] ) && isset( $data['error']['message'] ) ) {
                        $messages[] = $data['error']['message'];
            
                        if ( isset( $data['error']['code'] ) ) {
                            $messages[] = '(Code: ' . $data['error']['code'] . ')';
                        }
                    }
            
                    // Case 2: error is an array of errors (loop through)
                    elseif ( isset( $data['errors'] ) && is_array( $data['errors'] ) ) {
                        foreach ( $data['errors'] as $err ) {
                            if ( isset( $err['message'] ) ) {
                                $messages[] = $err['message'];
                            }
                            if ( isset( $err['code'] ) ) {
                                $messages[] = '(Code: ' . $err['code'] . ')';
                            }
                        }
                    }
            
                    // Include top-level message if still empty
                    if ( empty( $messages ) && isset( $data['message'] ) ) {
                        $messages[] = $data['message'];
                    }
            
                    // Join all messages
                    if ( ! empty( $messages ) ) {
                        $error_message = 'Clover: ' . implode( ' ', $messages );
                    }
                }
                // fallback to top-level message
                elseif ( isset( $charge_result['message'] ) && ! empty( $charge_result['message'] ) ) {
                    $error_message = 'Clover: ' . $charge_result['message'];
                }
            
                clover_wpforms_log( 'CLOVER: Charge failed! Message: ' . $error_message );
            
                wpforms()->obj( 'process' )->errors[ $form_data['id'] ]['header'] = $error_message;
            
                return;
            }

            
            clover_wpforms_log('CLOVER: Charge successful! ID: ' . $charge_result['charge_id']);
            
            // ðŸ”¹ Save transient keyed by token (expires 1 hour)
            set_transient( 'clover_payment_' . $token, array(
                'success' => true,
                'transaction_id' => $charge_result['charge_id'],
                'subtotal' => $subtotal,  // â† NEW
                'tax_amount' => $tax_amount,  // â† NEW
                'total' => $total_with_tax,  // â† NEW
                'email' => $email,
            ), HOUR_IN_SECONDS );
            
            // Continue - let WPForms save entry normally
            return;
        }
		
		// Hosted Checkout mode: Create checkout session and redirect
		clover_wpforms_log('CLOVER: Using Hosted Checkout mode');
		
		$checkout_result = Clover_WPForms_Helpers::create_checkout( array(
            'email'      => $email,
            'first_name' => $customer_name['first_name'],
            'last_name'  => $customer_name['last_name'],
            'amount'     => $subtotal,  // â† Changed from $amount
            'form_id'    => $form_data['id'],
            'line_items' => $line_items,
            'tax_rate'   => $tax_enabled ? floatval(wpforms_setting('clover-tax-rate', 0)) : 0,  // â† NEW
            'tax_name'   => wpforms_setting('clover-tax-name', 'Sales Tax'),  // â† NEW
        ) );
        
        if ( ! $checkout_result['success'] ) {
			clover_wpforms_log('CLOVER: Checkout failed!');
			wpforms_log(
				'Clover: Checkout creation failed',
				isset( $checkout_result['message'] ) ? $checkout_result['message'] : 'Unknown error',
				array( 'type' => array( 'payment', 'error' ) )
			);
			wpforms()->obj( 'process' )->errors[ $form_data['id'] ]['header'] = esc_html__( 'Payment gateway error: ', 'clover-wpforms' ) . ( isset( $checkout_result['message'] ) ? $checkout_result['message'] : 'Please try again.' );
			return;
		}
		
		clover_wpforms_log('CLOVER: Checkout created successfully!');
		clover_wpforms_log('CLOVER: Checkout ID: ' . $checkout_result['checkout_id']);
		clover_wpforms_log('CLOVER: Redirect URL: ' . $checkout_result['href']);
		
		// Get current page URL for redirect back after payment
		$form_page_url = '';
		if ( ! empty( $_SERVER['HTTP_REFERER'] ) ) {
			$form_page_url = esc_url_raw( $_SERVER['HTTP_REFERER'] );
		} else {
			$form_page_url = home_url( $_SERVER['REQUEST_URI'] );
		}
		
		clover_wpforms_log('CLOVER: Form page URL: ' . $form_page_url);
		
		// Store data in transient using SESSION ID as key
        $transient_key = $checkout_result['session_id'];
        $entry_data = array(
            'form_id'       => $form_data['id'],
            'fields'        => $fields,
            'entry'         => $entry,
            'form_data'     => $form_data,
            'subtotal'      => $subtotal,  // â† NEW
            'tax_amount'    => $tax_amount,  // â† NEW
            'total'         => $total_with_tax,  // â† NEW
            'email'         => $email,
            'checkout_id'   => $checkout_result['checkout_id'],
            'session_id'    => $checkout_result['session_id'],
        );
        
        set_transient( $transient_key, $entry_data, HOUR_IN_SECONDS );
        
        clover_wpforms_log('CLOVER: Transient saved: ' . $transient_key);
        clover_wpforms_log('CLOVER: Session ID: ' . $checkout_result['session_id']);
		
		wpforms_log(
			'Clover: Redirecting to checkout',
			array( 
				'checkout_id' => $checkout_result['checkout_id'],
				'href' => $checkout_result['href'],
			),
			array( 'type' => array( 'payment', 'info' ) )
		);
		
		clover_wpforms_log('CLOVER: About to redirect...');
		
		// Redirect to Clover
		wp_redirect( $checkout_result['href'] );
		exit;
	}
	
	/**
	 * Get payment data including line items
	 */
	private function get_payment_data( $fields, $form_data ) {
		
		clover_wpforms_log('CLOVER: get_payment_data() called');
		
		$total_amount = 0;
		$line_items = array();
		
		foreach ( $fields as $field_id => $field ) {
			
			if ( empty( $field['type'] ) ) {
				continue;
			}
			
			$field_type = $field['type'];
			$field_config = isset( $form_data['fields'][ $field_id ] ) ? $form_data['fields'][ $field_id ] : array();
			$field_label = isset( $field_config['label'] ) ? $field_config['label'] : 'Item';
			
			clover_wpforms_log('CLOVER: Checking field ' . $field_id . ' type: ' . $field_type);
			
			// Payment Single
			if ( $field_type === 'payment-single' ) {
				clover_wpforms_log('CLOVER: Found payment-single field');
				$amount = 0;
				if ( ! empty( $field['amount_raw'] ) ) {
					$amount = floatval( $field['amount_raw'] );
				} elseif ( ! empty( $field['amount'] ) ) {
					$amount = floatval( $field['amount'] );
				}
				
				// Get quantity (WPForms stores it in the field)
				$quantity = isset( $field['quantity'] ) ? intval( $field['quantity'] ) : 1;
				if ( $quantity < 1 ) {
					$quantity = 1;
				}
				
				if ( $amount > 0 ) {
					$line_items[] = array(
						'name'     => $field_label,
						'price'    => $amount, // Price per unit
						'quantity' => $quantity,
					);
					$total_amount += ( $amount * $quantity );
					clover_wpforms_log('CLOVER: Added single payment: ' . $field_label . ' - $' . $amount . ' x ' . $quantity);
				}
			}
			
			// Payment Multiple (checkboxes/radio with prices)
			elseif ( $field_type === 'payment-multiple' ) {
				clover_wpforms_log('CLOVER: Found payment-multiple field');
				
				// Use amount_raw directly (WPForms already calculates total for checked items)
				$amount = 0;
				if ( ! empty( $field['amount_raw'] ) ) {
					$amount = floatval( $field['amount_raw'] );
				} elseif ( ! empty( $field['amount'] ) ) {
					$amount = floatval( $field['amount'] );
				}
				
				// Get quantity
				$quantity = isset( $field['quantity'] ) ? intval( $field['quantity'] ) : 1;
				if ( $quantity < 1 ) {
					$quantity = 1;
				}
				
				if ( $amount > 0 ) {
					// Get selected choice label (similar to payment-select)
					$item_label = ! empty( $field['value_choice'] ) ? $field['value_choice'] : $field_label;
					$line_items[] = array(
						'name'     => $item_label,
						'price'    => $amount,
						'quantity' => $quantity,
					);
					$total_amount += ( $amount * $quantity );
					clover_wpforms_log('CLOVER: Added multiple payment item: ' . $item_label . ' - $' . $amount . ' x ' . $quantity);
				}
			}
			
			// Payment Checkbox (multiple items with individual prices)
			elseif ( $field_type === 'payment-checkbox' ) {
				clover_wpforms_log('CLOVER: Found payment-checkbox field');
				$amount = 0;
				if ( ! empty( $field['amount_raw'] ) ) {
					$amount = floatval( $field['amount_raw'] );
				} elseif ( ! empty( $field['amount'] ) ) {
					$amount = floatval( $field['amount'] );
				}
				
				// Get quantity (typically 1 for checkboxes, but support it anyway)
				$quantity = isset( $field['quantity'] ) ? intval( $field['quantity'] ) : 1;
				if ( $quantity < 1 ) {
					$quantity = 1;
				}
				
				if ( $amount > 0 ) {
					// Get selected choice label
					$item_label = ! empty( $field['value_choice'] ) ? $field['value_choice'] : $field_label;
					$line_items[] = array(
						'name'     => $item_label,
						'price'    => $amount,
						'quantity' => $quantity,
					);
					$total_amount += ( $amount * $quantity );
					clover_wpforms_log('CLOVER: Added checkbox item: ' . $item_label . ' - $' . $amount . ' x ' . $quantity);
				}
			}
			
			// Payment Select (dropdown with price)
			elseif ( $field_type === 'payment-select' ) {
				clover_wpforms_log('CLOVER: Found payment-select field');
				$amount = 0;
				if ( ! empty( $field['amount_raw'] ) ) {
					$amount = floatval( $field['amount_raw'] );
				} elseif ( ! empty( $field['amount'] ) ) {
					$amount = floatval( $field['amount'] );
				}
				
				// Get quantity (WPForms stores it in the field)
				$quantity = isset( $field['quantity'] ) ? intval( $field['quantity'] ) : 1;
				if ( $quantity < 1 ) {
					$quantity = 1;
				}
				
				if ( $amount > 0 ) {
					// Get selected choice label
					$item_label = ! empty( $field['value_choice'] ) ? $field['value_choice'] : $field_label;
					$line_items[] = array(
						'name'     => $item_label,
						'price'    => $amount, // Price per unit
						'quantity' => $quantity,
					);
					$total_amount += ( $amount * $quantity );
					clover_wpforms_log('CLOVER: Added select payment: ' . $item_label . ' - $' . $amount . ' x ' . $quantity);
				}
			}
			/*
			// Payment Total (calculated total - use this as final amount)
			elseif ( $field_type === 'payment-total' ) {
				clover_wpforms_log('CLOVER: Found payment-total field');
				if ( ! empty( $field['amount'] ) ) {
					$total_from_field = 0;
					if ( ! empty( $field['amount_raw'] ) ) {
						$total_from_field = floatval( $field['amount_raw'] );
					} elseif ( ! empty( $field['amount'] ) ) {
						$total_from_field = floatval( $field['amount'] );
					}
					clover_wpforms_log('CLOVER: Payment total field value: $' . $total_from_field);
					// Use the payment-total as the authoritative total
					// Clear line items and use single item with total
					if ( $total_from_field > 0 ) {
						$form_title = ! empty( $form_data['settings']['form_title'] ) 
							? $form_data['settings']['form_title'] 
							: sprintf( esc_html__( 'Form #%d Payment', 'clover-wpforms' ), $form_data['id'] );
						$line_items = array(
							array(
								'name'     => $form_title,
								'price'    => $total_from_field,
								'quantity' => 1,
							)
						);
						$total_amount = $total_from_field;
						clover_wpforms_log('CLOVER: Using payment-total as single line item: $' . $total_from_field);
					}
				}
			}
			*/
		}
		
		// If no line items found, create a single item with total
		if ( empty( $line_items ) && $total_amount > 0 ) {
			$form_title = ! empty( $form_data['settings']['form_title'] ) 
				? $form_data['settings']['form_title'] 
				: sprintf( esc_html__( 'Form #%d Payment', 'clover-wpforms' ), $form_data['id'] );
			$line_items[] = array(
				'name'     => $form_title,
				'price'    => $total_amount,
				'quantity' => 1,
			);
		}
		
		clover_wpforms_log('CLOVER: Final total amount: $' . $total_amount);
		clover_wpforms_log('CLOVER: Total line items: ' . count($line_items));
		
		return array(
			'total_amount' => $total_amount,
			'line_items'   => $line_items,
		);
	}
	
	/**
	 * Get payment amount from fields
	 */
	private function get_payment_amount( $fields, $form_data ) {
		
		clover_wpforms_log('CLOVER: get_payment_amount() called');
		
		$amount = 0;
		
		foreach ( $fields as $field_id => $field ) {
			
			clover_wpforms_log('CLOVER: Checking field ' . $field_id . ' type: ' . (isset($field['type']) ? $field['type'] : 'none'));
			
			// Payment Single
			if ( ! empty( $field['type'] ) && $field['type'] === 'payment-single' ) {
				clover_wpforms_log('CLOVER: Found payment-single field');
				if ( ! empty( $field['amount'] ) ) {
					clover_wpforms_log('CLOVER: Payment-single amount: ' . $field['amount']);
					$amount += floatval( $field['amount'] );
				}
			}
			
			// Payment Multiple
			if ( ! empty( $field['type'] ) && $field['type'] === 'payment-multiple' ) {
				clover_wpforms_log('CLOVER: Found payment-multiple field');
				if ( ! empty( $field['value'] ) && is_array( $field['value'] ) ) {
					foreach ( $field['value'] as $item ) {
						clover_wpforms_log('CLOVER: Payment-multiple item: ' . $item);
						$amount += floatval( $item );
					}
				}
			}
			
			// Payment Total
			if ( ! empty( $field['type'] ) && $field['type'] === 'payment-total' ) {
				clover_wpforms_log('CLOVER: Found payment-total field');
				if ( ! empty( $field['value'] ) ) {
					clover_wpforms_log('CLOVER: Payment-total value: ' . $field['value']);
					$amount = floatval( $field['value'] );
				}
			}
		}
		
		clover_wpforms_log('CLOVER: Final amount: ' . $amount);
		
		return $amount;
	}
	
	/**
	 * Get customer email
	 */
	private function get_customer_email( $fields ) {
		
		clover_wpforms_log('CLOVER: get_customer_email() called');
		
		foreach ( $fields as $field ) {
			if ( ! empty( $field['type'] ) && $field['type'] === 'email' ) {
				clover_wpforms_log('CLOVER: Found email field: ' . $field['value']);
				return $field['value'];
			}
		}
		
		clover_wpforms_log('CLOVER: No email field found');
		return '';
	}
	
	/**
	 * Get customer name from fields - supports all WPForms name formats
	 */
	private function get_customer_name( $fields, $form_data ) {
		
		clover_wpforms_log('CLOVER: get_customer_name() called');
		
		$first_name = '';
		$last_name = '';
		
		foreach ( $fields as $field_id => $field ) {
			// Check for name field type
			if ( ! empty( $field['type'] ) && $field['type'] === 'name' ) {
				clover_wpforms_log('CLOVER: Found name field');
				
				// Get field config to determine format
				$field_config = isset( $form_data['fields'][ $field_id ] ) ? $form_data['fields'][ $field_id ] : array();
				$format = isset( $field_config['format'] ) ? $field_config['format'] : 'first-last';
				
				clover_wpforms_log('CLOVER: Name field format: ' . $format);
				
				// Handle different name formats
				if ( $format === 'simple' ) {
					// Simple format - single field, try to split
					if ( ! empty( $field['value'] ) ) {
						$parts = explode( ' ', $field['value'], 2 );
						$first_name = isset( $parts[0] ) ? $parts[0] : '';
						$last_name = isset( $parts[1] ) ? $parts[1] : '';
						clover_wpforms_log('CLOVER: Simple format - First: ' . $first_name . ', Last: ' . $last_name);
					}
				} elseif ( $format === 'first-middle-last' ) {
					// First Middle Last format
					$first_name = isset( $field['first'] ) ? $field['first'] : '';
					$last_name = isset( $field['last'] ) ? $field['last'] : '';
					$middle_name = isset( $field['middle'] ) ? $field['middle'] : '';
					// Combine middle with first if exists
					if ( ! empty( $middle_name ) ) {
						$first_name .= ' ' . $middle_name;
					}
					clover_wpforms_log('CLOVER: First-Middle-Last format - First: ' . $first_name . ', Last: ' . $last_name);
				} else {
					// Default: first-last format
					$first_name = isset( $field['first'] ) ? $field['first'] : '';
					$last_name = isset( $field['last'] ) ? $field['last'] : '';
					clover_wpforms_log('CLOVER: First-Last format - First: ' . $first_name . ', Last: ' . $last_name);
				}
				
				break;
			}
			
			// Fallback: check for text field labeled as name
			if ( empty( $first_name ) && ! empty( $field['type'] ) && $field['type'] === 'text' ) {
				$label = isset( $field['name'] ) ? strtolower( $field['name'] ) : '';
				if ( strpos( $label, 'name' ) !== false && ! empty( $field['value'] ) ) {
					// Try to split the value
					$parts = explode( ' ', $field['value'], 2 );
					$first_name = isset( $parts[0] ) ? $parts[0] : '';
					$last_name = isset( $parts[1] ) ? $parts[1] : '';
					clover_wpforms_log('CLOVER: Found name in text field - First: ' . $first_name . ', Last: ' . $last_name);
					break;
				}
			}
		}
		
		return array(
			'first_name' => $first_name,
			'last_name'  => $last_name,
		);
	}
	
	
	public function handle_return() {
        
        // Check for ANY Clover return (success, cancel, or failure)
        if ( !isset( $_GET['clover_return'] ) && !isset( $_GET['session_id'] ) && !isset( $_GET['form_id'] ) ) {
            return;
        }
        
        $code = isset($_GET['clover_return']) ? sanitize_text_field($_GET['clover_return']) : '';
        if ($code == 1) {
                $payment_status = 'completed';
                $payment_message = 'Payment Successful';
                clover_wpforms_log('CLOVER: Payment SUCCESSFUL');
            } elseif ($code == 2) {
                $payment_status = 'cancelled';
                $payment_message = 'Payment Cancelled by User';
                clover_wpforms_log('CLOVER: Payment CANCELLED');
            } else {
                $payment_status = 'failed';
                $payment_message = 'Payment Failed';
                clover_wpforms_log('CLOVER: Payment FAILED');
            }
            
        
        clover_wpforms_log('CLOVER: Return detected');
        
        $session_id = isset($_GET['session_id']) ? sanitize_text_field($_GET['session_id']) : '';
        
        if (empty($session_id)) {
            clover_wpforms_log('CLOVER: No session ID in return URL');
            
            // Try to find most recent transient as fallback
            global $wpdb;
            $transients = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT option_name, option_value 
                    FROM {$wpdb->options} 
                    WHERE option_name LIKE %s 
                    ORDER BY option_id DESC 
                    LIMIT 10",
                    $wpdb->esc_like( '_transient_clover_' ) . '%'
                )
            );
            
            $entry_data = null;
            $transient_key = '';
            
            foreach ( $transients as $transient ) {
                $key = str_replace( '_transient_', '', $transient->option_name );
                $data = maybe_unserialize( $transient->option_value );
                
                if ( ! empty( $data['checkout_id'] ) ) {
                    $entry_data = $data;
                    $transient_key = $key;
                    $session_id = $key;
                    break;
                }
            }
            
            if (!$entry_data) {
                wp_die( esc_html__( 'Payment session expired.', 'clover-wpforms' ) );
            }
        } else {
            // Get transient data using session_id
            $entry_data = get_transient($session_id);
            $transient_key = $session_id;
        }
        
        if (!$entry_data) {
            clover_wpforms_log('CLOVER: No transient found for session: ' . $session_id);
            wp_die(esc_html__('Payment session expired or invalid.', 'clover-wpforms'));
        }
        
        $payment_message = '';
        
        // Get data from transient
        $form_id   = $entry_data['form_id'];
        $fields    = $entry_data['fields'];
        $entry     = $entry_data['entry'];
        $form_data = $entry_data['form_data'];
        
        // Add payment info to Clover field value
        foreach ($form_data['fields'] as $field) {
            if ($field['type'] === 'clover-credit-card') {
                $fields[$field['id']]['value'] = implode("\n", array(
                    'Status: ' . ucfirst($payment_status),
                    'Checkout ID: ' . $entry_data['checkout_id'],
                    'Subtotal: $' . number_format($entry_data['subtotal'], 2),
                    'Tax: $' . number_format($entry_data['tax_amount'], 2),
                    'Total: $' . number_format($entry_data['total'], 2),
                    'Method: Clover Hosted Checkout',
                    'Date: ' . current_time('mysql'),
                ));
                break;
            }
        }
        
        // Get process instance
        $process = wpforms()->obj( 'process' );
        
        // Set process properties
        $process->fields = $fields;
        $process->form_data = $form_data;
        
        // Save entry
        $process->entry_id = $process->entry_save( $fields, $entry, $form_id, $form_data );
        
        clover_wpforms_log('CLOVER: Entry saved! ID: ' . $process->entry_id);
        
        // CRITICAL: Set POST data like WPForms does (line 562-563 in WPForms_Process::process())
        $_POST['wpforms']['complete'] = $fields;
        $_POST['wpforms']['entry_id'] = $process->entry_id;
        
        // Fire notifications - THIS IS WHAT SENDS EMAILS!
        // This is called in WPForms_Process::process() at line 571
        $process->entry_email( $fields, $entry, $form_data, $process->entry_id, 'entry' );
        
        clover_wpforms_log('CLOVER: entry_email() called - emails should be sent');
        
        // Fire complete hooks (integrations, etc)
        // This is called in WPForms_Process::process() at line 588
        $process->process_complete( $form_id, $form_data, $fields, $entry, $process->entry_id );
        
        clover_wpforms_log('CLOVER: process_complete() called');
        
        // Delete transient
        delete_transient($session_id);
        
        // NOW - Generate hash and redirect like WPForms does
        // See WPForms_Process::entry_confirmation_redirect() at line 1050
        
        // Build the query args (form_id, entry_id, and hash)
        $query_args = http_build_query( array(
            'form_id'  => $form_id,
            'entry_id' => $process->entry_id,
            'hash'     => wp_hash( $form_id . ',' . $process->entry_id ),
        ) );
        
        // Encode to base64
        $hash = base64_encode( $query_args );
        
        clover_wpforms_log('CLOVER: Generated WPForms hash, redirecting...');
        
        // Get current URL without our Clover params
        $redirect_url = remove_query_arg( array( 'clover_return', 'session_id', 'form_id' ) );
        
        // Add WPForms hash
        $redirect_url = add_query_arg( 'wpforms_return', $hash, $redirect_url );
        
        clover_wpforms_log('CLOVER: Redirect URL: ' . $redirect_url);
        // Delete transient
        delete_transient($transient_key);
        
        // Redirect with hash - WPForms will handle the confirmation display
        wp_redirect( $redirect_url );
        exit;
        
        // Now let WordPress continue normally - WPForms will detect valid_hash = true
        // and show the confirmation message instead of the form
        // The page will render with proper wp_head, wp_footer, and the form's location
    }
}
