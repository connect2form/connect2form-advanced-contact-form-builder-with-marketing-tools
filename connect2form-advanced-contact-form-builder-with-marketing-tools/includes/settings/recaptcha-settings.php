<?php
/**
 * reCAPTCHA Settings
 *
 * @package Connect2Form
 * @subpackage Settings
 * @since 1.0.0
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

class Connect2Form_Recaptcha_Settings {

	/**
	 * Initialize the reCAPTCHA settings
	 */
	public function __construct() {
		add_action( 'admin_init', array( $this, 'register_settings' ) );
	}

	/**
	 * Register reCAPTCHA settings
	 */
	public function register_settings() {
		// Always register the setting for saving
		register_setting(
			'connect2form_settings',
			'connect2form_recaptcha_settings',
			array( $this, 'sanitize_settings' )
		);

		// Only add sections/fields if we're on the recaptcha tab
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- This is just for display logic, not processing data
		if (isset($_GET['tab']) && $_GET['tab'] === 'recaptcha') {
			// Add settings section
			add_settings_section(
				'connect2form_recaptcha_section',
				__('Google reCAPTCHA Settings', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
				array( $this, 'render_section_description' ),
				'connect2form_settings'
			);

			// Add settings fields
			add_settings_field(
				'recaptcha_type',
				__('reCAPTCHA Type', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
				array( $this, 'render_recaptcha_type_field' ),
				'connect2form_settings',
				'connect2form_recaptcha_section'
			);

			add_settings_field(
				'site_key',
				__('Site Key', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
				array( $this, 'render_site_key_field' ),
				'connect2form_settings',
				'connect2form_recaptcha_section'
			);

			add_settings_field(
				'secret_key',
				__('Secret Key', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
				array( $this, 'render_secret_key_field' ),
				'connect2form_settings',
				'connect2form_recaptcha_section'
			);
		}
	}

	/**
	 * Render section description
	 */
	public function render_section_description() {
		echo '<p>' . esc_html__('Configure Google reCAPTCHA settings to add additional spam protection to your forms.', 'connect2form-advanced-contact-form-builder-with-marketing-tools') . '</p>';
	}

	/**
	 * Render the reCAPTCHA type field
	 *
	 * @since    1.0.0
	 */
	public function render_recaptcha_type_field() {
		$options = get_option( 'connect2form_recaptcha_settings', array() );
		$type    = isset( $options['recaptcha_type'] ) ? $options['recaptcha_type'] : 'v2_checkbox';
		?>
		<select name="connect2form_recaptcha_settings[recaptcha_type]">
			<option value="v2_checkbox" <?php selected( $type, 'v2_checkbox' ); ?>><?php esc_html_e('reCAPTCHA v2 Checkbox', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?></option>
			<option value="v2_invisible" <?php selected( $type, 'v2_invisible' ); ?>><?php esc_html_e('reCAPTCHA v2 Invisible', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?></option>
			<option value="v3" <?php selected( $type, 'v3' ); ?>><?php esc_html_e('reCAPTCHA v3', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?></option>
		</select>
		<p class="description">
			<?php esc_html_e('Choose the reCAPTCHA version to use. v2 Checkbox requires user interaction, v2 Invisible is automatic, and v3 provides a score-based system.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?>
		</p>
		<?php
	}

	/**
	 * Render the site key field
	 *
	 * @since    1.0.0
	 */
	public function render_site_key_field() {
		$options  = get_option( 'connect2form_recaptcha_settings', array() );
		$site_key = isset( $options['site_key'] ) ? $options['site_key'] : '';
		?>
		<input type="text" name="connect2form_recaptcha_settings[site_key]" value="<?php echo esc_attr( $site_key ); ?>" class="regular-text">
		<p class="description">
			<?php esc_html_e('Your reCAPTCHA site key from Google. Get your keys from', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?> 
			<a href="https://www.google.com/recaptcha/admin" target="_blank"><?php esc_html_e('Google reCAPTCHA Admin Console', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?></a>
		</p>
		<?php
	}

	/**
	 * Render the secret key field
	 *
	 * @since    1.0.0
	 */
	public function render_secret_key_field() {
		$options   = get_option( 'connect2form_recaptcha_settings', array() );
		$secret_key = isset( $options['secret_key'] ) ? $options['secret_key'] : '';
		?>
		<input type="password" name="connect2form_recaptcha_settings[secret_key]" value="<?php echo esc_attr( $secret_key ); ?>" class="regular-text">
		<p class="description">
			<?php esc_html_e('Your reCAPTCHA secret key from Google. Keep this secret and never share it publicly.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?>
		</p>
		<?php
	}

	/**
	 * Sanitize reCAPTCHA settings
	 *
	 * @param array $input Raw input data
	 * @return array Sanitized data
	 */
	public function sanitize_settings( $input ) {
		$sanitized = array();

		// Sanitize reCAPTCHA type
		$sanitized['recaptcha_type'] = isset( $input['recaptcha_type'] ) ? sanitize_text_field( $input['recaptcha_type'] ) : 'v2_checkbox';

		// Validate reCAPTCHA type
		if ( ! in_array( $sanitized['recaptcha_type'], array( 'v2_checkbox', 'v2_invisible', 'v3' ) ) ) {
			$sanitized['recaptcha_type'] = 'v2_checkbox';
		}

		// Sanitize site key
		$sanitized['site_key'] = isset( $input['site_key'] ) ? sanitize_text_field( $input['site_key'] ) : '';

		// Sanitize secret key
		$sanitized['secret_key'] = isset( $input['secret_key'] ) ? sanitize_text_field( $input['secret_key'] ) : '';

		return $sanitized;
	}
}

// Initialize the reCAPTCHA settings
new Connect2Form_Recaptcha_Settings();