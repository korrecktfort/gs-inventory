<?php
/**
 * Item-specific CSV export: field definitions, row building, and the admin-post handler.
 * Uses the generic gs_stream_csv_download() helper in inc/export/csv-exporter.php.
 */

if ( ! function_exists( 'gs_get_items_csv_field_definitions' ) ) {
	/**
	 * Exportable field catalogue, keyed by field key. Deliberately excludes image/gallery
	 * fields (images, receipts) since those aren't representable as plain CSV values.
	 */
	function gs_get_items_csv_field_definitions(): array {
		return array(
			'id'          => array(
				'label' => 'ID',
				'value' => static function ( int $item_id ) {
					return $item_id;
				},
			),
			'name'        => array(
				'label' => 'Name',
				'value' => static function ( int $item_id ) {
					return get_the_title( $item_id );
				},
			),
			'stock_total' => array(
				'label' => 'Stock Total',
				'value' => static function ( int $item_id ) {
					return (int) get_field( 'stock_total', $item_id );
				},
			),
			'condition'   => array(
				'label' => 'Condition',
				'value' => static function ( int $item_id ) {
					$term_id = (int) get_field( 'condition', $item_id );
					$term    = $term_id ? get_term( $term_id, 'item_condition' ) : null;
					return ( $term && ! is_wp_error( $term ) ) ? $term->name : '';
				},
			),
			'storage_location' => array(
				'label' => 'Storage Location',
				'value' => static function ( int $item_id ) {
					$term_id = (int) get_field( 'storage_location', $item_id );
					$term    = $term_id ? get_term( $term_id, 'storage_locations' ) : null;
					return ( $term && ! is_wp_error( $term ) ) ? $term->name : '';
				},
			),
			'tags'        => array(
				'label' => 'Tags',
				'value' => static function ( int $item_id ) {
					$names = array();
					foreach ( (array) get_field( 'tags', $item_id ) as $term_id ) {
						$term = get_term( (int) $term_id, 'item_tag' );
						if ( $term && ! is_wp_error( $term ) ) {
							$names[] = $term->name;
						}
					}
					return implode( ', ', $names );
				},
			),
			'acquisition_year'   => array(
				'label' => 'Acquisition Year',
				'value' => static function ( int $item_id ) {
					return get_field( 'acquisition_year', $item_id );
				},
			),
			'acquisition_value'  => array(
				'label' => 'Acquisition Value (EUR)',
				'value' => static function ( int $item_id ) {
					return get_field( 'acquisition_value', $item_id );
				},
			),
			'acquisition_method' => array(
				'label' => 'Acquisition Method',
				'value' => static function ( int $item_id ) {
					$term_id = (int) get_field( 'acquisition_method', $item_id );
					$term    = $term_id ? get_term( $term_id, 'acquisition_method' ) : null;
					return ( $term && ! is_wp_error( $term ) ) ? $term->name : '';
				},
			),
			'notes'       => array(
				'label' => 'Notes',
				'value' => static function ( int $item_id ) {
					return (string) get_field( 'notes', $item_id );
				},
			),
		);
	}
}

if ( ! function_exists( 'gs_get_items_csv_rows' ) ) {
	function gs_get_items_csv_rows( array $field_keys ): array {
		$item_ids = get_posts(
			array(
				'post_type'      => 'item',
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'orderby'        => 'title',
				'order'          => 'ASC',
				'fields'         => 'ids',
			)
		);

		$field_definitions = gs_get_items_csv_field_definitions();
		$rows              = array();

		foreach ( $item_ids as $item_id ) {
			$row = array();

			foreach ( $field_keys as $field_key ) {
				if ( ! isset( $field_definitions[ $field_key ] ) ) {
					continue;
				}

				$row[] = $field_definitions[ $field_key ]['value']( $item_id );
			}

			$rows[] = $row;
		}

		return $rows;
	}
}

if ( ! function_exists( 'gs_handle_items_csv_export_post_action' ) ) {
	function gs_handle_items_csv_export_post_action(): void {
		if ( ! gs_can_manage_inventory() ) {
			wp_die( 'You are not allowed to export items.' );
		}

		$nonce = isset( $_GET['gs_export_items_csv_nonce'] )
			? sanitize_text_field( wp_unslash( (string) $_GET['gs_export_items_csv_nonce'] ) )
			: '';

		if ( ! wp_verify_nonce( $nonce, 'gs_export_items_csv_action' ) ) {
			wp_die( 'Invalid request.' );
		}

		$field_definitions = gs_get_items_csv_field_definitions();

		$requested_fields = isset( $_GET['fields'] ) ? (array) wp_unslash( $_GET['fields'] ) : array();
		$requested_fields = array_values(
			array_filter(
				array_map( 'sanitize_key', $requested_fields ),
				static function ( $field_key ) use ( $field_definitions ) {
					return isset( $field_definitions[ $field_key ] );
				}
			)
		);

		if ( empty( $requested_fields ) ) {
			$requested_fields = array_keys( $field_definitions );
		}

		$headers = array_map(
			static function ( $field_key ) use ( $field_definitions ) {
				return $field_definitions[ $field_key ]['label'];
			},
			$requested_fields
		);

		gs_stream_csv_download(
			'items-export-' . gmdate( 'Y-m-d' ) . '.csv',
			$headers,
			gs_get_items_csv_rows( $requested_fields )
		);
	}
}
add_action( 'admin_post_gs_export_items_csv', 'gs_handle_items_csv_export_post_action' );
