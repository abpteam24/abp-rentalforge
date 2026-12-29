<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}
if (!class_exists('ABPRF_Form')) {
	class ABPRF_Form {
		public function __construct() {
			add_action('abprf_global_client_form', array($this, 'global_client_form'));
			add_action('abprf_post_content', [$this, 'post_client_form']);
			add_filter('abprf_get_form_array', array($this, 'get_form_array'));
			add_action('wp_ajax_abprf_save_global_form', array($this, 'save_global_form'));
			add_action('wp_ajax_abprf_import_form_content', array($this, 'import_global_form'));
		}
		public function global_client_form(): void {
			if (ABPRF_Function::on_off('client_info')) {
				$client_forms = ABPRF_Function::get_option('abprf_forms', ABPRF_Static::static_form());
				?>
                <div class="abp_form">
                    <div class="_fj_between">
                        <h4 class="abp_color_theme_gap_xs"><span>📋</span><?php esc_html_e('Global Client Form Configuration', 'abp-rentalforge'); ?></h4>
						<?php ABPRF_Layout::button_global_save('global_form', __('Save Global Client Form', 'abp-rentalforge')); ?>
                    </div>
					<?php ABPRF_Layout::info_text('global_client_forms'); ?>
                    <div class="_divider_xs"></div>
					<?php $this->client_form($client_forms); ?>
                </div>
				<?php
			}
		}
		public function post_client_form($abprf_infos): void {
			if (ABPRF_Function::on_off('client_info')) {
				$client_forms = $abprf_infos['abprf_forms'] ?? [];
				$display = $abprf_infos['display_client_form'] ?? 'off';
				$active_global_form = $abprf_infos['active_global_form'] ?? 'on';
				?>
                <div class="tab_item abprf_client_form" data-tabs="#abprf_client_form">
                    <h5 class=" abp_color_theme_gap_xs"><span>📋</span><?php esc_html_e('Client Forms Configuration', 'abp-rentalforge'); ?></h5>
                    <div class="_divider_xs"></div>
                    <div class="group_setting">
                        <div class="setting_item">
                            <label>
								<?php ABPRF_Layout::switch_checkbox('display_client_form', $display); ?>
                                <span><?php esc_html_e('Active Client Form ?', 'abp-rentalforge'); ?></span>
                            </label>
                            <div class="_divider_xxs"></div>
							<?php ABPRF_Layout::info_text('display_client_form'); ?>
                        </div>
                        <div data-collapse="#display_client_form" class="setting_item <?php echo esc_attr($display == 'on' ? 'abp_active' : ''); ?>">
                            <div class="_fj_between">
                                <label>
									<?php ABPRF_Layout::switch_checkbox('active_global_form', $active_global_form); ?>
                                    <span><?php esc_html_e('Use Global Client Form ?', 'abp-rentalforge'); ?></span>
                                </label>
                                <div data-collapse="#active_global_form" class=" <?php echo esc_attr($active_global_form == 'on' ? '' : 'abp_active'); ?>">
                                    <button type="button" class="_btn_theme" onclick="abprf_import_global('form_content')"><span class="fas fa-file-upload "></span><?php esc_html_e('Import Global Client Form', 'abp-rentalforge'); ?></button>
                                </div>
                            </div>
                            <div class="_divider_xxs"></div>
							<?php ABPRF_Layout::info_text('active_global_form'); ?>
                        </div>
                        <div data-collapse="#display_client_form" class="full_width <?php echo esc_attr($display == 'on' ? 'abp_active' : ''); ?>">
                            <div class="setting_item full_width form_content <?php echo esc_attr($active_global_form == 'on' ? '' : 'abp_active'); ?>" data-collapse="#active_global_form">
								<?php $this->client_form($client_forms); ?>
                            </div>
                        </div>
                    </div>
                </div>
				<?php
			}
		}
		public function client_form($client_forms): void {
			?>
            <div class="configuration_content">
                <div class="_ov_auto">
                    <table class=" abp">
                        <thead>
                        <tr>
                            <th class="_text_table_center"><?php esc_html_e('Form Title', 'abp-rentalforge'); ?><sup class="_color_required">*</sup></th>
                            <th class="_text_table_center"><?php esc_html_e('Unique ID', 'abp-rentalforge'); ?><sup class="_color_required">*</sup></th>
                            <th class="_text_table_center"><?php esc_html_e('Form Type', 'abp-rentalforge'); ?><sup class="_color_required">*</sup></th>
                            <th class="_text_table_center">
								<?php esc_html_e('Value Option', 'abp-rentalforge'); ?><sup class="_color_required">*</sup>
								<?php ABPRF_Layout::info_text('client_form_option'); ?>
                            </th>
                            <th class="_text_table_center"><?php esc_html_e('Default Value', 'abp-rentalforge'); ?></th>
                            <th class="_w_100_text_table_center"><?php esc_html_e('Required', 'abp-rentalforge'); ?><sup class="_color_required">*</sup></th>
                            <th class="_w_75_text_table_center"><?php esc_html_e('Action', 'abp-rentalforge'); ?></th>
                        </tr>
                        </thead>
                        <tbody class="insertable_area sortable_area">
						<?php
						if ($client_forms && is_array($client_forms) && sizeof($client_forms) > 0) {
							foreach ($client_forms as $id => $form) {
								$this->form_item($form, $id);
							}
						}
						?>
                        </tbody>
                    </table>
                </div>
                <div class="_divider_xs"></div>
				<?php ABPRF_Layout::button_add(__('Add New Form', 'abp-rentalforge')); ?>
                <div class="abp_hidden">
                    <table class=" abp">
                        <tbody class="hidden_content">
						<?php $this->form_item(); ?>
                        </tbody>
                    </table>
                </div>
            </div>
			<?php
		}
		public function form_item($form = [], $id = ''): void {
			$form = is_array($form) ? $form : [];
			$type = $form['type'] ?? 'text';
			$required = $form['required'] ?? 'off';
			$label = $form['label'] ?? '';
			$options = $form['option'] ?? '';
			$d_value = $form['d_value'] ?? '';
			$active_type = ($type == 'select' || $type == 'checkbox' || $type == 'radio') ? 'abp_active' : '';
			$active_value = $type != 'date' ? 'abp_active' : '';
			$date = $type == 'date' ? $d_value : '';
			$date_format = ABPRF_Function::date_format_php();
			$now = date_i18n($date_format, strtotime(current_time('Y-m-d')));
			$hidden_date = $date ? gmdate('Y-m-d', strtotime($date)) : '';
			$visible_date = $date ? date_i18n($date_format, strtotime($date)) : '';
			$active_date = $type == 'date' ? 'abp_active' : '';
			?>
            <tr class="delete_area data_single_collapse">
                <td>
                    <label>
                        <input type="text" class="_form_control_min_150 validation_name" name="client_form_title[]" placeholder="<?php esc_attr_e('Name', 'abp-rentalforge'); ?>" value="<?php echo esc_attr($label); ?>"/>
                    </label>
                </td>
                <th class="_text_table_center">
					<?php if ($id) { ?>
                        <input type="hidden" value="<?php echo esc_attr($id); ?>" name="client_form_id[]" /><?php echo esc_html($id); ?>
					<?php } else { ?>
                        <label>
                            <input type="text" class="_form_control_min_150 validation_id" name="client_form_id[]" placeholder="<?php esc_attr_e('Unique ID', 'abp-rentalforge'); ?>" value="<?php echo esc_attr($id); ?>"/>
                        </label>
					<?php } ?>
                </th>
                <td>
                    <label>
                        <select class="_form_control_min_150" name="client_form_type[]" data-collapse-target data-collapse-target-multi>
                            <option value="text" data-option-target-multi="#client_form_value" <?php echo esc_attr($type == 'text' ? 'selected' : ''); ?>><?php esc_html_e('Text', 'abp-rentalforge'); ?></option>
                            <option value="email" data-option-target-multi="#client_form_value" <?php echo esc_attr($type == 'email' ? 'selected' : ''); ?>><?php esc_html_e('E-Mail', 'abp-rentalforge'); ?></option>
                            <option value="number" data-option-target-multi="#client_form_value" <?php echo esc_attr($type == 'number' ? 'selected' : ''); ?>><?php esc_html_e('Number', 'abp-rentalforge'); ?></option>
                            <option value="select" data-option-target-multi="#client_form_type #client_form_value" <?php echo esc_attr($type == 'select' ? 'selected' : ''); ?>><?php esc_html_e('Select', 'abp-rentalforge'); ?></option>
                            <option value="checkbox" data-option-target-multi="#client_form_type #client_form_value" <?php echo esc_attr($type == 'checkbox' ? 'selected' : ''); ?>><?php esc_html_e('Checkbox', 'abp-rentalforge'); ?></option>
                            <option value="radio" data-option-target-multi="#client_form_type #client_form_value" <?php echo esc_attr($type == 'radio' ? 'selected' : ''); ?>><?php esc_html_e('Radio', 'abp-rentalforge'); ?></option>
                            <option value="textarea" data-option-target-multi="#client_form_value" <?php echo esc_attr($type == 'textarea' ? 'selected' : ''); ?>><?php esc_html_e('Textarea', 'abp-rentalforge'); ?></option>
                            <option value="date" data-option-target-multi="#client_form_type_date" <?php echo esc_attr($type == 'date' ? 'selected' : ''); ?>><?php esc_html_e('Date', 'abp-rentalforge'); ?></option>
                        </select>
                    </label>
                </td>
                <td>
                    <label data-collapse="#client_form_type" class="<?php echo esc_attr($active_type); ?>">
                        <input type="text" class="_form_control_min_150 validation_name" name="client_form_option[]" placeholder="<?php esc_attr_e('Value Option', 'abp-rentalforge'); ?>" value="<?php echo esc_attr($options); ?>"/>
                    </label>
                </td>
                <td>
                    <div class="<?php echo esc_attr($active_value); ?>" data-collapse="#client_form_value">
                        <label>
                            <input type="text" class="_form_control_min_150 validation_name" name="client_form_value[]" placeholder="<?php esc_attr_e('Default Value', 'abp-rentalforge'); ?>" value="<?php echo esc_attr($d_value); ?>"/>
                        </label>
                    </div>
                    <div class="<?php echo esc_attr($active_date); ?>" data-collapse="#client_form_type_date">
                        <label>
                            <input type="hidden" name="client_form_value_date[]" value="<?php echo esc_attr($hidden_date); ?>"/>
                            <input type="text" readonly name="" class="_form_control_min_150 abp_datepicker" value="<?php echo esc_attr($visible_date); ?>" placeholder="<?php echo esc_attr($now); ?>"/>
                            <span class="fas fa-times date_close_icon" title="<?php esc_attr_e('Clear Date', 'abp-rentalforge'); ?>"></span>
                        </label>
                    </div>
                </td>
                <td>
					<?php ABPRF_Layout::switch_checkbox('client_form_required[]', $required); ?>
                </td>
                <td><?php ABPRF_Layout::button_delete_sort(); ?></td>
            </tr>
			<?php
		}
		public function get_form_array(array $form_infos = []): array {
			$form_ids = ABPRF_Function::check_post_array('client_form_id');
			$form_title = ABPRF_Function::check_post_array('client_form_title');
			$types = ABPRF_Function::check_post_array('client_form_type');
			$option = ABPRF_Function::check_post_array('client_form_option');
			$d_value = ABPRF_Function::check_post_array('client_form_value');
			$required = ABPRF_Function::check_post_array('client_form_required');
			$date_value = ABPRF_Function::check_post_textarea_array('client_form_value_date');
			if (!empty($form_ids)) {
				foreach ($form_ids as $key => $form_id) {
					$title = $form_title[$key] ?? '';
					$type = $types[$key] ?? '';
					if ($form_id && $title && $type) {
						$value = ($type === 'date') ? ($date_value[$key] ?? '') : ($d_value[$key] ?? '');
						$form_infos[$form_id] = [
							'label' => $title,
							'type' => $type,
							'option' => $option[$key] ?? '',
							'd_value' => $value,
							'required' => $required[$key] ?? 'off',
						];
					}
				}
			}
			return $form_infos;
		}
		public function save_global_form(): void {
			ABPRF_Function::check_admin_ajax_nonce();
			$form_infos = $this->get_form_array();
			update_option('abprf_forms', $form_infos);
			wp_send_json_success(['msg' => __('Client Form Configuration Saved Successfully..... !! ', 'abp-rentalforge'), 'type' => 'success']);
		}
		public function import_global_form(): void {
			ABPRF_Function::check_admin_ajax_nonce();
			$default_form = ABPRF_Static::static_form();
			$forms = ABPRF_Function::get_option('abprf_forms', $default_form) ?? [];
			$forms = is_array($forms) ? $forms : [];
			ob_start();
			$this->client_form($forms);
			$html_content = ob_get_clean();
			wp_send_json_success(['html' => $html_content, 'msg' => __('Global Client Form Imported Successfully ..... !! ', 'abp-rentalforge'), 'type' => 'success']);
		}
	}
	new ABPRF_Form();
}