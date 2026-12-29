<?php
if (!defined('ABSPATH')) {
	exit;
}
add_action('abprf_term_condition', function ($post_infos = [], $type = '') {
	if (ABPRF_Function::on_off('tc')) {
		$infos = '';
		if (!empty($post_infos) && is_array($post_infos)) {
			$display = $post_infos['display_tc'] ?? 'on';
			$active_global_tc = $post_infos['active_global_tc'] ?? 'on';
			if ($display === 'on') {
				$infos = ($active_global_tc === 'on') ? ABPRF_Function::get_option('abprf_tc', '') : ($post_infos['abprf_tc'] ?? '');
			}
		} elseif ($type === 'global') {
			$infos = ABPRF_Function::get_option('abprf_tc', '');
		}
		if (!empty($infos) && is_string($infos)) {
			?>
            <section class="term_condition theme_card">
                <div class="card_head pro">
                    <div class="_gap_xs">
                        <span class="card_head_icon _fs_h3">🤝</span>
                        <div class="card_head_info">
                            <label class="card_head_label"><?php esc_html_e('To be Continue', 'abp-rentalforge'); ?></label>
                            <h5 class="abp card_head_title"><?php esc_html_e('Term & Condition', 'abp-rentalforge'); ?></h5>
                        </div>
                    </div>
                </div>
                <div class="card_body">
					<?php echo wp_kses_post(ABPRF_Function::format_content($infos)); ?>
                </div>
            </section>
			<?php
		}
	}
}, 10, 2);