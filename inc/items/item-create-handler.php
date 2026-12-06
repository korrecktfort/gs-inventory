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

		$item_title           = sanitize_text_field( wp_unslash( (string) ( $_POST['item_title'] ?? '' ) ) );
		$stock_total          = isset( $_POST['stock_total'] ) ? (int) $_POST['stock_total'] : 0;
		$condition_id         = isset( $_POST['condition'] ) ? (int) $_POST['condition'] : 0;
		$storage_location_id  = isset( $_POST['storage_location'] ) ? (int) $_POST['storage_location'] : 0;

		$tag_ids     = array();
		$raw_tag_ids = filter_input( INPUT_POST, 'tags', FILTER_VALIDATE_INT, FILTER_REQUIRE_ARRAY );
		if ( is_array( $raw_tag_ids ) ) {
			$tag_ids = array_values( array_filter( array_map( 'intval', $raw_tag_ids ) ) );
		}

		if ( $item_title === '' ) {
			return array(
				'success' => false,
				'message' => 'Item name is required.',
			);
		}

		if ( $stock_total < 0 ) {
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

		$item_id = wp_insert_post(
			array(
				'post_type'   => 'item',
				'post_status' => 'publish',
				'post_title'  => $item_title,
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

		if ( ! empty( $_FILES['images'] ) && is_array( $_FILES['images']['name'] ?? null ) ) {
			require_once ABSPATH . 'wp-admin/includes/image.php';
			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/media.php';

			$uploaded_image_ids = array();
			$file_count         = count( $_FILES['images']['name'] );

			for ( $file_index = 0; $file_index < $file_count; $file_index++ ) {
				if ( empty( $_FILES['images']['name'][ $file_index ] ) ) {
					continue;
				}

				$_FILES['gs_single_item_image'] = array(
					'name'     => $_FILES['images']['name'][ $file_index ],
					'type'     => $_FILES['images']['type'][ $file_index ],
					'tmp_name' => $_FILES['images']['tmp_name'][ $file_index ],
					'error'    => $_FILES['images']['error'][ $file_index ],
					'size'     => $_FILES['images']['size'][ $file_index ],
				);

				$attachment_id = media_handle_upload( 'gs_single_item_image', $item_id );

				if ( ! is_wp_error( $attachment_id ) ) {
					$uploaded_image_ids[] = $attachment_id;
				}
			}

			unset( $_FILES['gs_single_item_image'] );

			if ( ! empty( $uploaded_image_ids ) ) {
				update_field( 'images', $uploaded_image_ids, $item_id );
			}
		}

		return array(
			'success' => true,
			'item_id' => $item_id,
		);
	}
}
