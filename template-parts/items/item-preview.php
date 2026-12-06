<?php
// Flow: parse input args -> build/normalize preview_data -> optional filter hook -> render HTML.
$args = wp_parse_args(
	$args ?? array(),
	array(
		'item_id'             => 0,
		'mode'                => 'default',
		'root_class'          => '',
		'title_url'           => '',
		'title_modal_trigger' => false,
		'show_title'          => true,
		'show_taxonomies'     => false,
		'show_data_table'     => false,
		'show_image'          => true,
	)
);

$item_id = (int) $args['item_id'];
$root_class = trim( (string) $args['root_class'] );
$title_url = (string) $args['title_url'];
$title_modal_trigger = (bool) $args['title_modal_trigger'];
$show_title = (bool) $args['show_title'];
$show_taxonomies = (bool) $args['show_taxonomies'];
$show_data_table = (bool) $args['show_data_table'];
$show_image = (bool) $args['show_image'];

$is_modal = ( 'modal' === (string) $args['mode'] );
if ( ! $item_id && ! $is_modal ) {
	return;
}

// Tiny helpers keep ACF-to-view-model mapping compact.
$map_term_field = static function ( $field_name, $taxonomy, $post_id ) {
	$terms = array();
	foreach ( (array) get_field( $field_name, $post_id ) as $term_id ) {
		$term = get_term( (int) $term_id, $taxonomy );
		if ( ! $term || is_wp_error( $term ) ) {
			continue;
		}

		$terms[ $term->term_id ] = array(
			'id'   => (int) $term->term_id,
			'name' => (string) $term->name,
		);
	}

	return array_values( $terms );
};

$extract_term_names = static function ( $terms ) {
	$names = array();
	foreach ( (array) $terms as $term ) {
		$name = trim( (string) ( $term['name'] ?? '' ) );
		if ( $name !== '' ) {
			$names[] = $name;
		}
	}

	return $names;
};

// Edit-mode only: renders the existing-image list + upload widget shared by the images/receipts rows.
$render_gallery_editor = static function ( $field_name, array $images ) {
	?>
	<div class="item-gallery-editor item-preview-edit-field" data-item-edit-field="<?php echo esc_attr( $field_name ); ?>" data-item-gallery-editor="<?php echo esc_attr( $field_name ); ?>" hidden>
		<ul class="item-image-upload-preview item-gallery-editor-existing">
			<?php foreach ( $images as $image ) : ?>
				<li class="item-image-upload-preview-item" data-existing-id="<?php echo esc_attr( $image['id'] ?? 0 ); ?>">
					<img src="<?php echo esc_url( (string) ( $image['thumb_url'] ?? $image['url'] ?? '' ) ); ?>" alt="">
					<button type="button" class="item-image-upload-remove item-gallery-existing-remove" aria-label="Remove image">&times;</button>
				</li>
			<?php endforeach; ?>
		</ul>

		<div class="item-image-upload" data-item-image-upload>
			<ul class="item-image-upload-preview" data-item-image-preview></ul>

			<div class="item-image-upload-actions">
				<button type="button" class="ui-button" data-item-image-trigger="upload">Upload Images</button>
				<button type="button" class="ui-button" data-item-image-trigger="camera">Take Photo</button>
			</div>

			<input
				class="item-image-upload-master"
				type="file"
				accept="image/*"
				multiple
				hidden
				data-item-image-master
			>
		</div>
	</div>
	<?php
};

$preview_data = array(
	'item_id'           => $item_id,
	'name'              => '',
	'stock'             => '0/0',
	'stock_total'       => 0,
	'loaned_quantity'   => 0,
	'condition'         => array(
		'id'   => 0,
		'name' => '',
	),
	'tags'              => array(),
	'storage_locations' => array(),
	'storage_location'  => '',
	'images'            => array(),
	'receipts'          => array(),
	'notes'             => '',
	'acquisition_year'  => '',
	'acquisition_value' => '',
	'acquisition_method' => array(
		'id'   => 0,
		'name' => '',
	),
);

if ( $item_id > 0 ) {
	$preview_data['name'] = (string) get_the_title( $item_id );

	if ( function_exists( 'gs_get_item_availability_pill_text' ) ) {
		$preview_data['stock'] = (string) gs_get_item_availability_pill_text( $item_id );
	}

	$preview_data['stock_total'] = (int) get_field( 'stock_total', $item_id );

	if ( ! function_exists( 'gs_get_loaned_quantities_map' ) ) {
		require_once get_template_directory() . '/inc/loans/loan-queries.php';
	}

	$preview_data['loaned_quantity'] = (int) ( gs_get_loaned_quantities_map()[ $item_id ] ?? 0 );

	$image_ids = array_map( 'intval', (array) get_field( 'images', $item_id ) );

	foreach ( $image_ids as $image_id ) {
		if ( $image_id <= 0 ) {
			continue;
		}

		$image_url = (string) ( wp_get_attachment_image_url( $image_id, 'gs-item-detail' ) ?: wp_get_attachment_image_url( $image_id, 'large' ) );
		if ( '' === $image_url ) {
			continue;
		}

		$image_alt = trim( (string) get_post_meta( $image_id, '_wp_attachment_image_alt', true ) );

		$preview_data['images'][] = array(
			'id'        => $image_id,
			'url'       => $image_url,
			'thumb_url' => (string) ( wp_get_attachment_image_url( $image_id, 'thumbnail' ) ?: $image_url ),
			'alt'       => ( '' !== $image_alt ) ? $image_alt : $preview_data['name'],
			'srcset'    => (string) wp_get_attachment_image_srcset( $image_id, 'gs-item-detail' ),
		);
	}

	$receipt_ids = array_map( 'intval', (array) get_field( 'receipts', $item_id ) );

	foreach ( $receipt_ids as $receipt_id ) {
		if ( $receipt_id <= 0 ) {
			continue;
		}

		$receipt_url = (string) ( wp_get_attachment_image_url( $receipt_id, 'large' ) ?: wp_get_attachment_image_url( $receipt_id, 'full' ) );
		if ( '' === $receipt_url ) {
			continue;
		}

		$receipt_alt = trim( (string) get_post_meta( $receipt_id, '_wp_attachment_image_alt', true ) );

		$preview_data['receipts'][] = array(
			'id'        => $receipt_id,
			'url'       => $receipt_url,
			'thumb_url' => (string) ( wp_get_attachment_image_url( $receipt_id, 'thumbnail' ) ?: $receipt_url ),
			'alt'       => ( '' !== $receipt_alt ) ? $receipt_alt : $preview_data['name'],
		);
	}

	$condition_id = (int) get_field( 'condition', $item_id );
	if ( $condition_id > 0 ) {
		$condition_term = get_term( $condition_id, 'item_condition' );
		if ( $condition_term && ! is_wp_error( $condition_term ) ) {
			$preview_data['condition'] = array(
				'id'   => (int) $condition_term->term_id,
				'name' => (string) $condition_term->name,
			);
		}
	}

	$preview_data['tags']              = $map_term_field( 'tags', 'item_tag', $item_id );
	$preview_data['storage_locations'] = $map_term_field( 'storage_location', 'storage_locations', $item_id );
	$preview_data['notes']             = (string) get_field( 'notes', $item_id );
	$preview_data['acquisition_year']  = get_field( 'acquisition_year', $item_id );
	$preview_data['acquisition_value'] = get_field( 'acquisition_value', $item_id );

	$acquisition_method_id = (int) get_field( 'acquisition_method', $item_id );
	if ( $acquisition_method_id > 0 ) {
		$acquisition_method_term = get_term( $acquisition_method_id, 'acquisition_method' );
		if ( $acquisition_method_term && ! is_wp_error( $acquisition_method_term ) ) {
			$preview_data['acquisition_method'] = array(
				'id'   => (int) $acquisition_method_term->term_id,
				'name' => (string) $acquisition_method_term->name,
			);
		}
	}
}

$preview_data = apply_filters( 'gs_item_preview_data', $preview_data, $item_id );

$item_name = (string) ( $preview_data['name'] ?? '' );
$condition_name = (string) ( $preview_data['condition']['name'] ?? '' );
$tag_terms = is_array( $preview_data['tags'] ?? null ) ? $preview_data['tags'] : array();
$tag_names = $extract_term_names( $tag_terms );
$storage_terms = is_array( $preview_data['storage_locations'] ?? null ) ? $preview_data['storage_locations'] : array();
$storage_location = trim( (string) ( $preview_data['storage_location'] ?? '' ) );

if ( '' === $storage_location ) {
	$storage_location = implode( ', ', $extract_term_names( $storage_terms ) );
}

$notes = trim( (string) ( $preview_data['notes'] ?? '' ) );
$acquisition_year = trim( (string) ( $preview_data['acquisition_year'] ?? '' ) );
$acquisition_value = trim( (string) ( $preview_data['acquisition_value'] ?? '' ) );
$acquisition_method_name = (string) ( $preview_data['acquisition_method']['name'] ?? '' );

// Edit-mode only: raw ids/term lists needed to populate the editable form controls.
$stock_total = (int) ( $preview_data['stock_total'] ?? 0 );
$loaned_quantity = (int) ( $preview_data['loaned_quantity'] ?? 0 );
$condition_id = (int) ( $preview_data['condition']['id'] ?? 0 );
$storage_location_id = (int) ( $storage_terms[0]['id'] ?? 0 );
$acquisition_method_id = (int) ( $preview_data['acquisition_method']['id'] ?? 0 );
$selected_tag_ids = wp_list_pluck( $tag_terms, 'id' );

$edit_conditions = array();
$edit_storage_locations = array();
$edit_acquisition_methods = array();
$edit_tags = array();

if ( $is_modal ) {
	$edit_conditions = get_terms( array( 'taxonomy' => 'item_condition', 'hide_empty' => false, 'orderby' => 'name', 'order' => 'ASC' ) );
	$edit_conditions = is_wp_error( $edit_conditions ) ? array() : $edit_conditions;

	$edit_storage_locations = get_terms( array( 'taxonomy' => 'storage_locations', 'hide_empty' => false, 'orderby' => 'name', 'order' => 'ASC' ) );
	$edit_storage_locations = is_wp_error( $edit_storage_locations ) ? array() : $edit_storage_locations;

	$edit_acquisition_methods = get_terms( array( 'taxonomy' => 'acquisition_method', 'hide_empty' => false, 'orderby' => 'name', 'order' => 'ASC' ) );
	$edit_acquisition_methods = is_wp_error( $edit_acquisition_methods ) ? array() : $edit_acquisition_methods;

	$edit_tags = get_terms( array( 'taxonomy' => 'item_tag', 'hide_empty' => false, 'orderby' => 'name', 'order' => 'ASC' ) );
	$edit_tags = is_wp_error( $edit_tags ) ? array() : $edit_tags;
}

$gallery_images = is_array( $preview_data['images'] ?? null ) ? $preview_data['images'] : array();
$receipt_images = is_array( $preview_data['receipts'] ?? null ) ? $preview_data['receipts'] : array();
$primary_image = $gallery_images[0] ?? array();
$image_url = (string) ( $primary_image['url'] ?? '' );
$image_alt = trim( (string) ( $primary_image['alt'] ?? '' ) );
$image_srcset = (string) ( $primary_image['srcset'] ?? '' );
$image_sizes = '(max-width: 768px) 100vw, 24rem';

if ( '' === $image_alt ) {
	$image_alt = $item_name !== '' ? $item_name : 'Item image';
}

$has_taxonomy_data = ( '' !== $condition_name || ! empty( $tag_names ) || '' !== $storage_location );
$condition_display = ( $is_modal && '' === $condition_name ) ? '-' : $condition_name;
$storage_display = ( $is_modal && '' === $storage_location ) ? '-' : $storage_location;
$tag_display_names = $tag_names;
if ( $is_modal && empty( $tag_display_names ) ) {
	$tag_display_names = array( '-' );
}

$article_class = 'item-preview';
if ( $is_modal ) {
	$article_class .= ' item-preview--modal';
}
if ( '' !== $root_class ) {
	$article_class .= ' ' . $root_class;
}

$stock_label = ( $item_id || $is_modal ) ? (string) ( $preview_data['stock'] ?? '0/0' ) : '0/0';
$has_image = ( $show_image && '' !== $image_url );
?>

<article class="<?php echo esc_attr( $article_class ); ?>">
	<header class="item-preview-head">
		<?php if ( $show_title ) : ?>
			<h2 class="item-preview-title"<?php echo $is_modal ? ' id="item-modal-name" data-item-field="name"' : ''; ?>>
				<?php if ( $title_modal_trigger && $item_id > 0 ) : ?>
					<?php get_template_part( 'template-parts/items/item-info', 'trigger', array( 'item_id' => $item_id ) ); ?>
				<?php elseif ( '' !== $title_url ) : ?>
					<a class="gs-arrow-link" href="<?php echo esc_url( $title_url ); ?>">
						<?php echo esc_html( $item_name ); ?>
					</a>
				<?php else : ?>
					<?php echo esc_html( $item_name ); ?>
				<?php endif; ?>
			</h2>
		<?php endif; ?>

		<?php if ( ! $show_data_table ) : ?>
			<p class="item-preview-stock">
				<span class="item-preview-stock-value"<?php echo $is_modal ? ' id="item-modal-stock" data-item-field="stock"' : ''; ?>>
					<?php echo esc_html( $stock_label ); ?>
				</span>
			</p>
		<?php endif; ?>
	</header>

	<?php if ( $show_data_table || ( $show_taxonomies && ( $has_taxonomy_data || $is_modal ) ) || ( $show_image && ( $has_image || $is_modal ) ) ) : ?>
		<div class="item-preview-data">
			<?php if ( $show_data_table ) : ?>
				<div class="item-preview-data-row">
					<span class="item-preview-data-key">Stock:</span>
					<div class="item-preview-value-wrap">
						<span class="item-preview-stock-value"<?php echo $is_modal ? ' id="item-modal-stock" data-item-field="stock"' : ''; ?>>
							<?php echo esc_html( $stock_label ); ?>
						</span>
						<?php if ( $is_modal ) : ?>
							<input type="number" class="ui-input item-preview-edit-field" data-item-edit-field="stock" min="<?php echo esc_attr( $loaned_quantity ); ?>" step="1" value="<?php echo esc_attr( $stock_total ); ?>" hidden>
							<span class="item-preview-stock-warning" data-item-stock-warning hidden>Stock cannot be lower than the <?php echo esc_html( $loaned_quantity ); ?> item(s) currently on loan.</span>
						<?php endif; ?>
					</div>
				</div>
			<?php endif; ?>

			<?php if ( $show_taxonomies && ( '' !== $condition_name || $is_modal ) ) : ?>
				<div
					class="item-preview-data-row"
					<?php echo $is_modal ? 'data-item-field-row="condition"' : ''; ?>
				>
					<span class="item-preview-data-key">Condition:</span>
					<div class="item-preview-value-wrap">
						<span
							class="item-preview-tag item-preview-condition-pill"
							<?php echo $is_modal ? 'id="item-modal-condition" data-item-field="condition"' : ''; ?>
						>
							<?php echo esc_html( $condition_display ); ?>
						</span>
						<?php if ( $is_modal ) : ?>
							<select class="ui-input item-preview-edit-field" data-item-edit-field="condition" hidden>
								<option value="">-</option>
								<?php foreach ( $edit_conditions as $condition_term ) : ?>
									<option value="<?php echo esc_attr( $condition_term->term_id ); ?>" <?php selected( $condition_id, $condition_term->term_id ); ?>><?php echo esc_html( $condition_term->name ); ?></option>
								<?php endforeach; ?>
							</select>
						<?php endif; ?>
					</div>
				</div>
			<?php endif; ?>

			<?php if ( $show_taxonomies && ( '' !== $storage_location || $is_modal ) ) : ?>
				<div
					class="item-preview-data-row"
					<?php echo $is_modal ? 'data-item-field-row="storage_location"' : ''; ?>
				>
					<span class="item-preview-data-key">Storage location:</span>
					<div class="item-preview-value-wrap">
						<span
							class="item-preview-tag item-preview-storage-pill"
							<?php echo $is_modal ? 'id="item-modal-storage-location" data-item-field="storage_location"' : ''; ?>
						>
							<?php echo esc_html( $storage_display ); ?>
						</span>
						<?php if ( $is_modal ) : ?>
							<select class="ui-input item-preview-edit-field" data-item-edit-field="storage_location" hidden>
								<option value="">-</option>
								<?php foreach ( $edit_storage_locations as $storage_term ) : ?>
									<option value="<?php echo esc_attr( $storage_term->term_id ); ?>" <?php selected( $storage_location_id, $storage_term->term_id ); ?>><?php echo esc_html( $storage_term->name ); ?></option>
								<?php endforeach; ?>
							</select>
						<?php endif; ?>
					</div>
				</div>
			<?php endif; ?>

			<?php if ( $show_taxonomies && ( ! empty( $tag_names ) || $is_modal ) ) : ?>
				<div
					class="item-preview-data-row"
					<?php echo $is_modal ? 'data-item-field-row="tags"' : ''; ?>
				>
					<span class="item-preview-data-key">Tags:</span>
					<div class="item-preview-value-wrap">
						<div
							class="item-preview-tag-list"
							aria-label="Item tags"
							<?php echo $is_modal ? 'id="item-modal-tags" data-item-field="tags"' : ''; ?>
						>
							<?php foreach ( $tag_display_names as $tag_name ) : ?>
								<span class="item-preview-tag"><?php echo esc_html( $tag_name ); ?></span>
							<?php endforeach; ?>
						</div>
						<?php if ( $is_modal ) : ?>
							<div class="filter-tags-control item-preview-edit-field" data-item-edit-field="tags" data-item-tag-picker hidden>
								<div class="filter-tags-selected" data-item-tag-picker-pills></div>
								<input
									type="text"
									class="filter-tags-search ui-input"
									placeholder="Add tags..."
									autocomplete="off"
									role="combobox"
									aria-autocomplete="list"
									aria-expanded="false"
									data-item-tag-picker-search
								>
								<div class="filter-tags-list" data-item-tag-picker-list hidden>
									<?php foreach ( $edit_tags as $tag_term ) : ?>
										<button type="button" class="filter-tags-option filter-tags-option--item-tag" data-term-id="<?php echo esc_attr( $tag_term->term_id ); ?>"><?php echo esc_html( $tag_term->name ); ?></button>
									<?php endforeach; ?>
								</div>
								<div class="item-tag-picker-checkboxes" hidden>
									<?php foreach ( $edit_tags as $tag_term ) : ?>
										<input type="checkbox" value="<?php echo esc_attr( $tag_term->term_id ); ?>" <?php checked( in_array( (int) $tag_term->term_id, $selected_tag_ids, true ) ); ?>>
									<?php endforeach; ?>
								</div>
							</div>
						<?php endif; ?>
					</div>
				</div>
			<?php endif; ?>

			<?php if ( $show_data_table && ( '' !== $acquisition_year || $is_modal ) ) : ?>
				<div
					class="item-preview-data-row"
					<?php echo $is_modal ? 'data-item-field-row="acquisition_year"' : ''; ?>
				>
					<span class="item-preview-data-key">Acquisition Year:</span>
					<div class="item-preview-value-wrap">
						<span
							class="item-preview-data-value"
							<?php echo $is_modal ? 'id="item-modal-acquisition-year" data-item-field="acquisition_year"' : ''; ?>
						>
							<?php echo esc_html( ( '' !== $acquisition_year ) ? $acquisition_year : ( $is_modal ? '-' : '' ) ); ?>
						</span>
						<?php if ( $is_modal ) : ?>
							<input type="number" class="ui-input item-preview-edit-field" data-item-edit-field="acquisition_year" step="1" value="<?php echo esc_attr( $acquisition_year ); ?>" hidden>
						<?php endif; ?>
					</div>
				</div>
			<?php endif; ?>

			<?php if ( $show_data_table && ( '' !== $acquisition_value || $is_modal ) ) : ?>
				<div
					class="item-preview-data-row"
					<?php echo $is_modal ? 'data-item-field-row="acquisition_value"' : ''; ?>
				>
					<span class="item-preview-data-key">Acquisition Value:</span>
					<div class="item-preview-value-wrap">
						<span
							class="item-preview-data-value"
							<?php echo $is_modal ? 'id="item-modal-acquisition-value" data-item-field="acquisition_value"' : ''; ?>
						>
							<?php echo ( '' !== $acquisition_value ) ? esc_html( $acquisition_value ) . ' EUR' : ( $is_modal ? '-' : '' ); ?>
						</span>
						<?php if ( $is_modal ) : ?>
							<input type="number" class="ui-input item-preview-edit-field" data-item-edit-field="acquisition_value" min="0" step="0.01" value="<?php echo esc_attr( $acquisition_value ); ?>" hidden>
						<?php endif; ?>
					</div>
				</div>
			<?php endif; ?>

			<?php if ( $show_data_table && ( '' !== $acquisition_method_name || $is_modal ) ) : ?>
				<div
					class="item-preview-data-row"
					<?php echo $is_modal ? 'data-item-field-row="acquisition_method"' : ''; ?>
				>
					<span class="item-preview-data-key">Acquisition Method:</span>
					<div class="item-preview-value-wrap">
						<span
							class="item-preview-data-value"
							<?php echo $is_modal ? 'id="item-modal-acquisition-method" data-item-field="acquisition_method"' : ''; ?>
						>
							<?php echo esc_html( ( '' !== $acquisition_method_name ) ? $acquisition_method_name : ( $is_modal ? '-' : '' ) ); ?>
						</span>
						<?php if ( $is_modal ) : ?>
							<select class="ui-input item-preview-edit-field" data-item-edit-field="acquisition_method" hidden>
								<option value="">-</option>
								<?php foreach ( $edit_acquisition_methods as $acquisition_method_term ) : ?>
									<option value="<?php echo esc_attr( $acquisition_method_term->term_id ); ?>" <?php selected( $acquisition_method_id, $acquisition_method_term->term_id ); ?>><?php echo esc_html( $acquisition_method_term->name ); ?></option>
								<?php endforeach; ?>
							</select>
						<?php endif; ?>
					</div>
				</div>
			<?php endif; ?>

			<?php if ( $show_data_table && ( '' !== $notes || $is_modal ) ) : ?>
				<div
					class="item-preview-data-row"
					<?php echo $is_modal ? 'data-item-field-row="notes"' : ''; ?>
				>
					<span class="item-preview-data-key">Notes:</span>
					<div class="item-preview-value-wrap">
						<span
							class="item-preview-data-value"
							<?php echo $is_modal ? 'id="item-modal-notes" data-item-field="notes"' : ''; ?>
						>
							<?php echo esc_html( ( '' !== $notes ) ? $notes : ( $is_modal ? '-' : '' ) ); ?>
						</span>
						<?php if ( $is_modal ) : ?>
							<textarea class="ui-input item-preview-edit-field" data-item-edit-field="notes" rows="3" hidden><?php echo esc_textarea( $notes ); ?></textarea>
						<?php endif; ?>
					</div>
				</div>
			<?php endif; ?>

			<?php if ( $show_image && ( $show_data_table || $has_image || $is_modal ) ) : ?>
				<div
					class="item-preview-data-row item-preview-data-row--image"
					<?php echo $is_modal ? 'data-item-field-row="image"' : ''; ?>
				>
					<span class="item-preview-data-key">Images:</span>
					<div class="item-preview-value-wrap">
						<div class="item-preview-gallery"<?php echo $is_modal ? ' data-item-field="image"' : ''; ?>>
						<div
							class="item-preview-image-wrap"
							<?php echo $is_modal ? 'id="item-modal-image-wrap" data-item-field="image-wrap"' : ''; ?>
							<?php echo ( ! $has_image ) ? 'hidden' : ''; ?>
						>
							<img
								class="item-preview-image"
								<?php echo $is_modal ? 'id="item-modal-image" data-item-field="image"' : ''; ?>
								src="<?php echo esc_url( $image_url ); ?>"
								alt="<?php echo esc_attr( $image_alt ); ?>"
								<?php echo ( '' !== $image_srcset ) ? 'srcset="' . esc_attr( $image_srcset ) . '"' : ''; ?>
								sizes="<?php echo esc_attr( $image_sizes ); ?>"
								loading="lazy"
								decoding="async"
								<?php echo ( ! $has_image ) ? 'hidden' : ''; ?>
							>

							<?php if ( count( $gallery_images ) > 1 ) : ?>
								<button type="button" class="item-preview-gallery-arrow item-preview-gallery-arrow--prev" aria-label="Previous image">&#8249;</button>
								<button type="button" class="item-preview-gallery-arrow item-preview-gallery-arrow--next" aria-label="Next image">&#8250;</button>
							<?php endif; ?>
						</div>
						<span
							class="item-preview-image-empty"
							<?php echo $is_modal ? 'id="item-modal-image-empty" data-item-field="image-empty"' : ''; ?>
							<?php echo $has_image ? 'hidden' : ''; ?>
						>
							No image
						</span>

						<?php if ( count( $gallery_images ) > 1 ) : ?>
							<ul
								class="item-preview-gallery-dots"
								<?php echo $is_modal ? 'id="item-modal-gallery-dots" data-item-field="gallery-dots"' : ''; ?>
							>
								<?php foreach ( $gallery_images as $gallery_index => $gallery_image ) : ?>
									<li>
										<button
											type="button"
											class="item-preview-gallery-dot<?php echo ( 0 === $gallery_index ) ? ' is-active' : ''; ?>"
											data-full-src="<?php echo esc_url( (string) ( $gallery_image['url'] ?? '' ) ); ?>"
											data-full-srcset="<?php echo esc_attr( (string) ( $gallery_image['srcset'] ?? '' ) ); ?>"
											data-full-alt="<?php echo esc_attr( (string) ( $gallery_image['alt'] ?? '' ) ); ?>"
											aria-label="<?php echo esc_attr( sprintf( 'View image %d', $gallery_index + 1 ) ); ?>"
										></button>
									</li>
								<?php endforeach; ?>
							</ul>
						<?php endif; ?>
					</div>

						<?php if ( $is_modal ) : ?>
							<?php $render_gallery_editor( 'images', $gallery_images ); ?>
						<?php endif; ?>
					</div>
				</div>
			<?php endif; ?>

			<?php if ( $show_data_table && ( ! empty( $receipt_images ) || $is_modal ) ) : ?>
				<div
					class="item-preview-data-row"
					<?php echo $is_modal ? 'data-item-field-row="receipts"' : ''; ?>
				>
					<span class="item-preview-data-key">Receipts:</span>
					<div class="item-preview-value-wrap">
						<div class="item-preview-receipts-list"<?php echo $is_modal ? ' data-item-field="receipts"' : ''; ?>>
							<?php if ( empty( $receipt_images ) ) : ?>
								<span class="item-preview-data-value"><?php echo $is_modal ? '-' : ''; ?></span>
							<?php else : ?>
								<?php foreach ( $receipt_images as $receipt_image ) : ?>
									<a class="item-preview-receipt-thumb" href="<?php echo esc_url( $receipt_image['url'] ); ?>" target="_blank" rel="noopener">
										<img src="<?php echo esc_url( $receipt_image['thumb_url'] ); ?>" alt="<?php echo esc_attr( $receipt_image['alt'] ); ?>" loading="lazy">
									</a>
								<?php endforeach; ?>
							<?php endif; ?>
						</div>
						<?php if ( $is_modal ) : ?>
							<?php $render_gallery_editor( 'receipts', $receipt_images ); ?>
						<?php endif; ?>
					</div>
				</div>
			<?php endif; ?>

			<?php if ( $is_modal ) : ?>
				<?php do_action( 'gs_item_preview_extra_rows', $item_id, $preview_data, $args ); ?>
			<?php endif; ?>
		</div>
	<?php endif; ?>

</article>