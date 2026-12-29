<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}
add_action('abprf_registration', function ($post_infos = []) {
	$post_id = absint($post_infos['post_id'] ?? 0);
	if ($post_id <= 0) {
		return;
	}
	$rent_rule = $post_infos['rent_rule'] ?? 'hourly';
	$location = $post_infos['location'] ?? '';
	$template = $post_infos['abprf_template'] ?? 'grid';
	$filter_arg = [
		'post_id' => $post_id,
		'rent_continue' => 'on',
		'status' => 'publish',
	];
	if (!empty($rent_rule)) {
		$filter_arg['rent_rule'] = $rent_rule;
	}
	if (!empty($location)) {
		$filter_arg['location'] = $location;
	}
	$properties = ABPRF_Query::get_property($filter_arg);
	?>
    <div class="abp_booking">
        <form action="" method="post" class="">
			<?php
			wp_nonce_field('abprf_registration_nonce');
			do_action('abprf_admin_order', $post_id);
			if ($template === 'grid' || empty($template)) {
				?>
                <div class="post_top_filter">
                    <h4 class="abp"><?php esc_html_e('Available Property', 'abp-rentalforge'); ?></h4>
                    <div class="_gap_xs">
                        <button type="button" class="_btn_light_theme grid_view abp_active" onclick="abprf_switch_view(this, 'grid')"><span class="fas fa-table-cells"></span></button>
                        <button type="button" class="_btn_light_theme list_view" onclick="abprf_switch_view(this, 'list')"><span class="fas fa-list"></span></button>
                    </div>
                </div>
				<?php if (!empty($properties) && is_array($properties)) { ?>
                    <div class="property_item_area abp_grid item_3">
						<?php foreach ($properties as $property) {
							do_action('abprf_property_item', $post_infos, $property);
						} ?>
                    </div>
				<?php } else {
					ABPRF_Layout::layout_warning_info('no_property_found');
				} ?>
			<?php } else { ?>
                <div class="group_property dash_card">
                    <div class="card_head">
                        <h4 class="abp_color_theme"><?php esc_html_e('Available Property', 'abp-rentalforge'); ?></h4>
                    </div>
                    <div class="property_item_area card_body">
						<?php if (!empty($properties) && is_array($properties)) {
							do_action('abprf_property_item_group', $post_infos, $properties);
						} else {
							ABPRF_Layout::layout_warning_info('no_property_found');
						} ?>
                    </div>
                </div>
			<?php } ?>
            <div class="property_others"></div>
        </form>
    </div>
	<?php
}, 10, 2);