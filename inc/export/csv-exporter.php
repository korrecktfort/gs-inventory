<?php
/**
 * Generic CSV streaming helper, reusable by any future export (items, loans, loaners, ...).
 * Not tied to any specific post type or data shape — callers build the header/row arrays.
 */

if ( ! function_exists( 'gs_stream_csv_download' ) ) {
	function gs_stream_csv_download( string $filename, array $headers, array $rows ): void {
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( $filename ) . '"' );

		$output = fopen( 'php://output', 'w' );

		fputcsv( $output, $headers );

		foreach ( $rows as $row ) {
			fputcsv( $output, $row );
		}

		fclose( $output );
		exit;
	}
}
