<?php

if ( ! function_exists( 'gs_get_activity_log_dir' ) ) {
	function gs_get_activity_log_dir(): string {
		$dir = trailingslashit( WP_CONTENT_DIR ) . 'gs-activity-logs';

		if ( ! is_dir( $dir ) ) {
			wp_mkdir_p( $dir );
		}

		// Keep the log out of reach of direct HTTP requests (it can contain item/loaner notes).
		$htaccess = $dir . '/.htaccess';
		if ( ! file_exists( $htaccess ) ) {
			file_put_contents( $htaccess, "Deny from all\n" );
		}

		$index = $dir . '/index.php';
		if ( ! file_exists( $index ) ) {
			file_put_contents( $index, "<?php\n// Silence is golden.\n" );
		}

		return $dir;
	}
}

if ( ! function_exists( 'gs_get_activity_log_path' ) ) {
	function gs_get_activity_log_path(): string {
		return gs_get_activity_log_dir() . '/activity.log';
	}
}

if ( ! function_exists( 'gs_format_activity_log_value' ) ) {
	function gs_format_activity_log_value( $value ): string {
		if ( is_array( $value ) ) {
			return (string) wp_json_encode( $value );
		}

		return (string) $value;
	}
}

// Appends a frontend write action (item/loan/loaner create, update, return) as one plain-text line.
if ( ! function_exists( 'gs_log_activity' ) ) {
	function gs_log_activity( string $action, string $object_type, int $object_id, string $summary, array $details = array() ): void {
		$user     = wp_get_current_user();
		$user_tag = $user && $user->ID ? sprintf( 'user:%d (%s)', $user->ID, $user->user_login ) : 'user:0 (guest)';

		$line = sprintf(
			'[%s] %s %s %s#%d — %s',
			current_time( 'mysql' ),
			$user_tag,
			$action,
			$object_type,
			$object_id,
			$summary
		);

		if ( ! empty( $details ) ) {
			$parts = array();

			foreach ( $details as $field => $change ) {
				if ( is_array( $change ) && array_key_exists( 'from', $change ) && array_key_exists( 'to', $change ) ) {
					$parts[] = sprintf(
						'%s: %s -> %s',
						$field,
						gs_format_activity_log_value( $change['from'] ),
						gs_format_activity_log_value( $change['to'] )
					);
				} else {
					$parts[] = $field . ': ' . gs_format_activity_log_value( $change );
				}
			}

			if ( ! empty( $parts ) ) {
				$line .= ' | ' . implode( ', ', $parts );
			}
		}

		file_put_contents( gs_get_activity_log_path(), $line . "\n", FILE_APPEND | LOCK_EX );
	}
}

if ( ! function_exists( 'gs_register_activity_log_admin_page' ) ) {
	function gs_register_activity_log_admin_page(): void {
		add_theme_page(
			'Theme Log',
			'Theme Log',
			'edit_posts',
			'gs-activity-log',
			'gs_render_activity_log_admin_page'
		);
	}
}
add_action( 'admin_menu', 'gs_register_activity_log_admin_page' );

if ( ! function_exists( 'gs_render_activity_log_admin_page' ) ) {
	function gs_render_activity_log_admin_page(): void {
		if ( ! gs_can_manage_inventory() ) {
			wp_die( 'You do not have permission to view this page.' );
		}

		$log_path = gs_get_activity_log_path();
		$lines    = file_exists( $log_path )
			? file( $log_path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES )
			: array();

		$lines = array_slice( array_reverse( $lines ), 0, 500 );

		echo '<div class="wrap" style="max-width: none;"><h1>Theme Log</h1>';

		if ( empty( $lines ) ) {
			echo '<p>No activity recorded yet.</p></div>';
			return;
		}

		printf( '<p>Showing the latest %d entries (newest first).</p>', count( $lines ) );
		printf(
			'<textarea readonly style="display:block;width:100%%;height:75vh;box-sizing:border-box;font-family:Consolas,Menlo,monospace;font-size:13px;white-space:pre;resize:vertical;">%s</textarea>',
			esc_textarea( implode( "\n", $lines ) )
		);

		echo '</div>';
	}
}
