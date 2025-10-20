<?php
/**
 * Maintenance Settings
 *
 * @package Connect2Form
 * @subpackage Settings
 * @since 1.0.0
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

class Connect2Form_Maintenance_Settings {

	/**
	 * Initialize the maintenance settings
	 */
	public function __construct() {
		add_action( 'admin_init', array( $this, 'register_settings' ) );
	}

	/**
	 * Register maintenance settings
	 */
	public function register_settings() {
		// Always register the setting for saving
		register_setting(
			'connect2form_settings',
			'connect2form_maintenance_settings',
			array( $this, 'sanitize_settings' )
		);

		// Only add sections/fields if we're on the maintenance tab
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- This is just for display logic, not processing data
		if (isset($_GET['tab']) && $_GET['tab'] === 'maintenance') {

			// Add settings section
			add_settings_section(
				'connect2form_maintenance_section',
				__('Maintenance Tools', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
				array( $this, 'render_section_description' ),
				'connect2form_settings'
			);

			// Add settings fields
			add_settings_field(
				'plugin_update_notifications',
				__('Plugin Update Notifications', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
				array( $this, 'render_update_notifications_field' ),
				'connect2form_settings',
				'connect2form_maintenance_section'
			);

			add_settings_field(
				'maintenance_tools',
				__('Maintenance Tools', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
				array( $this, 'render_maintenance_tools_field' ),
				'connect2form_settings',
				'connect2form_maintenance_section'
			);
		}
	}

	/**
	 * Render section description
	 */
	public function render_section_description() {
		echo '<p>' . esc_html__('Use maintenance tools to clean up data, optimize performance, and manage plugin health.', 'connect2form-advanced-contact-form-builder-with-marketing-tools') . '</p>';
	}

	/**
	 * Render the update notifications field
	 *
	 * @since    1.0.0
	 */
	public function render_update_notifications_field() {
		$options = get_option( 'connect2form_maintenance_settings', array() );
		$enabled = isset( $options['plugin_update_notifications'] ) ? $options['plugin_update_notifications'] : true;
		?>
		<label>
			<input type="checkbox" name="connect2form_maintenance_settings[plugin_update_notifications]" value="1" <?php checked( $enabled, true ); ?>>
			<?php esc_html_e('Enable plugin update notifications', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?>
		</label>
		<p class="description">
			<?php esc_html_e('Receive notifications when plugin updates are available.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?>
		</p>
		<?php
	}

	/**
	 * Render the maintenance tools field
	 *
	 * @since    1.0.0
	 */
	public function render_maintenance_tools_field() {
		?>
		<div class="maintenance-tools">
			<h3><?php esc_html_e('Maintenance Tools', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?></h3>
			<div class="maintenance-buttons">
				<button type="button" id="database-cleanup-btn" class="button">
					<span class="dashicons dashicons-database"></span>
					<?php esc_html_e('Database Cleanup', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?>
				</button>
				
				<button type="button" id="clear-cache-btn" class="button">
					<span class="dashicons dashicons-trash"></span>
					<?php esc_html_e('Clear All Cached Data', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?>
				</button>
				
				<button type="button" id="reset-settings-btn" class="button">
					<span class="dashicons dashicons-update"></span>
					<?php esc_html_e('Reset Plugin Settings', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?>
				</button>
				
				<button type="button" id="system-health-btn" class="button">
					<span class="dashicons dashicons-heart"></span>
					<?php esc_html_e('System Health Check', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?>
				</button>
				
				<button type="button" id="backup-data-btn" class="button">
					<span class="dashicons dashicons-download"></span>
					<?php esc_html_e('Backup Plugin Data', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?>
				</button>
				
				<button type="button" id="create-upload-dir-btn" class="button">
					<span class="dashicons dashicons-folder"></span>
					<?php esc_html_e('Create Upload Directory', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?>
				</button>
				
				<button type="button" id="update-form-settings-btn" class="button">
					<span class="dashicons dashicons-admin-settings"></span>
					<?php esc_html_e('Update Form Settings', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?>
				</button>
			</div>
			
			<div id="maintenance-results" class="maintenance-results">
				<h4><?php esc_html_e('Results:', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?></h4>
				<div id="maintenance-output"></div>
			</div>
		</div>
		<?php
	}

	/**
	 * Sanitize maintenance settings
	 *
	 * @param array $input Raw input data
	 * @return array Sanitized data
	 */
	public function sanitize_settings( $input ) {
		$sanitized = array();

		// Sanitize plugin update notifications
		$sanitized['plugin_update_notifications'] = isset( $input['plugin_update_notifications'] ) ? (bool) $input['plugin_update_notifications'] : true;

		return $sanitized;
	}
}

// Initialize the maintenance settings
new Connect2Form_Maintenance_Settings();