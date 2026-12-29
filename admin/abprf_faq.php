<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}
if (!class_exists('ABPRF_FAQ')) {
	class ABPRF_FAQ {
		public function __construct() {
			add_action('abprf_global_faq', array($this, 'global_faq'));
			add_action('abprf_post_content', array($this, 'post_faq_tab'));
			add_action('wp_ajax_abprf_save_global_faq', array($this, 'save_global_faq'));
			add_filter('abprf_get_faq_array', array($this, 'get_faq_array'));
			add_action('wp_ajax_abprf_import_faq_content', array($this, 'import_faq_content'));
		}
		public function global_faq(): void {
			if (ABPRF_Function::on_off('faq')) {
				$faqs = ABPRF_Function::get_option('abprf_faqs');
				?>
                <div class="faq_area abp_form">
                    <div class="_fj_between">
                        <h4 class="abp_color_theme_gap_xs"><span>❓</span><?php esc_html_e('Global F.A.Q Configuration', 'abp-rentalforge'); ?></h4>
						<?php ABPRF_Layout::button_global_save('global_faq', __('Save FAQs Configuration', 'abp-rentalforge')); ?>
                    </div>
					<?php ABPRF_Layout::info_text('abprf_faqs'); ?>
                    <div class="_divider_xs"></div>
					<?php $this->faq($faqs); ?>
                </div>
				<?php
			}
		}
		public function post_faq_tab($post_infos = []): void {
			if (ABPRF_Function::on_off('faq')) {
				$post_id = absint($post_infos['post_id'] ?? 0);
				$display = $post_infos['display_faq'] ?? 'on';
				$active_global_faq = $post_infos['active_global_faq'] ?? 'on';
				$faqs = get_post_meta($post_id, 'abprf_faqs', true);
				$faqs = is_array($faqs) ? $faqs : [];
				?>
                <div class="tab_item faq_area" data-tabs="#abprf_faqs">
                    <h5 class="abp_color_theme_gap_xs"><span>❓</span><?php esc_html_e('FAQs Configuration', 'abp-rentalforge'); ?></h5>
                    <div class="_divider_xs"></div>
                    <div class="group_setting">
                        <div class="setting_item">
                            <div class="_f_wrap_fj_between_fa_center">
                                <div class="_gap_xs">
									<?php ABPRF_Layout::switch_checkbox('display_faq', $display); ?>
                                    <span class="abp_label"><?php esc_html_e('Active FAQs ?', 'abp-rentalforge'); ?></span>
                                </div>
                            </div>
                            <div class="_divider_xs"></div>
							<?php ABPRF_Layout::info_text('display_faq'); ?>
                        </div>
                        <div data-collapse="#display_faq" class="setting_item <?php echo esc_attr($display == 'on' ? 'abp_active' : ''); ?>">
                            <div class="_fj_between">
                                <div class="_gap_xs">
									<?php ABPRF_Layout::switch_checkbox('active_global_faq', $active_global_faq); ?>
                                    <span class="abp_label"><?php esc_html_e('Use Global FAQ ?', 'abp-rentalforge'); ?></span>
                                </div>
                                <div data-collapse="#active_global_faq" class=" <?php echo esc_attr($active_global_faq == 'on' ? '' : 'abp_active'); ?>">
                                    <button type="button" class="_btn_theme" onclick="abprf_import_global('faq_content')"><span class="fas fa-file-upload"></span><?php esc_html_e('Import Global FAQ', 'abp-rentalforge'); ?></button>
                                </div>
                            </div>
                            <div class="_divider_xs"></div>
							<?php ABPRF_Layout::info_text('active_global_faq'); ?>
                        </div>
                    </div>
                    <div data-collapse="#display_faq" class="<?php echo esc_attr($display == 'on' ? 'abp_active' : ''); ?>">
                        <div class="<?php echo esc_attr($active_global_faq == 'on' ? '' : 'abp_active'); ?>" data-collapse="#active_global_faq">
                            <div class="faq_content _mar_t_xs">
								<?php $this->faq($faqs); ?>
                            </div>
                        </div>
                    </div>
                </div>
				<?php
			}
		}
		public function faq($faqs = []): void {
			?>
            <div class="configuration_content _fd_column_gap_xs">
                <div class="insertable_area sortable_area _fc_gap_xs">
					<?php
					if (!empty($faqs) && sizeof($faqs) > 0) {
						foreach ($faqs as $faq) {
							$this->faq_item($faq);
						}
					}
					?>
                </div>
				<?php ABPRF_Layout::button_add(__('Add New FAQ Item', 'abp-rentalforge')); ?>
                <div class="abp_hidden">
                    <div class="hidden_content">
						<?php $this->faq_item(); ?>
                    </div>
                </div>
            </div>
			<?php
		}
		public function faq_item($faq = []): void {
			$title = $faq['title'] ?? __('NEW', 'abp-rentalforge');
			$description = $faq['des'] ?? '';
			$description = $description ? html_entity_decode($description) : '';
			$editor_id = uniqid('abprf_editor_');
			?>
            <div class="delete_area faq_item  <?php echo esc_attr(empty($faq) ? 'active' : ''); ?>">
                <div class="faq_question">
                    <h6 class="abp edit_hook" data-paste="#faq_title"><?php echo esc_html($title); ?></h6>
					<?php ABPRF_Layout::button_delete_sort_edit(); ?>
                </div>
                <div class="edit_area">
                    <div class="faq_answer_content">
						<?php ABPRF_Layout::info_text('faq_item'); ?>
                        <div class="_divider_xs"></div>
                        <label class="_f_equal_f_wrap">
                            <span class="abp_label"><?php esc_html_e('FAQ Title', 'abp-rentalforge'); ?><sup class="_color_required">*</sup></span>
                            <input type="text" class="_form_control" name="faq_title[]" data-pass="#faq_title" placeholder="<?php esc_attr_e('EX: What is the check-in time?', 'abp-rentalforge'); ?>" value="<?php echo esc_attr($title); ?>"/>
                        </label>
                        <div class="_fd_column_mar_t_xs">
                            <span class="abp_label"><?php esc_html_e('Description', 'abp-rentalforge'); ?></span>
							<?php
							wp_editor(
								$description,
								$editor_id,
								array(
									'textarea_name' => 'faq_description[]',
									'textarea_rows' => 6,
									'media_buttons' => true,
									'teeny' => false,
									'quicktags' => true
								)
							);
							?>
                        </div>
                    </div>
                </div>
            </div>
			<?php
		}
		public function save_global_faq(): void {
			ABPRF_Function::check_admin_ajax_nonce();
			$abprf_faqs = $this->get_faq_array();
			update_option('abprf_faqs', $abprf_faqs);
			wp_send_json_success(['msg' => __('FAQs Configuration Saved Successfully..... !! ', 'abp-rentalforge')]);
		}
		public function get_faq_array(array $abprf_faqs = []): array {
			$titles = ABPRF_Function::check_post_array('faq_title');
			$descriptions = ABPRF_Function::check_post_html_array('faq_description');
			if (!empty($titles)) {
				foreach ($titles as $key => $title) {
					if ($title && !empty($descriptions[$key])) {
						$abprf_faqs[$key] = [
							'title' => $title,
							'des' => $descriptions[$key],
						];
					}
				}
			}
			return $abprf_faqs;
		}
		public function import_faq_content(): void {
			ABPRF_Function::check_admin_ajax_nonce();
			$faqs = ABPRF_Function::get_option('abprf_faqs');
			$faqs = is_array($faqs) ? $faqs : [];
			ob_start();
			$this->faq($faqs);
			$html_content = ob_get_clean();
			wp_send_json_success(['html' => $html_content, 'msg' => __('Global FAQ Imported Successfully ..... !! ', 'abp-rentalforge'), 'type' => 'success']);
		}
	}
	new ABPRF_FAQ();
}