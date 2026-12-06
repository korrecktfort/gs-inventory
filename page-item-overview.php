<?php
/* Template Name: Item Overview */

if (!is_user_logged_in()) {
	get_header();
	get_template_part('template-parts/ui/login-mask', null, [
		'title' => get_the_title() ?: 'Item Overview',
	]);
	get_footer();
	return;
}

get_header();
?>

<h1><?php the_title(); ?></h1>

<?php if ( gs_can_manage_inventory() ) : ?>
	<p>
		<a class="ui-button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=gs_export_items_csv' ), 'gs_export_items_csv_action', 'gs_export_items_csv_nonce' ) ); ?>">
			Export Items CSV
		</a>
	</p>
<?php endif; ?>

<?php get_template_part('template-parts/items/item', 'list'); ?>

<?php
get_footer();
?>