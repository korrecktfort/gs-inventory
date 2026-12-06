<?php
/**
 * Item-specific CSV export: builds the rows and wires up the admin-post action/button.
 * Uses the generic gs_stream_csv_download() helper in inc/export/csv-exporter.php.
 */

if ( ! function_exists( 'gs_get_items_csv_rows' ) ) {
	function gs_get_items_csv_rows(): array {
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

		$rows = array();

		foreach ( $item_ids as $item_id ) {
			$condition_id         = (int) get_field( 'condition', $item_id );
			$storage_location_id  = (int) get_field( 'storage_location', $item_id );
			$acquisition_method_id = (int) get_field( 'acquisition_method', $item_id );

			$condition_term         = $condition_id ? get_term( $condition_id, 'item_condition' ) : null;
			$storage_location_term  = $storage_location_id ? get_term( $storage_location_id, 'storage_locations' ) : null;
			$acquisition_method_term = $acquisition_method_id ? get_term( $acquisition_method_id, 'acquisition_method' ) : null;

			$rows[] = array(
				$item_id,
				get_the_title( $item_id ),
				(int) get_field( 'stock_total', $item_id ),
				( $condition_term && ! is_wp_error( $condition_term ) ) ? $condition_term->name : '',
				( $storage_location_term && ! is_wp_error( $storage_location_term ) ) ? $storage_location_term->name : '',
				get_field( 'acquisition_year', $item_id ),
				get_field( 'acquisition_value', $item_id ),
				( $acquisition_method_term && ! is_wp_error( $acquisition_method_term ) ) ? $acquisition_method_term->name : '',
			);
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

		$headers = array(
			'ID',
			'Name',
			'Stock Total',
			'Condition',
			'Storage Location',
			'Acquisition Year',
			'Acquisition Value (EUR)',
			'Acquisition Method',
		);

		gs_stream_csv_download(
			'items-export-' . gmdate( 'Y-m-d' ) . '.csv',
			$headers,
			gs_get_items_csv_rows()
		);
	}
}
add_action( 'admin_post_gs_export_items_csv', 'gs_handle_items_csv_export_post_action' );
