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
                'item_created'    => 1,
                'item_created_id' => (int) $result['item_id'],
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

<?php if ( isset( $_GET['item_created'] ) ) :
    $created_item_id   = isset( $_GET['item_created_id'] ) ? (int) $_GET['item_created_id'] : 0;
    $created_item_name = $created_item_id ? get_the_title( $created_item_id ) : '';
    $clean_url         = remove_query_arg( array( 'item_created', 'item_created_id' ) );
?>
    <div class="item-form-success" data-item-created-countdown data-redirect-url="<?php echo esc_url( $clean_url ); ?>">
        <p class="item-form-success-message">
            <?php if ( $created_item_name ) : ?>
                &#8220;<?php echo esc_html( $created_item_name ); ?>&#8221; was created successfully.
            <?php else : ?>
                Item created successfully.
            <?php endif; ?>
        </p>
        <p class="item-form-success-countdown">Ready to add another in <span data-countdown-value>2</span>&hellip;</p>
    </div>
<?php endif; ?>

<?php get_template_part('template-parts/items/form-item'); ?>

<?php
get_footer();
?>
