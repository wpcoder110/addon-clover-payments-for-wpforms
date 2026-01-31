<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Clover_WPForms_Helpers {
	
	/**
	 * Get Clover API key (for hosted checkout)
	 */
	public static function get_api_key() {
		$mode = self::get_mode();
		return wpforms_setting( "clover-{$mode}-api-key", '' );
	}
	
	/**
	 * Get Clover public token (for iframe - pakms_...)
	 */
	public static function get_public_token() {
		$mode = self::get_mode();
		return wpforms_setting( "clover-{$mode}-public-key", '' );
	}
	
	/**
	 * Get Clover private token (for iframe)
	 */
	public static function get_private_token() {
		$mode = self::get_mode();
		return wpforms_setting( "clover-{$mode}-private-key", '' );
	}
	
	/**
     * Get Merchant ID based on payment mode
     */
    public static function get_merchant_id() {
        $mode = self::get_mode();
        $payment_mode = self::get_payment_mode();
        
        if ( $payment_mode === 'iframe' ) {
            // iFrame mode - use iframe merchant ID
            return wpforms_setting( "clover-iframe-{$mode}-merchant-id", '' );
        } else {
            // Hosted mode - use hosted merchant ID
            return wpforms_setting( "clover-hosted-{$mode}-merchant-id", '' );
        }
    }
	
	/**
	 * Check if Clover is configured
	 */
	public static function has_clover_keys() {
		$payment_mode = self::get_payment_mode();
		$merchant_id = self::get_merchant_id();
		
		if ( empty( $merchant_id ) ) {
			return false;
		}
		
		if ( $payment_mode === 'iframe' ) {
			// iFrame needs public and private tokens
			return ! empty( self::get_public_token() ) && ! empty( self::get_private_token() );
		} else {
			// Hosted checkout needs API key
			return ! empty( self::get_api_key() );
		}
	}
	
	/**
	 * Get current mode
	 */
	public static function get_mode() {
		return wpforms_setting( 'clover-test-mode' ) ? 'test' : 'live';
	}
	
	/**
	 * Get payment mode (hosted or iframe)
	 */
	public static function get_payment_mode() {
		return wpforms_setting( 'clover-mode', 'hosted' );
	}
	
	/**
	 * Check if form has Clover field
	 */
	public static function has_clover_field( $form_data ) {
		if ( empty( $form_data['fields'] ) ) {
			return false;
		}
		
		foreach ( $form_data['fields'] as $field ) {
			if ( ! empty( $field['type'] ) && $field['type'] === 'clover-credit-card' ) {
				return true;
			}
		}
		
		return false;
	}
	
	/**
	 * Get API base URL
	 */
	public static function get_api_url() {
		$mode = self::get_mode();
		return $mode === 'test' 
			? 'https://apisandbox.dev.clover.com' 
			: 'https://api.clover.com';
	}
	
	
	/**
	 * Get API base URL
	 */
	public static function get_api_url_iframe() {
		$mode = self::get_mode();
		return $mode === 'test' 
			? 'https://scl-sandbox.dev.clover.com/' 
			: 'https://scl.clover.com/';
	}
	
	/**
	 * Create Clover checkout session
	 */
	public static function create_checkout( $args ) {
    
        clover_wpforms_log('CLOVER API: create_checkout() called');
        clover_wpforms_log('CLOVER API: Args: ' . print_r($args, true));
        
        $merchant_id = self::get_merchant_id();
        $api_key     = self::get_api_key();
        $api_url     = self::get_api_url();
        
        clover_wpforms_log('CLOVER API: Merchant ID: ' . $merchant_id);
        clover_wpforms_log('CLOVER API: API Key: ' . substr($api_key, 0, 10) . '...');
        clover_wpforms_log('CLOVER API: API URL: ' . $api_url);
        
        $url = "{$api_url}/invoicingcheckoutservice/v1/checkouts";
        
        clover_wpforms_log('CLOVER API: Full URL: ' . $url);
        
        // Generate unique session ID
        $session_id = uniqid( 'clover_', true );
        
        // Get current page URL for redirects
        $return_url = home_url( add_query_arg( array() ) );
        if ( ! empty( $_SERVER['HTTP_REFERER'] ) ) {
            $return_url = esc_url_raw( $_SERVER['HTTP_REFERER'] );
        }
        
        // Build redirect URLs with session ID
        $success_url = add_query_arg( array(
            'clover_return' => '1',   //clover_success
            'session_id'     => $session_id,
            'form_id' => $args['form_id']
        ), $return_url );
        
        $cancel_url = add_query_arg( array(
            'clover_return' => '2',   //clover_cancel
            'session_id'    => $session_id,
            'form_id' => $args['form_id']
        ), $return_url );
        
        $failure_url = add_query_arg( array(
            'clover_return' => '3', //clover_failure
            'session_id'     => $session_id,
            'form_id' => $args['form_id']
        ), $return_url );
        
        clover_wpforms_log('CLOVER API: Success URL: ' . $success_url);
        clover_wpforms_log('CLOVER API: Cancel URL: ' . $cancel_url);
        clover_wpforms_log('CLOVER API: Failure URL: ' . $failure_url);
        // Build line items array
        $line_items = array();
        
        if ( ! empty( $args['line_items'] ) && is_array( $args['line_items'] ) ) {
            foreach ( $args['line_items'] as $item ) {
                $line_item = array(
                    'name'    => isset( $item['name'] ) ? $item['name'] : 'Item',
                    'price'   => (int) ( $item['price'] * 100 ),
                    'unitQty' => isset( $item['quantity'] ) ? (int) $item['quantity'] : 1,
                );
                
                // Add tax rates if tax enabled (HOSTED ONLY)
                if ( isset( $args['tax_rate'] ) && $args['tax_rate'] > 0 ) {
                    // Convert tax rate to Clover format (10% = 1000000)
                    $clover_tax_rate = (int) ( $args['tax_rate'] * 100000 );
                    
                    $line_item['taxRates'] = array(
                        array(
                            'name' => isset( $args['tax_name'] ) ? $args['tax_name'] : 'Sales Tax',
                            'rate' => $clover_tax_rate,
                        )
                    );
                    
                    clover_wpforms_log('CLOVER API: Added tax rate to item: ' . $args['tax_rate'] . '% (Clover format: ' . $clover_tax_rate . ')');
                }
                
                $line_items[] = $line_item;
            }
            clover_wpforms_log('CLOVER API: Line items count: ' . count($line_items));
        } else {
            // Fallback to single item (backward compatible)
            $line_items[] = array(
                'name'    => $args['item_name'],
                'price'   => (int) ( $args['amount'] * 100 ),
                'unitQty' => 1,
            );
            // Add tax rates if tax enabled (HOSTED ONLY)
                if ( isset( $args['tax_rate'] ) && $args['tax_rate'] > 0 ) {
                    // Convert tax rate to Clover format (10% = 1000000)
                    $clover_tax_rate = (int) ( $args['tax_rate'] * 100000 );
                    
                    $line_item['taxRates'] = array(
                        array(
                            'name' => isset( $args['tax_name'] ) ? $args['tax_name'] : 'Sales Tax',
                            'rate' => $clover_tax_rate,
                        )
                    );
                    
                    clover_wpforms_log('CLOVER API: Added tax rate to item: ' . $args['tax_rate'] . '% (Clover format: ' . $clover_tax_rate . ')');
                }
            clover_wpforms_log('CLOVER API: Using single item fallback');
        }
        
        clover_wpforms_log('CLOVER API: Line items: ' . print_r($line_items, true));
        // Build request body with redirect URLs
        $body = array(
            'customer' => array(
                'email'     => $args['email'],
                'firstName' => isset( $args['first_name'] ) ? $args['first_name'] : '',
                'lastName'  => isset( $args['last_name'] ) ? $args['last_name'] : '',
            ),
            'shoppingCart' => array(
                'lineItems' => $line_items,
            ),
            'redirectUrls' => array(
                'success' => $success_url,
                'cancel'  => $cancel_url,
                'failure' => $failure_url,
            ),
        );
        
        clover_wpforms_log('CLOVER API: Request body: ' . wp_json_encode($body));
        
        $response = wp_remote_post( $url, array(
            'headers' => array(
                'X-Clover-Merchant-Id' => $merchant_id,
                'Authorization'        => 'Bearer ' . $api_key,
                'accept'               => 'application/json',
                'content-type'         => 'application/json',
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
        
        if ( $code >= 200 && $code < 300 ) {
            $data = json_decode( $body_response, true );
            
            clover_wpforms_log('CLOVER API: SUCCESS! Checkout ID: ' . ( isset( $data['checkoutSessionId'] ) ? $data['checkoutSessionId'] : 'N/A' ));
            
            return array(
                'success'     => true,
                'checkout_id' => isset( $data['checkoutSessionId'] ) ? $data['checkoutSessionId'] : '',
                'href'        => isset( $data['href'] ) ? $data['href'] : '',
                'session_id'  => $session_id, // Return session ID for transient storage
            );
        }
        
        clover_wpforms_log('CLOVER API: Request failed!');
        
        $data = json_decode( $body_response, true );
        
        // Extract detailed error message
        $error_message = 'Checkout creation failed';
        
        if ( isset( $data['errors'] ) && is_array( $data['errors'] ) ) {
            $error_parts = [];
            foreach ( $data['errors'] as $err ) {
                if ( isset( $err['error'] ) ) {
                    $error_parts[] = $err['error'];
                } elseif ( isset( $err['message'] ) ) {
                    $error_parts[] = $err['message'];
                }
            }
            if ( ! empty( $error_parts ) ) {
                $error_message = implode( '. ', $error_parts );
            }
        } elseif ( isset( $data['message'] ) ) {
            $error_message = $data['message'];
        }
        
        clover_wpforms_log('CLOVER API: Error message: ' . $error_message);
        
        return array(
            'success' => false,
            'message' => $error_message,
        );
    }
	
	/**
	 * Get checkout session
	 */
	public static function get_checkout( $checkout_id ) {
		
		$merchant_id = self::get_merchant_id();
		$api_key     = self::get_api_key();
		$api_url     = self::get_api_url();
		
		$url = "{$api_url}/v1/merchants/{$merchant_id}/checkouts/{$checkout_id}";
		
		$response = wp_remote_get( $url, array(
			'headers' => array(
				'Authorization' => 'Bearer ' . $api_key,
			),
			'timeout' => 30,
		) );
		
		if ( is_wp_error( $response ) ) {
			return array(
				'success' => false,
				'message' => $response->get_error_message(),
			);
		}
		
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		
		return array(
			'success' => true,
			'data'    => $data,
		);
	}
}
