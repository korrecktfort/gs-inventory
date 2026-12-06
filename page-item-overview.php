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
	<details class="item-csv-export">
		<summary class="item-csv-export-title">Export Items CSV</summary>

		<form method="get" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="item-csv-export-form">
			<input type="hidden" name="action" value="gs_export_items_csv">
			<?php wp_nonce_field( 'gs_export_items_csv_action', 'gs_export_items_csv_nonce' ); ?>

			<ul class="item-csv-export-fields">
				<?php foreach ( gs_get_items_csv_field_definitions() as $csv_field_key => $csv_field_definition ) : ?>
					<li>
						<label>
							<input type="checkbox" name="fields[]" value="<?php echo esc_attr( $csv_field_key ); ?>" checked>
							<?php echo esc_html( $csv_field_definition['label'] ); ?>
						</label>
					</li>
				<?php endforeach; ?>
			</ul>

			<button type="submit" class="ui-button">Download CSV</button>
		</form>
	</details>
<?php endif; ?>

<?php get_template_part('template-parts/items/item', 'list'); ?>

<?php
get_footer();
?>