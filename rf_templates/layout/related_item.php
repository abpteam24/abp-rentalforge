<?php
if (!defined('ABSPATH')) {
	exit;
}
add_action('abprf_related_item', function ($related_item = '') {
	if (ABPRF_Function::on_off('related') && !empty($related_item)) {
		$post_ids = explode(',', $related_item);
		if (empty($post_ids) || !is_array($post_ids)) {
			return;
		}
		$params['all_post'] = $post_ids;
		$params['related'] = 'yes';
		?>
        <section class="theme_card related_area">
            <div class="card_head _fj_between ">
                <div class="_gap_xs">
                    <span class="card_head_icon _fs_h5"><?php ABPRF_Layout::image_icon(ABPRF_Function::icon()); ?></span>
                    <div class="card_head_info">
                        <label class="card_head_label"><?php esc_html_e('Check More', 'abp-rentalforge'); ?></label>
                        <h5 class="abp card_head_title"><?php esc_html_e('Related Item', 'abp-rentalforge'); ?></h5>
                    </div>
                </div>
                <div class="_gap_xs">
                    <button type="button" class="_btn_light_white_xs related_prev"><?php ABPRF_Static::svg('prev'); ?></button>
                    <button type="button" class="_btn_light_white_xs related_next"><?php ABPRF_Static::svg('next'); ?></button>
                </div>
            </div>
            <div class="card_body ">
				<?php include_once ABPRF_Function::template_path('list/default.php');
				do_action('abprf_default_template', $params); ?>
            </div>
        </section>
		<?php
	}
}, 10, 2);