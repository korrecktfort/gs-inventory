<?php

if ( ! function_exists( 'gs_ajax_update_item_fields' ) ) {
	function gs_ajax_update_item_fields(): void {
		$nonce = isset( $_POST['nonce'] )
			? sanitize_text_field( wp_unslash( (string) $_POST['nonce'] ) )
			: '';

		if ( ! wp_verify_nonce( $nonce, 'gs_update_item_fields' ) ) {
			wp_send_json_error( array( 'message' => 'Invalid request.' ), 403 );
		}

		if ( ! gs_can_manage_inventory() ) {
			wp_send_json_error( array( 'message' => 'You need to be logged in to edit an item.' ), 403 );
		}

		$item_id = isset( $_POST['item_id'] ) ? (int) $_POST['item_id'] : 0;
		$item    = get_post( $item_id );

		if ( ! $item || 'item' !== $item->post_type ) {
			wp_send_json_error( array( 'message' => 'Item not found.' ), 404 );
		}

		$item_title           = sanitize_text_field( wp_unslash( (string) ( $_POST['item_title'] ?? '' ) ) );
		$stock_total_raw      = isset( $_POST['stock_total'] ) ? trim( (string) wp_unslash( $_POST['stock_total'] ) ) : '';
		$stock_total          = ( $stock_total_raw !== '' ) ? max( 0, (int) $stock_total_raw ) : 0;
		$condition_id         = isset( $_POST['condition'] ) ? (int) $_POST['condition'] : 0;
		$storage_location_id  = isset( $_POST['storage_location'] ) ? (int) $_POST['storage_location'] : 0;

		$acquisition_year_raw  = isset( $_POST['acquisition_year'] ) ? trim( (string) wp_unslash( $_POST['acquisition_year'] ) ) : '';
		$acquisition_year      = ( $acquisition_year_raw !== '' ) ? (int) $acquisition_year_raw : 0;
		$acquisition_value_raw = isset( $_POST['acquisition_value'] ) ? trim( (string) wp_unslash( $_POST['acquisition_value'] ) ) : '';
		$acquisition_value     = ( $acquisition_value_raw !== '' ) ? (float) $acquisition_value_raw : 0;
		$acquisition_method_id = isset( $_POST['acquisition_method'] ) ? (int) $_POST['acquisition_method'] : 0;
		$notes                 = isset( $_POST['notes'] ) ? sanitize_textarea_field( wp_unslash( (string) $_POST['notes'] ) ) : '';

		$tag_ids = array();
		// filter_input( INPUT_POST, ... ) is unreliable for multipart/form-data requests (used here for file uploads) - read $_POST directly instead.
		if ( isset( $_POST['tags'] ) && is_array( $_POST['tags'] ) ) {
			$tag_ids = array_values( array_filter( array_map( 'intval', wp_unslash( $_POST['tags'] ) ) ) );
		}

		if ( $condition_id > 0 && ! get_term( $condition_id, 'item_condition' ) ) {
			$condition_id = 0;
		}

		if ( $storage_location_id > 0 && ! get_term( $storage_location_id, 'storage_locations' ) ) {
			$storage_location_id = 0;
		}

		if ( $acquisition_method_id > 0 && ! get_term( $acquisition_method_id, 'acquisition_method' ) ) {
			$acquisition_method_id = 0;
		}

		if ( ! function_exists( 'gs_get_loaned_quantities_map' ) ) {
			require_once get_template_directory() . '/inc/loans/loan-queries.php';
		}

		$loaned_quantity = (int) ( gs_get_loaned_quantities_map()[ $item_id ] ?? 0 );

		if ( $stock_total < $loaned_quantity ) {
			wp_send_json_error(
				array(
					'message' => sprintf( 'Stock cannot be lower than the %d item(s) currently on loan.', $loaned_quantity ),
				),
				400
			);
		}

		$old_title  = $item->post_title;
		$old_values = array(
			'stock_total'        => (int) get_field( 'stock_total', $item_id ),
			'tags'               => array_map( 'intval', (array) get_field( 'tags', $item_id ) ),
			'storage_location'   => (int) get_field( 'storage_location', $item_id ),
			'condition'          => (int) get_field( 'condition', $item_id ),
			'acquisition_year'   => (int) get_field( 'acquisition_year', $item_id ),
			'acquisition_value'  => (float) get_field( 'acquisition_value', $item_id ),
			'acquisition_method' => (int) get_field( 'acquisition_method', $item_id ),
			'notes'              => (string) get_field( 'notes', $item_id ),
		);

		if ( $item_title !== '' ) {
			wp_update_post(
				array(
					'ID'         => $item_id,
					'post_title' => $item_title,
				)
			);
		}

		update_field( 'stock_total', $stock_total, $item_id );
		update_field( 'tags', $tag_ids, $item_id );
		update_field( 'storage_location', $storage_location_id, $item_id );
		update_field( 'condition', $condition_id, $item_id );
		update_field( 'acquisition_year', $acquisition_year, $item_id );
		update_field( 'acquisition_value', $acquisition_value, $item_id );
		update_field( 'acquisition_method', $acquisition_method_id, $item_id );
		update_field( 'notes', $notes, $item_id );

		gs_sync_item_image_gallery_field( 'images', $item_id );
		gs_sync_item_image_gallery_field( 'receipts', $item_id );

		$new_values = array(
			'stock_total'        => $stock_total,
			'tags'               => $tag_ids,
			'storage_location'   => $storage_location_id,
			'condition'          => $condition_id,
			'acquisition_year'   => $acquisition_year,
			'acquisition_value'  => $acquisition_value,
			'acquisition_method' => $acquisition_method_id,
			'notes'              => $notes,
		);

		$changes = array();

		if ( $item_title !== '' && $item_title !== $old_title ) {
			$changes['title'] = array(
				'from' => $old_title,
				'to'   => $item_title,
			);
		}

		foreach ( $new_values as $field => $new_value ) {
			$old_value = $old_values[ $field ];

			if ( is_array( $old_value ) ) {
				sort( $old_value );
			}

			if ( is_array( $new_value ) ) {
				sort( $new_value );
			}

			if ( $old_value !== $new_value ) {
				$changes[ $field ] = array(
					'from' => $old_value,
					'to'   => $new_value,
				);
			}
		}

		if ( ! empty( $changes ) ) {
			gs_log_activity( 'item_updated', 'item', $item_id, sprintf( 'Updated item "%s".', get_the_title( $item_id ) ), $changes );
		}

		wp_send_json_success(
			array(
				'html' => gs_get_item_modal_dialog_html( $item_id ),
			)
		);
	}
}
add_action( 'wp_ajax_gs_update_item_fields', 'gs_ajax_update_item_fields' );

if ( ! function_exists( 'gs_sync_item_image_gallery_field' ) ) {
	// Keeps existing gallery images (minus any the editor removed) and appends newly uploaded files.
	function gs_sync_item_image_gallery_field( string $field_name, int $item_id ): void {
		$removed_ids_raw = isset( $_POST[ $field_name . '_removed_ids' ] )
			? sanitize_text_field( wp_unslash( (string) $_POST[ $field_name . '_removed_ids' ] ) )
			: '';
		$removed_ids = array_filter( array_map( 'intval', explode( ',', $removed_ids_raw ) ) );

		$current_ids = array_map( 'intval', (array) get_field( $field_name, $item_id ) );
		$kept_ids    = array_values( array_diff( $current_ids, $removed_ids ) );

		if ( ! empty( $_FILES[ $field_name ] ) && is_array( $_FILES[ $field_name ]['name'] ?? null ) ) {
			require_once ABSPATH . 'wp-admin/includes/image.php';
			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/media.php';

			$file_count = count( $_FILES[ $field_name ]['name'] );

			for ( $file_index = 0; $file_index < $file_count; $file_index++ ) {
				if ( empty( $_FILES[ $field_name ]['name'][ $file_index ] ) ) {
					continue;
				}

				$_FILES['gs_single_item_image'] = array(
					'name'     => $_FILES[ $field_name ]['name'][ $file_index ],
					'type'     => $_FILES[ $field_name ]['type'][ $file_index ],
					'tmp_name' => $_FILES[ $field_name ]['tmp_name'][ $file_index ],
					'error'    => $_FILES[ $field_name ]['error'][ $file_index ],
					'size'     => $_FILES[ $field_name ]['size'][ $file_index ],
				);

				$attachment_id = media_handle_upload( 'gs_single_item_image', $item_id );

				if ( ! is_wp_error( $attachment_id ) ) {
					$kept_ids[] = $attachment_id;
				}
			}

			unset( $_FILES['gs_single_item_image'] );
		}

		update_field( $field_name, $kept_ids, $item_id );
	}
}
