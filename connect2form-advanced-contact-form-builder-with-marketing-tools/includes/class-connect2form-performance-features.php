<?php
/**
 * Performance Optimization Handler
 *
 * @package Connect2Form
 * @subpackage Performance
 * @since 1.0.0
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

class Connect2Form_Performance_Features {

	/**
	 * Initialize performance features
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'init_performance_features' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'optimize_asset_loading' ), 20 );
		add_action( 'wp_ajax_connect2form_clear_cache', array( $this, 'clear_performance_cache' ) );
	}

	/**
	 * Initialize performance features based on settings
	 */
	public function init_performance_features() {
		$performance_settings = get_option( 'connect2form_performance_settings', array() );
		
		// Enable caching - temporarily disabled to fix form rendering issues
		// if ( isset( $performance_settings['enable_caching'] ) && $performance_settings['enable_caching'] ) {
		//	add_action( 'connect2form_before_form_render', array( $this, 'check_form_cache' ) );
		//	add_action( 'connect2form_after_form_render', array( $this, 'cache_form_output' ) );
		// }
		
		// Database optimization
		if ( isset( $performance_settings['database_optimization'] ) && $performance_settings['database_optimization'] ) {
			add_action( 'wp_loaded', array( $this, 'optimize_database_queries' ) );
		}
		
		// Memory limit
		if ( isset( $performance_settings['memory_limit'] ) && $performance_settings['memory_limit'] > 0 ) {
			$memory_limit = absint( $performance_settings['memory_limit'] );
			$memory_unit = isset( $performance_settings['memory_unit'] ) ? $performance_settings['memory_unit'] : 'MB';
			
			if ( $memory_unit === 'GB' ) {
				$memory_limit = $memory_limit * 1024;
			}
			
			// Set memory limit using WordPress filter instead of ini_set
			add_filter( 'wp_memory_limit', function() use ( $memory_limit ) {
				return $memory_limit . 'M';
			});
		}
		
		// Debug mode
		if ( isset( $performance_settings['enable_debug_mode'] ) && $performance_settings['enable_debug_mode'] ) {
			add_action( 'wp_footer', array( $this, 'add_debug_info' ) );
		}
	}

	/**
	 * Optimize asset loading
	 */
	public function optimize_asset_loading() {
		$performance_settings = get_option( 'connect2form_performance_settings', array() );
		
		// Lazy load assets - temporarily disabled to fix script tag issues
		// if ( isset( $performance_settings['lazy_load_assets'] ) && $performance_settings['lazy_load_assets'] ) {
		//	// Defer non-critical scripts
		//	add_filter( 'script_loader_tag', array( $this, 'defer_non_critical_scripts' ), 10, 2 );
		// }
	}

	/**
	 * Check form cache
	 */
	public function check_form_cache( $form, $form_fields = null, $form_settings = null ) {
		// Extract form ID from form object
		$form_id = is_object( $form ) ? $form->id : $form;
		
		$performance_settings = get_option( 'connect2form_performance_settings', array() );
		$cache_duration = isset( $performance_settings['cache_duration'] ) ? absint( $performance_settings['cache_duration'] ) : 60;
		$cache_unit = isset( $performance_settings['cache_unit'] ) ? $performance_settings['cache_unit'] : 'minutes';
		
		// Convert to seconds
		$cache_seconds = $cache_duration;
		if ( $cache_unit === 'hours' ) {
			$cache_seconds = $cache_duration * 3600;
		} elseif ( $cache_unit === 'minutes' ) {
			$cache_seconds = $cache_duration * 60;
		}
		
		$cache_key = 'connect2form_form_' . $form_id;
		$cached_form = get_transient( $cache_key );
		
		if ( $cached_form !== false ) {
			echo wp_kses_post( $cached_form );
			return true; // Form was served from cache
		}
		
		return false; // No cache found, continue with normal rendering
	}

	/**
	 * Cache form output (used as action)
	 */
	public function cache_form_output( $form, $form_fields = null, $form_settings = null ) {
		$form_id = is_object( $form ) ? $form->id : $form;
		
		$performance_settings = get_option( 'connect2form_performance_settings', array() );
		$cache_duration = isset( $performance_settings['cache_duration'] ) ? absint( $performance_settings['cache_duration'] ) : 60;
		$cache_unit = isset( $performance_settings['cache_unit'] ) ? $performance_settings['cache_unit'] : 'minutes';
		
		// Convert to seconds
		$cache_seconds = $cache_duration;
		if ( $cache_unit === 'hours' ) {
			$cache_seconds = $cache_duration * 3600;
		} elseif ( $cache_unit === 'minutes' ) {
			$cache_seconds = $cache_duration * 60;
		}
		
		$cache_key = 'connect2form_form_' . $form_id;
		set_transient( $cache_key, 'cached', $cache_seconds );
	}

	/**
	 * Optimize database queries
	 */
	public function optimize_database_queries() {
		global $wpdb;
		
		// Add indexes if they don't exist
		$table_name = $wpdb->prefix . 'connect2form_submissions';
		
		// Check if indexes exist
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Performance optimization; table names cannot be prepared
		$indexes = $wpdb->get_results( "SHOW INDEX FROM `{$table_name}`" );
		$existing_indexes = array();
		
		foreach ( $indexes as $index ) {
			$existing_indexes[] = $index->Key_name;
		}
		
		// Add form_id index if it doesn't exist
		if ( ! in_array( 'form_id', $existing_indexes ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Performance optimization; table names cannot be prepared
			$wpdb->query( "ALTER TABLE `{$table_name}` ADD INDEX form_id (form_id)" );
		}
		
		// Add created_at index if it doesn't exist
		if ( ! in_array( 'created_at', $existing_indexes ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Performance optimization; table names cannot be prepared
			$wpdb->query( "ALTER TABLE `{$table_name}` ADD INDEX created_at (created_at)" );
		}
		
		// Note: The submissions table doesn't have a 'status' column, so we skip that index
	}

	/**
	 * Defer non-critical scripts
	 */
	public function defer_non_critical_scripts( $tag, $handle ) {
		$defer_scripts = array( 'connect2form-frontend', 'connect2form-form-builder' );
		
		if ( in_array( $handle, $defer_scripts ) ) {
			return str_replace( '<script ', '<script defer ', $tag );
		}
		
		return $tag;
	}

	/**
	 * Apply performance optimizations to form
	 */
	public function apply_performance_optimizations( $form_html ) {
		$performance_settings = get_option( 'connect2form_performance_settings', array() );
		
		// Lazy load images
		if ( isset( $performance_settings['lazy_load_assets'] ) && $performance_settings['lazy_load_assets'] ) {
			$form_html = str_replace( '<img ', '<img loading="lazy" ', $form_html );
		}
		
		// Add performance attributes
		$form_html = str_replace( '<form ', '<form data-performance-optimized="true" ', $form_html );
		
		return $form_html;
	}

	/**
	 * Add debug information
	 */
	public function add_debug_info() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		
		$performance_settings = get_option( 'connect2form_performance_settings', array() );
		if ( ! isset( $performance_settings['enable_debug_mode'] ) || ! $performance_settings['enable_debug_mode'] ) {
			return;
		}
		
		$memory_usage = memory_get_usage( true );
		$memory_peak = memory_get_peak_usage( true );
		$memory_limit = ini_get( 'memory_limit' );
		
		echo '<div id="connect2form-debug" style="position: fixed; bottom: 10px; right: 10px; background: #000; color: #fff; padding: 10px; font-size: 12px; z-index: 9999;">';
		echo '<strong>Connect2Form Debug:</strong><br>';
		echo 'Memory Usage: ' . esc_html( size_format( $memory_usage ) ) . '<br>';
		echo 'Peak Memory: ' . esc_html( size_format( $memory_peak ) ) . '<br>';
		echo 'Memory Limit: ' . esc_html( $memory_limit ) . '<br>';
		echo 'Queries: ' . esc_html( get_num_queries() ) . '<br>';
		echo 'Load Time: ' . esc_html( timer_stop( 0, 3 ) ) . 's';
		echo '</div>';
	}

	/**
	 * Clear performance cache
	 */
	public function clear_performance_cache() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Insufficient permissions' );
		}
		
		global $wpdb;
		
		// Clear form caches
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Cache cleanup operation; caching not applicable for deletion
		$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_connect2form_form_%'" );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Cache cleanup operation; caching not applicable for deletion
		$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_timeout_connect2form_form_%'" );
		
		// Clear object cache if available
		if ( function_exists( 'wp_cache_flush' ) ) {
			wp_cache_flush();
		}
		
		wp_send_json_success( 'Performance cache cleared successfully' );
	}

	/**
	 * Get performance statistics
	 */
	public static function get_performance_stats() {
		$stats = array(
			'memory_usage' => memory_get_usage( true ),
			'memory_peak' => memory_get_peak_usage( true ),
			'memory_limit' => ini_get( 'memory_limit' ),
			'query_count' => get_num_queries(),
			'load_time' => timer_stop( 0, 3 ),
			'cache_hits' => wp_cache_get( 'connect2form_cache_hits', 'connect2form_stats' ) ?: 0,
			'cache_misses' => wp_cache_get( 'connect2form_cache_misses', 'connect2form_stats' ) ?: 0,
		);
		
		return $stats;
	}
}

// Initialize performance features
new Connect2Form_Performance_Features();