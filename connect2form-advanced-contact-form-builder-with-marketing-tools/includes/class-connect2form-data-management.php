<?php
/**
 * Data Management Functionality
 *
 * @package Connect2Form
 * @subpackage Data Management
 * @since 1.0.0
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

class Connect2Form_Data_Management {

	/**
	 * Initialize data management functionality
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'schedule_auto_delete' ) );
		add_action( 'connect2form_auto_delete_submissions', array( $this, 'auto_delete_old_submissions' ) );
		add_action( 'wp_ajax_connect2form_manual_auto_delete', array( $this, 'manual_auto_delete' ) );
	}

	/**
	 * Schedule auto-delete task if enabled
	 */
	public function schedule_auto_delete() {
		$data_settings = get_option( 'connect2form_data_settings', array() );
		$auto_delete_days = isset( $data_settings['auto_delete_submissions'] ) ? absint( $data_settings['auto_delete_submissions'] ) : 0;
		
		// Clear existing schedule
		wp_clear_scheduled_hook( 'connect2form_auto_delete_submissions' );
		
		// Schedule new task if auto-delete is enabled
		if ( $auto_delete_days > 0 ) {
			wp_schedule_event( time(), 'daily', 'connect2form_auto_delete_submissions' );
		}
	}

	/**
	 * Auto-delete old submissions
	 */
	public function auto_delete_old_submissions() {
		$data_settings = get_option( 'connect2form_data_settings', array() );
		$auto_delete_days = isset( $data_settings['auto_delete_submissions'] ) ? absint( $data_settings['auto_delete_submissions'] ) : 0;
		
		if ( $auto_delete_days <= 0 ) {
			return;
		}
		
		global $wpdb;
		
		// Calculate cutoff date
		$cutoff_date = gmdate( 'Y-m-d H:i:s', strtotime( "-{$auto_delete_days} days" ) );
		
		// Delete old submissions
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Maintenance operation; caching not applicable for deletion
		$deleted_count = $wpdb->query( $wpdb->prepare(
			"DELETE FROM {$wpdb->prefix}connect2form_submissions WHERE created_at < %s",
			$cutoff_date
		) );
		
		// Log the action
		if ( $deleted_count > 0 ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			}
		}
	}

	/**
	 * Manual auto-delete for testing
	 */
	public function manual_auto_delete() {
		// Check nonce
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'connect2form_maintenance' ) ) {
			wp_die( 'Security check failed' );
		}
		
		// Check permissions
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Insufficient permissions' );
		}
		
		$this->auto_delete_old_submissions();
		
		wp_send_json_success( 'Auto-delete completed successfully' );
	}

	/**
	 * Check if GDPR compliance is enabled
	 */
	public static function is_gdpr_enabled() {
		$data_settings = get_option( 'connect2form_data_settings', array() );
		return isset( $data_settings['gdpr_compliance'] ) ? (bool) $data_settings['gdpr_compliance'] : false;
	}

	/**
	 * Add GDPR consent field to forms
	 */
	public static function add_gdpr_consent_field( $form_html, $form ) {
		if ( ! self::is_gdpr_enabled() ) {
			return $form_html;
		}
		
		$gdpr_field = '<div class="connect2form-field connect2form-field-gdpr">';
		$gdpr_field .= '<label>';
		$gdpr_field .= '<input type="checkbox" name="gdpr_consent" value="1" required>';
		$gdpr_field .= ' ' . esc_html__( 'I agree to the processing of my personal data in accordance with the privacy policy.', 'connect2form-advanced-contact-form-builder-with-marketing-tools' );
		$gdpr_field .= '</label>';
		$gdpr_field .= '</div>';
		
		// Insert before submit button
		$form_html = str_replace( '<button type="submit"', $gdpr_field . '<button type="submit"', $form_html );
		
		return $form_html;
	}

	/**
	 * Validate GDPR consent
	 */
	public static function validate_gdpr_consent( $data ) {
		if ( ! self::is_gdpr_enabled() ) {
			return true;
		}
		
		return isset( $data['gdpr_consent'] ) && $data['gdpr_consent'] === '1';
	}
}

// Initialize data management
new Connect2Form_Data_Management();