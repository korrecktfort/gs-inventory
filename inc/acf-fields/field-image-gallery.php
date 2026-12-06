<?php
/**
 * Custom ACF field type: a multi-image gallery, since ACF's own Gallery field is Pro-only.
 * Stores attachment IDs as a comma-separated string in post meta (simple, human-readable in the DB).
 * Extending acf_field is required by ACF's field-type API — the one OOP exception for ACF integration,
 * same as acf_add_local_field_group() being the exception to "no backend/DB-only config".
 */

if ( ! class_exists( 'GS_ACF_Field_Image_Gallery' ) ) {
	class GS_ACF_Field_Image_Gallery extends acf_field {

		public function initialize() {
			$this->name     = 'gs_image_gallery';
			$this->label    = 'Image Gallery (Multi)';
			$this->category = 'content';
			$this->defaults = array();
		}

		public function render_field( $field ) {
			$value = is_array( $field['value'] ) ? array_map( 'intval', $field['value'] ) : array();
			?>
			<div class="gs-image-gallery-field">
				<ul class="gs-image-gallery-list">
					<?php foreach ( $value as $attachment_id ) :
						if ( $attachment_id <= 0 ) {
							continue;
						}
						$thumb_url = wp_get_attachment_image_url( $attachment_id, 'thumbnail' );
						if ( ! $thumb_url ) {
							continue;
						}
						?>
						<li class="gs-image-gallery-item" data-id="<?php echo esc_attr( $attachment_id ); ?>">
							<img src="<?php echo esc_url( $thumb_url ); ?>" alt="">
							<button type="button" class="gs-image-gallery-remove" aria-label="Remove image">&times;</button>
						</li>
					<?php endforeach; ?>
				</ul>
				<input
					type="hidden"
					class="gs-image-gallery-value"
					name="<?php echo esc_attr( $field['name'] ); ?>"
					value="<?php echo esc_attr( implode( ',', $value ) ); ?>"
				>
				<button type="button" class="button gs-image-gallery-add">Add Images</button>
			</div>
			<?php
		}

		public function input_admin_enqueue_scripts() {
			wp_enqueue_media();

			$js_path  = 'assets/js/acf-image-gallery-field.js';
			$css_path = 'assets/css/acf-image-gallery-field.css';

			wp_enqueue_script(
				'gs-acf-image-gallery-field',
				get_template_directory_uri() . '/' . $js_path,
				array(),
				function_exists( 'gs_asset_version' ) ? gs_asset_version( $js_path ) : false,
				true
			);

			wp_enqueue_style(
				'gs-acf-image-gallery-field',
				get_template_directory_uri() . '/' . $css_path,
				array(),
				function_exists( 'gs_asset_version' ) ? gs_asset_version( $css_path ) : false
			);
		}

		public function load_value( $value, $post_id, $field ) {
			if ( is_array( $value ) ) {
				return array_values( array_filter( array_map( 'intval', $value ) ) );
			}

			$value = (string) $value;
			if ( '' === $value ) {
				return array();
			}

			return array_values( array_filter( array_map( 'intval', explode( ',', $value ) ) ) );
		}

		public function update_value( $value, $post_id, $field ) {
			if ( is_array( $value ) ) {
				$ids = $value;
			} elseif ( is_string( $value ) && '' !== $value ) {
				$ids = explode( ',', $value );
			} else {
				$ids = array();
			}

			$ids = array_values( array_filter( array_map( 'intval', $ids ) ) );

			return implode( ',', $ids );
		}
	}
}

add_action( 'acf/include_field_types', 'gs_register_acf_image_gallery_field_type' );

function gs_register_acf_image_gallery_field_type( $version ) {
	acf_register_field_type( 'GS_ACF_Field_Image_Gallery' );
}
