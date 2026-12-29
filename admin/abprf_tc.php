<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}
if (!class_exists('ABPRF_TC')) {
	class ABPRF_TC {
		public function __construct() {
			add_action('abprf_global_tc', array($this, 'global_tc'));
			add_action('abprf_post_content', array($this, 'post_tc_tab'));
			add_action('wp_ajax_abprf_save_global_tc', array($this, 'save_global_tc'));
			add_action('wp_ajax_abprf_import_tc_content', array($this, 'import_tc_content'));
		}
		public function global_tc(): void {
			if (ABPRF_Function::on_off('tc')) {
				$tcs = ABPRF_Function::get_option('abprf_tc', '');
				?>
                <div class="tc_area abp_form">
                    <div class="_fj_between">
                        <h4 class="abp_color_theme_gap_xs"><span>🤝</span><?php esc_html_e('Global Term & Conditions Configuration', 'abp-rentalforge'); ?></h4>
						<?php ABPRF_Layout::button_global_save('global_tc', __('Save Term & Conditions Configuration', 'abp-rentalforge')); ?>
                    </div>
					<?php ABPRF_Layout::info_text('abprf_tc'); ?>
                    <div class="_divider_xs"></div>
					<?php $this->tc($tcs); ?>
                </div>
				<?php
			}
		}
		public function post_tc_tab($post_infos = []): void {
			if (ABPRF_Function::on_off('tc')) {
				$post_id = absint($post_infos['post_id'] ?? 0);
				$abprf_tc = get_post_meta($post_id, 'abprf_tc', true);
				$display = $post_infos['display_tc'] ?? 'on';
				$active_global_tc = $post_infos['active_global_tc'] ?? 'on';
				?>
                <div class="tab_item tc_area" data-tabs="#abprf_tc">
                    <h5 class="abp_color_theme_gap_xs"><span>🤝</span><?php esc_html_e('Term & Conditions', 'abp-rentalforge'); ?></h5>
                    <div class="_divider_xs"></div>
                    <div class="group_setting">
                        <div class="setting_item">
                            <div class="_f_wrap_fj_between_fa_center">
                                <div class="_gap_xs">
					                <?php ABPRF_Layout::switch_checkbox('display_tc', $display); ?>
                                    <span class="abp_label"><?php esc_html_e('Active Term & Conditions ?', 'abp-rentalforge'); ?></span>
                                </div>
                            </div>
                            <div class="_divider_xs"></div>
			                <?php ABPRF_Layout::info_text('display_tc'); ?>
                        </div>
                        <div data-collapse="#display_tc" class="setting_item <?php echo esc_attr($display == 'on' ? 'abp_active' : ''); ?>">
                            <div class="_fj_between">
                                <div class="_gap_xs">
					                <?php ABPRF_Layout::switch_checkbox('active_global_tc', $active_global_tc); ?>
                                    <span class="abp_label"><?php esc_html_e('Use Global TCs ?', 'abp-rentalforge'); ?></span>
                                </div>
                                <div data-collapse="#active_global_tc" class=" <?php echo esc_attr($active_global_tc == 'on' ? '' : 'abp_active'); ?>">
                                    <button type="button" class="_btn_theme" onclick="abprf_import_global('tc_content')"><span class="fas fa-file-upload "></span><?php esc_html_e('Import Global TCs', 'abp-rentalforge'); ?></button>
                                </div>
                            </div>
                            <div class="_divider_xs"></div>
			                <?php ABPRF_Layout::info_text('active_global_tc'); ?>
                        </div>
                        <div data-collapse="#display_tc" class="full_width <?php echo esc_attr($display == 'on' ? 'abp_active' : ''); ?>">
                            <div class="setting_item <?php echo esc_attr($active_global_tc == 'on' ? '' : 'abp_active'); ?>" data-collapse="#active_global_tc">
                                <div class="tc_content">
					                <?php $this->tc($abprf_tc); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
				<?php
			}
		}

		public function tc($tcs = ''): void {
			$description = $tcs ? wp_kses_post($tcs) : '';
			$editor_id = 'abprf_editor_tc_' . wp_rand(0, 999);
			?>
            <div class="_fc_gap_xs">
                <span class="_fs_label"><?php esc_html_e('Term & Conditions Content', 'abp-rentalforge'); ?></span>
				<?php
				wp_editor(
					$description,
					$editor_id,
					array(
						'textarea_name' => 'tc_content',
						'textarea_rows' => 12,
						'media_buttons' => true,
						'teeny' => false,
						'quicktags' => true
					)
				);
				?>
				<?php ABPRF_Layout::info_text('tc_item'); ?>
            </div>
			<?php
		}
		public function save_global_tc(): void {
			ABPRF_Function::check_admin_ajax_nonce();
			update_option('abprf_tc', ABPRF_Function::check_post_html('tc_content'));
			wp_send_json_success([
				'msg' => __('Term & Conditions  Saved Successfully..... !!', 'abp-rentalforge'),
				'type' => 'success'
			]);
		}
		public function import_tc_content(): void {
			ABPRF_Function::check_admin_ajax_nonce();
			$tcs = ABPRF_Function::get_option('abprf_tc', '');
			ob_start();
			$this->tc($tcs);
			$html_content = ob_get_clean();
			wp_send_json_success(['html' => $html_content, 'msg' => __('Global Term & Conditions  Imported Successfully ..... !! ', 'abp-rentalforge'), 'type' => 'success']);
		}
	}
	new ABPRF_TC();
}