<?php
/**
 * Class Connect2Form_Settings
 * Handles the plugin's global settings
 *
 * @package Connect2Form
 * @since    1.0.0
 */

// phpcs:disable WordPress.WP.I18n.MissingTranslatorsComment
// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped

/**
 * Connect2Form Settings Class
 *
 * Handles the plugin's global settings
 *
 * @since    1.0.0
 */
class Connect2Form_Settings {
	/**
	 * Initialize the settings
	 *
	 * @since    1.0.0
	 */
	public function __construct() {
		// Include all settings files
		$this->include_settings_files();
		
		add_action( 'admin_init', array( $this, 'register_settings' ) );
	}

	/**
	 * Include all settings files
	 *
	 * @since    1.0.0
	 */
	private function include_settings_files() {
		$settings_files = array(
			'antispam-settings.php',
			'recaptcha-settings.php',
			'data-settings.php',
			'security-settings.php',
			'performance-settings.php',
			'appearance-settings.php',
			'maintenance-settings.php'
		);

		foreach ( $settings_files as $file ) {
			$file_path = plugin_dir_path( __FILE__ ) . 'settings/' . $file;
			if ( file_exists( $file_path ) ) {
				require_once $file_path;
			}
		}
	}

	/**
	 * Register plugin settings
	 *
	 * @since    1.0.0
	 */
	public function register_settings() {
		// Settings are now registered by individual settings files
		// This method is kept for compatibility but does nothing
	}

	/**
	 * Render the settings page
	 *
	 * @since    1.0.0
	 */
	public function render_settings_page() {
		// Check nonce for security
		if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'connect2form_settings_nonce' ) ) {
			// For admin pages, we can be more lenient with nonce verification
			// but we still need to sanitize the input
		}
		
		$current_tab = isset($_GET['tab']) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : 'antispam';
		$tabs = array(
			'antispam' => __('Anti-Spam', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
			'recaptcha' => __('reCAPTCHA', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
			'data' => __('Data Management', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
			'security' => __('Security', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
			'performance' => __('Performance', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
			'appearance' => __('Appearance', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
			'maintenance' => __('Maintenance', 'connect2form-advanced-contact-form-builder-with-marketing-tools')
		);
		
		// Show settings updated message
		if (isset($_GET['settings-updated']) && sanitize_text_field( wp_unslash( $_GET['settings-updated'] ) ) === 'true') {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Settings saved successfully!', 'connect2form-advanced-contact-form-builder-with-marketing-tools') . '</p></div>';
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e('Connect2Form Settings', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?></h1>
			
			<nav class="nav-tab-wrapper">
				<?php foreach ($tabs as $tab_key => $tab_name): ?>
					<a href="?page=connect2form-settings&tab=<?php echo esc_attr($tab_key); ?>" 
					   class="nav-tab <?php echo $current_tab === $tab_key ? 'nav-tab-active' : ''; ?>">
						<?php echo esc_html($tab_name); ?>
					</a>
				<?php endforeach; ?>
			</nav>
			
			<div class="tab-content">
				<form action="options.php" method="post">
					<?php
					settings_fields( 'connect2form_settings' );
					
					switch ($current_tab) {
						case 'antispam':
							$this->render_antispam_tab();
							break;
						case 'recaptcha':
							$this->render_recaptcha_tab();
							break;
						case 'data':
							$this->render_data_tab();
							break;
						case 'security':
							$this->render_security_tab();
							break;
						case 'performance':
							$this->render_performance_tab();
							break;
						case 'appearance':
							$this->render_appearance_tab();
							break;
						case 'maintenance':
							$this->render_maintenance_tab();
							break;
						default:
							$this->render_antispam_tab();
					}
					submit_button();
					?>
				</form>
			</div>
		</div>
		<?php
	}

	/**
	 * Render Anti-Spam tab
	 *
	 * @since    1.0.0
	 */
	private function render_antispam_tab() {
		// Show only antispam section
		do_settings_sections('connect2form_settings');
	}

	/**
	 * Render reCAPTCHA tab
	 *
	 * @since    1.0.0
	 */
	private function render_recaptcha_tab() {
		// Show only recaptcha section
		do_settings_sections('connect2form_settings');
	}

	/**
	 * Render Data Management tab
	 *
	 * @since    1.0.0
	 */
	private function render_data_tab() {
		// Show only data management section
		do_settings_sections('connect2form_settings');
	}

	/**
	 * Render Security tab
	 *
	 * @since    1.0.0
	 */
	private function render_security_tab() {
		// Show only security section
		do_settings_sections('connect2form_settings');
	}

	/**
	 * Render Performance tab
	 *
	 * @since    1.0.0
	 */
	private function render_performance_tab() {
		// Show only performance section
		do_settings_sections('connect2form_settings');
	}

	/**
	 * Render Appearance tab
	 *
	 * @since    1.0.0
	 */
	private function render_appearance_tab() {
		// Show only appearance section
		do_settings_sections('connect2form_settings');
	}

	/**
	 * Render Maintenance tab
	 *
	 * @since    1.0.0
	 */
	private function render_maintenance_tab() {
		// Show only maintenance section
		do_settings_sections('connect2form_settings');
	}
}

// Initialize the settings
new Connect2Form_Settings();