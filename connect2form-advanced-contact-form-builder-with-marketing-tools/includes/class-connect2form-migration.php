<?php
/**
 * Connect2Form Migration Helper
 *
 * Handles database migrations and updates for form settings
 *
 * @package Connect2Form
 * @since 1.0.0
 */

if ( ! defined( 'WPINC' ) ) {
    die;
}

class Connect2Form_Migration {
    
    /**
     * Update all forms to have proper default settings for AJAX and redirection
     */
    public static function update_form_settings_defaults() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'connect2form_forms';
        
        // Get all forms
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Migration script, needs to process all forms; table names cannot be prepared
        $forms = $wpdb->get_results( "SELECT id, settings FROM `{$table_name}`" );
        
        if ( ! $forms ) {
            return array( 'success' => false, 'message' => 'No forms found' );
        }
        
        $updated_count = 0;
        
        foreach ( $forms as $form ) {
            // Decode existing settings
            $settings = is_string( $form->settings ) ? json_decode( $form->settings, true ) : ( is_array( $form->settings ) ? $form->settings : array() );
            
            if ( ! is_array( $settings ) ) {
                $settings = array();
            }
            
            // Set default values if not present
            $defaults = array(
                'enable_ajax' => true,
                'scroll_to_error' => true,
                'enable_honeypot' => true,
                'redirect_type' => 'message',
                'redirect_url' => '',
                'redirect_new_tab' => false,
                'success_message' => 'Thank you! Your form has been submitted successfully.',
                'error_message' => 'Please fix the errors below and try again.',
                'submit_text' => 'Submit',
                'required_field_message' => 'This field is required.',
            );
            
            $needs_update = false;
            
            foreach ( $defaults as $key => $default_value ) {
                if ( ! isset( $settings[ $key ] ) ) {
                    $settings[ $key ] = $default_value;
                    $needs_update = true;
                }
            }
            
            if ( $needs_update ) {
                $settings_json = wp_json_encode( $settings );
                
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Migration script, updating form settings
                $result = $wpdb->update(
                    $table_name,
                    array( 'settings' => $settings_json ),
                    array( 'id' => $form->id ),
                    array( '%s' ),
                    array( '%d' )
                );
                
                if ( $result !== false ) {
                    $updated_count++;
                }
            }
        }
        
        return array(
            'success' => true,
            'message' => sprintf( 'Updated %d form(s) with default settings', $updated_count ),
            'updated_count' => $updated_count,
            'total_forms' => count( $forms )
        );
    }
}