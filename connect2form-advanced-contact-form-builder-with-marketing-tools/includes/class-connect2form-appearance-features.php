<?php
/**
 * Appearance Customization Handler
 *
 * @package Connect2Form
 * @subpackage Appearance
 * @since 1.0.0
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

class Connect2Form_Appearance_Features {

	/**
	 * Initialize appearance features
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'init_appearance_features' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'handle_asset_loading' ), 5 );
		add_action( 'wp_head', array( $this, 'inject_custom_css' ) );
		// Disabled: This was causing malformed HTML because it's an action trying to modify HTML
		// add_action( 'connect2form_after_form_render', array( $this, 'apply_appearance_settings' ) );
		add_filter( 'connect2form_form_classes', array( $this, 'add_form_classes' ) );
	}

	/**
	 * Initialize appearance features based on settings
	 */
	public function init_appearance_features() {
		$appearance_settings = get_option( 'connect2form_appearance_settings', array() );
		
		// Disable assets on non-form pages - DISABLED because it was interfering with script loading
		// The form renderer now handles conditional loading properly by only enqueuing scripts when forms are rendered
		// if ( isset( $appearance_settings['disable_assets_non_form_pages'] ) && $appearance_settings['disable_assets_non_form_pages'] ) {
		//	add_action( 'wp_enqueue_scripts', array( $this, 'conditional_asset_loading' ), 1 );
		// }
	}

	/**
	 * Handle asset loading based on settings
	 */
	public function handle_asset_loading() {
		$appearance_settings = get_option( 'connect2form_appearance_settings', array() );
		
		// Check if we should disable assets on non-form pages
		if ( isset( $appearance_settings['disable_assets_non_form_pages'] ) && $appearance_settings['disable_assets_non_form_pages'] ) {
			// This setting is handled by the form renderer - scripts are only enqueued when forms are rendered
			// No need to do anything here since our form renderer already handles conditional loading
		}
	}

	/**
	 * Conditional asset loading
	 * DISABLED: This method was causing issues because it tried to detect forms before shortcodes were processed.
	 * The form renderer now handles conditional loading properly.
	 */
	public function conditional_asset_loading() {
		// This method is disabled because it was interfering with proper script loading
		// The form renderer handles conditional loading by only enqueuing scripts when forms are rendered
	}

	/**
	 * Remove Connect2Form scripts
	 */
	public function remove_connect2form_scripts() {
		global $wp_scripts;
		
		foreach ( $wp_scripts->registered as $handle => $script ) {
			if ( strpos( $handle, 'connect2form' ) !== false ) {
				wp_dequeue_script( $handle );
			}
		}
	}

	/**
	 * Remove Connect2Form styles
	 */
	public function remove_connect2form_styles() {
		global $wp_styles;
		
		foreach ( $wp_styles->registered as $handle => $style ) {
			if ( strpos( $handle, 'connect2form' ) !== false ) {
				wp_dequeue_style( $handle );
			}
		}
	}

	/**
	 * Check if current page has forms
	 */
	private function has_forms_on_page() {
		global $post;
		
		if ( ! $post ) {
			return false;
		}
		
		// Check if post content contains Connect2Form shortcodes
		if ( has_shortcode( $post->post_content, 'connect2form' ) ) {
			return true;
		}
		
		// Check if post content contains form IDs
		if ( preg_match( '/\[connect2form[^\]]*id=["\']?(\d+)["\']?[^\]]*\]/', $post->post_content ) ) {
			return true;
		}
		
		return false;
	}

	/**
	 * Inject custom CSS
	 */
	public function inject_custom_css() {
		$appearance_settings = get_option( 'connect2form_appearance_settings', array() );
		$custom_css = isset( $appearance_settings['custom_css'] ) ? $appearance_settings['custom_css'] : '';
		
		if ( ! empty( $custom_css ) ) {
			echo '<style type="text/css" id="connect2form-custom-css">' . "\n";
			echo esc_html( wp_strip_all_tags( $custom_css ) ) . "\n";
			echo '</style>' . "\n";
		}
		
		// Add form styling
		$this->add_form_styling();
	}

	/**
	 * Add form styling based on settings
	 * REMOVED: Non-functional styling settings
	 */
	private function add_form_styling() {
		// Styling settings removed - use custom CSS field instead
	}

	/**
	 * Apply appearance settings to form
	 */
	public function apply_appearance_settings( $form_html ) {
		$appearance_settings = get_option( 'connect2form_appearance_settings', array() );
		
		// Add custom classes
		$form_classes = array( 'connect2form-form' );
		
		// Add theme class if specified
		if ( isset( $appearance_settings['form_theme'] ) && ! empty( $appearance_settings['form_theme'] ) ) {
			$form_classes[] = 'connect2form-theme-' . sanitize_html_class( $appearance_settings['form_theme'] );
		}
		
		// Add responsive class
		if ( isset( $appearance_settings['responsive_design'] ) && $appearance_settings['responsive_design'] ) {
			$form_classes[] = 'connect2form-responsive';
		}
		
		// Apply classes to form
		$form_html = str_replace( '<form ', '<form class="' . implode( ' ', $form_classes ) . '" ', $form_html );
		
		// Add data attributes for JavaScript
		$form_html = str_replace( '<form ', '<form data-appearance-customized="true" ', $form_html );
		
		return $form_html;
	}

	/**
	 * Add form classes
	 */
	public function add_form_classes( $classes ) {
		$appearance_settings = get_option( 'connect2form_appearance_settings', array() );
		
		// Add custom classes based on settings
		if ( isset( $appearance_settings['form_theme'] ) && ! empty( $appearance_settings['form_theme'] ) ) {
			$classes[] = 'connect2form-theme-' . sanitize_html_class( $appearance_settings['form_theme'] );
		}
		
		if ( isset( $appearance_settings['responsive_design'] ) && $appearance_settings['responsive_design'] ) {
			$classes[] = 'connect2form-responsive';
		}
		
		return $classes;
	}

	/**
	 * Get appearance settings
	 */
	public static function get_appearance_settings() {
		return get_option( 'connect2form_appearance_settings', array() );
	}

	/**
	 * Check if custom CSS is enabled
	 */
	public static function is_custom_css_enabled() {
		$settings = self::get_appearance_settings();
		return isset( $settings['custom_css'] ) && ! empty( $settings['custom_css'] );
	}

	/**
	 * Check if assets are disabled on non-form pages
	 */
	public static function is_asset_loading_conditional() {
		$settings = self::get_appearance_settings();
		return isset( $settings['disable_assets_non_form_pages'] ) && $settings['disable_assets_non_form_pages'];
	}
}

// Initialize appearance features
new Connect2Form_Appearance_Features();