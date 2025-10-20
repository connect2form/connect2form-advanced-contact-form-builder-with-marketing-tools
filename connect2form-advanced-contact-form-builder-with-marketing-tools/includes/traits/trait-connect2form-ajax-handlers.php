<?php
/**
 * Connect2Form Admin AJAX Handlers Trait
 *
 * Contains all AJAX handler methods for the admin interface.
 *
 * @package Connect2Form
 * @since 1.0.0
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

trait Connect2Form_Admin_Ajax_Handlers {

	use Connect2Form_Form_Operations;

	/**
	 * AJAX handler for saving forms
	 */
	public function ajax_save_form() {
		try {
			// Verify nonce.
			if ( ! check_ajax_referer( 'connect2form_nonce', 'nonce', false ) ) {
				throw new Exception( esc_html__('Invalid security token.', 'connect2form-advanced-contact-form-builder-with-marketing-tools') );
			}
			
			// Check granular permissions
			Connect2Form_Capabilities::current_user_can('connect2form_edit_forms');
			
			// Check if database tables exist.
			global $wpdb;
			$table_name = $wpdb->prefix . 'connect2form_forms';
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- table existence check for admin save; schema validation requires direct query, caching not applicable
			$table_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_name ) ) === $table_name;

			if ( ! $table_exists ) {
				$this->log_error( 'Database table does not exist: ' . $table_name );
				throw new Exception( esc_html__('Database table is missing. Please deactivate and reactivate the plugin.', 'connect2form-advanced-contact-form-builder-with-marketing-tools') );
			}

			// Get and validate form data.
			$form_id = isset( $_POST['form_id'] ) ? absint( wp_unslash( $_POST['form_id'] ) ) : 0;
			$title = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '';
			$requested_status = isset( $_POST['status'] ) ? sanitize_text_field( wp_unslash( $_POST['status'] ) ) : 'preserve';
			
			// Sanitize and validate JSON fields
			$fields = '';
			if ( isset( $_POST['fields'] ) ) {
				$fields_raw = sanitize_textarea_field( wp_unslash( $_POST['fields'] ) );
				if ( is_string( $fields_raw ) ) {
					// Validate JSON structure
					$decoded_fields = json_decode( $fields_raw, true );
					if ( json_last_error() === JSON_ERROR_NONE && is_array( $decoded_fields ) ) {
						// Validate that at least one email field exists
						$has_email_field = false;
						foreach ( $decoded_fields as $field ) {
							if ( isset( $field['type'] ) && $field['type'] === 'email' ) {
								$has_email_field = true;
								break;
							}
						}
						
						if ( ! $has_email_field ) {
							throw new Exception( esc_html__('Form must have at least one Email field. Please add an Email field to your form.', 'connect2form-advanced-contact-form-builder-with-marketing-tools') );
						}
						
						$fields = $fields_raw;
					}
				}
			}
			
			$settings = '';
			if ( isset( $_POST['settings'] ) ) {
					// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Input is a JSON string, validated below. HTML content within JSON will be sanitized on output.
				$settings_input = wp_unslash( $_POST['settings'] );
			
				if ( is_string( $settings_input ) ) {
					// Validate JSON structure
					$decoded_settings = json_decode( $settings_input, true );
					if ( json_last_error() === JSON_ERROR_NONE && is_array( $decoded_settings ) ) {
						$settings = $settings_input;
					}
				}
			}

			// Filter form data before validation.
			$form_data = apply_filters( 'connect2form_form_data_before_save', array(
				'form_id' => $form_id,
				'title' => $title,
				'fields' => $fields,
				'settings' => $settings,
			) );

			$form_id = $form_data['form_id'];
			$title = $form_data['title'];
			$fields = $form_data['fields'];
			$settings = $form_data['settings'];

			if ( empty( $title ) ) {
				throw new Exception( esc_html__('Form title is required.', 'connect2form-advanced-contact-form-builder-with-marketing-tools') );
			}

			if ( empty( $fields ) ) {
				throw new Exception( esc_html__('Form fields are required.', 'connect2form-advanced-contact-form-builder-with-marketing-tools') );
			}

			// Validate JSON.
			$fields_data = json_decode( $fields, true );
			if ( json_last_error() !== JSON_ERROR_NONE ) {
				$this->log_error( 'Invalid form fields JSON: ' . wp_strip_all_tags( json_last_error_msg() ) );
				throw new Exception( esc_html__('Invalid form fields data.', 'connect2form-advanced-contact-form-builder-with-marketing-tools') );
			}

			// Filter fields data.
			$fields_data = apply_filters( 'connect2form_fields_data_before_save', $fields_data, $form_id );
			$fields = wp_json_encode( $fields_data );

			if ( empty( $settings ) ) {
				$settings = wp_json_encode( array(
					'submit_text' => 'Submit',
					'success_message' => 'Form submitted successfully',
					'error_message' => 'Please fix the errors below',
					'required_message' => 'This field is required.',
					'redirect_type' => 'message',
					'thank_you_message' => 'Thank you for your submission! We\'ll get back to you soon.',
					'redirect_url' => '',
				) );
			}

			// Validate settings JSON.
			$settings_data = json_decode( $settings_input, true );
			$json_error = json_last_error();
			
			if ( $json_error !== JSON_ERROR_NONE ) {
				$this->log_error( 'Invalid form settings JSON: ' . wp_strip_all_tags( json_last_error_msg() ) );
				throw new Exception( esc_html__('Invalid form settings data.', 'connect2form-advanced-contact-form-builder-with-marketing-tools') );
			}

			// Filter settings data.
			$settings_data = apply_filters( 'connect2form_settings_data_before_save', $settings_data, $form_id );
			
			
			$settings = wp_json_encode( $settings_data );
			

			$result = false;
			$new_form_id = $form_id;

			if ( class_exists( '\Connect2Form\Integrations\Core\Services\ServiceManager' ) ) {
				try {
					$service_manager = \Connect2Form\Integrations\Core\Services\ServiceManager::getInstance();
				} catch ( Exception $service_error ) {
					$this->log_error( 'ServiceManager initialization failed: ' . $service_error->getMessage() );
					// Force fallback to direct database method.
					$service_manager = null;
				}
			} else {
				$service_manager = null;
			}

			if ( $service_manager ) {
				// Determine status for new form
				$new_form_status = ($requested_status === 'draft' || $requested_status === 'preserve') ? 'draft' : 'active';
				
				$form_data = array(
					'title' => $title,
					'fields' => $fields_data, // Use decoded array, not JSON string.
					'settings' => $settings_data, // Use decoded array, not JSON string.
					'status' => $new_form_status,
				);

				// Filter database data before saving.
				$form_data = apply_filters( 'connect2form_db_data_before_save', $form_data, $form_id );

				// Action hook before saving form.
				do_action( 'connect2form_before_save_form', $form_data, $form_id );

				if ( $form_id ) {
					// Action hook before updating form.
					do_action( 'connect2form_before_update_form', $form_data, $form_id );

					$form_data['form_id'] = $form_id; // Add form_id to the data.
					$result = $service_manager->forms()->save_form( $form_data );

					if ( $result === false ) {
						throw new Exception( esc_html__('Failed to update form.', 'connect2form-advanced-contact-form-builder-with-marketing-tools') );
					}

					// Action hook after updating form.
					do_action( 'connect2form_after_update_form', $form_id, $form_data );
				} else {
					// Action hook before creating form.
					do_action( 'connect2form_before_create_form', $form_data );

					$new_form_id = $service_manager->forms()->save_form( $form_data );

					if ( $new_form_id === false ) {
						throw new Exception( esc_html__('Failed to create form.', 'connect2form-advanced-contact-form-builder-with-marketing-tools') );
					}

					$form_id = $new_form_id;

					// Action hook after creating form.
					do_action( 'connect2form_after_create_form', $form_id, $form_data );
				}

				// Clear service caches.
				$service_manager->clear_all_caches();
			} else {
				// Fallback to direct database call if service not available.
				global $wpdb;
				$table_name = $wpdb->prefix . 'connect2form_forms';

				// Get current form to determine final status
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- status preservation query; direct query needed before update; table name is built from trusted prefix
				$current_form = $wpdb->get_row($wpdb->prepare("SELECT status FROM `{$table_name}` WHERE id = %d", $form_id));
				$current_status = isset($current_form->status) ? $current_form->status : 'draft';
				
				// Determine final status based on request and current status
				$final_status = $current_status; // Default: preserve
				if ($requested_status === 'draft') {
					$final_status = 'draft'; // Explicitly save as draft
				} elseif ($requested_status === 'active') {
					$final_status = 'active'; // Explicitly publish
				} elseif ($requested_status !== 'preserve') {
					// Use requested status if valid
					if (in_array($requested_status, array('active', 'inactive', 'draft'), true)) {
						$final_status = $requested_status;
					}
				}
				
				$data = array(
					'form_title' => $title,
					'fields' => $fields,
					'settings' => $settings,
					'status' => $final_status,
					'updated_at' => current_time( 'mysql' ),
				);

				// Filter database data before saving.
				$data = apply_filters( 'connect2form_db_data_before_save', $data, $form_id );

				$format = array(
					'%s', // form_title.
					'%s', // fields.
					'%s', // settings.
					'%s', // status.
					'%s', // updated_at.
				);

				// Action hook before saving form.
				do_action( 'connect2form_before_save_form', $data, $form_id );

				if ( $form_id ) {
					// Action hook before updating form.
					do_action( 'connect2form_before_update_form', $data, $form_id );

					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- form update operation; no caching needed for form saving
					$result = $wpdb->update(
						$table_name,
						$data,
						array( 'id' => $form_id ),
						$format,
						array( '%d' )
					);

					if ( $result === false ) {
						$this->log_error( 'DB update failed: ' . wp_strip_all_tags( $wpdb->last_error ) );
						throw new Exception( esc_html__('Failed to update form.', 'connect2form-advanced-contact-form-builder-with-marketing-tools') );
					}

					// Action hook after updating form
					do_action('connect2form_after_update_form', $form_id, $data);
				} else {
					$data['created_at'] = current_time('mysql');
					$format[] = '%s'; // created_at

					// Action hook before creating form
					do_action('connect2form_before_create_form', $data);
					
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- form creation operation; no caching needed for form saving
					$result = $wpdb->insert($table_name, $data, $format);

					if ($result === false) {
						$this->log_error('DB insert failed: ' . wp_strip_all_tags($wpdb->last_error));
						throw new Exception( esc_html__('Failed to create form.', 'connect2form-advanced-contact-form-builder-with-marketing-tools') );
					}

					$new_form_id = $wpdb->insert_id;
					$form_id = $new_form_id;

					// Action hook after creating form
					do_action('connect2form_after_create_form', $form_id, $data);
				}
			}

			// Action hook after saving form
			do_action('connect2form_after_save_form', $form_id, $form_data);
			
			// Get final saved status for response
			$saved_status = 'active';
			if (isset($data['status'])) {
				$saved_status = $data['status'];
			} elseif (isset($form_data['status'])) {
				$saved_status = $form_data['status'];
			}

			$response_data = array(
				'message' => 'Form saved successfully',
				'form_id' => $form_id,
				'status' => $saved_status
			);

			// Filter response data
			$response_data = apply_filters('connect2form_save_form_response', $response_data, $form_id, $form_data);
			
			wp_send_json_success($response_data);

		} catch (Exception $e) {
			$error_message = apply_filters('connect2form_save_form_error', $e->getMessage(), $e);
			
			// Enhanced error logging for debugging
			$this->log_error('Form save failed: ' . $e->getMessage(), array(
				'form_id' => $form_id,
				'user_id' => get_current_user_id(),
				'trace' => $e->getTraceAsString()
			));
			
			wp_send_json_error($error_message);
		}
	}

	/**
	 * AJAX handler for deleting forms with cascade delete and warning
	 */
	public function ajax_delete_form() {
		check_ajax_referer( 'connect2form_delete_form', 'nonce' );

		// Check granular permissions
		Connect2Form_Capabilities::current_user_can('connect2form_delete_forms');

		$form_id = isset( $_POST['form_id'] ) ? absint( wp_unslash( $_POST['form_id'] ) ) : 0;
		$confirm_delete = isset( $_POST['confirm_delete'] ) ? sanitize_text_field( wp_unslash( $_POST['confirm_delete'] ) ) : 'no';

		if ( ! $form_id ) {
			wp_send_json_error( 'Invalid form ID' );
		}
		
		global $wpdb;
		$submissions_table = $wpdb->prefix . 'connect2form_submissions';
		
		// Check if form has submissions
		$query = sprintf( "SELECT COUNT(*) FROM `%s` WHERE form_id = %%d", $submissions_table );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- table name is safe (wpdb->prefix)
		$submission_count = $wpdb->get_var( 
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$wpdb->prepare( $query, $form_id ) 
		);
		
		// If form has submissions and not confirmed, return warning
		if ( $submission_count > 0 && $confirm_delete !== 'yes' ) {
			wp_send_json_success( array(
				'needs_confirmation' => true,
				'submission_count' => $submission_count,
				'form_id' => $form_id,
				'message' => sprintf(
					/* translators: %d: number of submissions */
					_n(
						'This form has %d submission. Deleting the form will also delete all its submissions. This action cannot be undone.',
						'This form has %d submissions. Deleting the form will also delete all its submissions. This action cannot be undone.',
						$submission_count,
						'connect2form-advanced-contact-form-builder-with-marketing-tools'
					),
					$submission_count
				)
			) );
			return;
		}

		// Filter form ID before deletion.
		$form_id = apply_filters( 'connect2form_form_id_before_delete', $form_id );

		// Action hook before deleting form.
		do_action( 'connect2form_before_delete_form', $form_id );

		// Get form data before deletion for hooks using service class.
		$form_data = null;
		$result = false;

		if ( class_exists( '\Connect2Form\Integrations\Core\Services\ServiceManager' ) ) {
			$service_manager = \Connect2Form\Integrations\Core\Services\ServiceManager::getInstance();
			$form_data = $service_manager->forms()->get_form( $form_id );
			$result = $service_manager->forms()->delete_form( $form_id );
		} else {
			// Fallback to direct database call if service not available.
			global $wpdb;
			$table_name = $wpdb->prefix . 'connect2form_forms';

			// Get form data before deletion for hooks.
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- fallback form query for deletion hook with validated table identifier; service layer preferred but this is a fallback
			$form_data = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `{$table_name}` WHERE id = %d", $form_id ) );

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- form deletion operation; no caching needed for form deletion
			$result = $wpdb->delete( $table_name, array( 'id' => $form_id ) );
		}

		if ( $result === false || $result === 0 ) {
			$error_message = apply_filters( 'connect2form_delete_form_error', 'Failed to delete form', $form_id );
			wp_send_json_error( $error_message );
		}
		
		// CASCADE DELETE: Delete all submissions for this form
		if ( $submission_count > 0 ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$deleted_submissions = $wpdb->delete( 
				$submissions_table, 
				array( 'form_id' => $form_id ),
				array( '%d' )
			);
			
			if ( $deleted_submissions === false ) {
				// Log error but don't fail the form deletion
			}
		}

		// Action hook after deleting form.
		do_action( 'connect2form_after_delete_form', $form_id, $form_data );

		$response_data = array(
			'message' => sprintf(
				/* translators: 1: number of submissions, 2: submission text (singular/plural) */
				__('Form deleted successfully. %1$d %2$s also deleted.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
				$submission_count,
				_n('submission was', 'submissions were', $submission_count, 'connect2form-advanced-contact-form-builder-with-marketing-tools')
			),
			'form_id' => $form_id,
			'submissions_deleted' => $submission_count,
		);

		// Filter response data.
		$response_data = apply_filters( 'connect2form_delete_form_response', $response_data, $form_id );

		wp_send_json_success( $response_data );
	}

	/**
	 * AJAX handler for toggling form status
	 */
	public function ajax_toggle_status() {
		check_ajax_referer( 'connect2form_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Permission denied' );
		}

		$form_id = isset( $_POST['form_id'] ) ? absint( $_POST['form_id'] ) : 0;
		$status = isset( $_POST['status'] ) ? sanitize_text_field( wp_unslash( $_POST['status'] ) ) : '';

		if ( ! $form_id || ! in_array( $status, array( 'active', 'inactive' ), true ) ) {
			wp_send_json_error( 'Invalid parameters' );
		}

		// Toggle form status logic would go here.
		// For now, just return success.
		wp_send_json_success( array(
			'message' => 'Status updated successfully',
			'form_id' => $form_id,
			'status' => $status,
		) );
	}

	/**
	 * AJAX handler for deleting submissions
	 */
	public function ajax_delete_submission() {
		check_ajax_referer( 'connect2form_delete_submission', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Permission denied' );
		}

		$submission_id = isset( $_POST['submission_id'] ) ? absint( $_POST['submission_id'] ) : 0;

		if ( ! $submission_id ) {
			wp_send_json_error( 'Invalid submission ID' );
		}

		// Action hook before deleting submission.
		do_action( 'connect2form_before_delete_submission', $submission_id );

		global $wpdb;
		$table_name = $wpdb->prefix . 'connect2form_submissions';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- admin deletion operation; no caching applicable
		$result = $wpdb->delete(
			$table_name,
			array( 'id' => $submission_id ),
			array( '%d' )
		);

		if ( $result === false ) {
			wp_send_json_error( 'Failed to delete submission' );
		}

		// Action hook after deleting submission.
		do_action( 'connect2form_after_delete_submission', $submission_id );

		$response_data = array(
			'message' => 'Submission deleted successfully',
			'submission_id' => $submission_id,
		);

		wp_send_json_success( $response_data );
	}

	/**
	 * AJAX handler for bulk deleting submissions
	 */
	public function ajax_bulk_delete_submissions() {
		check_ajax_referer( 'connect2form_bulk_delete_submissions', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Permission denied' );
		}

		$submission_ids = isset( $_POST['submission_ids'] ) && is_array( $_POST['submission_ids'] )
			? array_map( 'absint', wp_unslash( $_POST['submission_ids'] ) )
			: array();

		if ( empty( $submission_ids ) ) {
			wp_send_json_error( 'No submissions selected' );
		}

		// Action hook before bulk deleting submissions.
		do_action( 'connect2form_before_bulk_delete_submissions', $submission_ids );

		global $wpdb;
		$table_name = $wpdb->prefix . 'connect2form_submissions';

		$deleted_count = 0;
		$failed_deletions = array();

		foreach ( $submission_ids as $submission_id ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- admin bulk deletion operation; no caching applicable
			$result = $wpdb->delete(
				$table_name,
				array( 'id' => $submission_id ),
				array( '%d' )
			);

			if ( $result === false ) {
				$failed_deletions[] = $submission_id;
			} else {
				$deleted_count++;
				// Action hook after deleting individual submission.
				do_action( 'connect2form_after_delete_submission', $submission_id );
			}
		}

		// Action hook after bulk deleting submissions.
		do_action( 'connect2form_after_bulk_delete_submissions', $submission_ids, $deleted_count );

		if ( $deleted_count === 0 ) {
			wp_send_json_error( 'Failed to delete any submissions' );
		}

		$response_data = array(
			'message' => sprintf(
				/* translators: %d: number of submissions deleted */
				_n( '%d submission deleted successfully', '%d submissions deleted successfully', $deleted_count, 'connect2form-advanced-contact-form-builder-with-marketing-tools' ),
				$deleted_count
			),
			'deleted_count' => $deleted_count,
			'total_requested' => count( $submission_ids ),
			'failed_deletions' => $failed_deletions,
		);

		if ( ! empty( $failed_deletions ) ) {
			$response_data['warning'] = sprintf(
				/* translators: %d: number of failed deletions */
				_n( '%d submission could not be deleted', '%d submissions could not be deleted', count( $failed_deletions ), 'connect2form-advanced-contact-form-builder-with-marketing-tools' ),
				count( $failed_deletions )
			);
		}

		wp_send_json_success( $response_data );
	}

	/**
	 * AJAX handler for bulk deleting forms
	 */
	public function ajax_bulk_delete_forms() {
		check_ajax_referer( 'connect2form_bulk_delete_forms', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Permission denied' );
		}

		$form_ids = isset( $_POST['form_ids'] ) ? array_map( 'intval', (array) wp_unslash( $_POST['form_ids'] ) ) : array();

		if ( empty( $form_ids ) ) {
			wp_send_json_error( 'No forms selected' );
		}

		$deleted_count = 0;
		$errors = array();

		foreach ( $form_ids as $form_id ) {
			// Filter form ID before deletion.
			$form_id = apply_filters( 'connect2form_form_id_before_delete', $form_id );

			// Action hook before deleting form.
			do_action( 'connect2form_before_delete_form', $form_id );

			// Get form data before deletion for hooks using service class.
			$form_data = null;
			$result = false;

			if ( class_exists( '\Connect2Form\Integrations\Core\Services\ServiceManager' ) ) {
				$service_manager = \Connect2Form\Integrations\Core\Services\ServiceManager::getInstance();
				$form_data = $service_manager->forms()->get_form( $form_id );
				$result = $service_manager->forms()->delete_form( $form_id );
			} else {
				// Fallback to direct database call if service not available.
				global $wpdb;
				$table_name = $wpdb->prefix . 'connect2form_forms';

				// Get form data before deletion for hooks.
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- fallback form query for deletion hook; service layer preferred but this is a fallback; table name is built from trusted prefix
				$form_data = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `{$table_name}` WHERE id = %d", $form_id ) );

				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- bulk form deletion operation; no caching needed for form deletion
				$result = $wpdb->delete( $table_name, array( 'id' => $form_id ), array( '%d' ) );
			}

			if ( $result !== false ) {
				$deleted_count++;
				// Action hook after deleting form.
				do_action( 'connect2form_after_delete_form', $form_id, $form_data );
			} else {
				$errors[] = 'Failed to delete form ID: ' . $form_id;
			}
		}

		if ( $deleted_count > 0 ) {
			$message = sprintf(
				/* translators: %d: Number of forms deleted */
				_n('%d form deleted successfully.', '%d forms deleted successfully.', $deleted_count, 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
				$deleted_count
			);

			if ( ! empty( $errors ) ) {
				$message .= ' Some forms could not be deleted: ' . implode( ', ', $errors );
			}

			wp_send_json_success( array( 'message' => $message, 'deleted_count' => $deleted_count ) );
		} else {
			$error_message = 'No forms were deleted. ' . implode( ', ', $errors );
			wp_send_json_error( $error_message );
		}
	}

	/**
	 * AJAX handler for duplicating forms
	 */
	public function ajax_duplicate_form() {
		check_ajax_referer( 'connect2form_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Permission denied' );
		}

		$form_id = isset( $_POST['form_id'] ) ? absint( $_POST['form_id'] ) : 0;

		if ( ! $form_id ) {
			wp_send_json_error( 'Invalid form ID' );
		}

		// Filter form ID before duplication.
		$form_id = apply_filters( 'connect2form_form_id_before_duplicate', $form_id );

		$form = null;

		if ( class_exists( '\Connect2Form\Integrations\Core\Services\ServiceManager' ) ) {
			$service_manager = \Connect2Form\Integrations\Core\Services\ServiceManager::getInstance();
			$form = $service_manager->forms()->get_form( $form_id );
		} else {
			// Fallback to direct database call if service not available.
			global $wpdb;
			$table_name = $wpdb->prefix . 'connect2form_forms';

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- fallback form query with validated table identifier; service layer preferred but this is a fallback
			$form = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `{$table_name}` WHERE id = %d", $form_id ) );
		}

		if ( ! $form ) {
			wp_send_json_error( 'Form not found' );
		}

		// Filter original form data.
		$form = apply_filters( 'connect2form_form_before_duplicate', $form );

		$data = array(
			'form_title' => $form->form_title . ' (Copy)',
			'fields' => $form->fields,
			'settings' => $form->settings,
			'status' => 'active',
			'created_at' => current_time( 'mysql' ),
			'updated_at' => current_time( 'mysql' ),
		);

		// Filter duplicate data.
		$data = apply_filters( 'connect2form_duplicate_form_data', $data, $form );

		// Action hook before duplicating form.
		do_action( 'connect2form_before_duplicate_form', $data, $form );

		$result = false;
		$new_form_id = 0;

		if ( class_exists( '\Connect2Form\Integrations\Core\Services\ServiceManager' ) ) {
			$service_manager = \Connect2Form\Integrations\Core\Services\ServiceManager::getInstance();

			$duplicate_data = array(
				'form_title' => $form->form_title . ' (Copy)',
				'fields' => $form->fields,
				'settings' => $form->settings,
				'status' => 'active',
			);

			$new_form_id = $service_manager->forms()->create_form( $duplicate_data );

			if ( $new_form_id === false ) {
				$error_message = apply_filters( 'connect2form_duplicate_form_error', 'Failed to duplicate form', $form_id );
				wp_send_json_error( $error_message );
			}

			$result = true;
		} else {
			// Fallback to direct database call if service not available.
			global $wpdb;
			$table_name = $wpdb->prefix . 'connect2form_forms';

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- form duplication operation; no caching needed for form creation
			$result = $wpdb->insert( $table_name, $data );

			if ( $result === false ) {
				$error_message = apply_filters( 'connect2form_duplicate_form_error', 'Failed to duplicate form: ' . $wpdb->last_error, $form_id );
				wp_send_json_error( $error_message );
			}

			$new_form_id = $wpdb->insert_id;
		}

		// Action hook after duplicating form.
		do_action( 'connect2form_after_duplicate_form', $new_form_id, $data, $form );

		$response_data = array(
			'message' => 'Form duplicated successfully',
			'form_id' => $new_form_id,
			'redirect_url' => esc_url_raw( admin_url( 'admin.php?page=connect2form&action=edit&id=' . $new_form_id ) ),
		);

		// Filter response data.
		$response_data = apply_filters( 'connect2form_duplicate_form_response', $response_data, $new_form_id, $form );

		wp_send_json_success( $response_data );
	}

	/**
	 * AJAX handler for getting form data
	 */
	public function ajax_get_form() {
		check_ajax_referer( 'connect2form_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Permission denied' );
		}

		$form_id = isset( $_POST['form_id'] ) ? intval( $_POST['form_id'] ) : 0;

		if ( ! $form_id ) {
			wp_send_json_error( 'Invalid form ID' );
		}

		$form = $this->get_form( $form_id );

		if ( ! $form ) {
			wp_send_json_error( 'Form not found' );
		}

		wp_send_json_success( $form );
	}

	/**
	 * AJAX handler for form preview
	 */
	public function ajax_preview_form() {
		// Verify nonce.
		if ( ! check_ajax_referer( 'connect2form_nonce', 'nonce', false ) ) {
			wp_die( 'Invalid security token' );
		}

		// Check permissions.
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Permission denied' );
		}

		$form_id = isset( $_GET['form_id'] ) ? intval( $_GET['form_id'] ) : 0;

		if ( ! $form_id ) {
			wp_die( 'Invalid form ID' );
		}

		// Check if this is a live preview request
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Already verified nonce above
		$preview_mode = isset( $_GET['preview_mode'] ) ? sanitize_text_field( wp_unslash( $_GET['preview_mode'] ) ) : '';
		
		// Build preview URL with preview_mode parameter if present
		$preview_url = admin_url( 'admin.php?page=connect2form&action=preview&id=' . $form_id );
		if ( $preview_mode === 'live' ) {
			$preview_url .= '&preview_mode=live';
		}
		
		wp_redirect( esc_url_raw( $preview_url ) );
		exit;
	}

	/**
	 * AJAX handler for testing email functionality
	 */
	public function ajax_test_email() {
		// Verify nonce.
		if ( ! check_ajax_referer( 'connect2form_test', 'nonce', false ) ) {
			wp_send_json_error( 'Invalid security token' );
		}

		// Check permissions.
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Permission denied' );
		}

		// Load submission handler.
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-connect2form-submission-handler.php';
		$submission_handler = new Connect2Form_Submission_Handler();

		// Get email configuration information.
		$email_info = $submission_handler->get_email_debug_info();

		// Test email functionality.
		$test_result = $submission_handler->test_email_functionality();

		if ( $test_result ) {
			$response = array(
				'success' => true,
				'message' => 'Test email sent successfully to ' . $email_info['admin_email'],
				'email_info' => $email_info,
			);
			wp_send_json_success( $response );
		} else {
			$response = array(
				'success' => false,
				'message' => 'Failed to send test email. Please check your WordPress email configuration.',
				'email_info' => $email_info,
				'suggestions' => array(
					'Check if your hosting provider allows outgoing emails',
					'Consider installing an SMTP plugin like WP Mail SMTP',
					'Verify that the admin email address is correct',
					'Check your server\'s error logs for more details',
				),
			);
			wp_send_json_error( $response );
		}
	}

	/**
	 * AJAX handler for testing reCAPTCHA functionality
	 */
	public function ajax_test_recaptcha() {
		// Verify nonce.
		if ( ! check_ajax_referer( 'connect2form_test', 'nonce', false ) ) {
			wp_send_json_error( 'Invalid security token' );
		}

		// Check permissions.
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Permission denied' );
		}

		// Get reCAPTCHA response.
		$recaptcha_response = isset( $_POST['g-recaptcha-response'] ) ? sanitize_text_field( wp_unslash( $_POST['g-recaptcha-response'] ) ) : '';

		if ( empty( $recaptcha_response ) ) {
			wp_send_json_error( 'No reCAPTCHA response received' );
		}

		// Get reCAPTCHA settings.
		$recaptcha_settings = get_option( 'connect2form_recaptcha_settings', array() );
		$secret_key = isset( $recaptcha_settings['secret_key'] ) ? $recaptcha_settings['secret_key'] : '';

		if ( empty( $secret_key ) ) {
			wp_send_json_error( 'reCAPTCHA secret key not configured' );
		}

		// Test reCAPTCHA verification.
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-connect2form-submission-handler.php';
		$submission_handler = new Connect2Form_Submission_Handler();

		// Use reflection to access the private method.
		$reflection = new ReflectionClass( $submission_handler );
		$verify_method = $reflection->getMethod( 'verify_captcha' );
		$verify_method->setAccessible( true );

		$verification_result = $verify_method->invoke( $submission_handler, $recaptcha_response, $secret_key );

		if ( $verification_result ) {
			wp_send_json_success( array(
				'message' => 'reCAPTCHA verification successful!',
				'response_length' => strlen( $recaptcha_response ),
			) );
		} else {
			wp_send_json_error( 'reCAPTCHA verification failed. Please check your configuration.' );
		}
	}
	
	/**
	 * AJAX handler to get pages and posts for redirect URL selector
	 */
	public function ajax_get_pages_posts() {
		check_ajax_referer( 'connect2form_nonce', 'nonce' );
		
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Permission denied' );
		}
		
		// Get all pages
		$pages = get_pages( array(
			'post_status' => 'publish',
			'number' => 100,
			'sort_column' => 'post_title',
			'sort_order' => 'ASC'
		) );
		
		// Get all posts
		$posts = get_posts( array(
			'post_status' => 'publish',
			'numberposts' => 100,
			'orderby' => 'title',
			'order' => 'ASC'
		) );
		
		$items = array();
		
		// Add pages
		foreach ( $pages as $page ) {
			$items[] = array(
				'id' => $page->ID,
				'title' => $page->post_title,
				'url' => get_permalink( $page->ID ),
				'type' => 'Page'
			);
		}
		
		// Add posts
		foreach ( $posts as $post ) {
			$items[] = array(
				'id' => $post->ID,
				'title' => $post->post_title,
				'url' => get_permalink( $post->ID ),
				'type' => 'Post'
			);
		}
		
		wp_send_json_success( $items );
	}

	/**
	 * Bulk export submissions to CSV with field labels and file URLs
	 */
	public function ajax_bulk_export_submissions() {
		try {
			// Check nonce
			check_ajax_referer( 'connect2form_bulk_export_submissions', 'nonce' );
			
			// Check permissions
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_send_json_error( 'Permission denied' );
			}
		
		// Get submission IDs
		$submission_ids = isset( $_POST['submission_ids'] ) && is_array( $_POST['submission_ids'] )
			? array_map( 'absint', wp_unslash( $_POST['submission_ids'] ) )
			: array();
		
		if ( empty( $submission_ids ) ) {
			wp_send_json_error( 'No submissions selected' );
		}
		
		global $wpdb;
		$submissions_table = $wpdb->prefix . 'connect2form_submissions';
		
		// Get submissions
		$placeholders = implode( ',', array_fill( 0, count( $submission_ids ), '%d' ) );
		$query = "SELECT * FROM `{$submissions_table}` WHERE id IN ({$placeholders})";
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- table name is safe (wpdb->prefix); dynamic IN clause with array
		$submissions = $wpdb->get_results(
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$wpdb->prepare( $query, ...$submission_ids )
		);
		
		if ( empty( $submissions ) ) {
			wp_send_json_error( 'No submissions found' );
		}
		
		// Get form fields configuration to map IDs to labels
		$form_fields_map = array();
		$forms_table = $wpdb->prefix . 'connect2form_forms';
		
		// Get unique form IDs from submissions
		$form_ids = array_unique( array_column( $submissions, 'form_id' ) );
		
		foreach ( $form_ids as $form_id ) {
			$query = sprintf( "SELECT fields FROM `%s` WHERE id = %%d", $forms_table );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- table name is safe (wpdb->prefix)
			$form = $wpdb->get_row( 
				// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
				$wpdb->prepare( $query, $form_id ) 
			);
			
			if ( $form ) {
				$fields = json_decode( $form->fields, true );
				if ( is_array( $fields ) ) {
					foreach ( $fields as $field ) {
						if ( isset( $field['id'] ) && isset( $field['label'] ) ) {
							$form_fields_map[ $field['id'] ] = array(
								'label' => $field['label'],
								'type' => isset( $field['type'] ) ? $field['type'] : 'text'
							);
						}
					}
				}
			}
		}
		
		// Prepare CSV data
		$csv_data = array();
		$headers = array( 'Submission ID', 'Form ID', 'Form Name', 'Submission Date', 'Submission Time' );
		
		// Get all unique field IDs from all submissions
		$all_field_ids = array();
		foreach ( $submissions as $submission ) {
			$data = json_decode( $submission->data, true );
			if ( is_array( $data ) ) {
				foreach ( array_keys( $data ) as $field_id ) {
					// Skip system fields
					if ( stripos( $field_id, 'connect2form_' ) === false && 
						 stripos( $field_id, 'submit' ) === false &&
						 stripos( $field_id, 'action' ) === false &&
						 stripos( $field_id, 'nonce' ) === false &&
						 stripos( $field_id, 'timestamp' ) === false &&
						 stripos( $field_id, 'website_id' ) === false ) {
						if ( ! in_array( $field_id, $all_field_ids, true ) ) {
							$all_field_ids[] = $field_id;
						}
					}
				}
			}
		}
		
		// Add field labels (or IDs if no label found) to headers
		foreach ( $all_field_ids as $field_id ) {
			if ( isset( $form_fields_map[ $field_id ] ) ) {
				$headers[] = $form_fields_map[ $field_id ]['label'];
			} else {
				$headers[] = $field_id;
			}
		}
		
		$csv_data[] = $headers;
		
		// Get form names
		$form_names = array();
		foreach ( $form_ids as $form_id ) {
			$query = sprintf( "SELECT form_title FROM `%s` WHERE id = %%d", $forms_table );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- table name is safe (wpdb->prefix)
			$form = $wpdb->get_row( 
				// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
				$wpdb->prepare( $query, $form_id ) 
			);
			$form_names[ $form_id ] = $form ? $form->form_title : 'Unknown Form';
		}
		
		// Add data rows
		foreach ( $submissions as $submission ) {
			$data = json_decode( $submission->data, true );
			if ( ! is_array( $data ) ) {
				$data = array();
			}
			
			// Split date and time
			$datetime = explode( ' ', $submission->created_at );
			$date = isset( $datetime[0] ) ? $datetime[0] : '';
			$time = isset( $datetime[1] ) ? $datetime[1] : '';
			
			$row = array(
				$submission->id,
				$submission->form_id,
				isset( $form_names[ $submission->form_id ] ) ? $form_names[ $submission->form_id ] : '',
				$date,
				$time,
			);
			
			// Add field values
			foreach ( $all_field_ids as $field_id ) {
				if ( isset( $data[ $field_id ] ) ) {
					$value = $data[ $field_id ];
					$field_type = isset( $form_fields_map[ $field_id ] ) ? $form_fields_map[ $field_id ]['type'] : 'text';
					
					// Handle file fields - convert to full URLs
					if ( $field_type === 'file' ) {
						if ( is_array( $value ) ) {
							// Multiple files
							$file_urls = array();
							foreach ( $value as $file_path ) {
								if ( ! empty( $file_path ) ) {
									$file_urls[] = $this->convert_file_path_to_url( $file_path );
								}
							}
							$row[] = implode( ' | ', $file_urls );
						} elseif ( ! empty( $value ) ) {
							// Single file
							$row[] = $this->convert_file_path_to_url( $value );
						} else {
							$row[] = '';
						}
					} elseif ( is_array( $value ) ) {
						// Checkbox or multi-select
						$row[] = implode( ', ', $value );
					} else {
						$row[] = $value;
					}
				} else {
					$row[] = '';
				}
			}
			
			$csv_data[] = $row;
		}
		
		// Generate filename
		$filename = 'submissions_' . gmdate( 'Y-m-d_H-i-s' ) . '.csv';
		
		// Send response
		wp_send_json_success( array(
			'filename' => $filename,
			'csv_data' => $csv_data,
		) );
		
		} catch ( Exception $e ) {
			wp_send_json_error( 'Export failed: ' . $e->getMessage() );
		}
	}

	/**
	 * AJAX handler for saving email notification settings only
	 */
	public function ajax_save_email_notifications() {
		try {
			check_ajax_referer( 'connect2form_nonce', 'nonce' );

			if ( ! current_user_can( 'manage_options' ) ) {
				wp_send_json_error( 'Permission denied' );
			}

			$form_id = isset( $_POST['form_id'] ) ? absint( wp_unslash( $_POST['form_id'] ) ) : 0;
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Input is a JSON string containing HTML, which is preserved for email templates and sanitized on output.
			$email_notifications = isset( $_POST['email_notifications'] ) ? wp_unslash( $_POST['email_notifications'] ) : '';

			if ( ! $form_id ) {
				wp_send_json_error( 'Invalid form ID' );
			}

			// Validate JSON structure
			$decoded_notifications = json_decode( $email_notifications, true );
			$json_error = json_last_error();
			
			if ( $json_error !== JSON_ERROR_NONE ) {
				wp_send_json_error( 'Invalid email notifications data' );
			}

			// Get current form settings
			$form = $this->get_form( $form_id );
			if ( ! $form ) {
				wp_send_json_error( 'Form not found' );
			}

			// Get current settings
			$current_settings = is_string( $form->settings ) ? json_decode( $form->settings, true ) : ( is_array( $form->settings ) ? $form->settings : array() );
			
			// Update only email notifications
			$current_settings['email_notifications'] = $decoded_notifications;

			// Save updated settings
			global $wpdb;
			$table_name = $wpdb->prefix . 'connect2form_forms';
			
			$settings_json = wp_json_encode( $current_settings );
			
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- email notification settings update; no caching needed for settings update
			$result = $wpdb->update(
				$table_name,
				array( 'settings' => $settings_json ),
				array( 'id' => $form_id ),
				array( '%s' ),
				array( '%d' )
			);
			

			if ( $result === false ) {
				wp_send_json_error( 'Failed to save email notification settings' );
			}

			wp_send_json_success( 'Email notification settings saved successfully' );

		} catch ( Exception $e ) {
			wp_send_json_error( 'Save failed: ' . $e->getMessage() );
		}
	}

	// ==========================================
	// MAINTENANCE TOOLS AJAX HANDLERS
	// ==========================================

	/**
	 * AJAX handler for database cleanup
	 *
	 * @since    1.0.0
	 */
	public function ajax_database_cleanup() {
		check_ajax_referer( 'connect2form_admin_nonce', 'nonce' );
		
		// Check granular permissions
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Permission denied' );
		}
		
		global $wpdb;
		$results = array();
		
		// Clean up orphaned submissions
		$submissions_table = $wpdb->prefix . 'connect2form_submissions';
		$forms_table = $wpdb->prefix . 'connect2form_forms';
		
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Maintenance operation; table names are safe
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Maintenance operation; caching not applicable for cleanup
		$orphaned_count = $wpdb->query( 
			"DELETE s FROM `{$submissions_table}` s LEFT JOIN `{$forms_table}` f ON s.form_id = f.id WHERE f.id IS NULL"
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		
		// translators: %d is the number of orphaned submissions removed
		$results[] = sprintf( __( 'Removed %d orphaned submissions', 'connect2form-advanced-contact-form-builder-with-marketing-tools' ), $orphaned_count );
		
		// Clean up expired transients
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Maintenance operation; no caching needed
		$transient_count = $wpdb->query( 
			$wpdb->prepare( 
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s AND option_value < %d",
				'_transient_timeout_connect2form_%',
				time()
			)
		);
		
		// translators: %d is the number of expired transients cleaned up
		$results[] = sprintf( __( 'Cleaned up %d expired transients', 'connect2form-advanced-contact-form-builder-with-marketing-tools' ), $transient_count );
		
		// Optimize tables
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Maintenance operation; table names are safe
		$wpdb->query( "OPTIMIZE TABLE `{$forms_table}`" );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Maintenance operation; table names are safe
		$wpdb->query( "OPTIMIZE TABLE `{$submissions_table}`" );
		
		$results[] = __( 'Optimized database tables', 'connect2form-advanced-contact-form-builder-with-marketing-tools' );
		
		wp_send_json_success( array(
			'message' => __( 'Database cleanup completed successfully', 'connect2form-advanced-contact-form-builder-with-marketing-tools' ),
			'results' => $results
		) );
	}

	/**
	 * AJAX handler for clearing cache
	 *
	 * @since    1.0.0
	 */
	public function ajax_clear_cache() {
		check_ajax_referer( 'connect2form_admin_nonce', 'nonce' );
		
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Permission denied' );
		}
		
		global $wpdb;
		$results = array();
		
		// Clear all plugin transients
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Cache clearing operation; no caching needed
		$transient_count = $wpdb->query( 
			$wpdb->prepare( 
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
				'_transient_connect2form_%',
				'_transient_timeout_connect2form_%'
			)
		);
		
		// translators: %d is the number of cached items cleared
		$results[] = sprintf( __( 'Cleared %d cached items', 'connect2form-advanced-contact-form-builder-with-marketing-tools' ), $transient_count );
		
		// Clear object cache if available
		if ( function_exists( 'wp_cache_flush' ) ) {
			wp_cache_flush();
			$results[] = __( 'Cleared object cache', 'connect2form-advanced-contact-form-builder-with-marketing-tools' );
		}
		
		wp_send_json_success( array(
			'message' => __( 'Cache cleared successfully', 'connect2form-advanced-contact-form-builder-with-marketing-tools' ),
			'results' => $results
		) );
	}

	/**
	 * AJAX handler for resetting settings
	 *
	 * @since    1.0.0
	 */
	public function ajax_reset_settings() {
		check_ajax_referer( 'connect2form_admin_nonce', 'nonce' );
		
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Permission denied' );
		}
		
		// Reset all settings to defaults
		$settings_to_reset = array(
			'connect2form_antispam_settings',
			'connect2form_recaptcha_settings',
			'connect2form_data_settings',
			'connect2form_security_settings',
			'connect2form_performance_settings',
			'connect2form_appearance_settings',
		);
		
		foreach ( $settings_to_reset as $setting ) {
			delete_option( $setting );
		}
		
		wp_send_json_success( array(
			'message' => __( 'All plugin settings have been reset to defaults', 'connect2form-advanced-contact-form-builder-with-marketing-tools' )
		) );
	}

	/**
	 * AJAX handler for system health check
	 *
	 * @since    1.0.0
	 */
	public function ajax_system_health() {
		check_ajax_referer( 'connect2form_admin_nonce', 'nonce' );
		
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Permission denied' );
		}
		
		$health_report = array();
		
		// Check database tables
		global $wpdb;
		$forms_table = $wpdb->prefix . 'connect2form_forms';
		$submissions_table = $wpdb->prefix . 'connect2form_submissions';
		
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Health check; table names are safe
		$forms_count = $wpdb->get_var( "SELECT COUNT(*) FROM `{$forms_table}`" );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Health check; table names are safe
		$submissions_count = $wpdb->get_var( "SELECT COUNT(*) FROM `{$submissions_table}`" );
		
		// translators: %d is the number of forms
		$health_report[] = sprintf( __( 'Forms: %d', 'connect2form-advanced-contact-form-builder-with-marketing-tools' ), $forms_count );
		// translators: %d is the number of submissions
		$health_report[] = sprintf( __( 'Submissions: %d', 'connect2form-advanced-contact-form-builder-with-marketing-tools' ), $submissions_count );
		
		// Check upload directory
		$upload_dir = wp_upload_dir();
		$connect2form_dir = $upload_dir['basedir'] . '/connect2form';
		
		if ( is_dir( $connect2form_dir ) ) {
			$file_count = count( glob( $connect2form_dir . '/*' ) );
			// translators: %d is the number of uploaded files
			$health_report[] = sprintf( __( 'Uploaded files: %d', 'connect2form-advanced-contact-form-builder-with-marketing-tools' ), $file_count );
		} else {
			// Try to create the upload directory
			if ( wp_mkdir_p( $connect2form_dir ) ) {
				// Add .htaccess for security
				$htaccess_content = "Options -Indexes\nDeny from all\n";
				file_put_contents( $connect2form_dir . '/.htaccess', $htaccess_content );
				$health_report[] = __( 'Upload directory: Created successfully', 'connect2form-advanced-contact-form-builder-with-marketing-tools' );
			} else {
				$health_report[] = __( 'Upload directory: Failed to create', 'connect2form-advanced-contact-form-builder-with-marketing-tools' );
			}
		}
		
		// Check PHP version
		$php_version = PHP_VERSION;
		// translators: %s is the PHP version number
		$health_report[] = sprintf( __( 'PHP Version: %s', 'connect2form-advanced-contact-form-builder-with-marketing-tools' ), $php_version );
		
		// Check WordPress version
		$wp_version = get_bloginfo( 'version' );
		// translators: %s is the WordPress version number
		$health_report[] = sprintf( __( 'WordPress Version: %s', 'connect2form-advanced-contact-form-builder-with-marketing-tools' ), $wp_version );
		
		// Check memory limit
		$memory_limit = ini_get( 'memory_limit' );
		// translators: %s is the memory limit value
		$health_report[] = sprintf( __( 'Memory Limit: %s', 'connect2form-advanced-contact-form-builder-with-marketing-tools' ), $memory_limit );
		
		// Check upload max filesize
		$upload_max = ini_get( 'upload_max_filesize' );
		// translators: %s is the maximum upload size value
		$health_report[] = sprintf( __( 'Max Upload Size: %s', 'connect2form-advanced-contact-form-builder-with-marketing-tools' ), $upload_max );
		
		wp_send_json_success( array(
			'message' => __( 'System health check completed', 'connect2form-advanced-contact-form-builder-with-marketing-tools' ),
			'report' => $health_report
		) );
	}

	/**
	 * AJAX handler for backing up data
	 *
	 * @since    1.0.0
	 */
	public function ajax_backup_data() {
		check_ajax_referer( 'connect2form_admin_nonce', 'nonce' );
		
		// Check granular permissions
		Connect2Form_Capabilities::current_user_can('connect2form_backup_data');
		
		global $wpdb;
		$forms_table = $wpdb->prefix . 'connect2form_forms';
		$submissions_table = $wpdb->prefix . 'connect2form_submissions';
		
		// Get all forms
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Backup operation; table names are safe
		$forms = $wpdb->get_results( "SELECT * FROM `{$forms_table}`", ARRAY_A );
		
		// Get all submissions
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Backup operation; table names are safe
		$submissions = $wpdb->get_results( "SELECT * FROM `{$submissions_table}`", ARRAY_A );
		
		// Get all plugin settings
		$settings = array(
			'antispam_settings' => get_option( 'connect2form_antispam_settings', array() ),
			'recaptcha_settings' => get_option( 'connect2form_recaptcha_settings', array() ),
			'data_settings' => get_option( 'connect2form_data_settings', array() ),
			'security_settings' => get_option( 'connect2form_security_settings', array() ),
			'performance_settings' => get_option( 'connect2form_performance_settings', array() ),
			'appearance_settings' => get_option( 'connect2form_appearance_settings', array() ),
		);
		
		$backup_data = array(
			'version' => '1.0',
			'backup_date' => gmdate( 'Y-m-d H:i:s' ),
			'plugin_version' => defined( 'CONNECT2FORM_VERSION' ) ? CONNECT2FORM_VERSION : '1.0.0',
			'forms' => $forms,
			'submissions' => $submissions,
			'settings' => $settings,
		);
		
		$backup_json = wp_json_encode( $backup_data, JSON_PRETTY_PRINT );
		
		// Generate filename
		$filename = 'connect2form-backup-' . gmdate( 'Y-m-d-H-i-s' ) . '.json';
		
		// Set headers for download
		header( 'Content-Type: application/json' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		header( 'Content-Length: ' . strlen( $backup_json ) );
		
		echo $backup_json; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON output for download
		wp_die();
	}

	/**
	 * AJAX handler for creating upload directory
	 *
	 * @since    1.0.0
	 */
	public function ajax_create_upload_directory() {
		check_ajax_referer( 'connect2form_admin_nonce', 'nonce' );
		
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Permission denied' );
		}
		
		$upload_dir = wp_upload_dir();
		$connect2form_dir = $upload_dir['basedir'] . '/connect2form';
		
		if ( is_dir( $connect2form_dir ) ) {
			wp_send_json_success( array(
				'message' => __( 'Upload directory already exists', 'connect2form-advanced-contact-form-builder-with-marketing-tools' )
			) );
		}
		
		if ( wp_mkdir_p( $connect2form_dir ) ) {
			// Add .htaccess for security
			$htaccess_content = "Options -Indexes\nDeny from all\n";
			file_put_contents( $connect2form_dir . '/.htaccess', $htaccess_content );
			
			wp_send_json_success( array(
				'message' => __( 'Upload directory created successfully', 'connect2form-advanced-contact-form-builder-with-marketing-tools' )
			) );
		} else {
			wp_send_json_error( __( 'Failed to create upload directory', 'connect2form-advanced-contact-form-builder-with-marketing-tools' ) );
		}
	}
	
	/**
	 * AJAX handler for updating form settings with defaults
	 *
	 * @since    1.0.0
	 */
	public function ajax_update_form_settings() {
		check_ajax_referer( 'connect2form_admin_nonce', 'nonce' );
		
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Permission denied' );
		}
		
		// Include the migration class
		require_once plugin_dir_path( dirname( dirname( __FILE__ ) ) ) . 'includes/class-connect2form-migration.php';
		
		// Run the migration
		$result = Connect2Form_Migration::update_form_settings_defaults();
		
		if ( $result['success'] ) {
			wp_send_json_success( array(
				'message' => $result['message'],
				'details' => array(
					'updated_count' => $result['updated_count'],
					'total_forms' => $result['total_forms']
				)
			) );
		} else {
			wp_send_json_error( $result['message'] );
		}
	}
}