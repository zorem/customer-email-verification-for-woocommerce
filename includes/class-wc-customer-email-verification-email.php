<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WC_Customer_Email_Verification_Email {				
	
	public $is_user_already_verified = false;
	public $is_new_user_email_sent = false;
	private $user_id;
	public $my_account;
	public $user_login;
	public $email_id;
	public $user_email;
	public $is_user_created;
	/**
	 * Initialize the main plugin function
	*/
	public function __construct() {		

		$this->my_account = get_option( 'woocommerce_myaccount_page_id' );

		if ( '' === $this->my_account ) {
			$this->my_account = get_option( 'page_on_front' );
		}
	}
	
	/**
	 * Instance of this class.
	 *
	 * @var object Class Instance
	 */
	private static $instance;
	
	/**
	 * Get the class instance
	 *
	 * @return WC_Advanced_Shipment_Tracking_Admin
	*/
	public static function get_instance() {

		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}
	
	/*
	* init from parent mail class
	*/
	public function init() {				

		add_shortcode( 'customer_email_verification_code', array( $this, 'customer_email_verification_code' ) );
		add_action( 'woocommerce_created_customer_notification', array( $this, 'new_user_registration_from_registration_form' ), 10, 3 );
		add_action( 'wp', array( $this, 'authenticate_user_by_email' ) );
		add_filter( 'woocommerce_registration_redirect', array( $this, 'redirect_user_after_registration' ) );	
		add_filter( 'wcalr_register_user_successful', array( $this, 'wcalr_register_user_successful_fun' ) );	
		add_action( 'wp', array( $this, 'show_cev_notification_message_after_register' ) );
		add_action( 'wp', array( $this, 'cev_resend_verification_email' ) );		
		add_action( 'wp_ajax_nopriv_cev_verify_user_email_with_pin', array( $this, 'cev_verify_user_email_with_pin_fun') );
		add_action( 'wp_ajax_cev_verify_user_email_with_pin', array( $this, 'cev_verify_user_email_with_pin_fun') );
		add_action( 'user_register', array( $this, 'cev_verify_user_email_on_registration_checkout'), 10, 1 );		
		add_action( 'password_reset', array( $this, 'cev_verify_user_password_reset_to_verify'), 10, 2 );
		// add the action 
	}

	/**
	 * This function is executed when a new user is made from the woocommerce registration form in the myaccount page.
	 * Its hooked into 'woocommerce_registration_auth_new_customer' filter.
	 *
	 * @param $customer
	 * @param $user_id
	 *
	 * @return mixed
	 */
	 
	public function new_user_registration_from_registration_form( $user_id, $new_customer_data = array(), $password_generated = false ) {
		$this->new_user_registration( $user_id );
	}
	
	public function cev_verify_user_email_on_registration_checkout( $user_id ) {
		
		// These reads are the nonce lookup itself, verified on the next line.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.NonceVerification.Recommended
		$woocommerce_process_checkout_nonce = isset( $_REQUEST['woocommerce-process-checkout-nonce'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['woocommerce-process-checkout-nonce'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.NonceVerification.Recommended
		$cev_wpnonce = isset( $_REQUEST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['_wpnonce'] ) ) : '';

		// Checkout create-account flag; the nonce guarding it is checked below.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.NonceVerification.Recommended
		$cev_createaccount = isset( $_POST['createaccount'] ) ? sanitize_text_field( wp_unslash( $_POST['createaccount'] ) ) : '';
		
		$nonce_value = wc_get_var( $woocommerce_process_checkout_nonce, wc_get_var( $cev_wpnonce, '' ) );
		
		if ( wp_verify_nonce( $nonce_value, 'woocommerce-process_checkout' ) ) {		
			if ( '1' === $cev_createaccount ) {
				update_user_meta( $user_id, 'customer_email_verified', 'false' );
			}
		}
	}
	
	/*	
	 *
	 * reset password user verify user auto verify
	 */	
	public function cev_verify_user_password_reset_to_verify( $user, $new_pass ) {	
		update_user_meta( $user->ID, 'customer_email_verified', 'true' );
	}
	
	/*
	 * This function gets executed from different places when ever a new user is registered or resend verifcation email is sent.
	 */
	public function new_user_registration( $user_id ) {
		
		$user_role = get_userdata( $user_id );
		
		update_user_meta( (int) $user_id, 'customer_email_verified', 'false' );
		$cev_enable_email_verification = get_option( 'cev_enable_email_verification', 1 );

		if ( ! woo_customer_email_verification()->is_admin_user( $user_id ) && ! woo_customer_email_verification()->is_verification_skip_for_user( $user_id ) && 1 == $cev_enable_email_verification ) {
			
			$current_user = get_user_by( 'id', $user_id );
			$this->user_id                         = $current_user->ID;
			$this->email_id                        = $current_user->user_email;
			$this->user_login                      = $current_user->user_login;
			$this->user_email                      = $current_user->user_email;
			WC_customer_email_verification_email_Common()->wuev_user_id  = $current_user->ID;
			WC_customer_email_verification_email_Common()->wuev_myaccount_page_id = $this->my_account;
			$this->is_user_created                 = true;		
			$is_secret_code_present                = get_user_meta( $this->user_id, 'customer_email_verification_code', true );
	
			if ( '' === $is_secret_code_present ) {
				$secret_code = wp_generate_password( 32, false, false );
				update_user_meta( $user_id, 'customer_email_verification_code', $secret_code );
			}

			$expire_time = get_option( 'cev_verification_code_expiration', 'never' );

			if ( empty( $expire_time ) ) {
				$expire_time = 'never';
			}

			$verification_data = array(
				'pin' => '',
				'startdate' => time(),
				'enddate' => time() + ( int ) $expire_time,
			);
	
			update_user_meta( $user_id, 'cev_email_verification_pin', $verification_data );
			$this->is_new_user_email_sent = true;
		} else {
			update_user_meta( (int) $user_id, 'customer_email_verified', 'false' );
		}
	}
	/**
	 * This function generates the verification link from the shortocde [customer_email_verification_code] and returns the link.	 
	 */
	public function customer_email_verification_code() {
		$secret      = get_user_meta( $this->user_id, 'customer_email_verification_code', true );
		$create_link = $secret . '@' . $this->user_id;
		$hyperlink   = add_query_arg( array(
			// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- URL-safe encoding of the verification token, not obfuscation.
			'cusomer_email_verify' => base64_encode( $create_link ),
		), get_the_permalink( $this->my_account ) );		
		$link  = '<a href="' . $hyperlink . '">' . __( 'Email verification link', 'customer-email-verification-for-woocommerce' ) . '</a>';

		return $link;
	}
	
	/*
	 * This function verifies the user when the user clicks on the verification link in its email.
	 * If automatic login setting is enabled in plugin setting screen, then the user is forced loggedin.
	 */
	public function authenticate_user_by_email() {
		
		// Public verification link, not a form post: the token is validated against
		// stored user meta below, so there is no nonce to check.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.NonceVerification.Recommended
		$cev_email_verify = isset( $_GET['cusomer_email_verify'] ) ? sanitize_text_field( wp_unslash( $_GET['cusomer_email_verify'] ) ) : '';

		if ( '' !== $cev_email_verify ) {
			// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- Decoding our own verification token; validated against stored user meta below.
			$user_meta = explode( '@', base64_decode( $cev_email_verify ) );
			if ( 'true' === get_user_meta( (int) $user_meta[1], 'customer_email_verified', true ) ) {
				$this->is_user_already_verified = true;
			}

			$verified_code = get_user_meta( (int) $user_meta[1], 'customer_email_verification_code', true );
			
			if ( ! empty( $verified_code ) && isset( $user_meta[1] ) && hash_equals( (string) $verified_code, (string) $user_meta[0] ) ) {
				
				// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Established public filter of this plugin; renaming breaks existing integrations.
				$cev_email_link_expired = apply_filters( 'cev_email_link_expired', false, (int) $user_meta[1] );
				
				if ( $cev_email_link_expired ) {
					$verification_failed_message = get_option( 'cev_verification_success_message', __( 'Your email verification link is expired.', 'customer-email-verification-for-woocommerce' ) );
					wc_add_notice( $verification_failed_message, 'notice' );
				} else {
					WC_customer_email_verification_email_Common()->wuev_user_id = (int) $user_meta[1];
					$allow_automatic_login = 1;
					update_user_meta( (int) $user_meta[1], 'customer_email_verified', 'true' );
					update_user_meta( (int) $user_meta[1], 'cev_user_resend_times', 0 );					
					$verification_success_message = get_option( 'cev_verification_success_message', __( 'Your email is verified!', 'customer-email-verification-for-woocommerce' ) );
					wc_add_notice( $verification_success_message, 'notice' );	
					// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Established public filter of this plugin; renaming breaks existing integrations.
					do_action('cev_new_email_enable');
				}						
			}
		}
	}
	
	/*
	 * This function is executed just after a new user is made from woocommerce registration form in myaccount page.
	 * Its hooked into 'woocommerce_registration_redirect' filter.
	 * If restrict user setting is enabled from the plugin settings screen, then this function will logs out the user.
	 */
	public function redirect_user_after_registration( $redirect ) {
		if ( true === $this->is_new_user_email_sent  ) {
			$cev_enter_account_after_registration = get_option( 'cev_enter_account_after_registration', 0 );
			if ( 1 == $cev_enter_account_after_registration ) {
				WC()->session->set( 'first_login', 1 );
			}
		}
		return $redirect;
	}
	
	public function wcalr_register_user_successful_fun() {
		if ( true === $this->is_new_user_email_sent  ) {
			$cev_enter_account_after_registration = get_option( 'cev_enter_account_after_registration', 0 );
			if ( 1 == $cev_enter_account_after_registration ) {
				WC()->session->set( 'first_login', 1 );
			}
		}		
	}
	
	public function show_cev_notification_message_after_register() {
		// Notice flags on a link back from registration; they only decide which
		// message to show, so there is no form nonce to verify.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.NonceVerification.Recommended
		$cev_notice_flag = isset( $_GET['cev'] ) ? sanitize_text_field( wp_unslash( $_GET['cev'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.NonceVerification.Recommended
		$cev_resend_token = isset( $_GET['cevsm'] ) ? sanitize_text_field( wp_unslash( $_GET['cevsm'] ) ) : '';

		if ( '' !== $cev_notice_flag ) {
			$registration_message = get_option( 'cev_verification_message', __( 'We sent you a verification email. Check and verify your account.', 'customer-email-verification-for-woocommerce' ) );
			wc_add_notice( $registration_message, 'notice' );
		}
		$cev_resend_user_id = '' !== $cev_resend_token ? WC_customer_email_verification_email_Common()->verify_resend_token( $cev_resend_token ) : 0;
		if ( 0 !== $cev_resend_user_id ) {
			WC_customer_email_verification_email_Common()->wuev_user_id = $cev_resend_user_id;
			if ( false === WC()->session->has_session() ) {
				WC()->session->set_customer_session_cookie( true );
			}
			$message = get_option('cev_resend_verification_email_message', __( 'You need to verify your account before login. {{cev_resend_email_link}}', 'customer-email-verification-for-woocommerce' ));
			$message = WC_customer_email_verification_email_Common()->maybe_parse_merge_tags( $message );
			if ( false === wc_has_notice( $message, 'notice' ) ) {
				wc_add_notice( $message, 'notice' );
			}
		}
	}
	
	/**
	 * This function sends a new verification email to user if the user clicks on 'resend verification email' link.
	 * If the email is already verified then it redirects to my-account page
	 */
	public function cev_resend_verification_email() {
		// Resend link from the verification email, not a form post. The token is an
		// HMAC-signed user id (see verify_resend_token()), which takes the place of a nonce.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.NonceVerification.Recommended
		$cev_resend_limit_token = isset( $_GET['cev_redirect_limit_resend'] ) ? sanitize_text_field( wp_unslash( $_GET['cev_redirect_limit_resend'] ) ) : '';

		if ( '' !== $cev_resend_limit_token ) {

			if ( false === WC()->session->has_session() ) {
				WC()->session->set_customer_session_cookie( true );
			}

			$user_id      = WC_customer_email_verification_email_Common()->verify_resend_token( $cev_resend_limit_token );
			$current_user = 0 !== $user_id ? get_user_by( 'id', $user_id ) : false;

			// Forged, old-format or unknown-user token: one generic message, no state change.
			if ( ! $current_user ) {
				wc_add_notice( __( 'This verification link is invalid. Please log in to request a new verification email.', 'customer-email-verification-for-woocommerce' ), 'error' );
				return;
			}

			$verified = get_user_meta( $user_id, 'customer_email_verified', true );

			if ( 'true' === $verified ) {
				$verified_message = get_option('cev_verified_user_message', __( 'Your email is already verified', 'customer-email-verification-for-woocommerce' ));
				wc_add_notice( $verified_message, 'notice' );
			} else {

				WC_customer_email_verification_email_Common()->wuev_user_id = $user_id;
				WC_customer_email_verification_email_Common()->wuev_myaccount_page_id = $this->my_account;

				// Enforce the "Verification Email Resend Limit" setting.
				if ( WC_customer_email_verification_email_Common()->is_resend_limit_reached( $user_id ) ) {
					$limit_message = get_option( 'cev_resend_limit_message', '' );
					if ( '' === trim( (string) $limit_message ) ) {
						$limit_message = __( 'Too many attempts, please contact us for further assistance.', 'customer-email-verification-for-woocommerce' );
					}
					if ( false === wc_has_notice( $limit_message, 'error' ) ) {
						wc_add_notice( $limit_message, 'error' );
					}
					return;
				}

				$user_resend_times = (int) get_user_meta( $user_id, 'cev_user_resend_times', true );
				update_user_meta( $user_id, 'cev_user_resend_times', $user_resend_times + 1 );

				WC_customer_email_verification_email_Common()->code_mail_sender( $current_user->user_email );
				//$this->new_user_registration( $user_id );
				$message = get_option('cev_resend_verification_email_message', __( 'A new verification link is sent. Check email. {{cev_resend_email_link}}', 'customer-email-verification-for-woocommerce' ));
				$message = WC_customer_email_verification_email_Common()->maybe_parse_merge_tags( $message );
				wc_add_notice( $message, 'notice' );
			}
		}
	}

	public function cev_verify_user_email_with_pin_fun() {
		
		check_admin_referer( 'cev_verify_user_email_with_pin', 'cev_verify_user_email_with_pin' );
		
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Established public filter of this plugin; renaming breaks existing integrations.
		$cev_email_link_expired = apply_filters( 'cev_email_link_expired', false, get_current_user_id() );
				
		if ( $cev_email_link_expired ) {
			$verification_message_expire = get_option( 'cev_verification_success_message', __( 'failed', 'customer-email-verification-for-woocommerce' ) );
			wc_add_notice( $verification_message_expire, 'notice' );
			echo wp_json_encode( array('success' => 'false') );
			die();	
		}
					
		$cev_email_verification_pin = get_user_meta( get_current_user_id(), 'cev_email_verification_pin', true );								
		
		// The PIN is validated against the stored code before it grants anything.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.NonceVerification.Recommended
		$cev_pin = isset( $_POST['cev_pin1'] ) ? sanitize_text_field( wp_unslash( $_POST['cev_pin1'] ) ) : '';
		
		if ( $cev_email_verification_pin['pin'] == $cev_pin ) {
			$my_account = woo_customer_email_verification()->my_account;
			
			$redirect_page_id = get_option('cev_redirect_page_after_varification', $my_account);
			
			update_user_meta( get_current_user_id(), 'customer_email_verified', 'true' );
			update_user_meta( get_current_user_id(), 'cev_user_resend_times', 0 );	
							
			$verification_success_message = get_option( 'cev_verification_success_message', __( 'Your email is verified!', 'customer-email-verification-for-woocommerce' ) );
			wc_add_notice( $verification_success_message, 'notice' );
			
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Established public filter of this plugin; renaming breaks existing integrations.
			do_action('cev_new_email_enable');
				
			echo wp_json_encode( array('success' => 'true','url' => get_permalink($redirect_page_id)) );
			die();
		} else {
			echo wp_json_encode( array('success' => 'false') );
			die();
		}
		exit;
	}    			
}
