<?php
/* Template Name: Create Item */

if (!is_user_logged_in()) {
    get_header();
    get_template_part('template-parts/ui/login-mask', null, [
        'title' => get_the_title() ?: 'Create Item',
    ]);
    get_footer();
    return;
}

require_once get_template_directory() . '/inc/items/item-create-handler.php';

$result = gs_handle_create_item();

if ( ! empty( $result['success'] ) && ! empty( $result['item_id'] ) ) {
    wp_safe_redirect(
        add_query_arg(
            array(
                'item_created'           => 1,
                'item_created_id'        => (int) $result['item_id'],
                'item_condition'         => isset( $_POST['condition'] ) ? (int) $_POST['condition'] : 0,
                'item_storage_location'  => isset( $_POST['storage_location'] ) ? (int) $_POST['storage_location'] : 0,
                'item_acquisition_method' => isset( $_POST['acquisition_method'] ) ? (int) $_POST['acquisition_method'] : 0,
            ),
            get_permalink()
        )
    );
    exit;
}

get_header();

?>
<h1><?php the_title(); ?></h1>
<?php

if ( ! empty( $result['message'] ) ) : ?>
    <p><?php echo esc_html( $result['message'] ); ?></p>
<?php endif; ?>

<?php
$sticky_condition_id         = isset( $_GET['item_condition'] ) ? (int) $_GET['item_condition'] : 0;
$sticky_storage_location_id  = isset( $_GET['item_storage_location'] ) ? (int) $_GET['item_storage_location'] : 0;
$sticky_acquisition_method_id = isset( $_GET['item_acquisition_method'] ) ? (int) $_GET['item_acquisition_method'] : 0;
?>

<?php if ( isset( $_GET['item_created'] ) ) :
    $created_item_id   = isset( $_GET['item_created_id'] ) ? (int) $_GET['item_created_id'] : 0;
    $created_item_name = $created_item_id ? get_the_title( $created_item_id ) : '';
?>
    <div class="item-form-success">
        <p class="item-form-success-message">
            <?php if ( $created_item_name ) : ?>
                &#8220;<?php echo esc_html( $created_item_name ); ?>&#8221; was created successfully.
            <?php else : ?>
                Item created successfully.
            <?php endif; ?>
        </p>
    </div>
<?php endif; ?>

<?php
get_template_part(
    'template-parts/items/form-item',
    null,
    array(
        'condition_id'           => $sticky_condition_id,
        'storage_location_id'    => $sticky_storage_location_id,
        'acquisition_method_id'  => $sticky_acquisition_method_id,
    )
);
?>

<?php
get_footer();
?>
