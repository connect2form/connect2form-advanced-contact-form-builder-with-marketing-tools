<?php
/**
 * Performance Settings
 *
 * @package Connect2Form
 * @subpackage Settings
 * @since 1.0.0
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

class Connect2Form_Performance_Settings {

	/**
	 * Initialize the performance settings
	 */
	public function __construct() {
		add_action( 'admin_init', array( $this, 'register_settings' ) );
	}

	/**
	 * Register performance settings
	 */
	public function register_settings() {
		// Always register the setting for saving
		register_setting(
			'connect2form_settings',
			'connect2form_performance_settings',
			array( $this, 'sanitize_settings' )
		);

		// Only add sections/fields if we're on the performance tab
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- This is just for display logic, not processing data
		if (isset($_GET['tab']) && $_GET['tab'] === 'performance') {

			// Add settings section
			add_settings_section(
				'connect2form_performance_section',
				__('Performance & Optimization', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
				array( $this, 'render_section_description' ),
				'connect2form_settings'
			);

			// Add settings fields
			add_settings_field(
				'enable_caching',
				__('Enable Caching', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
				array( $this, 'render_enable_caching_field' ),
				'connect2form_settings',
				'connect2form_performance_section'
			);

			add_settings_field(
				'cache_duration',
				__('Cache Duration', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
				array( $this, 'render_cache_duration_field' ),
				'connect2form_settings',
				'connect2form_performance_section'
			);

			add_settings_field(
				'lazy_load_assets',
				__('Lazy Load Assets', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
				array( $this, 'render_lazy_load_field' ),
				'connect2form_settings',
				'connect2form_performance_section'
			);

			add_settings_field(
				'database_optimization',
				__('Database Optimization', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
				array( $this, 'render_database_optimization_field' ),
				'connect2form_settings',
				'connect2form_performance_section'
			);

			add_settings_field(
				'memory_limit',
				__('Memory Usage Limit', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
				array( $this, 'render_memory_limit_field' ),
				'connect2form_settings',
				'connect2form_performance_section'
			);

			add_settings_field(
				'enable_debug_mode',
				__('Enable Debug Mode', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
				array( $this, 'render_debug_mode_field' ),
				'connect2form_settings',
				'connect2form_performance_section'
			);
		}
	}

	/**
	 * Render section description
	 */
	public function render_section_description() {
		echo '<p>' . esc_html__('Configure performance optimization settings to improve form loading speed and reduce server load.', 'connect2form-advanced-contact-form-builder-with-marketing-tools') . '</p>';
	}

	/**
	 * Render the enable caching field
	 *
	 * @since    1.0.0
	 */
	public function render_enable_caching_field() {
		$options = get_option( 'connect2form_performance_settings', array() );
		$enabled = isset( $options['enable_caching'] ) ? $options['enable_caching'] : false;
		?>
		<label>
			<input type="checkbox" name="connect2form_performance_settings[enable_caching]" value="1" <?php checked( $enabled, true ); ?>>
			<?php esc_html_e('Enable caching', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?>
		</label>
		<p class="description">
			<?php esc_html_e('Cache form data and submissions for better performance. Recommended for sites with high traffic.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?>
		</p>
		<?php
	}

	/**
	 * Render the cache duration field
	 *
	 * @since    1.0.0
	 */
	public function render_cache_duration_field() {
		$options  = get_option( 'connect2form_performance_settings', array() );
		$duration = isset( $options['cache_duration'] ) ? $options['cache_duration'] : '60';
		$unit     = isset( $options['cache_duration_unit'] ) ? $options['cache_duration_unit'] : 'minutes';
		?>
		<input type="number" name="connect2form_performance_settings[cache_duration]" value="<?php echo esc_attr( $duration ); ?>" min="1" max="1440" class="small-text">
		<select name="connect2form_performance_settings[cache_duration_unit]">
			<option value="minutes" <?php selected( $unit, 'minutes' ); ?>><?php esc_html_e('Minutes', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?></option>
			<option value="hours" <?php selected( $unit, 'hours' ); ?>><?php esc_html_e('Hours', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?></option>
		</select>
		<p class="description">
			<?php esc_html_e('How long to cache data before refreshing. Longer cache times improve performance but may show outdated data.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?>
		</p>
		<?php
	}

	/**
	 * Render the lazy load field
	 *
	 * @since    1.0.0
	 */
	public function render_lazy_load_field() {
		$options = get_option( 'connect2form_performance_settings', array() );
		$enabled = isset( $options['lazy_load_assets'] ) ? $options['lazy_load_assets'] : false;
		?>
		<label>
			<input type="checkbox" name="connect2form_performance_settings[lazy_load_assets]" value="1" <?php checked( $enabled, true ); ?>>
			<?php esc_html_e('Lazy load form assets', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?>
		</label>
		<p class="description">
			<?php esc_html_e('Load CSS and JavaScript only when forms are visible on the page, reducing initial page load time.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?>
		</p>
		<?php
	}

	/**
	 * Render the database optimization field
	 *
	 * @since    1.0.0
	 */
	public function render_database_optimization_field() {
		$options = get_option( 'connect2form_performance_settings', array() );
		$enabled = isset( $options['database_optimization'] ) ? $options['database_optimization'] : false;
		?>
		<label>
			<input type="checkbox" name="connect2form_performance_settings[database_optimization]" value="1" <?php checked( $enabled, true ); ?>>
			<?php esc_html_e('Database query optimization', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?>
		</label>
		<p class="description">
			<?php esc_html_e('Optimize database queries to reduce server load and improve form performance.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?>
		</p>
		<?php
	}

	/**
	 * Render the memory limit field
	 *
	 * @since    1.0.0
	 */
	public function render_memory_limit_field() {
		$options = get_option( 'connect2form_performance_settings', array() );
		$limit   = isset( $options['memory_limit'] ) ? $options['memory_limit'] : '128';
		$unit    = isset( $options['memory_limit_unit'] ) ? $options['memory_limit_unit'] : 'MB';
		?>
		<input type="number" name="connect2form_performance_settings[memory_limit]" value="<?php echo esc_attr( $limit ); ?>" min="64" max="512" class="small-text">
		<select name="connect2form_performance_settings[memory_limit_unit]">
			<option value="MB" <?php selected( $unit, 'MB' ); ?>><?php esc_html_e('MB', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?></option>
			<option value="GB" <?php selected( $unit, 'GB' ); ?>><?php esc_html_e('GB', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?></option>
		</select>
		<p class="description">
			<?php esc_html_e('Set memory usage limit for form processing. Higher limits allow processing of larger forms but use more server resources.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?>
		</p>
		<?php
	}

	/**
	 * Render the debug mode field
	 *
	 * @since    1.0.0
	 */
	public function render_debug_mode_field() {
		$options = get_option( 'connect2form_performance_settings', array() );
		$enabled = isset( $options['enable_debug_mode'] ) ? $options['enable_debug_mode'] : false;
		?>
		<label>
			<input type="checkbox" name="connect2form_performance_settings[enable_debug_mode]" value="1" <?php checked( $enabled, true ); ?>>
			<?php esc_html_e('Enable debug mode', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?>
		</label>
		<p class="description">
			<?php esc_html_e('Enable debug logging for troubleshooting. Only enable this when needed as it may impact performance.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?>
		</p>
		<?php
	}

	/**
	 * Sanitize performance settings
	 *
	 * @param array $input Raw input data
	 * @return array Sanitized data
	 */
	public function sanitize_settings( $input ) {
		$sanitized = array();

		// Sanitize enable caching
		$sanitized['enable_caching'] = isset( $input['enable_caching'] ) ? (bool) $input['enable_caching'] : false;

		// Sanitize cache duration
		$sanitized['cache_duration'] = isset( $input['cache_duration'] ) ? absint( $input['cache_duration'] ) : 60;
		if ( $sanitized['cache_duration'] < 1 || $sanitized['cache_duration'] > 1440 ) {
			$sanitized['cache_duration'] = 60;
		}

		// Sanitize cache duration unit
		$sanitized['cache_duration_unit'] = isset( $input['cache_duration_unit'] ) ? sanitize_text_field( $input['cache_duration_unit'] ) : 'minutes';
		if ( ! in_array( $sanitized['cache_duration_unit'], array( 'minutes', 'hours' ) ) ) {
			$sanitized['cache_duration_unit'] = 'minutes';
		}

		// Sanitize lazy load assets
		$sanitized['lazy_load_assets'] = isset( $input['lazy_load_assets'] ) ? (bool) $input['lazy_load_assets'] : false;

		// Sanitize database optimization
		$sanitized['database_optimization'] = isset( $input['database_optimization'] ) ? (bool) $input['database_optimization'] : false;

		// Sanitize memory limit
		$sanitized['memory_limit'] = isset( $input['memory_limit'] ) ? absint( $input['memory_limit'] ) : 128;
		if ( $sanitized['memory_limit'] < 64 || $sanitized['memory_limit'] > 512 ) {
			$sanitized['memory_limit'] = 128;
		}

		// Sanitize memory limit unit
		$sanitized['memory_limit_unit'] = isset( $input['memory_limit_unit'] ) ? sanitize_text_field( $input['memory_limit_unit'] ) : 'MB';
		if ( ! in_array( $sanitized['memory_limit_unit'], array( 'MB', 'GB' ) ) ) {
			$sanitized['memory_limit_unit'] = 'MB';
		}

		// Sanitize debug mode
		$sanitized['enable_debug_mode'] = isset( $input['enable_debug_mode'] ) ? (bool) $input['enable_debug_mode'] : false;

		return $sanitized;
	}
}

// Initialize the performance settings
new Connect2Form_Performance_Settings();