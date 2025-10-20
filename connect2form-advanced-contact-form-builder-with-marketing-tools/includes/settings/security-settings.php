<?php
/**
 * Security Settings
 *
 * @package Connect2Form
 * @subpackage Settings
 * @since 1.0.0
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

class Connect2Form_Security_Settings {

	/**
	 * Initialize the security settings
	 */
	public function __construct() {
		add_action( 'admin_init', array( $this, 'register_settings' ) );
	}

	/**
	 * Register security settings
	 */
	public function register_settings() {
		// Always register the setting for saving
		register_setting(
			'connect2form_settings',
			'connect2form_security_settings',
			array( $this, 'sanitize_settings' )
		);

		// Only add sections/fields if we're on the security tab
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- This is just for display logic, not processing data
		if (isset($_GET['tab']) && $_GET['tab'] === 'security') {

			// Add settings section
			add_settings_section(
				'connect2form_security_section',
				__('Security & Spam Protection', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
				array( $this, 'render_section_description' ),
				'connect2form_settings'
			);

			// Add settings fields
			add_settings_field(
				'rate_limiting',
				__('Rate Limiting', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
				array( $this, 'render_rate_limiting_field' ),
				'connect2form_settings',
				'connect2form_security_section'
			);

			add_settings_field(
				'ip_blocking',
				__('IP Blocking', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
				array( $this, 'render_ip_blocking_field' ),
				'connect2form_settings',
				'connect2form_security_section'
			);

			add_settings_field(
				'akismet_integration',
				__('Akismet Integration', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
				array( $this, 'render_akismet_field' ),
				'connect2form_settings',
				'connect2form_security_section'
			);

			add_settings_field(
				'custom_spam_rules',
				__('Custom Spam Rules', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
				array( $this, 'render_custom_spam_rules_field' ),
				'connect2form_settings',
				'connect2form_security_section'
			);

			add_settings_field(
				'file_upload_security',
				__('File Upload Security', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
				array( $this, 'render_file_upload_security_field' ),
				'connect2form_settings',
				'connect2form_security_section'
			);

			add_settings_field(
				'block_suspicious_agents',
				__('Block Suspicious User Agents', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
				array( $this, 'render_block_suspicious_agents_field' ),
				'connect2form_settings',
				'connect2form_security_section'
			);

			add_settings_field(
				'enable_csrf_protection',
				__('Enable CSRF Protection', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
				array( $this, 'render_csrf_protection_field' ),
				'connect2form_settings',
				'connect2form_security_section'
			);
		}
	}

	/**
	 * Render section description
	 */
	public function render_section_description() {
		echo '<p>' . esc_html__('Configure advanced security settings to protect your forms from spam, abuse, and malicious attacks.', 'connect2form-advanced-contact-form-builder-with-marketing-tools') . '</p>';
	}

	/**
	 * Render the rate limiting field
	 *
	 * @since    1.0.0
	 */
	public function render_rate_limiting_field() {
		$options = get_option( 'connect2form_security_settings', array() );
		$rate    = isset( $options['rate_limiting'] ) ? $options['rate_limiting'] : '10';
		?>
		<input type="number" name="connect2form_security_settings[rate_limiting]" value="<?php echo esc_attr( $rate ); ?>" min="1" max="100" class="small-text">
		<?php esc_html_e('requests per hour per IP', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?>
		<p class="description">
			<?php esc_html_e('Limit the number of form submissions per IP address per hour to prevent spam and abuse.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?>
		</p>
		<?php
	}

	/**
	 * Render the IP blocking field
	 *
	 * @since    1.0.0
	 */
	public function render_ip_blocking_field() {
		$options = get_option( 'connect2form_security_settings', array() );
		$ips     = isset( $options['ip_blocking'] ) ? $options['ip_blocking'] : '';
		?>
		<textarea name="connect2form_security_settings[ip_blocking]" rows="3" cols="50" class="large-text" placeholder="<?php esc_attr_e('192.168.1.1&#10;10.0.0.1', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?>"><?php echo esc_textarea( $ips ); ?></textarea>
		<p class="description">
			<?php esc_html_e('Enter IP addresses to block from submitting forms (one per line). Supports both IPv4 and IPv6 addresses.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?>
		</p>
		<?php
	}

	/**
	 * Render the Akismet field
	 *
	 * @since    1.0.0
	 */
	public function render_akismet_field() {
		$options = get_option( 'connect2form_security_settings', array() );
		$enabled = isset( $options['akismet_integration'] ) ? $options['akismet_integration'] : false;
		?>
		<label>
			<input type="checkbox" name="connect2form_security_settings[akismet_integration]" value="1" <?php checked( $enabled, true ); ?>>
			<?php esc_html_e('Enable Akismet integration', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?>
		</label>
		<p class="description">
			<?php esc_html_e('Use Akismet to detect spam submissions. Requires Akismet plugin to be installed and configured.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?>
		</p>
		<?php
	}

	/**
	 * Render the custom spam rules field
	 *
	 * @since    1.0.0
	 */
	public function render_custom_spam_rules_field() {
		$options = get_option( 'connect2form_security_settings', array() );
		$rules   = isset( $options['custom_spam_rules'] ) ? $options['custom_spam_rules'] : '';
		?>
		<textarea name="connect2form_security_settings[custom_spam_rules]" rows="5" cols="50" class="large-text code" placeholder="<?php esc_attr_e('spam@example.com&#10;free money&#10;viagra', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?>"><?php echo esc_textarea( $rules ); ?></textarea>
		<p class="description">
			<?php esc_html_e('Enter custom spam detection rules (one per line). Submissions containing these terms will be marked as spam.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?>
		</p>
		<?php
	}

	/**
	 * Render the file upload security field
	 *
	 * @since    1.0.0
	 */
	public function render_file_upload_security_field() {
		$options = get_option( 'connect2form_security_settings', array() );
		$level   = isset( $options['file_upload_security'] ) ? $options['file_upload_security'] : 'moderate';
		?>
		<select name="connect2form_security_settings[file_upload_security]">
			<option value="strict" <?php selected( $level, 'strict' ); ?>><?php esc_html_e('Strict', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?></option>
			<option value="moderate" <?php selected( $level, 'moderate' ); ?>><?php esc_html_e('Moderate', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?></option>
			<option value="lenient" <?php selected( $level, 'lenient' ); ?>><?php esc_html_e('Lenient', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?></option>
		</select>
		<p class="description">
			<?php esc_html_e('Choose the security level for file uploads. Strict blocks most file types, Moderate allows common files, Lenient allows more file types.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?>
		</p>
		<?php
	}

	/**
	 * Render the block suspicious agents field
	 *
	 * @since    1.0.0
	 */
	public function render_block_suspicious_agents_field() {
		$options = get_option( 'connect2form_security_settings', array() );
		$enabled = isset( $options['block_suspicious_agents'] ) ? $options['block_suspicious_agents'] : false;
		?>
		<label>
			<input type="checkbox" name="connect2form_security_settings[block_suspicious_agents]" value="1" <?php checked( $enabled, true ); ?>>
			<?php esc_html_e('Block suspicious user agents', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?>
		</label>
		<p class="description">
			<?php esc_html_e('Automatically block submissions from known bot user agents and suspicious patterns.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?>
		</p>
		<?php
	}

	/**
	 * Render the CSRF protection field
	 *
	 * @since    1.0.0
	 */
	public function render_csrf_protection_field() {
		$options = get_option( 'connect2form_security_settings', array() );
		$enabled = isset( $options['enable_csrf_protection'] ) ? $options['enable_csrf_protection'] : true;
		?>
		<label>
			<input type="checkbox" name="connect2form_security_settings[enable_csrf_protection]" value="1" <?php checked( $enabled, true ); ?>>
			<?php esc_html_e('Enable CSRF protection', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?>
		</label>
		<p class="description">
			<?php esc_html_e('Protect forms against Cross-Site Request Forgery attacks using WordPress nonces.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?>
		</p>
		<?php
	}

	/**
	 * Sanitize security settings
	 *
	 * @param array $input Raw input data
	 * @return array Sanitized data
	 */
	public function sanitize_settings( $input ) {
		$sanitized = array();

		// Sanitize rate limiting
		$sanitized['rate_limiting'] = isset( $input['rate_limiting'] ) ? absint( $input['rate_limiting'] ) : 10;
		if ( $sanitized['rate_limiting'] < 1 || $sanitized['rate_limiting'] > 100 ) {
			$sanitized['rate_limiting'] = 10;
		}

		// Sanitize IP blocking
		$sanitized['ip_blocking'] = isset( $input['ip_blocking'] ) ? sanitize_textarea_field( $input['ip_blocking'] ) : '';

		// Sanitize Akismet integration
		$sanitized['akismet_integration'] = isset( $input['akismet_integration'] ) ? (bool) $input['akismet_integration'] : false;

		// Sanitize custom spam rules
		$sanitized['custom_spam_rules'] = isset( $input['custom_spam_rules'] ) ? sanitize_textarea_field( $input['custom_spam_rules'] ) : '';

		// Sanitize file upload security
		$sanitized['file_upload_security'] = isset( $input['file_upload_security'] ) ? sanitize_text_field( $input['file_upload_security'] ) : 'moderate';
		if ( ! in_array( $sanitized['file_upload_security'], array( 'strict', 'moderate', 'lenient' ) ) ) {
			$sanitized['file_upload_security'] = 'moderate';
		}

		// Sanitize block suspicious agents
		$sanitized['block_suspicious_agents'] = isset( $input['block_suspicious_agents'] ) ? (bool) $input['block_suspicious_agents'] : false;

		// Sanitize CSRF protection
		$sanitized['enable_csrf_protection'] = isset( $input['enable_csrf_protection'] ) ? (bool) $input['enable_csrf_protection'] : true;

		return $sanitized;
	}
}

// Initialize the security settings
new Connect2Form_Security_Settings();