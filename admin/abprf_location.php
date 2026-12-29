<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}
if (!class_exists('ABPRF_Location')) {
	class ABPRF_Location {
		public function __construct() {
			add_action('abprf_global_location', [$this, 'global_location']);
			add_action('abprf_location_update', [$this, 'update_location']);
			add_action('wp_ajax_abprf_save_tax_location', [$this, 'save_location']);
			add_action('wp_ajax_abprf_delete_tax_location', [$this, 'delete_location']);
			add_action('wp_ajax_abprf_add_tax_location', [$this, 'add_location']);
		}
		public function global_location(): void {
			if (ABPRF_Function::on_off('location')) {
				$label = ABPRF_Function::location_label(); ?>
                <div class="location_area">
                    <div class="_fj_between ">
                        <h4 class="abp_color_theme_gap_xs"><span>📍</span><?php echo esc_html($label) . ' ' . esc_html__('Lists', 'abp-rentalforge'); ?></h4>
						<?php ABPRF_Layout::button_global_popup('tax_location', __('Add New', 'abp-rentalforge') . ' ' . $label); ?>
                    </div>
					<?php ABPRF_Layout::info_text('abprf_location'); ?>
                    <div class="_divider_xs"></div>
                    <div class="_ov_auto">
						<?php $this->location_list(); ?>
                    </div>
                </div>
				<?php
			}
		}
		public function update_location(): void {
			$taxonomies = ABPRF_Function::get_taxonomy('abprf_location');
			$taxonomies = is_array($taxonomies) ? $taxonomies : [];
			$location = [];
			if (count($taxonomies) > 0) {
				foreach ($taxonomies as $taxonomy) {
					$term_id = $taxonomy->term_id;
					$location[$term_id]['name'] = $taxonomy->name;
					$location[$term_id]['description'] = $taxonomy->description;
					$location[$term_id]['slug'] = $taxonomy->slug;
					$location[$term_id]['lat'] = get_term_meta((int)$term_id, 'abprf_loc_lat', true);
					$location[$term_id]['lng'] = get_term_meta((int)$term_id, 'abprf_loc_lng', true);
				}
			}
			ksort($location);
			update_option('abprf_location', $location);
		}
		public function location_list(): void {
			$all_locations = ABPRF_Function::get_option('abprf_location');
			$all_locations = is_array($all_locations) ? $all_locations : [];
			$count = 1;
			if (count($all_locations) > 0) { ?>
                <table class="abp">
                    <thead>
                    <tr>
                        <th><?php esc_html_e('SI', 'abp-rentalforge') ?></th>
                        <th><?php esc_html_e('ID', 'abp-rentalforge') ?></th>
                        <th class="_text_left"><?php esc_html_e('Location Title', 'abp-rentalforge') ?></th>
                        <th><?php esc_html_e('Location Full Address', 'abp-rentalforge') ?></th>
                        <th><?php esc_html_e('Shortcode Post', 'abp-rentalforge') ?></th>
                        <th><?php esc_html_e('Shortcode Property', 'abp-rentalforge') ?></th>
                        <th><?php esc_html_e('Action', 'abp-rentalforge') ?></th>
                    </tr>
                    </thead>
                    <tbody>
					<?php foreach ($all_locations as $term_id => $location) {
						$name = $location['name'] ?? '';
						$description = $location['description'] ?? '';
						$lat = $location['lat'] ?? '';
						$lng = $location['lng'] ?? '';
						$radius = $location['radius'] ?? '';
						$has_geo = $lat !== '' || $lng !== '' || $radius !== '' || !empty($location['polygon']);
						?>
                        <tr>
                            <th><?php echo esc_html($count); ?>.</th>
                            <th><?php echo esc_html($term_id); ?></th>
                            <th class="_text_left"><a href="<?php echo esc_url(get_term_link((int)$term_id)); ?>" target="_blank" class="abp_fs_h6_color_theme"><?php echo esc_html($name); ?></a></th>
                            <td class="_text_left">
								<?php if ($has_geo) { ?>
                                    <span class="abp_color_info">📍 <?php echo esc_html($lat . ($lng ? ', ' . $lng : '')); ?><?php echo $radius !== '' ? ' · ' . esc_html($radius) . ' km' : ''; ?><?php echo !empty($location['polygon']) ? ' · ⛛ polygon' : ''; ?></span><br/>
								<?php } ?>
								<?php echo esc_html($description); ?>
                            </td>
                            <th class="_text_nowrap"><code> [abprf-post loc_id="<?php echo esc_attr($term_id); ?>"]</code></th>
                            <th class="_text_nowrap"><code> [abprf-property loc_id="<?php echo esc_attr($term_id); ?>"]</code></th>
                            <th>
                                <div class="_group_content">
                                    <button type="button" class="_btn_light_yellow_xxs" onclick="abprf_popup_open_global('tax_location','<?php echo esc_attr($term_id); ?>')" title="<?php echo esc_attr__('Edit : ', 'abp-rentalforge') . ' ' . esc_attr($name); ?>"><?php ABPRF_Static::svg('edit'); ?></button>
                                    <button type="button" class="_btn_light_danger_xxs " onclick="abprf_delete_global('tax_location','<?php echo esc_attr($term_id); ?>')" title="<?php echo esc_attr__('Trash : ', 'abp-rentalforge') . ' ' . esc_attr($name); ?>"><?php ABPRF_Static::svg('close_1'); ?></button>
                                </div>
                            </th>
                        </tr>
						<?php $count++;
					} ?>
                    </tbody>
                </table>
			<?php } else {
				ABPRF_Layout::layout_warning_info('no_location');
			}
		}
		public function add_location(): void {
			ABPRF_Function::check_admin_ajax_nonce();
			$term_id = ABPRF_Function::check_post_int('id');
			$locations = ABPRF_Function::get_option('abprf_location');
			$locations = is_array($locations) ? $locations : [];
			$location = $locations[$term_id] ?? [];
			ob_start();
			$name = $location['name'] ?? '';
			$des = $location['description'] ?? '';
			$slug = $location['slug'] ?? '';
			$lat = $location['lat'] ?? '';
			$lng = $location['lng'] ?? '';
			$label = ABPRF_Function::location_label();
			$button_text = (!empty($term_id) ? __('Update', 'abp-rentalforge') : __('Save', 'abp-rentalforge')) . ' ' . $label;
			?>
            <div class="abp_form">
                <input type="hidden" name="loc_term_id" value="<?php echo esc_attr($term_id); ?>"/>
                <div class="group_setting">
                    <div class="setting_item">
                        <label class="_f_equal_f_wrap">
                            <span><?php echo esc_html($label) . ' ' . esc_html__('Name', 'abp-rentalforge'); ?><sup class="_color_required">*</sup></span>
                            <input class="_form_control" name="name" value="<?php echo esc_attr($name); ?>" placeholder="<?php esc_attr_e('Name', 'abp-rentalforge'); ?>" required/>
                        </label>
                        <div class="_divider_xxs"></div>
						<?php ABPRF_Layout::info_text('loc_name'); ?>
                    </div>
                    <div class="setting_item">
                        <label class="_f_equal_f_wrap">
                            <span><?php echo esc_html($label) . ' ' . esc_html__('Slug (Optional)', 'abp-rentalforge'); ?></span>
                            <input class="_form_control" name="slug" value="<?php echo esc_attr($slug); ?>" placeholder="<?php esc_attr_e('Slug', 'abp-rentalforge'); ?>"/>
                        </label>
                        <div class="_divider_xxs"></div>
						<?php ABPRF_Layout::info_text('loc_slug'); ?>
                    </div>
                    <div class="setting_item">
                        <label class="_f_equal_f_wrap">
                            <span><?php echo esc_html($label) . ' ' . esc_html__('Full Address', 'abp-rentalforge'); ?></span>
                            <textarea class="_form_control" name="description" placeholder="<?php esc_attr_e('Address', 'abp-rentalforge'); ?>"><?php echo esc_html($des); ?></textarea>
                        </label>
                        <div class="_divider_xxs"></div>
						<?php ABPRF_Layout::info_text('loc_des'); ?>
                    </div>
                    <div class="setting_item">
                        <div class="_fc_gap_xxs">
                            <label class="_f_equal_f_wrap">
                                <span><?php esc_html_e('Latitude (Optional)', 'abp-rentalforge'); ?></span>
                                <input class="_form_control" name="lat" value="<?php echo esc_attr($lat); ?>" placeholder="23.8103" step="any"/>
                            </label>
                            <label class="_f_equal_f_wrap">
                                <span><?php esc_html_e('Longitude (Optional)', 'abp-rentalforge'); ?></span>
                                <input class="_form_control" name="lng" value="<?php echo esc_attr($lng); ?>" placeholder="90.4125" step="any"/>
                            </label>
                        </div>
                        <div class="_divider_xxs"></div>
						<?php ABPRF_Layout::info_text('loc_geo'); ?>
                    </div>
                </div>
                <div class="_divider_xs"></div>
				<?php ABPRF_Layout::button_global_save('tax_location', $button_text); ?>
            </div>
			<?php
			$html = ob_get_clean();
			wp_send_json_success(['html' => $html, 'msg' => __('Location Form Loaded Successfully .....! ', 'abp-rentalforge'), 'type' => 'success']);
		}
		public function save_location(): void {
			ABPRF_Function::check_admin_ajax_nonce();
			$cat_term_id = ABPRF_Function::check_post_int('loc_term_id');
			$name = ABPRF_Function::check_post_val('name');
			$slug = ABPRF_Function::check_post_slug('slug');
			$description = ABPRF_Function::check_post_val('description');
			$lat = ABPRF_Function::check_post_val('lat');
			$lng = ABPRF_Function::check_post_val('lng');
			$post_id = ABPRF_Function::check_post_int('post_id');
			if (empty($name)) {
				wp_send_json_error(['msg' => __('Location Name cannot be blank !', 'abp-rentalforge'), 'type' => 'error'], 400);
			}
			if ($cat_term_id > 0) {
				$result = wp_update_term($cat_term_id, 'abprf_location', [
					'name' => $name,
					'slug' => $slug,
					'description' => $description,
				]);
			} else {
				$result = wp_insert_term($name, 'abprf_location', [
					'slug' => $slug,
					'description' => $description,
				]);
			}
			if (is_wp_error($result)) {
				wp_send_json_error(['msg' => $result->get_error_message(), 'type' => 'error'], 400);
			}
			$term_id = absint($result['term_id'] ?? 0);
			if ($term_id > 0) {
				update_term_meta((int)$term_id, 'abprf_loc_lat', sanitize_text_field($lat));
				update_term_meta((int)$term_id, 'abprf_loc_lng', sanitize_text_field($lng));
			}
			$this->update_location();
			$msg = ABPRF_Function::location_label() . ' ' . __('Saved Successfully !', 'abp-rentalforge');
			if ($post_id > 0) {
				wp_send_json_success(['js'   => ABPRF_Function::option_js($post_id,'abprf_location'),'msg' => $msg, 'type' => 'success']);
			} else {
				wp_send_json_success(['msg' => $msg, 'type' => 'success']);
			}
		}
		public function delete_location(): void {
			ABPRF_Function::check_admin_ajax_nonce();
			$loc_id = ABPRF_Function::check_post_int('id');
			if (!$loc_id || $loc_id <= 0) {
				wp_send_json_error(['msg' => __('Invalid Location ID.', 'abp-rentalforge'), 'type' => 'error'], 400);
			}
			$result = wp_delete_term((int)$loc_id, 'abprf_location');
			$this->update_location();
			if (is_wp_error($result)) {
				wp_send_json_error(['msg' => $result->get_error_message(), 'type' => 'error'], 400);
			}
			global $wpdb;
			$table_name = $wpdb->prefix . 'abprf_property';
			$all_ids = ABPRF_Query::get_post_id(['loc_id' => $loc_id]);
			if (count($all_ids) > 0) {
				foreach ($all_ids as $id) {
					$location = ABPRF_Function::get_post_info($id, 'location');
					$location_array = !empty($location) ? explode(',', $location) : [];
					if (in_array($loc_id, $location_array, true)) {
						$location_array = array_diff($location_array, [$loc_id]);
						$updated_location = !empty($location_array) ? implode(',', $location_array) : '';
						update_post_meta($id, 'location', $updated_location);
						// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
						$wpdb->update(
							$table_name,
							['location' => $updated_location],
							['post_id' => (int)$id],
							['%s'],
							['%d']
						);
					}
				}
			}
			wp_send_json_success(['msg' => ABPRF_Function::location_label().' '.__('Delete Successfully !', 'abp-rentalforge'), 'type' => 'success']);
		}
	}
	new ABPRF_Location();
}