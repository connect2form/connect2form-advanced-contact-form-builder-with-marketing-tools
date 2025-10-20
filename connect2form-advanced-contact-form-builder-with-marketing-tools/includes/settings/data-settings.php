<?php
/**
 * Data Management Settings
 *
 * @package Connect2Form
 * @subpackage Settings
 * @since 1.0.0
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

class Connect2Form_Data_Settings {

	/**
	 * Initialize the data management settings
	 */
	public function __construct() {
		add_action( 'admin_init', array( $this, 'register_settings' ) );
	}

	/**
	 * Register data management settings
	 */
	public function register_settings() {
		// Always register the setting for saving
		register_setting(
			'connect2form_settings',
			'connect2form_data_settings',
			array( $this, 'sanitize_settings' )
		);

		// Only add sections/fields if we're on the data tab
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- This is just for display logic, not processing data
		if (isset($_GET['tab']) && $_GET['tab'] === 'data') {
			// Add settings section
			add_settings_section(
				'connect2form_data_section',
				__('Data Management & Privacy', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
				array( $this, 'render_section_description' ),
				'connect2form_settings'
			);

			// Add settings fields
			add_settings_field(
				'delete_data_on_uninstall',
				__('Delete Data on Uninstall', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
				array( $this, 'render_delete_data_field' ),
				'connect2form_settings',
				'connect2form_data_section'
			);

			add_settings_field(
				'auto_delete_submissions',
				__('Auto-Delete Submissions', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
				array( $this, 'render_auto_delete_field' ),
				'connect2form_settings',
				'connect2form_data_section'
			);

			add_settings_field(
				'gdpr_compliance',
				__('GDPR Compliance', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
				array( $this, 'render_gdpr_field' ),
				'connect2form_settings',
				'connect2form_data_section'
			);
		}
	}

	/**
	 * Render section description
	 */
	public function render_section_description() {
		echo '<p>' . esc_html__('Configure data management and privacy settings to comply with data protection regulations.', 'connect2form-advanced-contact-form-builder-with-marketing-tools') . '</p>';
	}

	/**
	 * Render the delete data field
	 *
	 * @since    1.0.0
	 */
	public function render_delete_data_field() {
		$options = get_option( 'connect2form_data_settings', array() );
		$enabled = isset( $options['delete_data_on_uninstall'] ) ? $options['delete_data_on_uninstall'] : false;
		?>
		<label>
			<input type="checkbox" name="connect2form_data_settings[delete_data_on_uninstall]" value="1" <?php checked( $enabled, true ); ?>>
			<?php esc_html_e('Delete all plugin data when uninstalling', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?>
		</label>
		<p class="description">
			<?php esc_html_e('WARNING: This will permanently delete all forms, submissions, and settings when the plugin is uninstalled. This action cannot be undone.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?>
		</p>
		<?php
	}

	/**
	 * Render the auto delete field
	 *
	 * @since    1.0.0
	 */
	public function render_auto_delete_field() {
		$options = get_option( 'connect2form_data_settings', array() );
		$days    = isset( $options['auto_delete_submissions'] ) ? $options['auto_delete_submissions'] : '';
		?>
		<input type="number" name="connect2form_data_settings[auto_delete_submissions]" value="<?php echo esc_attr( $days ); ?>" min="0" max="365" class="small-text">
		<?php esc_html_e('days (0 = never delete)', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?>
		<p class="description">
			<?php esc_html_e('Automatically delete form submissions older than the specified number of days. Set to 0 to never automatically delete submissions.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?>
		</p>
		<?php
	}

	/**
	 * Render the GDPR field
	 *
	 * @since    1.0.0
	 */
	public function render_gdpr_field() {
		$options = get_option( 'connect2form_data_settings', array() );
		$enabled = isset( $options['gdpr_compliance'] ) ? $options['gdpr_compliance'] : false;
		?>
		<label>
			<input type="checkbox" name="connect2form_data_settings[gdpr_compliance]" value="1" <?php checked( $enabled, true ); ?>>
			<?php esc_html_e('Enable GDPR compliance mode', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?>
		</label>
		<p class="description">
			<?php esc_html_e('Add GDPR-compliant consent fields and data handling features to your forms.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?>
		</p>
		<?php
	}

	/**
	 * Sanitize data management settings
	 *
	 * @param array $input Raw input data
	 * @return array Sanitized data
	 */
	public function sanitize_settings( $input ) {
		$sanitized = array();

		// Sanitize delete data on uninstall
		$sanitized['delete_data_on_uninstall'] = isset( $input['delete_data_on_uninstall'] ) ? (bool) $input['delete_data_on_uninstall'] : false;

		// Sanitize auto delete submissions
		$sanitized['auto_delete_submissions'] = isset( $input['auto_delete_submissions'] ) ? absint( $input['auto_delete_submissions'] ) : 0;

		// Validate auto delete submissions (max 365 days)
		if ( $sanitized['auto_delete_submissions'] > 365 ) {
			$sanitized['auto_delete_submissions'] = 365;
		}

		// Sanitize GDPR compliance
		$sanitized['gdpr_compliance'] = isset( $input['gdpr_compliance'] ) ? (bool) $input['gdpr_compliance'] : false;

		return $sanitized;
	}
}

// Initialize the data management settings
new Connect2Form_Data_Settings();