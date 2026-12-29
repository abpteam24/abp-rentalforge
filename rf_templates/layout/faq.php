<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}
add_action('abprf_faq', function ($post_infos = [], $type = '') {
	if (ABPRF_Function::on_off('faq')) {
		$faq_infos = [];
		if (!empty($post_infos)) {
			$display = $post_infos['display_faq'] ?? 'on';
			$active_global_faq = $post_infos['active_global_faq'] ?? 'on';
			if ($display === 'on') {
				$faq_infos = ($active_global_faq === 'on') ? ABPRF_Function::get_option('abprf_faqs') : ($post_infos['abprf_faqs'] ?? []);
			}
		} elseif ($type === 'global') {
			$faq_infos = ABPRF_Function::get_option('abprf_faqs');
		}
		if (!empty($faq_infos) && is_array($faq_infos)) {
			?>
            <section class="faq_area theme_card">
                <div class="card_head">
                    <div class="_gap_xs">
                        <span class="card_head_icon _fs_h3">❓</span>
                        <div class="card_head_info">
                            <label class="card_head_label"><?php esc_html_e('Any Questions ?', 'abp-rentalforge'); ?></label>
                            <h5 class="abp card_head_title"><?php esc_html_e('Frequently Asked Questions', 'abp-rentalforge'); ?></h5>
                        </div>
                    </div>
                </div>
                <div class="card_body">
                    <div class="faq_list">
						<?php
						foreach ($faq_infos as $faq) {
							$title = $faq['title'] ?? '';
							$description = $faq['des'] ?? '';
							if (!empty($title) && !empty($description)) { ?>
                                <div class="faq_item">
                                    <div class="faq_question faq_target">
                                        <h6 class="abp"><?php echo esc_html($title); ?></h6>
                                        <span class="faq_icon"></span>
                                    </div>
                                    <div class="faq_answer">
                                        <div class="faq_answer_content">
											<?php echo wp_kses_post(ABPRF_Function::format_content($description)); ?>
                                        </div>
                                    </div>
                                </div>
							<?php }
						} ?>
                    </div>
                </div>
            </section>
			<?php
		}
	}
}, 10, 2);