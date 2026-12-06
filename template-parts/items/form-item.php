<?php
$item_tags           = get_terms( array( 'taxonomy' => 'item_tag', 'hide_empty' => false, 'orderby' => 'name', 'order' => 'ASC' ) );
$item_conditions     = get_terms( array( 'taxonomy' => 'item_condition', 'hide_empty' => false, 'orderby' => 'name', 'order' => 'ASC' ) );
$storage_locations   = get_terms( array( 'taxonomy' => 'storage_locations', 'hide_empty' => false, 'orderby' => 'name', 'order' => 'ASC' ) );
$acquisition_methods = get_terms( array( 'taxonomy' => 'acquisition_method', 'hide_empty' => false, 'orderby' => 'name', 'order' => 'ASC' ) );

$item_tags           = is_wp_error( $item_tags ) ? array() : $item_tags;
$item_conditions     = is_wp_error( $item_conditions ) ? array() : $item_conditions;
$storage_locations   = is_wp_error( $storage_locations ) ? array() : $storage_locations;
$acquisition_methods = is_wp_error( $acquisition_methods ) ? array() : $acquisition_methods;

$selected_condition_id          = isset( $args['condition_id'] ) ? (int) $args['condition_id'] : 0;
$selected_storage_location_id   = isset( $args['storage_location_id'] ) ? (int) $args['storage_location_id'] : 0;
$selected_acquisition_method_id = isset( $args['acquisition_method_id'] ) ? (int) $args['acquisition_method_id'] : 0;
?>

<form method="post" class="item-form" enctype="multipart/form-data">
    <?php wp_nonce_field( 'create_item_action', 'create_item_nonce' ); ?>

    <div class="item-form-section">

        <div class="item-title-field">
            <label for="item_title" class="ui-label">Item Name</label>
            <input class="text-field ui-input" type="text" name="item_title" id="item_title">
        </div>

        <div class="item-title-field">
            <label for="stock_total" class="ui-label">Stock Total</label>
            <input class="ui-input" type="number" name="stock_total" id="stock_total" min="0" step="1">
        </div>

        <div class="item-title-field">
            <span class="ui-label">Images</span>
            <div class="item-image-upload" data-item-image-upload>
                <ul class="item-image-upload-preview" data-item-image-preview></ul>

                <div class="item-image-upload-actions">
                    <button type="button" class="ui-button" data-item-image-trigger="upload">Upload Images</button>
                    <button type="button" class="ui-button" data-item-image-trigger="camera">Take Photo</button>
                </div>

                <input
                    class="item-image-upload-master"
                    type="file"
                    name="images[]"
                    id="images"
                    accept="image/*"
                    multiple
                    hidden
                    data-item-image-master
                >
            </div>
        </div>
    </div>

    <div class="item-form-section">
        <p class="item-form-section-title">Acquisition</p>

        <div class="item-title-field">
            <label for="acquisition_value" class="ui-label">Acquisition Value (EUR)</label>
            <input class="ui-input" type="number" name="acquisition_value" id="acquisition_value" min="0" step="0.01">
        </div>

        <div class="item-title-field">
            <span class="ui-label">Receipts</span>
            <div class="item-image-upload" data-item-image-upload>
                <ul class="item-image-upload-preview" data-item-image-preview></ul>

                <div class="item-image-upload-actions">
                    <button type="button" class="ui-button" data-item-image-trigger="upload">Upload Images</button>
                    <button type="button" class="ui-button" data-item-image-trigger="camera">Take Photo</button>
                </div>

                <input
                    class="item-image-upload-master"
                    type="file"
                    name="receipts[]"
                    id="receipts"
                    accept="image/*"
                    multiple
                    hidden
                    data-item-image-master
                >
            </div>
        </div>
    </div>

    <div class="item-form-section">
        <p class="item-form-section-title">Other Details</p>

        <div class="item-meta">
            <div class="item-meta-field">
                <label for="condition" class="ui-label">Condition</label>
                <select class="ui-input" name="condition" id="condition">
                    <option value="">-</option>
                    <?php foreach ( $item_conditions as $condition_term ) : ?>
                        <option value="<?php echo esc_attr( $condition_term->term_id ); ?>" <?php selected( $selected_condition_id, $condition_term->term_id ); ?>>
                            <?php echo esc_html( $condition_term->name ); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="item-meta-field">
                <label for="storage_location" class="ui-label">Storage Location</label>
                <select class="ui-input" name="storage_location" id="storage_location">
                    <option value="">-</option>
                    <?php foreach ( $storage_locations as $storage_term ) : ?>
                        <option value="<?php echo esc_attr( $storage_term->term_id ); ?>" <?php selected( $selected_storage_location_id, $storage_term->term_id ); ?>>
                            <?php echo esc_html( $storage_term->name ); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="item-meta">
            <div class="item-meta-field">
                <label for="acquisition_year" class="ui-label">Acquisition Year</label>
                <input class="ui-input" type="number" name="acquisition_year" id="acquisition_year" step="1">
            </div>

            <div class="item-meta-field">
                <label for="acquisition_method" class="ui-label">Acquisition Method</label>
                <select class="ui-input" name="acquisition_method" id="acquisition_method">
                    <option value="">-</option>
                    <?php foreach ( $acquisition_methods as $acquisition_method_term ) : ?>
                        <option value="<?php echo esc_attr( $acquisition_method_term->term_id ); ?>" <?php selected( $selected_acquisition_method_id, $acquisition_method_term->term_id ); ?>>
                            <?php echo esc_html( $acquisition_method_term->name ); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="item-title-field">
            <span class="ui-label">Tags</span>
            <div class="filter-tags-control" data-item-tag-picker>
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
                    <?php foreach ( $item_tags as $tag_term ) : ?>
                        <button type="button" class="filter-tags-option filter-tags-option--item-tag" data-term-id="<?php echo esc_attr( $tag_term->term_id ); ?>"><?php echo esc_html( $tag_term->name ); ?></button>
                    <?php endforeach; ?>
                </div>
                <div class="item-tag-picker-checkboxes" hidden>
                    <?php foreach ( $item_tags as $tag_term ) : ?>
                        <input type="checkbox" name="tags[]" value="<?php echo esc_attr( $tag_term->term_id ); ?>">
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="item-title-field">
            <label for="notes" class="ui-label">Notes</label>
            <textarea class="ui-input" name="notes" id="notes" rows="3"></textarea>
        </div>
    </div>

    <div class="item-form-submit">
        <button class="btn-submit ui-button" type="submit" name="create_item_submit" value="1" disabled>
            Create Item
        </button>

        <div class="loan-form-requirements" aria-live="polite">
            <p class="loan-form-requirements-title"><b>At least one required</b></p>
            <ul class="loan-form-missing-list"></ul>
        </div>
    </div>

    <div class="loan-form-requirements">
        <p class="loan-form-requirements-title"><b>Tooltips:</b></p>
        <ul class="item-image-upload-hint">
            <li><b>Upload Images:</b> choose existing photos from your device.</li>
            <li><b>Take Photo:</b> opens your camera on phones/tablets, the file browser on desktop.</li>
        </ul>
    </div>
</form>
