<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}
if (!class_exists('ABPRF_Dashboard')) {
	class ABPRF_Dashboard {
		public function __construct() {
			add_action('abprf_load_dashboard', array($this, 'load_dashboard'));
			add_action('wp_ajax_abprf_dashboard_booking_popup', array($this, 'booking_popup'));
			add_action('wp_ajax_abprf_dashboard_book_status', array($this, 'update_book_status'));
		}
		public function load_dashboard($abprf_info): void {
			ABPRF_Layout::sync_book_status();
			$kpi = self::kpi_data();
			?>
            <div class="abp_dashboard">
				<?php $this->hero(); ?>
				<?php $this->kpi_cards($abprf_info, $kpi); ?>
                <div class="dash_columns">
                    <div class="dash_main">
						<?php $this->orders_summary(); ?>
                    </div>
                    <aside class="dash_side">
						<?php do_action('abprf_dashboard_sidebar'); ?>
						<?php $this->quick_actions(); ?>
						<?php $this->system_status($abprf_info); ?>
						<?php $this->content_breakdown($abprf_info); ?>
                    </aside>
                </div>
            </div>
			<?php
		}
		private function hero(): void {
			$user = wp_get_current_user();
			$name = $user && !empty($user->display_name) ? $user->display_name : __('Admin', 'abp-rentalforge');
			?>
            <div class="dash_hero">
                <div class="dash_hero_main">
                    <span class="dash_hero_date _gap_xxs"><i class="far fa-calendar-alt"></i> <?php echo esc_html(ABPRF_Function::date_format(current_time('Y-m-d'))); ?></span>
                    <h3 class="abp_color_white">
						<?php
						/* translators: %s: current user display name. */
						printf(esc_html__('Welcome back, %s!', 'abp-rentalforge'), esc_html($name));
						?>
                    </h3>
                    <p class="abp">
						<?php
						/* translators: %s: plugin label. */
						printf(esc_html__('Here is what is happening with your %s business today.', 'abp-rentalforge'), esc_html(ABPRF_Function::label()));
						?>
                    </p>
                </div>
				<?php if (ABPRF_WC == 2) { ?>
                    <div class="_gap_xs">
                        <a class="_btn_white" href="<?php echo esc_url(admin_url('post-new.php?post_type=' . ABPRF_Function::get_cpt())); ?>"> <i class="fas fa-plus"></i> <?php echo esc_html(ABPRF_Function::label()); ?>                    </a>
                        <a class="_btn_white" href="<?php echo esc_url(ABPRF_Function::build_url('orders')); ?>"> <i class="fas fa-file-invoice"></i> <?php esc_html_e('Orders', 'abp-rentalforge'); ?>                    </a>
                    </div>
				<?php } ?>
            </div>
			<?php
		}
		private function kpi_cards($abprf_info, $kpi): void {
			$currency = function_exists('get_woocommerce_currency_symbol') ? get_woocommerce_currency_symbol() : '';
			$revenue = $currency . number_format_i18n((float)($kpi['revenue'] ?? 0), 2);
			$cards = array(
				array('theme', 'fas fa-hammer', (string)($abprf_info['total_post'] ?? 0), __('Total Posts', 'abp-rentalforge'), ABPRF_Function::build_url('posts')),
				array('navy', 'fas fa-file-invoice', (string)($abprf_info['total_order'] ?? 0), __('Total Orders', 'abp-rentalforge'), ABPRF_Function::build_url('orders')),
				array('success', 'fas fa-cubes', (string)($kpi['rented'] ?? 0), __('Items Rented', 'abp-rentalforge'), ABPRF_Function::build_url('orders')),
				array('purple', 'fas fa-money-bill-wave', $revenue, __('Total Revenue', 'abp-rentalforge'), ABPRF_Function::build_url('orders')),
				array('warning', 'fas fa-calendar-day', (string)($kpi['today'] ?? 0), __('Booked Today', 'abp-rentalforge'), ABPRF_Function::build_url('orders')),
			);
			?>
            <div class="dash_kpi_grid">
				<?php foreach ($cards as $card) { ?>
                    <div class="dash_card" data-href="<?php echo esc_url($card[4]); ?>" data-blank="_blank">
                        <div class="card_body xs _gap_xs">
                            <span class="card_icon <?php echo esc_attr($card[0]); ?>"><i class="<?php echo esc_attr($card[1]); ?>"></i></span>
                            <div class="card_action">
                                <h5 class="abp_color_green_pale"><?php echo esc_html($card[2]); ?></h5>
                                <small class="_color_muted_2"><?php echo esc_html($card[3]); ?></small>
                            </div>
                        </div>
                    </div>
				<?php } ?>
            </div>
			<?php
		}
		private function quick_actions(): void {
			if (ABPRF_WC == 2) {
				$actions = apply_filters('abprf_quick_actions', array(
					array('fas fa-toggle-on', __('ON/OFF Configuration', 'abp-rentalforge'), __('Enable & disable features', 'abp-rentalforge'), ABPRF_Function::build_url('configuration', ['configuration' => 'on_off']), 'warning'),
					array('fas fa-calendar-days', __('Global Dates', 'abp-rentalforge'), __('Manage global dates', 'abp-rentalforge'), ABPRF_Function::build_url('configuration', ['configuration' => 'dates']), 'theme'),
				));
				if (ABPRF_Function::on_off('additional_info')) {
					$actions[] = array('fas fa-list-check', __('Additional Services', 'abp-rentalforge'), __('Manage additional services', 'abp-rentalforge'), ABPRF_Function::build_url('configuration', ['configuration' => 'additional']), 'success');
				}
				if (ABPRF_Function::on_off('client_info')) {
					$actions[] = array('fas fa-user', __('Client Form', 'abp-rentalforge'), __('Manage client form fields', 'abp-rentalforge'), ABPRF_Function::build_url('configuration', ['configuration' => 'client_form']), 'purple');
				}
				if (ABPRF_Function::on_off('location')) {
					$actions[] = array('fas fa-map-marker-alt', __('Locations', 'abp-rentalforge'), __('Manage rental locations', 'abp-rentalforge'), ABPRF_Function::build_url('configuration', ['configuration' => 'location']), 'navy');
				}
				if (ABPRF_Function::on_off('category')) {
					$actions[] = array('fas fa-folder', __('Categories', 'abp-rentalforge'), __('Manage rental categories', 'abp-rentalforge'), ABPRF_Function::build_url('configuration', ['configuration' => 'category']), 'theme');
				}
				if (ABPRF_Function::on_off('brand')) {
					$actions[] = array('fas fa-tag', __('Brands', 'abp-rentalforge'), __('Manage rental brands', 'abp-rentalforge'), ABPRF_Function::build_url('configuration', ['configuration' => 'brand']), 'purple');
				}
				?>
                <div class="dash_card">
                    <div class="card_head">
                        <h6 class="abp_color_theme_gap_xs"><i class="fas fa-bolt"></i> <?php esc_html_e('Quick Actions', 'abp-rentalforge'); ?></h6>
                    </div>
                    <div class="card_body xs">
                        <div class="_fd_column_gap_xs">
							<?php foreach ($actions as $action) { ?>
                                <a class="abp quick_action_item" href="<?php echo esc_url($action[3]); ?>">
                                    <div class="_gap_xs">
                                        <span class="card_icon <?php echo esc_attr($action[4]); ?>"><?php ABPRF_Layout::image_icon($action[0]); ?></span>
                                        <div class="card_action">
                                            <label class="_color_theme"><?php echo esc_html($action[1]); ?></label>
                                            <small class="_color_muted_2"><?php echo esc_html($action[2]); ?></small>
                                        </div>
                                    </div>
                                    <i class="fas fa-angle-right quick_action_item_arrow"></i>
                                </a>
							<?php } ?>
                        </div>
                    </div>
                </div>
				<?php
			}
		}
		private function system_status($abprf_info): void {
			$total = (int)($abprf_info['total_post'] ?? 0);
			$total_property = (int)($abprf_info['total_property'] ?? 0);
			$dummy_total = count(get_posts([
				'post_type' => ABPRF_Function::get_cpt(),
				'meta_key' => 'dummy',
				'meta_value' => 'on',
				'posts_per_page' => -1,
				'post_status' => 'any',
				'fields' => 'ids',
			]));
			$infos = [
				['label' => __('Plugin', 'abp-rentalforge'), 'value' => ABPRF_VERSION, 'icon' => 'fas fa-check-circle _color_success'],
				['label' => __('WordPress', 'abp-rentalforge'), 'value' => get_bloginfo('version'), 'icon' => 'fas fa-check-circle _color_success'],
				['label' => __('PHP', 'abp-rentalforge'), 'value' => phpversion(), 'icon' => 'fas fa-check-circle _color_success']
			];
			if (defined('ABPRF_WC') && ABPRF_WC >= 2 && defined('WC_VERSION')) {
				$wc_name = get_option('woocommerce_email_from_name');
				$wc_email = get_option('woocommerce_email_from_address');
				$infos[] = ['label' => __('WooCommerce', 'abp-rentalforge'), 'value' => WC_VERSION, 'class' => (version_compare(WC_VERSION, '8.0', '>') ? '' : '_color_warning'), 'icon' => (version_compare(WC_VERSION, '8.0', '>') ? 'fas fa-check-circle _color_success' : 'fas fa-circle')];
				if (!empty($wc_name)) {
					$infos[] = ['label' => __('WooCommerce Name', 'abp-rentalforge'), 'value' => $wc_name, 'icon' => 'fas fa-check-circle _color_success'];
				}
				if (!empty($wc_email)) {
					$infos[] = ['label' => __('WooCommerce Email', 'abp-rentalforge'), 'value' => $wc_email, 'icon' => 'fas fa-check-circle _color_success'];
				}
			} else {
				$infos[] = ['label' => __('WooCommerce', 'abp-rentalforge'), 'value' => __('Not Installed', 'abp-rentalforge'), 'class' => '_color_warning', 'icon' => 'fas fa-check-circle'];
			}
			$infos = apply_filters('abprf_add_tools_filter', $infos);
			$infos[] = ['label' => __('Booking Page', 'abp-rentalforge'), 'page_type' => 'rf_booking'];
			$infos[] = ['label' => __('Post List Page', 'abp-rentalforge'), 'page_type' => 'rf_post'];
			$infos[] = ['label' => __('Property List Page', 'abp-rentalforge'), 'page_type' => 'rf_property'];
			$infos[] = ['label' => __('Gallery Page', 'abp-rentalforge'), 'page_type' => 'rf_gallery'];
			$infos[] = ['label' => __('Total Posts', 'abp-rentalforge'), 'value' => $total, 'class' => ($total > 0 ? '' : '_color_warning'), 'icon' => ($total == 0 ? 'fas fa-circle' : 'fas fa-check-circle _color_success')];
			$infos[] = ['label' => __('Total Properties', 'abp-rentalforge'), 'value' => $total_property, 'class' => ($total_property > 0 ? '' : '_color_warning'), 'icon' => ($total_property == 0 ? 'fas fa-circle' : 'fas fa-check-circle _color_success')];
			?>
            <div class="dash_card dash_status">
                <div class="card_head">
                    <h6 class="abp_color_theme_gap_xs"><i class="fas fa-server"></i> <?php esc_html_e('System Status', 'abp-rentalforge'); ?></h6>
                </div>
                <div class="card_body xs">
                    <ul class="abp_list">
						<?php foreach ($infos as $info) {
							if (!empty($info['page_type'])) {
								$page_exit = (bool)ABPRF_Function::get_page_by_slug($info['page_type']); ?>
                                <li class="_fj_between <?php echo esc_attr($page_exit ? '' : '_color_warning'); ?>">
                                    <span class="_gap_xxs"><i class="<?php echo esc_attr($page_exit ? 'fas fa-check-circle _color_success' : 'fas fa-circle'); ?>"></i> <?php echo esc_html($info['label']); ?></span>
									<?php if ($page_exit) { ?>
                                        <b><?php esc_html_e('Ready', 'abp-rentalforge'); ?></b>
									<?php } else { ?>
                                        <button class="_btn_warning_xs" onclick="abprf_create_page('<?php echo esc_attr($info['page_type']); ?>')" type="button"><?php esc_html_e('Fix', 'abp-rentalforge'); ?></button>
									<?php } ?>
                                </li>
							<?php } else { ?>
                                <li class="_fj_between <?php echo esc_attr($info['class'] ?? ''); ?>">
                                    <span class="_gap_xxs"><i class="<?php echo esc_attr($info['icon'] ?? ''); ?>"></i> <?php echo esc_html($info['label']); ?></span>
                                    <b><?php echo esc_html($info['value']); ?></b>
                                </li>
							<?php } ?>
						<?php } ?>
                        <li class="_fj_between">
                            <span class="_gap_xxs"><i class="fas fa-magic"></i> <?php esc_html_e('Dummy Import', 'abp-rentalforge'); ?></span>
							<?php if ($dummy_total > 0) { ?>
                                <button class="_btn_warning_xs remove_dummy" type="button"><?php esc_html_e('Remove', 'abp-rentalforge'); ?>(<?php echo esc_html($dummy_total); ?>)</button>
							<?php } else { ?>
                                <button class="_btn_theme_xs import_dummy" type="button"><?php esc_html_e('Add Post', 'abp-rentalforge'); ?></button>
							<?php } ?>
                        </li>
                    </ul>
                </div>
            </div>
			<?php
		}
		private function content_breakdown($abprf_info): void {
			$rows = array(
				array('publish', __('Published', 'abp-rentalforge'), (int)($abprf_info['total_publish'] ?? 0)),
				array('draft', __('Draft', 'abp-rentalforge'), (int)($abprf_info['total_draft'] ?? 0)),
				array('private', __('Private', 'abp-rentalforge'), (int)($abprf_info['total_private'] ?? 0)),
				array('trash', __('Trash', 'abp-rentalforge'), (int)($abprf_info['total_trash'] ?? 0)),
			);
			$sum = 0;
			foreach ($rows as $row) {
				$sum += $row[2];
			}
			?>
            <div class="dash_card dash_breakdown">
                <div class="card_head">
                    <h6 class="abp_color_theme_gap_xs"><i class="fas fa-layer-group"></i> <?php esc_html_e('Content Breakdown', 'abp-rentalforge'); ?></h6>
                </div>
                <div class="card_body xs">
                    <div class="breakdown_bar">
						<?php foreach ($rows as $row) {
							$width = $sum > 0 ? (int)round(($row[2] / $sum) * 100) : 0;
							if ($row[2] > 0 && $width < 1) {
								$width = 1;
							}
							?>
                            <span class="<?php echo esc_attr($row[0]); ?>" style="width:<?php echo esc_attr($width); ?>%;" title="<?php echo esc_attr($row[1] . ': ' . $row[2]); ?>"></span>
						<?php } ?>
                    </div>
                    <ul class="abp_list">
						<?php foreach ($rows as $row) { ?>
                            <li class="_fj_between">
                                <div class="_gap_xxs">
                                    <span class="dash_dot <?php echo esc_attr($row[0]); ?>"></span>
									<?php echo esc_html($row[1]); ?>
                                </div>
                                <b><?php echo esc_html($row[2]); ?></b>
                            </li>
						<?php } ?>
                    </ul>
                </div>
            </div>
			<?php
		}
		//=============================//
		private function orders_summary(): void {
			$last = ABPRF_Query::get_booking_query(array(), 10);
			$today = ABPRF_Query::get_booking_query(array('order_date' => current_time('Y-m-d')));
			?>
            <div class="dash_card  abp_tabs tab_top">
                <div class="card_head ">
                    <h5 class="abp_color_theme_gap_xs"><span class="fas fa-truck "></span> <?php esc_html_e('Order History', 'abp-rentalforge'); ?></h5>
                    <ul class="abp tab_lists">
                        <li class="" data-tabs-target="#upcoming_order"><span class="fas fa-truck "></span><?php esc_html_e('Upcomming Deliveries', 'abp-rentalforge'); ?></li>
                        <li class="" data-tabs-target="#today_collection"><span class="fas fa-box-open"></span> <?php esc_html_e("Today's Collections", 'abp-rentalforge'); ?></li>
                        <li class="" data-tabs-target="#last_order"><span class="fas fa-list-ul"></span><?php esc_html_e('Last 10 Orders', 'abp-rentalforge'); ?></li>
                        <li class="" data-tabs-target="#today_order"><span class="fas fa-calendar-day"></span> <?php esc_html_e("Today's Orders", 'abp-rentalforge'); ?></li>
                    </ul>
                    <a class="_btn_light_theme_xs" href="<?php echo esc_url(ABPRF_Function::build_url('orders')); ?>"><?php esc_html_e('All Orders', 'abp-rentalforge'); ?> <i class="fas fa-angle-right"></i></a>
                </div>
                <div class="card_body tab_content">
                    <div class="tab_item" data-tabs="#upcoming_order">
						<?php $this->today_deliveries(); ?>
                    </div>
                    <div class="tab_item" data-tabs="#today_collection">
						<?php $this->today_collections(); ?>
                    </div>
                    <div class="tab_item" data-tabs="#last_order">
                        <div class="dash_order_meta"><?php echo esc_html(count($last)); ?>&nbsp;<?php echo esc_html(_n('order', 'orders', count($last), 'abp-rentalforge')); ?></div>
						<?php $this->order_table($last); ?>
                    </div>
                    <div class="tab_item" data-tabs="#today_order">
						<?php $this->today_orders_pane($today); ?>
                    </div>
                </div>
            </div>
			<?php
		}
		private function today_deliveries(): void {
			global $wpdb;
			$today = current_time('Y-m-d');
			$table = $wpdb->prefix . 'abprf_orders';
			$groups = array();
			$statuses = array_filter(array_map('sanitize_text_field', explode(',', (string)ABPRF_Function::booking_status())));
			if (!empty($statuses) && current($statuses) !== 'all') {
				$placeholders = implode(',', array_fill(0, count($statuses), '%s'));
				$sql = "SELECT id, item_id, order_id, post_id, start_time, end_time, order_status, book_status, billing_name, property_info, price_info FROM %i WHERE order_status IN ($placeholders) AND book_status <> 5 AND ( DATE(start_time) = %s OR book_status IN (0,1) ) ORDER BY start_time ASC";
				$params = array_merge(array($table), $statuses, array($today));
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
				$result = $wpdb->get_results($wpdb->prepare($sql, $params), ARRAY_A);
				$result = is_array($result) ? $result : array();
				foreach ($result as $booking) {
					$pid = (int)($booking['post_id'] ?? 0);
					if ($pid > 0) {
						$groups[$pid][] = $booking;
					}
				}
			}
			$rows = array();
			foreach (array_keys($groups) as $pid) {
				$rows[] = self::booking_meta($pid, $today);
			}
			$rows = is_array($rows) ? array_values($rows) : array();
			$groups = is_array($groups) ? $groups : array();
			if (empty($rows)) {
				?>
                <div class="dash_empty">
                    <i class="fas fa-calendar-check"></i>
                    <p><?php esc_html_e('No deliveries scheduled.', 'abp-rentalforge'); ?></p>
                </div>
				<?php
			} else {
				$orders = 0;
				$items = 0;
				foreach ($groups as $group_bookings) {
					foreach ($group_bookings as $gb) {
						$orders++;
						$pinfos = json_decode($gb['property_info'] ?? '', true) ?: array();
						if (is_array($pinfos)) {
							foreach ($pinfos as $pinfo) {
								$items += (int)($pinfo['qty'] ?? 0);
							}
						}
					}
				}
				$count_posts = count($rows);
				/* translators: %d: number of posts. */
				$meta_posts = sprintf(_n('%d post', '%d posts', $count_posts, 'abp-rentalforge'), $count_posts);
				/* translators: %d: number of orders. */
				$meta_orders = sprintf(_n('%d order', '%d orders', $orders, 'abp-rentalforge'), $orders);
				/* translators: %d: number of items. */
				$meta_items = sprintf(_n('%d item', '%d items', $items, 'abp-rentalforge'), $items);
				?>
                <div class="dash_order_meta"><?php echo esc_html($meta_posts); ?> &bullet; <?php echo esc_html($meta_orders); ?> &bullet; <?php echo esc_html($meta_items); ?></div>
                <div class="dash_order_rows">
					<?php foreach ($rows as $row) {
						$post_id = (int)($row['post_id'] ?? 0);
						$sold = (int)($row['sold'] ?? 0);
						$avail = (int)($row['available'] ?? 0);
						$reserve = (int)($row['reserve'] ?? 0);
						$rent = (float)($row['day_rent'] ?? 0);
						$deposit = (float)($row['day_deposit'] ?? 0);
						$row_orders = (int)($row['order_count'] ?? 0);
						/* translators: %d: number of orders. */
						$row_orders_text = sprintf(_n('%d order', '%d orders', $row_orders, 'abp-rentalforge'), $row_orders);
						?>
                        <div class="dash_order_group">
                            <div class="dash_row dash_booking_row" data-booking data-post="<?php echo esc_attr($post_id); ?>" data-start="<?php echo esc_attr($row['start_time'] ?? $today); ?>" title="<?php esc_attr_e('Click to view booking details', 'abp-rentalforge'); ?>">
                                <div class="dash_order_main">
                                    <h6 class="abp_color_theme_gap_xs"><?php echo esc_html($row['title'] ?? get_the_title($post_id)); ?></h6>
                                    <small class="abp_color_muted_2_gap_xxs"> <i class="far fa-calendar-alt"></i> <?php echo esc_html(ABPRF_Function::date_format($row['start_time'] ?? $today)); ?> &bullet; <?php echo esc_html($row_orders_text); ?>                                        </small>
                                </div>
                                <div class="dash_row_meta dash_booking_meta">
                                    <span class="abp_tag dash_chip_total"><i class="fas fa-cube"></i> <?php echo esc_html(__('Booked', 'abp-rentalforge') . ' ' . $sold); ?></span>
                                    <span class="dash_chip dash_chip_avail"><i class="fas fa-check-circle"></i> <?php /* translators: %d: available count */
										echo esc_html(sprintf(__('Avail %d', 'abp-rentalforge'), $avail)); ?></span>
                                    <span class="dash_chip dash_chip_reserve"><i class="fas fa-lock"></i> <?php /* translators: %d: reserved count */
										echo esc_html(sprintf(__('Reserve %d', 'abp-rentalforge'), $reserve)); ?></span>
                                    <span class="dash_chip"><i class="fas fa-money-bill-wave"></i> <?php /* translators: %s: rent amount */
										echo esc_html(sprintf(__('Rent %s', 'abp-rentalforge'), $rent > 0 && function_exists('wc_price') ? wp_strip_all_tags(wc_price($rent)) : ($rent > 0 ? number_format_i18n($rent, 2) : 0))); ?></span>
                                    <span class="dash_chip"><i class="fas fa-hand-holding-dollar"></i> <?php /* translators: %s: deposit amount */
										echo esc_html(sprintf(__('Deposit %s', 'abp-rentalforge'), $deposit > 0 && function_exists('wc_price') ? wp_strip_all_tags(wc_price($deposit)) : ($deposit > 0 ? number_format_i18n($deposit, 2) : 0))); ?></span>
                                </div>
                            </div>
                            <div class="dash_deliver_orders">
								<?php foreach (($groups[$post_id] ?? array()) as $booking) {
									$_post_id = (int)($booking['post_id'] ?? 0);
									$order_id = (int)($booking['order_id'] ?? 0);
									$book_item_id = (int)($booking['item_id'] ?? 0);
									$book_status = (int)($booking['book_status'] ?? 0);
									$start_time = $booking['start_time'] ?? '';
									$end_time = $booking['end_time'] ?? '';
									$status = $booking['order_status'] ?? '';
									$name = $booking['billing_name'] ?? '';
									$property_infos = json_decode($booking['property_info'] ?? '', true) ?: array();
									$property_text = array();
									$qty = 0;
									if (is_array($property_infos)) {
										foreach ($property_infos as $property_info) {
											$p_qty = (int)($property_info['qty'] ?? 1);
											$p_name = $property_info['name'] ?? '';
											$qty += $p_qty;
											if ($p_name !== '') {
												$property_text[] = $p_name . ' x ' . $p_qty;
											}
										}
									}
									$price_info = json_decode($booking['price_info'] ?? '', true) ?: array();
									$total = (float)($price_info['item_total'] ?? 0);
									?>
                                    <div class="dash_row dash_collect_row dash_deliver_row">
                                        <div class="dash_order_main">
                                            <h6 class="abp_gap_xs"><?php echo esc_html($name !== '' ? $name : __('Guest', 'abp-rentalforge')); ?> <span class="dash_oid">#<?php echo esc_html($order_id); ?></span></h6>
                                            <small class="abp_color_muted_2_gap_xxs">
                                                <i class="fas fa-cube"></i> <?php echo esc_html(!empty($property_text) ? implode(', ', $property_text) : __('No items', 'abp-rentalforge')); ?>
                                                &bullet; <?php ABPRF_Layout::title($_post_id); ?>
                                            </small>
                                            <small class="abp_color_muted_2_gap_xxs">
                                                <i class="fas fa-truck"></i>
												<?php echo esc_html(ABPRF_Function::date_format($start_time)); ?>
												<?php if ($end_time !== '') { ?>
                                                    &mdash; <?php echo esc_html(ABPRF_Function::date_format($end_time)); ?>
												<?php } ?>
                                            </small>
                                        </div>
                                        <div class="dash_row_meta dash_booking_meta">
                                            <span class="dash_pill <?php echo esc_attr($status); ?>"><?php echo esc_html(ABPRF_Layout::status_text($status)); ?></span>
											<?php
											$start_day = $start_time !== '' ? substr($start_time, 0, 10) : '';
											if ($start_day !== '' && $start_day === current_time('Y-m-d')) {
												$day_class = 'dash_chip_due';
												$day_label = __('Due today', 'abp-rentalforge');
											} elseif ($start_time !== '' && strtotime($start_time) < strtotime(current_time('Y-m-d H:i:s'))) {
												$day_class = 'dash_chip_overdue';
												$day_label = __('Overdue', 'abp-rentalforge');
											} else {
												$day_class = '';
												$day_label = __('Upcoming', 'abp-rentalforge');
											}
											?>
                                            <span class="dash_chip <?php echo esc_attr($day_class); ?>"><?php echo esc_html($day_label); ?></span>
                                            <span class="dash_chip dash_chip_total"><?php echo esc_html('x' . $qty); ?></span>
											<?php if ($total > 0) { ?>
                                                <span class="dash_chip"><i class="fas fa-money-bill-wave"></i> <?php echo function_exists('wc_price') ? wp_kses_post(wc_price($total)) : esc_html(number_format_i18n($total, 2)); ?></span>
											<?php } ?>
											<?php if ($book_item_id > 0 && $book_status < 2) { ?>
                                                <button type="button" class="_btn_light_theme_xs dash_book_status_btn" data-item="<?php echo esc_attr($book_item_id); ?>" data-status="2"><?php esc_html_e('Mark Delivered', 'abp-rentalforge'); ?></button>
											<?php } else { ?>
                                                <span class="dash_book_status_text"><?php echo esc_html(ABPRF_Layout::book_status_text($book_status)); ?></span>
											<?php } ?>
                                        </div>
                                    </div>
								<?php } ?>
                            </div>
                        </div>
					<?php } ?>
                </div>
                <div class="dash_booking_hint"><i class="fas fa-truck"></i> <?php esc_html_e('Use Mark Delivered when the item is handed over.', 'abp-rentalforge'); ?></div>
                <div class="dash_empty dash_deliver_empty" style="display:none;">
                    <i class="fas fa-calendar-check"></i>
                    <p><?php esc_html_e('No deliveries scheduled for today.', 'abp-rentalforge'); ?></p>
                </div>
			<?php }
		}
		private function today_collections(): void {
			global $wpdb;
			$today = current_time('Y-m-d');
			$due = array();
			$table = $wpdb->prefix . 'abprf_orders';
			$statuses = array_filter(array_map('sanitize_text_field', explode(',', (string)ABPRF_Function::booking_status())));
			if (!empty($statuses) && current($statuses) !== 'all') {
				$placeholders = implode(',', array_fill(0, count($statuses), '%s'));
				$sql = "SELECT id, item_id, order_id, post_id, start_time, end_time, order_status, book_status, billing_name, property_info, price_info FROM %i WHERE order_status IN ($placeholders) AND ( ( DATE(end_time) <= %s AND book_status NOT IN (3,5) ) OR book_status = 2 ) ORDER BY end_time ASC";
				$params = array_merge(array($table), $statuses, array($today));
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
				$due = $wpdb->get_results($wpdb->prepare($sql, $params), ARRAY_A);
				$due = is_array($due) ? $due : array();
			}
			$bookings = is_array($due) ? array_values($due) : array();
			if (empty($bookings)) {
				?>
                <div class="dash_empty">
                    <i class="fas fa-calendar-check"></i>
                    <p><?php esc_html_e('No collections pending.', 'abp-rentalforge'); ?></p>
                </div>
				<?php
			} else {
				$now = current_time('Y-m-d H:i:s');
				$items = 0;
				$overdue_count = 0;
				foreach ($bookings as $key => $booking) {
					$property_infos = json_decode($booking['property_info'] ?? '', true) ?: array();
					if (is_array($property_infos)) {
						foreach ($property_infos as $property_info) {
							$items += (int)($property_info['qty'] ?? 0);
						}
					}
					$is_overdue = ($booking['end_time'] ?? '') !== '' && strtotime($booking['end_time']) < strtotime($now);
					$bookings[$key]['_is_overdue'] = $is_overdue;
					if ($is_overdue) {
						$overdue_count++;
					}
				}
				$count = count($bookings);
				/* translators: %d: number of orders. */
				$meta_orders = sprintf(_n('%d order', '%d orders', $count, 'abp-rentalforge'), $count);
				/* translators: %d: number of items. */
				$meta_items = sprintf(_n('%d item', '%d items', $items, 'abp-rentalforge'), $items);
				/* translators: %d: number of overdue orders. */
				$meta_overdue = $overdue_count > 0 ? sprintf(_n('%d overdue', '%d overdue', $overdue_count, 'abp-rentalforge'), $overdue_count) : '';
				?>
                <div class="dash_order_meta"><?php echo esc_html($meta_orders); ?> &bullet; <?php echo esc_html($meta_items); ?><?php if ($meta_overdue !== '') { ?> &bullet; <?php echo esc_html($meta_overdue); ?><?php } ?></div>
                <div class="dash_order_rows">
					<?php foreach ($bookings as $booking) {
						$post_id = (int)($booking['post_id'] ?? 0);
						$order_id = (int)($booking['order_id'] ?? 0);
						$book_item_id = (int)($booking['item_id'] ?? 0);
						$book_status = (int)($booking['book_status'] ?? 0);
						$start_time = $booking['start_time'] ?? '';
						$end_time = $booking['end_time'] ?? '';
						$status = $booking['order_status'] ?? '';
						$name = $booking['billing_name'] ?? '';
						$is_overdue = !empty($booking['_is_overdue']);
						$property_infos = json_decode($booking['property_info'] ?? '', true) ?: array();
						$property_text = array();
						$qty = 0;
						if (is_array($property_infos)) {
							foreach ($property_infos as $property_info) {
								$p_qty = (int)($property_info['qty'] ?? 1);
								$p_name = $property_info['name'] ?? '';
								$qty += $p_qty;
								if ($p_name !== '') {
									$property_text[] = $p_name . ' x ' . $p_qty;
								}
							}
						}
						$price_info = json_decode($booking['price_info'] ?? '', true) ?: array();
						$total = (float)($price_info['item_total'] ?? 0);
						$deposit = (float)($price_info['deposit'] ?? 0);
						?>
                        <div class="dash_row dash_collect_row">
                            <div class="dash_order_main">
                                <h6 class="abp_gap_xs"><?php echo esc_html($name !== '' ? $name : __('Guest', 'abp-rentalforge')); ?> <span class="dash_oid">#<?php echo esc_html($order_id); ?></span></h6>
                                <small class="abp_color_muted_2_gap_xxs">
                                    <i class="fas fa-cube"></i> <?php echo esc_html(!empty($property_text) ? implode(', ', $property_text) : __('No items', 'abp-rentalforge')); ?>
                                    &bullet; <?php ABPRF_Layout::title($post_id); ?>
                                </small>
                                <small class="abp_color_muted_2_gap_xxs">
                                    <i class="far fa-calendar-alt"></i>
									<?php echo esc_html(ABPRF_Function::date_format($start_time)); ?>
									<?php if ($end_time !== '') { ?>
                                        &mdash; <?php echo esc_html(ABPRF_Function::date_format($end_time)); ?>
									<?php } ?>
                                </small>
                            </div>
                            <div class="dash_row_meta dash_booking_meta">
                                <span class="dash_pill <?php echo esc_attr($status); ?>"><?php echo esc_html(ABPRF_Layout::status_text($status)); ?></span>
								<?php if ($is_overdue) {
									$late = ABPRF_Function::get_date_time_difference($end_time, $now, '');
									$late_text = trim($late['text'] ?? '');
									$late_text = preg_replace('/\s+\d+\s+Seconds?/i', '', (string)$late_text);
									if ($late_text !== '') {
										/* translators: %s: overdue duration. */
										$overdue_label = sprintf(__('Overdue by %s', 'abp-rentalforge'), $late_text);
									} else {
										$overdue_label = __('Overdue', 'abp-rentalforge');
									}
									?>
                                    <span class="dash_chip dash_chip_overdue"><i class="fas fa-exclamation-triangle"></i> <?php echo esc_html($overdue_label); ?></span>
								<?php } elseif ($end_time !== '' && substr($end_time, 0, 10) === current_time('Y-m-d')) { ?>
                                    <span class="dash_chip dash_chip_due"><?php esc_html_e('Due today', 'abp-rentalforge'); ?></span>
								<?php } else { ?>
                                    <span class="dash_chip"><?php esc_html_e('Upcoming', 'abp-rentalforge'); ?></span>
								<?php } ?>
                                <span class="dash_chip dash_chip_total"><?php echo esc_html('x' . $qty); ?></span>
								<?php if ($total > 0) { ?>
                                    <span class="dash_chip"><i class="fas fa-money-bill-wave"></i> <?php echo function_exists('wc_price') ? wp_kses_post(wc_price($total)) : esc_html(number_format_i18n($total, 2)); ?></span>
								<?php } ?>
								<?php if ($deposit > 0) { ?>
                                    <span class="dash_chip"><i class="fas fa-hand-holding-dollar"></i> <?php echo function_exists('wc_price') ? wp_kses_post(wc_price($deposit)) : esc_html(number_format_i18n($deposit, 2)); ?></span>
								<?php } ?>
								<?php if ($book_item_id > 0 && $book_status < 3) { ?>
                                    <button type="button" class="_btn_light_success_xs dash_book_status_btn" data-item="<?php echo esc_attr($book_item_id); ?>" data-status="3"><?php esc_html_e('Mark Received', 'abp-rentalforge'); ?></button>
								<?php } else { ?>
                                    <span class="dash_book_status_text"><?php echo esc_html(ABPRF_Layout::book_status_text($book_status)); ?></span>
								<?php } ?>
                            </div>
                        </div>
					<?php } ?>
                </div>
                <div class="dash_booking_hint"><i class="fas fa-undo"></i> <?php esc_html_e('Use Mark Received when the item is returned.', 'abp-rentalforge'); ?></div>
				<?php
			}
		}
		private function today_orders_pane($items): void {
			$total = count($items);
			?>
            <div class="dash_order_meta"><?php echo esc_html($total); ?>&nbsp;<?php echo esc_html(_n('order', 'orders', $total, 'abp-rentalforge')); ?></div>
			<?php $this->order_table($items);
		}
		private function order_table($items): void {
			$bookings = is_array($items) ? array_values($items) : array();
			if (empty($bookings)) {
				?>
                <div class="dash_empty">
                    <i class="fas fa-file-invoice"></i>
                    <p><?php esc_html_e('No orders found.', 'abp-rentalforge'); ?></p>
                </div>
			<?php } else { ?>
                <div class="dash_order_rows">
					<?php foreach ($bookings as $index => $booking) {
						$order_id = (int)($booking['order_id'] ?? 0);
						$post_id = (int)($booking['post_id'] ?? 0);
						$start_time = $booking['start_time'] ?? '';
						$end_time = $booking['end_time'] ?? '';
						$status = $booking['order_status'] ?? '';
						$book_status = (int)($booking['book_status'] ?? 0);
						$name = $booking['billing_name'] ?? '';
						$property_infos = json_decode($booking['property_info'] ?? '', true) ?: array();
						$property_text = array();
						$qty = 0;
						if (is_array($property_infos)) {
							foreach ($property_infos as $property_info) {
								$p_qty = (int)($property_info['qty'] ?? 1);
								$p_name = $property_info['name'] ?? '';
								$qty += $p_qty;
								if ($p_name !== '') {
									$property_text[] = $p_name . ' x ' . $p_qty;
								}
							}
						}
						$price_info = json_decode($booking['price_info'] ?? '', true) ?: array();
						$row_total = (float)($price_info['item_total'] ?? 0);
						?>
                        <div class="dash_row dash_collect_row">
                            <div class="dash_order_main">
                                <h6 class="abp_gap_xs"><?php echo esc_html($name !== '' ? $name : __('Guest', 'abp-rentalforge')); ?> <span class="dash_oid">#<?php echo esc_html($order_id); ?></span></h6>
                                <small class="abp_color_muted_2_gap_xxs">
                                    <i class="fas fa-cube"></i> <?php echo esc_html(!empty($property_text) ? implode(', ', $property_text) : __('No items', 'abp-rentalforge')); ?>
                                    &bullet; <?php ABPRF_Layout::title($post_id); ?>
                                </small>
                                <small class="abp_color_muted_2_gap_xxs">
                                    <i class="far fa-calendar-alt"></i>
									<?php
									if (!empty($start_time)) {
										echo esc_html(ABPRF_Function::date_format($start_time));
										if (!empty($end_time)) {
											echo ' &mdash; ' . esc_html(ABPRF_Function::date_format($end_time));
										}
									} else {
										echo '&mdash;';
									}
									?>
                                </small>
                            </div>
                            <div class="dash_row_meta dash_booking_meta">
                                <span class="dash_pill <?php echo esc_attr($status); ?>"><?php echo esc_html(ABPRF_Layout::status_text($status)); ?></span>
                                <span class="dash_chip dash_book_status_chip"><i class="fas fa-clipboard-check"></i> <?php echo esc_html(ABPRF_Layout::book_status_text($book_status)); ?></span>
                                <span class="dash_chip dash_chip_total"><?php echo esc_html('x' . $qty); ?></span>
								<?php if ($row_total > 0) { ?>
                                    <span class="dash_chip"><i class="fas fa-money-bill-wave"></i> <?php echo function_exists('wc_price') ? wp_kses_post(wc_price($row_total)) : esc_html(number_format_i18n($row_total, 2)); ?></span>
								<?php } else { ?>
                                    <span class="dash_chip"><?php esc_html_e('FREE', 'abp-rentalforge'); ?></span>
								<?php } ?>
								<?php $book_item_id = (int)($booking['item_id'] ?? 0);
								if ($book_item_id > 0 && $book_status < 2) { ?>
                                    <button type="button" class="_btn_light_theme_xs dash_book_status_btn" data-item="<?php echo esc_attr($book_item_id); ?>" data-status="2"><?php esc_html_e('Mark Delivered', 'abp-rentalforge'); ?></button>
								<?php } elseif ($book_item_id > 0 && $book_status === 2) { ?>
                                    <button type="button" class="_btn_light_success_xs dash_book_status_btn" data-item="<?php echo esc_attr($book_item_id); ?>" data-status="3"><?php esc_html_e('Mark Received', 'abp-rentalforge'); ?></button>
								<?php } ?>
                            </div>
                        </div>
					<?php } ?>
                </div>
				<?php
			}
		}
		public function booking_popup(): void {
			if (!check_ajax_referer('abprf_admin_ajax_nonce', 'nonce', false) || !current_user_can('manage_options')) {
				wp_send_json_error(['msg' => __('Invalid security token or Insufficient permissions.', 'abp-rentalforge'), 'type' => 'warn'], 403);
			}
			$post_id = isset($_POST['post_id']) ? (int)$_POST['post_id'] : 0;
			$start_time = isset($_POST['start_time']) ? sanitize_text_field(wp_unslash($_POST['start_time'])) : '';
			if ($post_id <= 0 || empty($start_time)) {
				wp_send_json_error(['msg' => __('Invalid booking.', 'abp-rentalforge'), 'type' => 'warn'], 400);
			}
			$meta = self::booking_meta($post_id, $start_time);
			ob_start();
			?>
            <div class="dash_booking_popup">
                <div class="dash_booking_pop_head">
                    <div>
                        <h4><i class="fas fa-hammer"></i> <?php echo esc_html($meta['title'] ?? __('Post', 'abp-rentalforge')); ?></h4>
                        <small><i class="far fa-calendar-alt"></i> <?php echo esc_html(ABPRF_Function::date_format($start_time)); ?>
							<?php if (!empty($meta['end_time'])) { ?>
                                &mdash; <?php echo esc_html(ABPRF_Function::date_format($meta['end_time'])); ?>
							<?php } ?>
                        </small>
                    </div>
                </div>
                <div class="dash_booking_stats">
                    <span class="dash_chip dash_chip_sold"><i class="fas fa-cube"></i> <?php /* translators: %d: rented count. */
	                    echo esc_html(sprintf(__('Rented %d', 'abp-rentalforge'), $meta['sold'])); ?></span>
                    <span class="dash_chip dash_chip_avail"><i class="fas fa-check-circle"></i> <?php /* translators: %d: available count. */
						echo esc_html(sprintf(__('Available %d', 'abp-rentalforge'), $meta['available'])); ?></span>
                    <span class="dash_chip dash_chip_total"><i class="fas fa-cubes"></i> <?php /* translators: %d: total count. */
						echo esc_html(sprintf(__('Total %d', 'abp-rentalforge'), $meta['total'])); ?></span>
					<?php if ($meta['reserve'] > 0) { ?>
                        <span class="dash_chip dash_chip_reserve"><i class="fas fa-lock"></i> <?php /* translators: %d: reserved count. */
							echo esc_html(sprintf(__('Reserve %d', 'abp-rentalforge'), $meta['reserve'])); ?></span>
					<?php } ?>
                </div>
                <div class="dash_booking_section">
                    <h5><i class="fas fa-file-invoice"></i> <?php esc_html_e('Bookings', 'abp-rentalforge'); ?> (<?php echo esc_html($meta['order_count']); ?>)</h5>
					<?php $this->today_bookings($post_id, $start_time); ?>
                </div>
            </div>
			<?php
			$html = ob_get_clean();
			wp_send_json_success(['html' => $html, 'msg' => esc_html__('Booking details loaded.', 'abp-rentalforge'), 'type' => 'success']);
		}
		public function update_book_status(): void {
			if (!check_ajax_referer('abprf_admin_ajax_nonce', 'nonce', false) || !current_user_can('manage_options')) {
				wp_send_json_error(['msg' => __('Invalid security token or Insufficient permissions.', 'abp-rentalforge'), 'type' => 'warn'], 403);
			}
			$item_id = isset($_POST['item_id']) ? (int)$_POST['item_id'] : 0;
			$book_status = isset($_POST['book_status']) ? (int)$_POST['book_status'] : 0;
			if ($item_id <= 0 || !in_array($book_status, array(2, 3), true)) {
				wp_send_json_error(['msg' => __('Invalid request.', 'abp-rentalforge'), 'type' => 'warn'], 400);
			}
			global $wpdb;
			$table = $wpdb->prefix . 'abprf_orders';
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$row = $wpdb->get_row($wpdb->prepare("SELECT book_status, price_info, others FROM %i WHERE item_id = %d", $table, $item_id), ARRAY_A);
			if (null === $row) {
				wp_send_json_error(['msg' => __('Booking not found.', 'abp-rentalforge'), 'type' => 'warn'], 404);
			}
			if ((int)($row['book_status'] ?? 0) === 5) {
				wp_send_json_error(['msg' => __('This booking is canceled.', 'abp-rentalforge'), 'type' => 'warn'], 400);
			}
			$now = current_time('Y-m-d H:i:s');
			$update_data = array('book_status' => $book_status, 'updated_at' => $now);
			$update_formats = array('%d', '%s');
			$others = json_decode($row['others'] ?? '', true);
			$others = is_array($others) ? $others : array();
			if (2 === $book_status) {
				$others['delivery_time'] = $now;
				$update_data['others'] = wp_json_encode($others);
				$update_formats[] = '%s';
			} elseif (3 === $book_status) {
				$others['received_time'] = $now;
				$update_data['others'] = wp_json_encode($others);
				$update_formats[] = '%s';
				$price_info = json_decode($row['price_info'] ?? '', true);
				if (is_array($price_info) && !empty($price_info['deposit'])) {
					$deposit = (float)$price_info['deposit'];
					$price_info['deposit'] = 0;
					if (isset($price_info['item_total'])) {
						$price_info['item_total'] = (float)$price_info['item_total'] - $deposit;
					}
					$update_data['price_info'] = wp_json_encode($price_info);
					$update_formats[] = '%s';
				}
			}
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$updated = $wpdb->update($table, $update_data, array('item_id' => $item_id), $update_formats, array('%d'));
			if (false === $updated) {
				wp_send_json_error(['msg' => __('Could not update status.', 'abp-rentalforge'), 'type' => 'warn']);
			}
			$text = ABPRF_Layout::book_status_text($book_status);
			/* translators: %s: new rent status label. */
			wp_send_json_success(['msg' => sprintf(__('Status updated to %s.', 'abp-rentalforge'), $text), 'type' => 'success', 'book_status' => $book_status, 'book_status_text' => $text]);
		}
		private function today_bookings($post_id, $start_time): void {
			$filters = array(
				'post_id' => $post_id,
				'start_time' => $start_time,
				'cache' => false,
			);
			$bookings = ABPRF_Query::get_booking_query($filters);
			if (empty($bookings)) {
				echo '<div class="dash_empty"><i class="fas fa-file-invoice"></i><p>' . esc_html__('No bookings for this period yet.', 'abp-rentalforge') . '</p></div>';
				return;
			}
			?>
            <div class="dash_booking_bookings">
				<?php foreach ($bookings as $booking) {
					$name = $booking['billing_name'] ?? '';
					$order_id = (int)($booking['order_id'] ?? 0);
					$book_item_id = (int)($booking['item_id'] ?? 0);
					$book_status = (int)($booking['book_status'] ?? 0);
					$property_infos = json_decode($booking['property_info'] ?? '', true) ?: array();
					$property_text = array();
					$qty = 0;
					if (is_array($property_infos)) {
						foreach ($property_infos as $property_info) {
							$p_qty = (int)($property_info['qty'] ?? 1);
							$p_name = $property_info['name'] ?? '';
							$qty += $p_qty;
							if (!empty($p_name)) {
								$property_text[] = esc_html($p_name) . ' x ' . $p_qty;
							}
						}
					}
					$price_info = json_decode($booking['price_info'] ?? '', true) ?: array();
					$rent = (float)($price_info['rent'] ?? 0);
					$ex_price = (float)($price_info['ex_price'] ?? 0);
					$deposit = (float)($price_info['deposit'] ?? 0);
					$item_total = (float)($price_info['item_total'] ?? 0);
					$ex_infos = json_decode($booking['ex_info'] ?? '', true) ?: array();
					$ex_text = array();
					if (is_array($ex_infos)) {
						foreach ($ex_infos as $ex_info) {
							if (!is_array($ex_info)) {
								continue;
							}
							$ex_name = $ex_info['name'] ?? '';
							$ex_qty = (int)($ex_info['qty'] ?? 1);
							if ($ex_name !== '') {
								$ex_text[] = esc_html($ex_name) . ' x ' . $ex_qty;
							}
						}
					}
					$status = $booking['order_status'] ?? '';
					?>
                    <div class="dash_booking_item">
                        <div class="dash_booking_item_main">
                            <strong><?php echo esc_html($name !== '' ? $name : '#' . $order_id); ?></strong>
							<?php if (!empty($property_text)) { ?>
                                <small><i class="fas fa-cube"></i> <?php echo esc_html(implode(', ', $property_text)); ?></small>
							<?php } ?>
                            <small class="dash_booking_prices">
                                <span><?php esc_html_e('Rent', 'abp-rentalforge'); ?>: <?php echo $rent > 0 && function_exists('wc_price') ? wp_kses_post(wc_price($rent)) : esc_html__('FREE', 'abp-rentalforge'); ?></span>
                                <span><?php esc_html_e('Additional', 'abp-rentalforge'); ?>: <?php echo $ex_price > 0 && function_exists('wc_price') ? wp_kses_post(wc_price($ex_price)) : esc_html__('FREE', 'abp-rentalforge'); ?></span>
								<?php if ($deposit > 0) { ?>
                                    <span><?php esc_html_e('Deposit', 'abp-rentalforge'); ?>: <?php echo function_exists('wc_price') ? wp_kses_post(wc_price($deposit)) : esc_html(number_format_i18n($deposit, 2)); ?></span>
								<?php } ?>
                                <span><b><?php esc_html_e('Total', 'abp-rentalforge'); ?>: <?php echo $item_total > 0 && function_exists('wc_price') ? wp_kses_post(wc_price($item_total)) : esc_html__('FREE', 'abp-rentalforge'); ?></b></span>
                            </small>
							<?php if (!empty($ex_text)) { ?>
                                <small><i class="fas fa-list-check"></i> <?php echo esc_html(implode(', ', $ex_text)); ?></small>
							<?php } ?>
                        </div>
                        <div class="dash_booking_item_side">
                            <span class="dash_pill <?php echo esc_attr($status); ?>"><?php echo esc_html(ABPRF_Layout::status_text($status)); ?></span>
                            <span class="dash_chip dash_chip_total"><?php echo esc_html('x' . $qty); ?></span>
							<?php if ($book_item_id > 0 && $book_status < 2) { ?>
                                <button type="button" class="_btn_light_success_xs dash_book_status_btn" data-item="<?php echo esc_attr($book_item_id); ?>" data-status="2"><?php esc_html_e('Start Rent', 'abp-rentalforge'); ?></button>
							<?php } else { ?>
                                <span class="dash_book_status_text"><?php echo esc_html(ABPRF_Layout::book_status_text($book_status)); ?></span>
							<?php } ?>
                        </div>
                    </div>
				<?php } ?>
            </div>
			<?php
		}
		public static function kpi_data(): array {
			$data = array('revenue' => 0, 'rented' => 0, 'today' => 0);
			$cache_key = 'abprf_dashboard_kpi';
			$cached = wp_cache_get($cache_key, 'abprf_dashboard');
			if (is_array($cached)) {
				return $cached;
			}
			global $wpdb;
			$table_name = $wpdb->prefix . 'abprf_orders';
			$statuses = array_filter(array_map('sanitize_text_field', explode(',', (string)ABPRF_Function::booking_status())));
			if (!empty($statuses) && current($statuses) !== 'all') {
				$placeholders = implode(',', array_fill(0, count($statuses), '%s'));
				$sql = "SELECT price_info, property_info FROM %i WHERE order_status IN ($placeholders)";
				$params = array_merge(array($table_name), $statuses);
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- $placeholders is a generated %s list passed via $wpdb->prepare().
				$rows = $wpdb->get_results($wpdb->prepare($sql, $params), ARRAY_A);
				if (!empty($rows)) {
					foreach ($rows as $row) {
						$price_info = json_decode($row['price_info'] ?? '', true) ?: array();
						$data['revenue'] += (float)($price_info['item_total'] ?? 0);
						$property_info = json_decode($row['property_info'] ?? '', true) ?: array();
						if (is_array($property_info)) {
							foreach ($property_info as $p) {
								$data['rented'] += (int)($p['qty'] ?? 0);
							}
						}
					}
				}
			}
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$data['today'] = (int)$wpdb->get_var(
				$wpdb->prepare('SELECT COUNT(*) FROM %i WHERE DATE(created_at) = %s', $table_name, current_time('Y-m-d'))
			);
			wp_cache_set($cache_key, $data, 'abprf_dashboard');
			return $data;
		}
		public static function booking_meta($post_id, $start_time): array {
			$post_id = (int)$post_id;
			$total = 0;
			$reserve = 0;
			$properties = ABPRF_Query::get_property(array('post_id' => $post_id, 'status' => 'publish'));
			if (is_array($properties)) {
				foreach ($properties as $property) {
					$stock = self::property_stock($property);
					$total += $stock['qty'];
					$reserve += $stock['reserve'];
				}
			}
			$filters = array('post_id' => $post_id, 'start_time' => $start_time, 'cache' => false);
			$booking_lists = ABPRF_Query::get_booking_query($filters);
			$sold_qty = 0;
			$day_rent = 0;
			$day_deposit = 0;
			if (!empty($booking_lists)) {
				foreach ($booking_lists as $booking) {
					$p_infos = json_decode($booking['property_info'] ?? '', true) ?: array();
					foreach ($p_infos as $pi) {
						$sold_qty += (int)($pi['qty'] ?? 0);
					}
					$price_info = json_decode($booking['price_info'] ?? '', true) ?: array();
					$day_rent += (float)($price_info['rent'] ?? 0);
					$day_deposit += (float)($price_info['deposit'] ?? 0);
				}
			}
			$order_count = is_array($booking_lists) ? count($booking_lists) : 0;
			$available = $total - $sold_qty - $reserve;
			if ($available < 0) {
				$available = 0;
			}
			return array(
				'post_id' => $post_id,
				'start_time' => $start_time,
				'end_time' => $start_time,
				'title' => get_the_title($post_id),
				'sold' => (int)$sold_qty,
				'available' => $available,
				'total' => $total,
				'reserve' => $reserve,
				'day_rent' => $day_rent,
				'day_deposit' => $day_deposit,
				'order_count' => (int)$order_count,
			);
		}
		private static function property_stock($property): array {
			$stock = array('qty' => 0, 'reserve' => 0);
			if (!is_array($property)) {
				return $stock;
			}
			$pqi = json_decode($property['price_qty_info'] ?? '', true);
			if (!is_array($pqi)) {
				return $stock;
			}
			$rule = $property['rent_rule'] ?? '';
			$candidates = array();
			if ($rule !== '' && isset($pqi[$rule]) && is_array($pqi[$rule])) {
				$candidates[] = $pqi[$rule];
			}
			foreach ($pqi as $sub) {
				if (is_array($sub) && isset($sub[$rule]) && is_array($sub[$rule])) {
					$candidates[] = $sub[$rule];
				}
			}
			if (empty($candidates)) {
				foreach ($pqi as $sub) {
					if (is_array($sub) && isset($sub['qty'])) {
						$candidates[] = $sub;
						break;
					}
				}
			}
			if (!empty($candidates)) {
				$info = $candidates[0];
				$stock['qty'] = (int)($info['qty'] ?? 0);
				$stock['reserve'] = (int)($info['reserve'] ?? 0);
			}
			return $stock;
		}
	}
	new ABPRF_Dashboard();
}
