<?php
$item_tags        = get_terms( array( 'taxonomy' => 'item_tag', 'hide_empty' => false, 'orderby' => 'name', 'order' => 'ASC' ) );
$item_conditions  = get_terms( array( 'taxonomy' => 'item_condition', 'hide_empty' => false, 'orderby' => 'name', 'order' => 'ASC' ) );
$storage_locations = get_terms( array( 'taxonomy' => 'storage_locations', 'hide_empty' => false, 'orderby' => 'name', 'order' => 'ASC' ) );

$item_tags         = is_wp_error( $item_tags ) ? array() : $item_tags;
$item_conditions   = is_wp_error( $item_conditions ) ? array() : $item_conditions;
$storage_locations = is_wp_error( $storage_locations ) ? array() : $storage_locations;
?>

<form method="post" class="item-form" enctype="multipart/form-data">
    <?php wp_nonce_field( 'create_item_action', 'create_item_nonce' ); ?>

    <div class="item-title-field">
        <label for="item_title" class="ui-label">Item Name</label>
        <input class="text-field ui-input" type="text" name="item_title" id="item_title" required>
    </div>

    <div class="item-meta">
        <div class="item-meta-field">
            <label for="stock_total" class="ui-label">Stock Total</label>
            <input class="ui-input" type="number" name="stock_total" id="stock_total" min="0" step="1" required>
        </div>

        <div class="item-meta-field">
            <label for="condition" class="ui-label">Condition</label>
            <select class="ui-input" name="condition" id="condition">
                <option value="">-</option>
                <?php foreach ( $item_conditions as $condition_term ) : ?>
                    <option value="<?php echo esc_attr( $condition_term->term_id ); ?>">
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
                    <option value="<?php echo esc_attr( $storage_term->term_id ); ?>">
                        <?php echo esc_html( $storage_term->name ); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="item-meta-field">
            <label for="images" class="ui-label">Images</label>
            <input class="ui-input" type="file" name="images[]" id="images" accept="image/*" multiple>
        </div>
    </div>

    <?php if ( ! empty( $item_tags ) ) : ?>
        <div class="item-title-field">
            <span class="ui-label">Tags</span>
            <div class="item-form-tags-list">
                <?php foreach ( $item_tags as $tag_term ) : ?>
                    <label class="item-form-tag-option">
                        <input type="checkbox" name="tags[]" value="<?php echo esc_attr( $tag_term->term_id ); ?>">
                        <?php echo esc_html( $tag_term->name ); ?>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <div class="item-form-submit">
        <button class="btn-submit ui-button" type="submit" name="create_item_submit" value="1">
            Create Item
        </button>
    </div>
</form>
