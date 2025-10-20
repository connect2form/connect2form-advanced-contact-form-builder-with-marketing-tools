<?php
/**
 * Appearance Settings
 *
 * @package Connect2Form
 * @subpackage Settings
 * @since 1.0.0
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

class Connect2Form_Appearance_Settings {

	/**
	 * Initialize the appearance settings
	 */
	public function __construct() {
		add_action( 'admin_init', array( $this, 'register_settings' ) );
	}

	/**
	 * Register appearance settings
	 */
	public function register_settings() {
		// Always register the setting for saving
		register_setting(
			'connect2form_settings',
			'connect2form_appearance_settings',
			array( $this, 'sanitize_settings' )
		);

		// Only add sections/fields if we're on the appearance tab
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- This is just for display logic, not processing data
		if (isset($_GET['tab']) && $_GET['tab'] === 'appearance') {

			// Add settings section
			add_settings_section(
				'connect2form_appearance_section',
				__('Appearance & Behavior', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
				array( $this, 'render_section_description' ),
				'connect2form_settings'
			);

			// Add settings fields
			add_settings_field(
				'disable_assets_non_form_pages',
				__('Disable Assets on Non-Form Pages', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
				array( $this, 'render_disable_assets_field' ),
				'connect2form_settings',
				'connect2form_appearance_section'
			);

			add_settings_field(
				'custom_css',
				__('Custom CSS', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
				array( $this, 'render_custom_css_field' ),
				'connect2form_settings',
				'connect2form_appearance_section'
			);
		}
	}

	/**
	 * Render section description
	 */
	public function render_section_description() {
		echo '<p>' . esc_html__('Customize the appearance and behavior of your forms to match your website design.', 'connect2form-advanced-contact-form-builder-with-marketing-tools') . '</p>';
	}

	/**
	 * Render the disable assets field
	 *
	 * @since    1.0.0
	 */
	public function render_disable_assets_field() {
		$options = get_option( 'connect2form_appearance_settings', array() );
		$enabled = isset( $options['disable_assets_non_form_pages'] ) ? $options['disable_assets_non_form_pages'] : false;
		?>
		<label>
			<input type="checkbox" name="connect2form_appearance_settings[disable_assets_non_form_pages]" value="1" <?php checked( $enabled, true ); ?>>
			<?php esc_html_e('Disable CSS/JS on non-form pages', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?>
		</label>
		<p class="description">
			<?php esc_html_e('Only load plugin CSS and JavaScript on pages that contain forms, reducing page load times.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?>
		</p>
		<?php
	}

	/**
	 * Render the custom CSS field
	 *
	 * @since    1.0.0
	 */
	public function render_custom_css_field() {
		$options = get_option( 'connect2form_appearance_settings', array() );
		$css     = isset( $options['custom_css'] ) ? $options['custom_css'] : '';
		?>
		<textarea name="connect2form_appearance_settings[custom_css]" rows="10" cols="50" class="large-text code" placeholder="<?php esc_attr_e('/* Custom CSS for forms */&#10;.connect2form-form {&#10;    border: 1px solid #ccc;&#10;    padding: 20px;&#10;}&#10;', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?>"><?php echo esc_textarea( $css ); ?></textarea>
		<p class="description">
			<?php esc_html_e('Add custom CSS to style your forms. Use the class prefix "connect2form-" to target form elements.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?>
		</p>
		<?php
	}

	/**
	 * Sanitize appearance settings
	 *
	 * @param array $input Raw input data
	 * @return array Sanitized data
	 */
	public function sanitize_settings( $input ) {
		$sanitized = array();

		// Sanitize disable assets on non-form pages
		$sanitized['disable_assets_non_form_pages'] = isset( $input['disable_assets_non_form_pages'] ) ? (bool) $input['disable_assets_non_form_pages'] : false;

		// Sanitize custom CSS
		$sanitized['custom_css'] = isset( $input['custom_css'] ) ? wp_strip_all_tags( $input['custom_css'] ) : '';

		return $sanitized;
	}
}

// Initialize the appearance settings
new Connect2Form_Appearance_Settings();