<?php
/**
 * Anti-Spam Settings
 *
 * @package Connect2Form
 * @subpackage Settings
 * @since 1.0.0
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

class Connect2Form_Antispam_Settings {

	/**
	 * Initialize the anti-spam settings
	 */
	public function __construct() {
		add_action( 'admin_init', array( $this, 'register_settings' ) );
	}

	/**
	 * Register anti-spam settings
	 */
	public function register_settings() {
		// Always register the setting for saving
		register_setting(
			'connect2form_settings',
			'connect2form_antispam_settings',
			array( $this, 'sanitize_settings' )
		);

		// Only add sections/fields if we're on the antispam tab
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- This is just for display logic, not processing data
		if (!isset($_GET['tab']) || $_GET['tab'] === 'antispam' || $_GET['tab'] === '') {
			// Add settings section
			add_settings_section(
				'connect2form_antispam_section',
				__('Anti-Spam Protection', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
				array( $this, 'render_section_description' ),
				'connect2form_settings'
			);

			// Add settings fields
			add_settings_field(
				'enable_honeypot',
				__('Enable Anti-spam Honeypot', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
				array( $this, 'render_honeypot_field' ),
				'connect2form_settings',
				'connect2form_antispam_section'
			);

			add_settings_field(
				'honeypot_action',
				__('Honeypot Action', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
				array( $this, 'render_honeypot_action_field' ),
				'connect2form_settings',
				'connect2form_antispam_section'
			);
		}
	}

	/**
	 * Render section description
	 */
	public function render_section_description() {
		echo '<p>' . esc_html__('Configure anti-spam protection settings to prevent automated spam submissions.', 'connect2form-advanced-contact-form-builder-with-marketing-tools') . '</p>';
	}

	/**
	 * Render the honeypot enable field
	 *
	 * @since    1.0.0
	 */
	public function render_honeypot_field() {
		$options = get_option( 'connect2form_antispam_settings', array() );
		$enabled = isset( $options['enable_honeypot'] ) ? $options['enable_honeypot'] : false;
		?>
		<label>
			<input type="checkbox" name="connect2form_antispam_settings[enable_honeypot]" value="1" <?php checked( $enabled, true ); ?>>
			<?php esc_html_e('Enable honeypot spam protection', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?>
		</label>
		<p class="description">
			<?php esc_html_e('The honeypot technique adds an invisible field to your forms that should be left empty. Since automated bots typically fill all fields, this helps identify and block spam submissions.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?>
		</p>
		<?php
	}

	/**
	 * Render the honeypot action field
	 *
	 * @since    1.0.0
	 */
	public function render_honeypot_action_field() {
		$options = get_option( 'connect2form_antispam_settings', array() );
		$action   = isset( $options['honeypot_action'] ) ? $options['honeypot_action'] : 'mark_spam';
		?>
		<select name="connect2form_antispam_settings[honeypot_action]">
			<option value="mark_spam" <?php selected( $action, 'mark_spam' ); ?>><?php esc_html_e('Mark as Spam', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?></option>
			<option value="discard" <?php selected( $action, 'discard' ); ?>><?php esc_html_e('Discard Submission', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?></option>
		</select>
		<p class="description">
			<?php esc_html_e('Choose what action to take when a honeypot field is filled (indicating spam).', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?>
		</p>
		<?php
	}

	/**
	 * Sanitize anti-spam settings
	 *
	 * @param array $input Raw input data
	 * @return array Sanitized data
	 */
	public function sanitize_settings( $input ) {
		$sanitized = array();

		// Sanitize honeypot enable
		$sanitized['enable_honeypot'] = isset( $input['enable_honeypot'] ) ? (bool) $input['enable_honeypot'] : false;

		// Sanitize honeypot action
		$sanitized['honeypot_action'] = isset( $input['honeypot_action'] ) ? sanitize_text_field( $input['honeypot_action'] ) : 'mark_spam';

		// Validate honeypot action
		if ( ! in_array( $sanitized['honeypot_action'], array( 'mark_spam', 'discard' ) ) ) {
			$sanitized['honeypot_action'] = 'mark_spam';
		}

		return $sanitized;
	}
}

// Initialize the anti-spam settings
new Connect2Form_Antispam_Settings();