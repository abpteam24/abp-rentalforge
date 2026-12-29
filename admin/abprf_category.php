<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}
if (!class_exists('ABPRF_Category')) {
	class ABPRF_Category {
		public function __construct() {
			add_action('abprf_global_category', array($this, 'global_category'));
			add_action('abprf_category_update', array($this, 'update_category'));
			add_action('wp_ajax_abprf_save_tax_category', array($this, 'save_category'));
			add_action('wp_ajax_abprf_delete_tax_category', array($this, 'delete_category'));
			add_action('wp_ajax_abprf_add_tax_category', array($this, 'add_category'));
		}
		public function global_category(): void {
			if (ABPRF_Function::on_off('category')) {
				$label = ABPRF_Function::category_label(); ?>
                <div class="category_area">
                    <div class="_fj_between ">
                        <h4 class="abp_color_theme_gap_xs"><span>🏠</span><?php echo esc_html($label) . ' ' . esc_html__('Lists', 'abp-rentalforge'); ?></h4>
						<?php ABPRF_Layout::button_global_popup('tax_category', __('Add New', 'abp-rentalforge') . ' ' . $label); ?>
                    </div>
					<?php ABPRF_Layout::info_text('abprf_category'); ?>
                    <div class="_divider_xs"></div>
                    <div class="_ov_auto">
						<?php $this->category_list(); ?>
                    </div>
                </div>
				<?php
			}
		}
		public function update_category(): void {
			$taxonomies = ABPRF_Function::get_taxonomy('abprf_category');
			$category = [];
			if (!empty($taxonomies) && is_array($taxonomies) && sizeof($taxonomies) > 0) {
				foreach ($taxonomies as $taxonomy) {
					$category[$taxonomy->term_id]['name'] = $taxonomy->name;
					$category[$taxonomy->term_id]['description'] = $taxonomy->description;
				}
			}
			ksort($category);
			update_option('abprf_category', $category);
		}
		public function category_list(): void {
			$all_categories = ABPRF_Function::get_option('abprf_category');
			$count = 1;
			if (!empty($all_categories) && is_array($all_categories) && sizeof($all_categories) > 0) { ?>
                <table class="abp">
                    <thead>
                    <tr>
                        <th><?php esc_html_e('SI', 'abp-rentalforge') ?></th>
                        <th class="_text_left"><?php esc_html_e('Category Name', 'abp-rentalforge') ?></th>
                        <th><?php esc_html_e('ID', 'abp-rentalforge') ?></th>
                        <th><?php esc_html_e('Description', 'abp-rentalforge') ?></th>
                        <th><?php esc_html_e('Shortcode Post', 'abp-rentalforge') ?></th>
                        <th><?php esc_html_e('Shortcode Property', 'abp-rentalforge') ?></th>
                        <th><?php esc_html_e('Action', 'abp-rentalforge') ?></th>
                    </tr>
                    </thead>
                    <tbody>
					<?php foreach ($all_categories as $term_id => $category) {
						$name = $category['name'] ?? '';
						$description = $category['description'] ?? '';
						?>
                        <tr>
                            <th><?php echo esc_html($count); ?>.</th>
                            <th class="_text_left"><a href="<?php echo esc_url(get_term_link($term_id)); ?>" target="_blank" class="abp_fs_h6_color_theme"><?php echo esc_html($name); ?></a></th>
                            <th><?php echo esc_html($term_id); ?></th>
                            <td><?php echo esc_html($description); ?></td>
                            <th><code> [abprf-post cat_id="<?php echo esc_attr($term_id); ?>"]</code></th>
                            <th><code> [abprf-property cat_id="<?php echo esc_attr($term_id); ?>"]</code></th>
                            <th>
                                <div class="_group_content">
                                    <button type="button" class="_btn_light_yellow_xxs" onclick="abprf_popup_open_global('tax_category','<?php echo esc_attr($term_id); ?>')"  title="<?php echo esc_attr__('Edit : ', 'abp-rentalforge') . ' ' . esc_attr($name); ?>"><?php ABPRF_Static::svg('edit'); ?></button>
                                    <button type="button" class="_btn_light_danger_xxs" onclick="abprf_delete_global('tax_category','<?php echo esc_attr($term_id); ?>')" title="<?php echo esc_attr__('Trash : ', 'abp-rentalforge') . ' ' . esc_attr($name); ?>"><?php ABPRF_Static::svg('close_1'); ?></button>
                                </div>
                            </th>
                        </tr>
						<?php $count++;
					} ?>
                    </tbody>
                </table>
			<?php } else {
				ABPRF_Layout::layout_warning_info('no_category');
			}
		}
		public static function category_selection($value = ''): void {
			$options = ABPRF_Function::get_option('abprf_category');
			if (!empty($options) && is_array($options) && sizeof($options) > 0) { ?>
                <label>
                    <select class="_form_control" name="abprf_category">
                        <option value="" selected><?php echo esc_html__('Please Select', 'abp-rentalforge') . ' ' . esc_html(ABPRF_Function::category_label()); ?></option>
						<?php foreach ($options as $key => $option) { ?>
                            <option value="<?php echo esc_attr($key); ?>" <?php echo esc_attr($key == $value ? 'selected' : ''); ?>><?php echo esc_html($option['name'] ?? ''); ?></option>
						<?php } ?>
                    </select>
                </label>
			<?php } else {
				ABPRF_Layout::layout_info_xs('no_category');
			}
			ABPRF_Layout::button_global_popup('tax_category', ABPRF_Function::category_label(),'_btn_active_xs');
		}
		public function save_category(): void {
			ABPRF_Function::check_admin_ajax_nonce();
			$cat_term_id = ABPRF_Function::check_post_int('cat_term_id');
			$name = ABPRF_Function::check_post_val('name');
			$slug = ABPRF_Function::check_post_slug('slug');
			$description = ABPRF_Function::check_post_textarea('description');
			$post_id = ABPRF_Function::check_post_int('post_id');
			if (empty($name)) {
				wp_send_json_error(['msg' => __('Category Name cannot be blank!', 'abp-rentalforge'), 'type' => 'error'], 400);
			}
			if ($cat_term_id > 0) {
				$result = wp_update_term($cat_term_id, 'abprf_category', [
					'name' => $name,
					'slug' => $slug,
					'description' => $description,
				]);
			} else {
				$result = wp_insert_term($name, 'abprf_category', [
					'slug' => $slug,
					'description' => $description,
				]);
			}
			if (is_wp_error($result)) {
				wp_send_json_error(['msg' => $result->get_error_message(), 'type' => 'error'], 400);
			}
			$this->update_category();
			$msg = ABPRF_Function::category_label().' '.__('Saved Successfully !', 'abp-rentalforge');
			if ($post_id > 0) {
				ob_start();
				$_category = ABPRF_Function::get_post_info($post_id, 'abprf_category');
				self::category_selection($_category);
				$html = ob_get_clean();
				wp_send_json_success(['html' => $html, 'msg' => $msg, 'type' => 'success']);
			} else {
				wp_send_json_success(['msg' =>$msg, 'type' => 'success']);
			}
		}
		public function delete_category(): void {
			ABPRF_Function::check_admin_ajax_nonce();
			$cat_id = ABPRF_Function::check_post_int('id');
			if (!$cat_id || $cat_id <= 0) {
				wp_send_json_error(['msg' => __('Invalid Category ID.', 'abp-rentalforge'), 'type' => 'error'], 400);
			}
			$result = wp_delete_term($cat_id, 'abprf_category');
			$this->update_category();
			if (is_wp_error($result)) {
				wp_send_json_error(['msg' => $result->get_error_message(), 'type' => 'error'], 400);
			}
			global $wpdb;
			$table_name = $wpdb->prefix . 'abprf_property';
			$all_ids = ABPRF_Query::get_post_id(['cat_id' => $cat_id]);
			if (count($all_ids) > 0) {
				foreach ($all_ids as $id) {
					$id = absint($id);
					$category = ABPRF_Function::get_post_info($id, 'category');
					$category = !empty($category) ? explode(',', $category) : [];
					if (!empty($category) && in_array((string)$cat_id, $category, true)) {
						$category = array_diff($category, [(string)$cat_id]);
						$category = !empty($category) ? implode(',', $category) : '';
						update_post_meta($id, 'category', $category);
						$data = ['category' => $category];
						$where = ['post_id' => $id];
						// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
						$wpdb->update($table_name, $data, $where, ['%s'], ['%d']);
					}
				}
			}
			wp_send_json_success(['msg' => ABPRF_Function::category_label().' '.__('Delete Successfully !', 'abp-rentalforge'), 'type' => 'success']);
		}
		public function add_category(): void {
			ABPRF_Function::check_admin_ajax_nonce();
			ob_start();
			$term_id = ABPRF_Function::check_post_int('id');
			$name = $slug = $des = '';
			$label = ABPRF_Function::category_label();
			if (!empty($term_id)) {
				$term = get_term($term_id);
				if (!empty($term)) {
					$name = $term->name;
					$slug = $term->slug;
					$des = $term->description;
				}
			}
			$button_text = (!empty($term_id) ? __('Update', 'abp-rentalforge') : __('Save', 'abp-rentalforge')) . ' ' . $label;
			?>
            <div class="abp_form">
                <input type="hidden" name="cat_term_id" value="<?php echo esc_attr($term_id); ?>"/>
                <div class="setting_item _mar_b_xs">
                    <label class="_f_equal_f_wrap">
                        <span><?php echo esc_html($label) . ' ' . esc_html__('Name', 'abp-rentalforge'); ?><sup class="_color_required">*</sup></span>
                        <input class="_form_control" name="name" value="<?php echo esc_attr($name); ?>" placeholder="<?php esc_attr_e('Name', 'abp-rentalforge'); ?>" required/>
                    </label>
                    <div class="_divider_xs"></div>
					<?php ABPRF_Layout::info_text('cat_name'); ?>
                </div>
                <div class="setting_item _mar_b_xs">
                    <label class="_f_equal_f_wrap">
                        <span><?php echo esc_html($label) . ' ' . esc_html__('Slug (Optional)', 'abp-rentalforge'); ?></span>
                        <input class="_form_control" name="slug" value="<?php echo esc_attr($slug); ?>" placeholder="<?php esc_attr_e('Slug', 'abp-rentalforge'); ?>"/>
                    </label>
                    <div class="_divider_xs"></div>
					<?php ABPRF_Layout::info_text('cat_slug'); ?>
                </div>
                <div class="setting_item">
                    <label class="_f_equal_f_wrap">
                        <span><?php echo esc_html($label) . ' ' . esc_html__('Description', 'abp-rentalforge'); ?></span>
                        <textarea class="_form_control" name="description" placeholder="<?php esc_attr_e('Description', 'abp-rentalforge'); ?>"><?php echo esc_html($des); ?></textarea>
                    </label>
                    <div class="_divider_xs"></div>
					<?php ABPRF_Layout::info_text('cat_des'); ?>
                </div>
                <div class="_divider_xs"></div>
				<?php ABPRF_Layout::button_global_save('tax_category', $button_text); ?>
            </div>
			<?php
			$html = ob_get_clean();
			wp_send_json_success(['html' => $html, 'msg' => __('Category Form Loaded Successfully .....! ', 'abp-rentalforge'), 'type' => 'success']);
		}
	}
	new ABPRF_Category();
}