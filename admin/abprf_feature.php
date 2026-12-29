<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}
if (!class_exists('ABPRF_Feature')) {
	class ABPRF_Feature {
		public function __construct() {
			add_action('abprf_global_feature', array($this, 'global_feature'));
			add_action('wp_ajax_abprf_add_option_feature', [$this, 'add_feature']);
			add_action('wp_ajax_abprf_save_option_feature', array($this, 'save_feature'));
			add_action('wp_ajax_abprf_delete_option_feature', array($this, 'delete_feature'));;
		}
		public function global_feature(): void {
			?>
            <div class="feature_area">
                <div class="_fj_between ">
                    <h4 class="abp_color_theme_gap_xs"><span>🔗</span><?php esc_attr_e('Feature Lists', 'abp-rentalforge'); ?></h4>
					<?php ABPRF_Layout::button_global_popup('option_feature', __('Add NewFeature', 'abp-rentalforge')); ?>
                </div>
				<?php ABPRF_Layout::info_text('abprf_feature'); ?>
                <div class="_divider_xs"></div>
                <div class="feature_list _group_list">
					<?php $this->feature_list(); ?>
                </div>
            </div>
			<?php
		}
		public function add_feature(): void {
			ABPRF_Function::check_admin_ajax_nonce();
			$fec_id = ABPRF_Function::check_post_val('id');
			ob_start();
			$button_text = (!empty($fec_id) ? __('Update Feature', 'abp-rentalforge') : __('Save Feature', 'abp-rentalforge'));
			?>
            <div class="abp_form">
                <div class="configuration_content">
                    <table class="abp ">
                        <thead>
                        <tr>
                            <th><?php esc_html_e('Icon', 'abp-rentalforge'); ?></th>
                            <th><?php esc_html_e('Label', 'abp-rentalforge'); ?><sup class="_color_required">*</sup></th>
                            <th><?php esc_html_e('Value', 'abp-rentalforge'); ?><sup class="_color_required">*</sup></th>
                            <th class="_w_100"><?php esc_html_e('Action', 'abp-rentalforge'); ?></th>
                        </tr>
                        </thead>
                        <tbody class="insertable_area sortable_area">
						<?php if (!empty($fec_id)) {
							$features = ABPRF_Function::get_option('abprf_feature');
							$features = is_array($features) ? $features : [];
							$feature = $features[$fec_id] ?? [];
							self::form_feature($feature, $fec_id);
						} ?>
                        </tbody>
                    </table>
                    <div class="_divider_xs"></div>
                    <div class="_fj_between">
						<?php ABPRF_Layout::button_add_xs(__('Add New Feature', 'abp-rentalforge')); ?>
						<?php ABPRF_Layout::button_global_save('option_feature', $button_text); ?>
                    </div>
                    <div class="abp_hidden">
                        <table class="abp">
                            <tbody class="hidden_content">
							<?php self::form_feature(); ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
			<?php
			$html = ob_get_clean();
			wp_send_json_success(['html' => $html, 'msg' => __('Brand Form Loaded Successfully .....! ', 'abp-rentalforge'), 'type' => 'success']);
		}
		public function feature_list(): void {
			$features = ABPRF_Function::get_option('abprf_feature');
			//echo '<pre>';				print_r( $features );				echo '</pre>';
			if (sizeof($features) > 0) {
				foreach ($features as $key => $feature) {
					$label = $feature['label'] ?? '';
					?>
                    <div class="_list_item">
                        <h6 class="abp_gap_xs"> <?php ABPRF_Layout::image_icon($feature['icon'] ?? ''); ?> <?php echo esc_html($label); ?> - <?php echo esc_html($feature['value'] ?? ''); ?></h6>
                        <div class="_group_content">
                            <button type="button" class="_btn_light_yellow_xxs" onclick="abprf_popup_open_global('option_feature','<?php echo esc_attr($key); ?>')" title="<?php echo esc_attr__('Edit : ', 'abp-rentalforge') . ' ' . esc_attr($label); ?>"><?php ABPRF_Static::svg('edit'); ?></button>
                            <button type="button" class="_btn_light_danger_xxs " onclick="abprf_delete_global('option_feature','<?php echo esc_attr($key); ?>')" title="<?php echo esc_attr__('Trash : ', 'abp-rentalforge') . ' ' . esc_attr($label); ?>"><?php ABPRF_Static::svg('close_1'); ?></button>
                        </div>
                    </div>
					<?php
				}
			} else {
				ABPRF_Layout::layout_warning_info('no_feature');
			}
		}
		public static function form_feature($feature = [], $id = ''): void {
			$label = $feature['label'] ?? '';
			$value = $feature['value'] ?? '';
			$icon = $feature['icon'] ?? '';
			?>
            <tr class="delete_area">
                <th><?php do_action('abprf_add_icon', 'feature_icon[]', $icon); ?></th>
                <th>
                    <label>
                        <input type="hidden" name="feature_id[]" value="<?php echo esc_attr($id); ?>"/>
                        <input type="text" class="_form_control validation_name" name="feature_name[]" placeholder="<?php esc_attr_e('EX: Feature Title', 'abp-rentalforge'); ?>" value="<?php echo esc_attr($label); ?>" required/>
                    </label>
                </th>
                <th>
                    <label>
                        <input type="text" class="_form_control validation_name" name="feature_value[]" placeholder="<?php esc_attr_e('EX: Feature Value', 'abp-rentalforge'); ?>" value="<?php echo esc_attr($value); ?>" required/>
                    </label>
                </th>
                <td><?php ABPRF_Layout::button_delete_sort(); ?></td>
            </tr>
			<?php
		}
		public function save_feature(): void {
			ABPRF_Function::check_admin_ajax_nonce();
			$old_features = ABPRF_Function::get_option('abprf_feature');
			$old_features = is_array($old_features) ? $old_features : [];
			$id = (!empty($old_features)) ? array_key_last($old_features) : 'fec_id_1';
			$feature_ids = ABPRF_Function::check_post_array('feature_id');
			$feature_names = ABPRF_Function::check_post_array('feature_name');
			$feature_values = ABPRF_Function::check_post_array('feature_value');
			$feature_icon = ABPRF_Function::check_post_array('feature_icon');
			if (!empty($feature_names)) {
				foreach ($feature_names as $key => $feature_name) {
					$feature_val = $feature_values[$key] ?? '';
					if ($feature_name !== '' && $feature_val !== '') {
						$old_id = $feature_ids[$key] ?? '';
						if (!empty($old_id) && isset($old_features[$old_id])) {
							$id = $old_id;
						} else {
							if (isset($old_features[$id])) {
								$number = (int)str_replace('fec_id_', '', $id);
								$id = 'fec_id_' . ($number + 1);
								while (isset($old_features[$id])) {
									$number = (int)str_replace('fec_id_', '', $id);
									$id = 'fec_id_' . ($number + 1);
								}
							}
						}
						$old_features[$id] = [
							'label' => $feature_name,
							'value' => $feature_val,
							'icon' => $feature_icon[$key] ?? '',
						];
					}
				}
			}
			update_option('abprf_feature', $old_features);
			self::update_feature_js();
			wp_send_json_success(['msg' => __('Feature Saved Successfully..........!!', 'abp-rentalforge'), 'type' => 'success']);
		}
		public function delete_feature(): void {
			ABPRF_Function::check_admin_ajax_nonce();
			$fec_id = ABPRF_Function::check_post_val('id');
			$features = ABPRF_Function::get_option('abprf_feature');
			$features = is_array($features) ? $features : [];
			if (!empty($fec_id) && isset($features[$fec_id])) {
				unset($features[$fec_id]);
				update_option('abprf_feature', $features);
				self::update_feature_js();
			}
			wp_send_json_success(['msg' => __('Feature Deleted Successfully.... !', 'abp-rentalforge'), 'type' => 'success']);
		}
		public static function update_feature_js(): void {
			$features = ABPRF_Function::get_option('abprf_feature');
			$features = is_array($features) ? $features : [];
			$feature_js = [];
			if (sizeof($features) > 0) {
				foreach ($features as $key => $feature) {
					$feature_js[] = ['id' => $key, 'icon' => ($feature['icon'] ?? ''), 'label' => ($feature['label'] ?? ''), 'value' => ($feature['value'] ?? '')];
				}
				update_option('abprf_feature_js', $feature_js);
			}
		}
	}
	new ABPRF_Feature();
}