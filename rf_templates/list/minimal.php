<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}
add_action('abprf_minimal_template', function ($params = []): void {
	$post_ids = $params['all_post'] ?? [];
	if (!empty($post_ids) && sizeof($post_ids) > 0) {
		$global_order = $params['global_order'] ?? '';
		$column = absint($params['column'] ?? 3);
		$column = $column > 0 ? $column : 3;
		$show_post = absint(($params['show'] ?? 0) ?: ($column * 3));
		$post_count = 0;
		$args['total'] = sizeof($post_ids);
		$args['page_item'] = $show_post;
		asort($post_ids);
		?>
        <div class="abp_minimal item_<?php echo esc_attr($column); ?>">
			<?php foreach ($post_ids as $post_id) {
				$post_count++;
				$rent_rule = ABPRF_Function::get_post_info($post_id, 'rent_rule');
				$cat_id = ABPRF_Function::get_post_info($post_id, 'abprf_category');
				$loc_id = ABPRF_Function::get_post_info($post_id, 'abprf_location');
				$brand_id = ABPRF_Function::get_post_info($post_id, 'abprf_brand');
				$url = get_the_permalink($post_id);
				?>
                <div class="pagination_item minimal_item <?php echo esc_attr($show_post >= $post_count ? '' : 'abp_close'); ?>" data-cat_id="<?php echo esc_attr( $cat_id ); ?>" data-loc_id="<?php echo esc_attr( $loc_id ); ?>" data-brand_id="<?php echo esc_attr( $brand_id ); ?>">
					<?php ABPRF_Layout::image($post_id, '', '', 'minimal_image'); ?>
                    <div class="minimal_content">
                        <a class="abp list_title" href="<?php echo esc_url($url); ?>" target="_blank">
							<?php ABPRF_Layout::title('', $post_id); ?>
                        </a>
                        <div class="_divider_xxs"></div>
                        <div class="_fj_between_f_wrap">
		                    <?php if (!empty($rent_rule)) {
			                    $min_rate = ABPRF_Min_Price[$post_id] ?? 0;
			                    $min_rate = $min_rate > 0 ? ABPRF_Function::tax_with_price($post_id, $min_rate) : 0;
			                    ?>
                                <span class="price_value">
                                                <?php
                                                esc_html_e('Min Rent :', 'abp-rentalforge');
                                                echo $min_rate > 0 ? wp_kses_post(wc_price($min_rate)) : esc_html__('Free', 'abp-rentalforge');
                                                echo esc_html(ABPRF_Layout::per_rent_rules($rent_rule));
                                                ?>
                                            </span>
		                    <?php } ?>
		                    <?php if (!empty($global_order)) { ?>
                                <button type="button" class="_btn_theme_xs select_post" data-post_id="<?php echo esc_attr($post_id); ?>">
				                    <?php esc_html_e('Book Now', 'abp-rentalforge'); ?>
                                </button>
		                    <?php } else { ?>
                                <button type="button" class="_btn_theme_xs" data-href="<?php echo esc_url($url); ?>" data-blank="_blank">
				                    <?php esc_html_e('Book Now', 'abp-rentalforge'); ?>
                                </button>
		                    <?php } ?>
                        </div>
                    </div>
                </div>
			<?php }?>
        </div>
		<?php
		if (($params['pagination'] ?? 'yes') !== 'no') {
			do_action('abprf_pagination', $args);
		}
	} else {
		ABPRF_Layout::layout_warning_info('not_found');
	}
}, 10, 2);