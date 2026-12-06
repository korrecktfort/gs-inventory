<?php

if ( ! function_exists( 'gs_handle_create_item' ) ) {
	function gs_handle_create_item(): array {
		$request_method = isset( $_SERVER['REQUEST_METHOD'] )
			? sanitize_text_field( wp_unslash( (string) $_SERVER['REQUEST_METHOD'] ) )
			: 'GET';

		if ( strtoupper( $request_method ) !== 'POST' ) {
			return array();
		}

		if ( empty( $_POST['create_item_submit'] ) ) {
			return array();
		}

		$nonce = isset( $_POST['create_item_nonce'] )
			? sanitize_text_field( wp_unslash( (string) $_POST['create_item_nonce'] ) )
			: '';

		if ( $nonce === '' || ! wp_verify_nonce( $nonce, 'create_item_action' ) ) {
			return array(
				'success' => false,
				'message' => 'Security check failed.',
			);
		}

		if ( ! gs_can_manage_inventory() ) {
			return array(
				'success' => false,
				'message' => 'You need to be logged in to create an item.',
			);
		}

		$item_title          = sanitize_text_field( wp_unslash( (string) ( $_POST['item_title'] ?? '' ) ) );
		$stock_total_raw     = isset( $_POST['stock_total'] ) ? trim( (string) wp_unslash( $_POST['stock_total'] ) ) : '';
		$has_stock_total     = $stock_total_raw !== '';
		$stock_total         = $has_stock_total ? (int) $stock_total_raw : 0;
		$condition_id        = isset( $_POST['condition'] ) ? (int) $_POST['condition'] : 0;
		$storage_location_id = isset( $_POST['storage_location'] ) ? (int) $_POST['storage_location'] : 0;

		$acquisition_year_raw   = isset( $_POST['acquisition_year'] ) ? trim( (string) wp_unslash( $_POST['acquisition_year'] ) ) : '';
		$acquisition_year       = ( $acquisition_year_raw !== '' ) ? (int) $acquisition_year_raw : 0;
		$acquisition_value_raw  = isset( $_POST['acquisition_value'] ) ? trim( (string) wp_unslash( $_POST['acquisition_value'] ) ) : '';
		$acquisition_value      = ( $acquisition_value_raw !== '' ) ? (float) $acquisition_value_raw : 0;
		$acquisition_method_id  = isset( $_POST['acquisition_method'] ) ? (int) $_POST['acquisition_method'] : 0;
		$notes                  = isset( $_POST['notes'] ) ? sanitize_textarea_field( wp_unslash( (string) $_POST['notes'] ) ) : '';

		$tag_ids     = array();
		$raw_tag_ids = filter_input( INPUT_POST, 'tags', FILTER_VALIDATE_INT, FILTER_REQUIRE_ARRAY );
		if ( is_array( $raw_tag_ids ) ) {
			$tag_ids = array_values( array_filter( array_map( 'intval', $raw_tag_ids ) ) );
		}

		$has_images = false;
		if ( ! empty( $_FILES['images'] ) && is_array( $_FILES['images']['name'] ?? null ) ) {
			foreach ( $_FILES['images']['name'] as $uploaded_name ) {
				if ( ! empty( $uploaded_name ) ) {
					$has_images = true;
					break;
				}
			}
		}

		if ( $item_title === '' && ! $has_stock_total && ! $has_images ) {
			return array(
				'success' => false,
				'message' => 'Please provide at least a name, stock total, or image.',
			);
		}

		if ( $has_stock_total && $stock_total < 0 ) {
			return array(
				'success' => false,
				'message' => 'Stock total cannot be negative.',
			);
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

		$item_id = wp_insert_post(
			array(
				'post_type'   => 'item',
				'post_status' => 'publish',
				'post_title'  => ( $item_title !== '' ) ? $item_title : '#' . substr( bin2hex( random_bytes( 3 ) ), 0, 5 ),
				'post_author' => get_current_user_id(),
			)
		);

		if ( is_wp_error( $item_id ) || ! $item_id ) {
			return array(
				'success' => false,
				'message' => 'Item could not be created.',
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

		gs_upload_item_image_gallery_field( 'images', $item_id );
		gs_upload_item_image_gallery_field( 'receipts', $item_id );

		gs_log_activity( 'item_created', 'item', $item_id, sprintf( 'Created item "%s".', get_the_title( $item_id ) ) );

		return array(
			'success' => true,
			'item_id' => $item_id,
		);
	}
}

if ( ! function_exists( 'gs_upload_item_image_gallery_field' ) ) {
	function gs_upload_item_image_gallery_field( string $field_name, int $item_id ): void {
		if ( empty( $_FILES[ $field_name ] ) || ! is_array( $_FILES[ $field_name ]['name'] ?? null ) ) {
			return;
		}

		require_once ABSPATH . 'wp-admin/includes/image.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';

		$uploaded_image_ids = array();
		$file_count         = count( $_FILES[ $field_name ]['name'] );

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
				$uploaded_image_ids[] = $attachment_id;
			}
		}

		unset( $_FILES['gs_single_item_image'] );

		if ( ! empty( $uploaded_image_ids ) ) {
			update_field( $field_name, $uploaded_image_ids, $item_id );
		}
	}
}

