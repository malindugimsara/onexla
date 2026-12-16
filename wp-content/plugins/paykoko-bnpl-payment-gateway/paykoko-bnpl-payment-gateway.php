<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/*
Plugin Name: Paykoko - BNPL Payment Gateway
Plugin URI: https://www.paykoko.com
Description: Accept Koko BNPL (Buy Now Pay Later) payments on your WooCommerce store. Customers pay in 3 interest-free instalments.
Version: 3.0.4
Author: dInnovation (Pvt) Ltd
Author URI: https://www.dinnovation.io
Text Domain: paykoko-bnpl-payment-gateway
Domain Path: /languages
Requires PHP: 7.4
Requires at least: 5.8
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
*/

if ( ! class_exists( 'Darazbnpl_WC' ) ) {
	add_action( 'plugins_loaded', function () {
		if ( class_exists( 'WC_Payment_Gateway' ) ) {

			class Darazbnpl_WC extends WC_Payment_Gateway {

				public $merchant_id;
				public $api_key;
				public $public_key;
				public $private_key;
				public $test_mode;
				public $liveurl;
				public $msg = array();

				public function __construct() {
					$this->id                 = 'darazbnpl';
					$this->method_title       = 'KokoBNPL';
					$this->method_description = 'WooCommerce Payment Plugin of Koko BNPL Payment Gateway.';
					$this->icon               = plugins_url( 'assets/img/daraz-koko.png', __FILE__ );
					$this->has_fields         = false;
					$this->supports           = array( 'products' );

					$this->init_form_fields();
					$this->init_settings();

					$this->title       = $this->get_option( 'title', 'Paykoko' );
					$this->description = $this->get_option( 'description', 'Pay in 3 interest-free instalments using your Debit / Credit card.' );
					$this->merchant_id = $this->get_option( 'merchant_id' );
					$this->api_key     = $this->get_option( 'api_key' );
					$this->public_key  = $this->get_option( 'public_key' );
					$this->private_key = $this->get_option( 'private_key' );
					$this->test_mode   = 'yes' === $this->get_option( 'test_mode' );

					add_action(
						'woocommerce_api_' . strtolower( get_class( $this ) ),
						array( $this, 'check_darazbnpl_response' )
					);
					add_action( 'woocommerce_gateway_icon', array( $this, 'modify_gateway_icon_css' ), 10, 2 );
					add_action( 'woocommerce_receipt_' . $this->id, array( $this, 'receipt_page' ) );
					add_action(
						'woocommerce_update_options_payment_gateways_' . $this->id,
						array( $this, 'process_admin_options' )
					);
				}

				public function modify_gateway_icon_css( $icon_html, $payment_gateway_id ) {
					if ( $payment_gateway_id !== $this->id ) {
						return $icon_html;
					}
					$icon_html = preg_replace( '/(src){1}/', 'class="ph-logo-style" src', $icon_html );
					return $icon_html;
				}

				public function init_form_fields() {
					$this->form_fields = array(
						'enabled'     => array(
							'title'       => __( 'Enable/Disable', 'paykoko-bnpl-payment-gateway' ),
							'type'        => 'checkbox',
							'label'       => __( 'Enable Paykoko (Koko BNPL)', 'paykoko-bnpl-payment-gateway' ),
							'default'     => 'yes',
							'description' => __( 'Show in the Payment List as a payment option', 'paykoko-bnpl-payment-gateway' ),
						),
						'title'       => array(
							'title'       => __( 'Title', 'paykoko-bnpl-payment-gateway' ),
							'type'        => 'text',
							'default'     => __( 'Koko: Buy Now Pay Later', 'paykoko-bnpl-payment-gateway' ),
							'desc_tip'    => true,
							'description' => __( 'Title shown to customer at checkout', 'paykoko-bnpl-payment-gateway' ),
						),
						'description' => array(
							'title'       => __( 'Description', 'paykoko-bnpl-payment-gateway' ),
							'type'        => 'textarea',
							'default'     => __( 'Pay in 3 interest free installments with Koko.', 'paykoko-bnpl-payment-gateway' ),
							'desc_tip'    => true,
							'description' => __( 'Description shown to customer at checkout', 'paykoko-bnpl-payment-gateway' ),
						),
						'merchant_id' => array(
							'title'       => __( 'Merchant ID', 'paykoko-bnpl-payment-gateway' ),
							'type'        => 'text',
							'desc_tip'    => true,
							'description' => __( 'Your Koko Merchant ID', 'paykoko-bnpl-payment-gateway' ),
						),
						'api_key'     => array(
							'title'       => __( 'API Key', 'paykoko-bnpl-payment-gateway' ),
							'type'        => 'text',
							'desc_tip'    => true,
							'description' => __( 'Your Koko API Key', 'paykoko-bnpl-payment-gateway' ),
						),
						'public_key'  => array(
							'title'       => __( 'Public Key', 'paykoko-bnpl-payment-gateway' ),
							'type'        => 'textarea',
							'desc_tip'    => true,
							'description' => __( 'Koko public key used to verify callback signatures', 'paykoko-bnpl-payment-gateway' ),
						),
						'private_key' => array(
							'title'       => __( 'Private Key', 'paykoko-bnpl-payment-gateway' ),
							'type'        => 'textarea',
							'desc_tip'    => true,
							'description' => __( 'Your private key used to sign order requests', 'paykoko-bnpl-payment-gateway' ),
						),
						'test_mode'   => array(
							'title'       => __( 'Sandbox Mode', 'paykoko-bnpl-payment-gateway' ),
							'type'        => 'checkbox',
							'label'       => __( 'Enable Sandbox Mode', 'paykoko-bnpl-payment-gateway' ),
							'default'     => 'yes',
							'desc_tip'    => true,
							'description' => __( 'Use Koko sandbox for testing payments', 'paykoko-bnpl-payment-gateway' ),
						),
						'debug_mode'  => array(
							'title'       => __( 'Debug Mode', 'paykoko-bnpl-payment-gateway' ),
							'type'        => 'checkbox',
							'label'       => __( 'Enable Debug Logging', 'paykoko-bnpl-payment-gateway' ),
							'default'     => 'no',
							'desc_tip'    => true,
							'description' => __( 'Write debug info to WooCommerce logs', 'paykoko-bnpl-payment-gateway' ),
						),
					);
				}

				public function admin_options() {
					echo '<h3>' . esc_html__( 'Paykoko (Koko BNPL)', 'paykoko-bnpl-payment-gateway' ) . '</h3>';
					echo '<p>' . esc_html__( 'WooCommerce Payment Plugin of Koko BNPL Payment Gateway.', 'paykoko-bnpl-payment-gateway' ) . '</p>';
					echo '<table class="form-table">';
					$this->generate_settings_html();
					echo '</table>';
				}

				public function payment_fields() {
					if ( $this->description ) {
						echo wp_kses_post( wpautop( wptexturize( $this->description ) ) );
					}
				}

				public function is_available() {
					if ( ! parent::is_available() ) {
						return false;
					}
					if ( empty( $this->merchant_id ) || empty( $this->api_key ) ) {
						return false;
					}
					if ( empty( $this->public_key ) || empty( $this->private_key ) ) {
						return false;
					}
					return true;
				}

				public function process_payment( $order_id ) {
					darazbnpl_log( '==== DarazBNPL: process_payment() START for order ' . $order_id . ' ====' );
					$order = wc_get_order( $order_id );
					if ( ! $order ) {
						darazbnpl_log( 'DarazBNPL: process_payment() — Invalid order ID ' . $order_id );
						wc_add_notice( __( 'Order not found. Please try again.', 'paykoko-bnpl-payment-gateway' ), 'error' );
						return array( 'result' => 'failure' );
					}
					$redirect = $order->get_checkout_payment_url( true );
					darazbnpl_log( 'DarazBNPL: process_payment() — Redirecting to receipt page: ' . $redirect );
					return array(
						'result'   => 'success',
						'redirect' => $redirect,
					);
				}

				public function receipt_page( $order_id ) {
					darazbnpl_log( '==== DarazBNPL: receipt_page() START for order ' . $order_id . ' ====' );
					// Output is built with esc_attr/esc_url inside generate_darazbnpl_form().
					// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					echo $this->generate_darazbnpl_form( $order_id );
				}

				public function generate_darazbnpl_form( $order_id ) {
					darazbnpl_log( '==== DarazBNPL: generate_darazbnpl_form() START for order ' . $order_id . ' ====' );

					$order = wc_get_order( $order_id );
					if ( ! $order ) {
						darazbnpl_log( 'DarazBNPL: generate_darazbnpl_form() — Order not found for ID: ' . $order_id );
						return '<p>' . esc_html__( 'Invalid order.', 'paykoko-bnpl-payment-gateway' ) . '</p>';
					}

					$order_details = $order->get_data();

					// ── URLs ──────────────────────────────────────────────────────────
					$response_url = add_query_arg( 'wc-api', get_class( $this ), home_url( '/' ) );
					$redirect_url = $response_url;
					$cancel_url   = wc_get_cart_url();
					darazbnpl_log( 'DarazBNPL: response_url  = ' . $response_url );
					darazbnpl_log( 'DarazBNPL: redirect_url  = ' . $redirect_url );
					darazbnpl_log( 'DarazBNPL: cancel_url    = ' . $cancel_url );

					// ── Product info ──────────────────────────────────────────────────
					$orders_arr   = $order->get_items();
					$product_name = count( $orders_arr ) > 1
						? count( $orders_arr ) . ' products'
						: '1 Product';
					darazbnpl_log( 'DarazBNPL: product_name  = ' . $product_name );

					// ── API endpoint ──────────────────────────────────────────────────
					$this->liveurl = $this->test_mode
						? 'https://qaapi.paykoko.com/api/merchants/orderCreate'
						: 'https://prodapi.paykoko.com/api/merchants/orderCreate';
					darazbnpl_log( 'DarazBNPL: test_mode     = ' . ( $this->test_mode ? 'YES (sandbox)' : 'NO (production)' ) );
					darazbnpl_log( 'DarazBNPL: API endpoint  = ' . $this->liveurl );

					// ── Order fields ──────────────────────────────────────────────────
					$merchant       = $this->merchant_id;
					$api_key        = $this->api_key;
					$amount         = number_format( (float) $order->get_total(), 2, '.', '' );
					$currency       = get_woocommerce_currency();
					$plugin_name    = 'woocommerce';
					$plugin_version = defined( 'WC_VERSION' ) ? WC_VERSION : '1.0';
					$reference      = $merchant . wp_rand( 100000, 999999 ) . '-' . $order->get_order_number();
					$first_name     = sanitize_text_field( $order_details['billing']['first_name'] );
					$last_name      = sanitize_text_field( $order_details['billing']['last_name'] );
					$email          = sanitize_email( $order_details['billing']['email'] );
					$mobile         = sanitize_text_field( $order->get_billing_phone() );

					darazbnpl_log( 'DarazBNPL: merchant_id   = ' . $merchant );
					darazbnpl_log( 'DarazBNPL: api_key       = ' . substr( $api_key, 0, 6 ) . '...' ); // partial for security
					darazbnpl_log( 'DarazBNPL: amount        = ' . $amount );
					darazbnpl_log( 'DarazBNPL: currency      = ' . $currency );
					darazbnpl_log( 'DarazBNPL: plugin_name   = ' . $plugin_name );
					darazbnpl_log( 'DarazBNPL: plugin_version= ' . $plugin_version );
					darazbnpl_log( 'DarazBNPL: reference     = ' . $reference );
					darazbnpl_log( 'DarazBNPL: order_id      = ' . $order_id );
					darazbnpl_log( 'DarazBNPL: first_name    = ' . $first_name );
					darazbnpl_log( 'DarazBNPL: last_name     = ' . $last_name );
					darazbnpl_log( 'DarazBNPL: email         = ' . $email );
					darazbnpl_log( 'DarazBNPL: mobile        = ' . $mobile );

					$order->update_meta_data( '_darazbnpl_reference', $reference );
					$order->save();

					// ── Data string (signing order must match Koko spec exactly) ──────
					$data_string =
						$merchant .
						$amount .
						$currency .
						$plugin_name .
						$plugin_version .
						$redirect_url .
						$cancel_url .
						$order_id .
						$reference .
						$first_name .
						$last_name .
						$email .
						$product_name .
						$api_key .
						$response_url;

					darazbnpl_log( 'DarazBNPL: data_string (for signing) = ' . $data_string );

					// ── Private key loading ───────────────────────────────────────────
					$normalized_private_key = trim( str_replace( array( "\r\n", "\r" ), "\n", $this->private_key ) );
					$private_key_first_line = strtok( $normalized_private_key, "\n" );
					darazbnpl_log( 'DarazBNPL: private_key first line    = ' . $private_key_first_line );
					darazbnpl_log( 'DarazBNPL: private_key total length  = ' . strlen( $normalized_private_key ) . ' chars' );

					$pkeyid = openssl_get_privatekey( $normalized_private_key );
					if ( ! $pkeyid ) {
						darazbnpl_log( 'DarazBNPL: FAILED to load private key. OpenSSL error: ' . openssl_error_string() );
						return '<p>' . esc_html__( 'Payment configuration error. Please contact support.', 'paykoko-bnpl-payment-gateway' ) . '</p>';
					}
					darazbnpl_log( 'DarazBNPL: private key loaded successfully' );

					// ── Signing ───────────────────────────────────────────────────────
					if ( ! openssl_sign( $data_string, $signature, $pkeyid, OPENSSL_ALGO_SHA256 ) ) {
						darazbnpl_log( 'DarazBNPL: openssl_sign FAILED. OpenSSL error: ' . openssl_error_string() );
						return '<p>' . esc_html__( 'Payment signing error. Please contact support.', 'paykoko-bnpl-payment-gateway' ) . '</p>';
					}

					$signature_encoded = base64_encode( $signature ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
					darazbnpl_log( 'DarazBNPL: signature (base64, first 40 chars) = ' . substr( $signature_encoded, 0, 40 ) . '...' );
					darazbnpl_log( 'DarazBNPL: signature total length = ' . strlen( $signature_encoded ) . ' chars' );

					// ── Final payload summary ─────────────────────────────────────────
					darazbnpl_log( 'DarazBNPL: ---- FULL PAYLOAD BEING SENT TO KOKO ----' );
					darazbnpl_log( 'DarazBNPL: _mId           = ' . $merchant );
					darazbnpl_log( 'DarazBNPL: _returnUrl     = ' . $redirect_url );
					darazbnpl_log( 'DarazBNPL: _responseUrl   = ' . $response_url );
					darazbnpl_log( 'DarazBNPL: _cancelUrl     = ' . $cancel_url );
					darazbnpl_log( 'DarazBNPL: _currency      = ' . $currency );
					darazbnpl_log( 'DarazBNPL: _amount        = ' . $amount );
					darazbnpl_log( 'DarazBNPL: _reference     = ' . $reference );
					darazbnpl_log( 'DarazBNPL: _pluginName    = ' . $plugin_name );
					darazbnpl_log( 'DarazBNPL: _pluginVersion = ' . $plugin_version );
					darazbnpl_log( 'DarazBNPL: _orderId       = ' . $order_id );
					darazbnpl_log( 'DarazBNPL: _firstName     = ' . $first_name );
					darazbnpl_log( 'DarazBNPL: _lastName      = ' . $last_name );
					darazbnpl_log( 'DarazBNPL: _email         = ' . $email );
					darazbnpl_log( 'DarazBNPL: _description   = ' . $product_name );
					darazbnpl_log( 'DarazBNPL: _mobileNo      = ' . $mobile );
					darazbnpl_log( 'DarazBNPL: ---- END PAYLOAD ----' );

					$darazbnpl_args = array(
						'_mId'           => $merchant,
						'api_key'        => $api_key,
						'_returnUrl'     => $redirect_url,
						'_responseUrl'   => $response_url,
						'_cancelUrl'     => $cancel_url,
						'_currency'      => $currency,
						'_amount'        => $amount,
						'_reference'     => $reference,
						'_pluginName'    => $plugin_name,
						'_pluginVersion' => $plugin_version,
						'_orderId'       => $order_id,
						'_firstName'     => $first_name,
						'_lastName'      => $last_name,
						'_email'         => $email,
						'_description'   => $product_name,
						'_mobileNo'      => $mobile,
						'dataString'     => $data_string,
						'signature'      => $signature_encoded,
					);

					$url_fields = array( '_returnUrl', '_responseUrl', '_cancelUrl' );
					$inputs     = array();
					foreach ( $darazbnpl_args as $key => $value ) {
						if ( in_array( $key, $url_fields, true ) ) {
							$inputs[] = "<input type='hidden' name='" . esc_attr( $key ) . "' value='" . esc_url( $value ) . "'/>";
						} else {
							$inputs[] = "<input type='hidden' name='" . esc_attr( $key ) . "' value='" . esc_attr( $value ) . "'/>";
						}
					}

					wp_register_script( 'darazbnpl-autosubmit', '', array(), '3.0.4', true );
					wp_enqueue_script( 'darazbnpl-autosubmit' );
					wp_add_inline_script(
						'darazbnpl-autosubmit',
						'document.addEventListener("DOMContentLoaded", function() { var form = document.getElementById("darazbnpl_payment_form"); if (form) { form.submit(); } });'
					);

					darazbnpl_log( 'DarazBNPL: Form HTML built — submitting to Koko now.' );

					return '
					<form action="' . esc_url( $this->liveurl ) . '" method="post" id="darazbnpl_payment_form">
						' . implode( '', $inputs ) . '
						<input type="submit" class="button-alt" id="submit_darazbnpl_payment_form"
							value="' . esc_attr__( 'Pay via Koko', 'paykoko-bnpl-payment-gateway' ) . '" />
						<a class="button cancel" href="' . esc_url( $order->get_cancel_order_url() ) . '">
							' . esc_html__( 'Cancel order &amp; restore cart', 'paykoko-bnpl-payment-gateway' ) . '
						</a>
					</form>';
				}

				public function check_darazbnpl_response() {
					try {

						$raw_body = file_get_contents( 'php://input' );

						darazbnpl_log( '==== DarazBNPL: check_darazbnpl_response() START ====' );
						darazbnpl_log( 'DarazBNPL: METHOD       = ' . sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ?? '' ) ) );
						darazbnpl_log( 'DarazBNPL: CONTENT_TYPE = ' . sanitize_text_field( wp_unslash( $_SERVER['CONTENT_TYPE'] ?? '' ) ) );
						darazbnpl_log( 'DarazBNPL: raw_body     = ' . $raw_body );

						if ( ! empty( $raw_body ) ) {
							$content_type = sanitize_text_field( wp_unslash( $_SERVER['CONTENT_TYPE'] ?? '' ) );
							if ( stripos( $content_type, 'application/json' ) !== false ) {
								$json_data = json_decode( $raw_body, true );
								if ( is_array( $json_data ) ) {
									foreach ( $json_data as $k => $v ) {
										$_REQUEST[ sanitize_key( $k ) ] = sanitize_text_field( wp_unslash( (string) $v ) );
										$_POST[ sanitize_key( $k ) ]    = sanitize_text_field( wp_unslash( (string) $v ) );
									}
									darazbnpl_log( 'DarazBNPL: Parsed JSON body: ' . wp_json_encode( $json_data ) );
								}
							} elseif ( empty( $_POST ) ) {
								parse_str( $raw_body, $parsed );
								foreach ( $parsed as $k => $v ) {
									$_REQUEST[ sanitize_key( $k ) ] = sanitize_text_field( wp_unslash( (string) $v ) );
									$_POST[ sanitize_key( $k ) ]    = sanitize_text_field( wp_unslash( (string) $v ) );
								}
								darazbnpl_log( 'DarazBNPL: Parsed form-encoded body: ' . wp_json_encode( $parsed ) );
							}
						}

						$is_server_post = strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ?? '' ) ) ) === 'POST';

						$order_id_raw = isset( $_REQUEST['orderId'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['orderId'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Payment gateway server callback, nonce not applicable.
						$trn_id_raw   = isset( $_REQUEST['trnId'] )   ? sanitize_text_field( wp_unslash( $_REQUEST['trnId'] ) )   : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Payment gateway server callback, nonce not applicable.
						$status_raw   = isset( $_REQUEST['status'] )  ? sanitize_text_field( wp_unslash( $_REQUEST['status'] ) )  : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Payment gateway server callback, nonce not applicable.

						darazbnpl_log( 'DarazBNPL: orderId      = ' . $order_id_raw );
						darazbnpl_log( 'DarazBNPL: trnId        = ' . $trn_id_raw );
						darazbnpl_log( 'DarazBNPL: status       = ' . $status_raw );
						darazbnpl_log( 'DarazBNPL: is_server_post = ' . ( $is_server_post ? 'YES' : 'NO' ) );

						$order_id     = sanitize_text_field( $order_id_raw );
						$status_upper = strtoupper( sanitize_text_field( $status_raw ) );

						if ( empty( $order_id ) ) {
							darazbnpl_log( 'DarazBNPL: Empty orderId in callback — aborting.' );
							if ( $is_server_post ) {
								http_response_code( 200 );
								echo 'OK';
								exit();
							}
							wp_safe_redirect( wc_get_cart_url() );
							exit();
						}

						$order = wc_get_order( $order_id );
						if ( ! $order ) {
							darazbnpl_log( 'DarazBNPL: Order not found for ID: ' . $order_id );
							if ( $is_server_post ) {
								http_response_code( 200 );
								echo 'OK';
								exit();
							}
							wp_safe_redirect( wc_get_cart_url() );
							exit();
						}

						if ( in_array( $status_upper, array( 'SUCCESS', 'APPROVED', 'COMPLETED' ), true ) ) {
							$normalized_status = 'SUCCESS';
						} elseif ( in_array( $status_upper, array( 'CANCELLED', 'CANCELED' ), true ) ) {
							$normalized_status = 'CANCELLED';
						} else {
							$normalized_status = 'FAILED';
						}
						darazbnpl_log( 'DarazBNPL: normalized_status = ' . $normalized_status );

						if ( ! $is_server_post ) {
							$db_status = $order->get_status();
							darazbnpl_log( 'DarazBNPL: Browser redirect — current order status: ' . $db_status );

							if ( in_array( $db_status, array( 'processing', 'completed' ), true ) ) {
								darazbnpl_log( 'DarazBNPL: Order already completed — redirecting to thank you page.' );
								wp_safe_redirect( $order->get_checkout_order_received_url() );
							} elseif ( in_array( $normalized_status, array( 'CANCELLED', 'FAILED' ), true ) ) {
								darazbnpl_log( 'DarazBNPL: Browser redirect status is CANCELLED/FAILED — redirecting to cart.' );
								wp_safe_redirect( wc_get_cart_url() . '?success=false' );
							} else {
								darazbnpl_log( 'DarazBNPL: Browser redirect — calling orderView API to verify.' );
								$verified = $this->verify_via_orderview( $order_id );
								darazbnpl_log( 'DarazBNPL: orderView verified = ' . ( $verified ? 'YES' : 'NO' ) );

								if ( $verified ) {
									if ( in_array( $order->get_status(), array( 'cancelled', 'failed' ), true ) ) {
										$order->update_status( 'pending', 'Koko orderView confirmed — reopening.' );
										$order->save();
									}
									$order->payment_complete( sanitize_text_field( $trn_id_raw ) );
									$order->save();
									if ( ! in_array( $order->get_status(), array( 'processing', 'completed' ), true ) ) {
										$order->update_status( 'processing', 'Koko orderView confirmed — forced.' );
										$order->save();
									}
									$order->add_order_note( sprintf(
										'Koko payment confirmed via orderView API. Transaction ID: %s',
										sanitize_text_field( $trn_id_raw )
									) );
									if ( WC()->cart ) {
										WC()->cart->empty_cart();
									}
									wp_safe_redirect( $order->get_checkout_order_received_url() );
								} else {
									darazbnpl_log( 'DarazBNPL: orderView not verified — redirecting to thank you page anyway.' );
									wp_safe_redirect( $order->get_checkout_order_received_url() );
								}
							}
							exit();
						}

						if ( ! isset( $_REQUEST['signature'] ) ) {
							darazbnpl_log( 'DarazBNPL: SECURITY — Server POST missing signature. Rejecting.' );
							$order->add_order_note( 'Koko server POST received with no signature. Rejected.' );
							http_response_code( 200 );
							echo 'OK';
							exit();
						}

						$sig_raw     = isset( $_REQUEST['signature'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['signature'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Payment gateway server callback, nonce not applicable.
						$sig_decoded = base64_decode( $sig_raw, true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
						darazbnpl_log( 'DarazBNPL: signature received (first 40) = ' . substr( $sig_raw, 0, 40 ) . '...' );

						if ( false === $sig_decoded ) {
							darazbnpl_log( 'DarazBNPL: SECURITY — base64_decode of signature failed.' );
							http_response_code( 200 );
							echo 'OK';
							exit();
						}

						$verify_data_string  = $order_id_raw . $trn_id_raw . $status_raw;
						darazbnpl_log( 'DarazBNPL: verify_data_string = ' . $verify_data_string );

						$normalized_pub_key  = trim( str_replace( array( "\r\n", "\r" ), "\n", $this->public_key ) );
						$pub_key_first_line  = strtok( $normalized_pub_key, "\n" );
						darazbnpl_log( 'DarazBNPL: public_key first line = ' . $pub_key_first_line );
						$pub_keyid = openssl_pkey_get_public( $normalized_pub_key );

						if ( ! $pub_keyid ) {
							darazbnpl_log( 'DarazBNPL: SECURITY — Could not load public key. OpenSSL error: ' . openssl_error_string() );
							$order->add_order_note( 'Koko server POST rejected: could not load public key.' );
							http_response_code( 200 );
							echo 'OK';
							exit();
						}

						$verify_result = openssl_verify( $verify_data_string, $sig_decoded, $pub_keyid, OPENSSL_ALGO_SHA256 );
						darazbnpl_log( 'DarazBNPL: openssl_verify result = ' . $verify_result . ' (1=valid, 0=invalid, -1=error)' );

						if ( 1 !== $verify_result ) {
							darazbnpl_log( 'DarazBNPL: SECURITY — Signature verification FAILED (result=' . $verify_result . ')' );
							$order->add_order_note( 'Koko server POST REJECTED — invalid signature.' );
							http_response_code( 200 );
							echo 'OK';
							exit();
						}

						darazbnpl_log( 'DarazBNPL: Signature verified OK — processing order status update.' );

						$current_status = $order->get_status();
						darazbnpl_log( 'DarazBNPL: Current order status = ' . $current_status );

						if ( in_array( $current_status, array( 'processing', 'completed' ), true ) ) {
							darazbnpl_log( 'DarazBNPL: Order already processing/completed — skipping update.' );
							http_response_code( 200 );
							echo 'OK';
							exit();
						}

						if ( 'SUCCESS' === $normalized_status ) {
							if ( in_array( $current_status, array( 'cancelled', 'failed', 'refunded' ), true ) ) {
								$order->update_status( 'pending', 'Koko signed callback received — reopening order.' );
								$order->save();
							}
							$order->payment_complete( sanitize_text_field( $trn_id_raw ) );
							$order->save();
							if ( ! in_array( $order->get_status(), array( 'processing', 'completed' ), true ) ) {
								$order->update_status( 'processing', 'Koko payment confirmed — forced.' );
								$order->save();
							}
							$order->add_order_note( sprintf(
								'Koko payment confirmed. Signature verified. Transaction ID: %s',
								sanitize_text_field( $trn_id_raw )
							) );
							if ( WC()->cart ) {
								WC()->cart->empty_cart();
							}
							darazbnpl_log( 'DarazBNPL: Order marked as processing. TrnId: ' . $trn_id_raw );

						} elseif ( 'CANCELLED' === $normalized_status ) {
							$order->update_status( 'cancelled', 'Koko payment cancelled by customer.' );
							$order->add_order_note( 'Koko signed callback: payment cancelled by customer.' );
							darazbnpl_log( 'DarazBNPL: Order marked as cancelled.' );

						} else {
							$order->update_status( 'failed', 'Koko payment failed.' );
							$order->add_order_note( sprintf(
								'Koko signed callback: payment failed. Status: %s. TrnId: %s',
								$status_upper,
								sanitize_text_field( $trn_id_raw )
							) );
							darazbnpl_log( 'DarazBNPL: Order marked as failed. Status was: ' . $status_upper );
						}

						http_response_code( 200 );
						echo 'OK';
						exit();

					} catch ( Exception $e ) {
						darazbnpl_log( 'DarazBNPL: Exception: ' . $e->getMessage() . ' on line ' . $e->getLine() );
						if ( isset( $order ) && $order ) {
							$order->add_order_note( 'DarazBNPL exception: ' . $e->getMessage() . ' on line ' . $e->getLine() );
						}
						if ( isset( $is_server_post ) && $is_server_post ) {
							http_response_code( 200 );
							echo 'OK';
							exit();
						}
						wp_safe_redirect( wc_get_cart_url() );
						exit();

					} catch ( Error $e ) {
						darazbnpl_log( 'DarazBNPL: PHP Error: ' . $e->getMessage() . ' on line ' . $e->getLine() );
						if ( isset( $order ) && $order ) {
							$order->add_order_note( 'DarazBNPL PHP error: ' . $e->getMessage() . ' on line ' . $e->getLine() );
						}
						if ( isset( $is_server_post ) && $is_server_post ) {
							http_response_code( 200 );
							echo 'OK';
							exit();
						}
						wp_safe_redirect( wc_get_cart_url() );
						exit();
					}
				}

				private function verify_via_orderview( $order_id ) {
					darazbnpl_log( '==== DarazBNPL: verify_via_orderview() START for order ' . $order_id . ' ====' );

					$api_url = $this->test_mode
						? 'https://qaapi.paykoko.com/api/merchants/orderView'
						: 'https://prodapi.paykoko.com/api/merchants/orderView';

					$merchant       = $this->merchant_id;
					$api_key        = $this->api_key;
					$plugin_name    = 'woocommerce';
					$plugin_version = defined( 'WC_VERSION' ) ? WC_VERSION : '1.0';

					$data_string = $merchant . $plugin_name . $plugin_version . $order_id . $api_key;
					darazbnpl_log( 'DarazBNPL: orderView data_string = ' . $data_string );

					$normalized_priv_key = trim( str_replace( array( "\r\n", "\r" ), "\n", $this->private_key ) );
					$pkeyid              = openssl_get_privatekey( $normalized_priv_key );

					if ( ! $pkeyid ) {
						darazbnpl_log( 'DarazBNPL: orderView — failed to load private key. OpenSSL: ' . openssl_error_string() );
						return false;
					}

					if ( ! openssl_sign( $data_string, $signature, $pkeyid, OPENSSL_ALGO_SHA256 ) ) {
						darazbnpl_log( 'DarazBNPL: orderView — openssl_sign failed. OpenSSL: ' . openssl_error_string() );
						return false;
					}

					$sig_encoded = base64_encode( $signature ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
					darazbnpl_log( 'DarazBNPL: orderView — signature (first 40) = ' . substr( $sig_encoded, 0, 40 ) . '...' );

					$response = wp_remote_post( $api_url, array(
						'timeout' => 15,
						'body'    => array(
							'_mId'           => $merchant,
							'api_key'        => $api_key,
							'_orderId'       => $order_id,
							'_pluginName'    => $plugin_name,
							'_pluginVersion' => $plugin_version,
							'signature'      => $sig_encoded,
						),
					) );

					if ( is_wp_error( $response ) ) {
						darazbnpl_log( 'DarazBNPL: orderView — HTTP error: ' . $response->get_error_message() );
						return false;
					}

					$body = wp_remote_retrieve_body( $response );
					darazbnpl_log( 'DarazBNPL: orderView — API response body: ' . $body );

					$data = json_decode( $body, true );

					if ( ! isset( $data['content']['status'] ) ) {
						darazbnpl_log( 'DarazBNPL: orderView — No status in response.' );
						return false;
					}

					if ( isset( $data['content']['orderId'] ) &&
						(string) $data['content']['orderId'] !== (string) $order_id ) {
						darazbnpl_log( 'DarazBNPL: orderView — order ID mismatch. Expected: ' . $order_id . ' Got: ' . $data['content']['orderId'] );
						return false;
					}

					$koko_status = strtoupper( $data['content']['status'] );
					darazbnpl_log( 'DarazBNPL: orderView — koko_status = ' . $koko_status );
					return in_array( $koko_status, array( 'SUCCESS', 'APPROVED', 'COMPLETED' ), true );
				}

			} // end class Darazbnpl_WC

			function darazbnpl_add_wc_gateway( $methods ) {
				$methods[] = 'Darazbnpl_WC';
				return $methods;
			}
			add_filter( 'woocommerce_payment_gateways', 'darazbnpl_add_wc_gateway' );

		}
	}, 5 );
}

if ( ! function_exists( 'darazbnpl_add_action_plugin' ) ) :
	function darazbnpl_add_action_plugin( $actions, $plugin_file ) {
		static $plugin;
		if ( ! isset( $plugin ) ) {
			$plugin = plugin_basename( __FILE__ );
		}
		if ( $plugin === $plugin_file ) {
			$settings = array(
				'settings' => '<a href="' . esc_url( admin_url( 'admin.php?page=wc-settings&tab=checkout&section=darazbnpl' ) ) . '">'
					. esc_html__( 'Settings', 'paykoko-bnpl-payment-gateway' ) . '</a>',
			);
			$actions = array_merge( $settings, $actions );
		}
		return $actions;
	}
endif;
add_filter( 'plugin_action_links', 'darazbnpl_add_action_plugin', 10, 2 );

if ( ! function_exists( 'price_below_text_func' ) ) {
	include_once __DIR__ . '/product_display.php';
}

add_action( 'plugins_loaded', function () {
	if ( class_exists( 'Automattic\WooCommerce\Blocks\Payments\PaymentMethodRegistry' ) ) {
		add_action(
			'woocommerce_blocks_payment_method_type_registration',
			function ( \Automattic\WooCommerce\Blocks\Payments\PaymentMethodRegistry $registry ) {
				require_once plugin_dir_path( __FILE__ ) . 'includes/class-darazbnpl-blocks-payment-method.php';
				if ( class_exists( '\Automattic\WooCommerce\Blocks\Payments\DarazBnpl_Blocks_Payment_Method' ) ) {
					$registry->register( new \Automattic\WooCommerce\Blocks\Payments\DarazBnpl_Blocks_Payment_Method() );
				}
			}
		);
	}
} );

add_action( 'init', function () {
	if ( function_exists( 'register_block_type' ) ) {
		wp_register_script(
			'darazbnpl-blocks',
			plugins_url( 'assets/js/darazbnpl-blocks.js', __FILE__ ),
			array( 'wp-element', 'wp-i18n', 'wc-blocks-registry' ),
			'1.0.3',
			true
		);
		$darazbnpl_settings = get_option( 'woocommerce_darazbnpl_settings', array() );
		wp_localize_script( 'darazbnpl-blocks', 'darazbnplData', array(
			'pluginUrl'   => plugins_url( '', __FILE__ ) . '/',
			'logoUrl'     => plugins_url( 'assets/img/daraz-koko.png', __FILE__ ),
			'isAvailable' => true,
			'title'       => isset( $darazbnpl_settings['title'] ) ? $darazbnpl_settings['title'] : 'KokoBNPL',
			'description' => isset( $darazbnpl_settings['description'] ) ? $darazbnpl_settings['description'] : 'Pay in 3 interest-free instalments.',
		) );
	}
} );

add_action( 'wp_enqueue_scripts', function () {
	if ( is_checkout() && wp_script_is( 'darazbnpl-blocks', 'registered' ) ) {
		wp_enqueue_script( 'darazbnpl-blocks' );
	}
} );

if ( ! function_exists( 'darazbnpl_log' ) ) :
	function darazbnpl_log( $message ) {
		$settings      = get_option( 'woocommerce_darazbnpl_settings', array() );
		$debug_enabled = isset( $settings['debug_mode'] ) ? $settings['debug_mode'] : 'no';

		if ( 'yes' === $debug_enabled ) {
			if ( function_exists( 'wc_get_logger' ) ) {
				wc_get_logger()->debug( $message, array( 'source' => 'darazbnpl' ) );
			} else {
				error_log( $message ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			}
		}
	}
endif;