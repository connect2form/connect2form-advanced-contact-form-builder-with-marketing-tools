<?php
/**
 * Security Features Handler
 *
 * @package Connect2Form
 * @subpackage Security
 * @since 1.0.0
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

class Connect2Form_Security_Features {

	/**
	 * Initialize security features
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'init_security_features' ) );
		add_action( 'wp_ajax_connect2form_check_ip', array( $this, 'check_ip_status' ) );
		add_action( 'wp_ajax_nopriv_connect2form_check_ip', array( $this, 'check_ip_status' ) );
	}

	/**
	 * Initialize security features based on settings
	 */
	public function init_security_features() {
		$security_settings = get_option( 'connect2form_security_settings', array() );
		
		// Rate limiting
		if ( isset( $security_settings['rate_limiting'] ) && $security_settings['rate_limiting'] > 0 ) {
			add_action( 'connect2form_before_submission', array( $this, 'check_rate_limit' ) );
		}
		
		// IP blocking
		if ( isset( $security_settings['ip_blocking'] ) && ! empty( $security_settings['ip_blocking'] ) ) {
			add_action( 'connect2form_before_submission', array( $this, 'check_blocked_ips' ) );
		}
		
		// Suspicious user agent blocking
		if ( isset( $security_settings['block_suspicious_agents'] ) && $security_settings['block_suspicious_agents'] ) {
			add_action( 'connect2form_before_submission', array( $this, 'check_suspicious_user_agents' ) );
		}
		
		// Akismet integration
		if ( isset( $security_settings['akismet_integration'] ) && $security_settings['akismet_integration'] ) {
			add_action( 'connect2form_before_submission', array( $this, 'check_akismet' ) );
		}
		
		// Custom spam rules
		if ( isset( $security_settings['custom_spam_rules'] ) && ! empty( $security_settings['custom_spam_rules'] ) ) {
			add_action( 'connect2form_before_submission', array( $this, 'check_custom_spam_rules' ) );
		}
	}

	/**
	 * Check rate limiting
	 */
	public function check_rate_limit( $data ) {
		$security_settings = get_option( 'connect2form_security_settings', array() );
		$rate_limit = isset( $security_settings['rate_limiting'] ) ? absint( $security_settings['rate_limiting'] ) : 0;
		
		if ( $rate_limit <= 0 ) {
			return true;
		}
		
		$client_ip = $this->get_client_ip();
		$transient_key = 'connect2form_rate_limit_' . md5( $client_ip );
		
		$submissions = get_transient( $transient_key );
		if ( $submissions === false ) {
			$submissions = 0;
		}
		
		if ( $submissions >= $rate_limit ) {
			wp_send_json_error( 'Rate limit exceeded. Please wait before submitting again.' );
		}
		
		// Increment counter
		set_transient( $transient_key, $submissions + 1, HOUR_IN_SECONDS );
		
		return true;
	}

	/**
	 * Check blocked IPs
	 */
	public function check_blocked_ips( $data ) {
		$security_settings = get_option( 'connect2form_security_settings', array() );
		$blocked_ips = isset( $security_settings['ip_blocking'] ) ? $security_settings['ip_blocking'] : '';
		
		if ( empty( $blocked_ips ) ) {
			return true;
		}
		
		$client_ip = $this->get_client_ip();
		$blocked_list = array_map( 'trim', explode( "\n", $blocked_ips ) );
		
		foreach ( $blocked_list as $blocked_ip ) {
			if ( $this->ip_matches( $client_ip, $blocked_ip ) ) {
				wp_send_json_error( 'Access denied from this IP address.' );
			}
		}
		
		return true;
	}

	/**
	 * Check suspicious user agents
	 */
	public function check_suspicious_user_agents( $data ) {
		$user_agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
		
		$suspicious_patterns = array(
			'bot', 'crawler', 'spider', 'scraper', 'scanner',
			'curl', 'wget', 'python', 'php', 'java',
			'automated', 'script', 'tool', 'harvester'
		);
		
		foreach ( $suspicious_patterns as $pattern ) {
			if ( stripos( $user_agent, $pattern ) !== false ) {
				wp_send_json_error( 'Suspicious user agent detected.' );
			}
		}
		
		return true;
	}

	/**
	 * Check Akismet
	 */
	public function check_akismet( $data ) {
		if ( ! function_exists( 'akismet_http_post' ) ) {
			return true; // Akismet not available
		}
		
		$akismet_key = get_option( 'wordpress_api_key' );
		if ( empty( $akismet_key ) ) {
			return true; // Akismet not configured
		}
		
		// Prepare data for Akismet
		$akismet_data = array(
			'blog' => get_option( 'home' ),
			'user_ip' => $this->get_client_ip(),
			'user_agent' => isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '',
			'referrer' => isset( $_SERVER['HTTP_REFERER'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_REFERER'] ) ) : '',
			'comment_type' => 'contact-form',
			'comment_author' => isset( $data['name'] ) ? $data['name'] : '',
			'comment_author_email' => isset( $data['email'] ) ? $data['email'] : '',
			'comment_content' => isset( $data['message'] ) ? $data['message'] : '',
		);
		
		$response = akismet_http_post( build_query( $akismet_data ), 'comment-check' );
		
		if ( $response[1] === 'true' ) {
			wp_send_json_error( 'Message flagged as spam by Akismet.' );
		}
		
		return true;
	}

	/**
	 * Check custom spam rules
	 */
	public function check_custom_spam_rules( $data ) {
		$security_settings = get_option( 'connect2form_security_settings', array() );
		$custom_rules = isset( $security_settings['custom_spam_rules'] ) ? $security_settings['custom_spam_rules'] : '';
		
		if ( empty( $custom_rules ) ) {
			return true;
		}
		
		$rules = array_map( 'trim', explode( "\n", $custom_rules ) );
		$form_content = implode( ' ', $data );
		
		foreach ( $rules as $rule ) {
			if ( empty( $rule ) || strpos( $rule, '#' ) === 0 ) {
				continue; // Skip empty lines and comments
			}
			
			if ( stripos( $form_content, $rule ) !== false ) {
				wp_send_json_error( 'Message contains prohibited content.' );
			}
		}
		
		return true;
	}

	/**
	 * Get client IP address
	 */
	private function get_client_ip() {
		$ip_keys = array( 'HTTP_CF_CONNECTING_IP', 'HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR' );
		
		foreach ( $ip_keys as $key ) {
			if ( array_key_exists( $key, $_SERVER ) === true ) {
				foreach ( explode( ',', sanitize_text_field( wp_unslash( $_SERVER[$key] ) ) ) as $ip ) {
					$ip = trim( $ip );
					if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) !== false ) {
						return $ip;
					}
				}
			}
		}
		
		return isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0.0.0.0';
	}

	/**
	 * Check if IP matches pattern (supports wildcards)
	 */
	private function ip_matches( $ip, $pattern ) {
		if ( $ip === $pattern ) {
			return true;
		}
		
		// Support wildcards
		$pattern = str_replace( '*', '.*', preg_quote( $pattern, '/' ) );
		return preg_match( '/^' . $pattern . '$/', $ip );
	}

	/**
	 * Check IP status for admin
	 */
	public function check_ip_status() {
		// Check nonce for security
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'connect2form_admin_nonce' ) ) {
			wp_die( 'Security check failed' );
		}
		
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Insufficient permissions' );
		}
		
		$ip = isset( $_POST['ip'] ) ? sanitize_text_field( wp_unslash( $_POST['ip'] ) ) : '';
		$security_settings = get_option( 'connect2form_security_settings', array() );
		$blocked_ips = isset( $security_settings['ip_blocking'] ) ? $security_settings['ip_blocking'] : '';
		
		$is_blocked = false;
		if ( ! empty( $blocked_ips ) ) {
			$blocked_list = array_map( 'trim', explode( "\n", $blocked_ips ) );
			foreach ( $blocked_list as $blocked_ip ) {
				if ( $this->ip_matches( $ip, $blocked_ip ) ) {
					$is_blocked = true;
					break;
				}
			}
		}
		
		wp_send_json_success( array(
			'ip' => $ip,
			'is_blocked' => $is_blocked,
			'status' => $is_blocked ? 'Blocked' : 'Allowed'
		) );
	}
}

// Initialize security features
new Connect2Form_Security_Features();