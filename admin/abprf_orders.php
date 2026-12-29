<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}
if (!class_exists('ABPRF_Orders')) {
	class ABPRF_Orders {
		public function __construct() {
			add_action('abprf_load_orders', [$this, 'load_orders']);
			add_action('wp_ajax_abprf_load_order_list', [$this, 'load_order_list']);
			add_action('wp_ajax_abprf_item_cancel', [$this, 'item_cancel']);
		}
		public function load_orders(): void {
			?>
            <div class="abp_orders _section_card">
                <h5 class="abp_title"><span>📋</span><?php esc_html_e('Order Filter', 'abp-rentalforge'); ?></h5>
                <form class="load_order_list" method="post" action="">
                    <div class="_form_inline">
						<?php
						ABPRF_Layout::filter_post_list();
						ABPRF_Layout::filter_booking_date_between();
						ABPRF_Layout::filter_booking_date();
						ABPRF_Layout::filter_order_date();
						ABPRF_Layout::filter_user_id();
						if (ABPRF_Function::on_off('location')) {
							ABPRF_Layout::filter_location();
						}
						ABPRF_Layout::filter_order_id();
						ABPRF_Layout::filter_order_date_between();
						ABPRF_Layout::filter_bill_name();
						ABPRF_Layout::filter_bill_email();
						ABPRF_Layout::filter_bill_phone();
						?>
                    </div>
                    <div class="_mar_t_xs_gap_xs">
                        <button type="submit" class="_btn_theme">
                            <span>🔎</span><?php esc_html_e('Search', 'abp-rentalforge'); ?>
                        </button>
                        <button class="_btn_theme" title="<?php esc_attr_e('More Options', 'abp-rentalforge'); ?>" type="button" data-collapse-target="#view_more_filter_option"
                                data-close-text="👁️ <?php esc_attr_e('More Options', 'abp-rentalforge'); ?>" data-open-text="🙈  <?php esc_attr_e('Close Options', 'abp-rentalforge'); ?>"
                        >
                            <span data-text>👁️ <?php esc_html_e('More Options', 'abp-rentalforge'); ?></span>
                        </button>
                    </div>
                </form>
                <div class="order_list">
					<?php $this->order_lists(); ?>
                </div>
            </div>
			<?php
		}
		public function order_lists($filter_args = []): void {
			$page_number = isset($filter_args['page_number']) && is_numeric($filter_args['page_number']) ? (int)$filter_args['page_number'] : 1;
			$limit = isset($filter_args['page_item']) && is_numeric($filter_args['page_item']) ? (int)$filter_args['page_item'] : ABPRF_Function::get_option('abprf_per_page_item', 20);
			$post_id = isset($filter_args['post_id']) && is_numeric($filter_args['post_id']) ? (int)$filter_args['post_id'] : 0;
			$data_status = !empty($filter_args['status']) ? sanitize_text_field($filter_args['status']) : '';
			$si = ($page_number - 1) * $limit + 1;
			$offset = $si - 1;
			$filter_args['order_by'] = 'order_id';
			$filter_args['order_dir'] = 'DESC';
			ABPRF_Layout::sync_book_status();
			$booking_lists = ABPRF_Query::get_booking_query($filter_args, $limit, $offset);
			$total_order = ABPRF_Query::get_booking_query($filter_args, 0, 0, true);
			$filter_args['status'] = 'all';
			$label = ABPRF_Function::label();
			$brand_icon = ABPRF_Function::icon();
			$booked_status = ABPRF_Function::booking_status();
			$booked_status = $booked_status ? explode(',', $booked_status) : [];
			$_filter_args = $filter_args;
			$total_rent = 0;
			$total_additional = 0;
			$total_deposit = 0;
			$total_sale = 0;
			//echo '<pre>';print_r($filter_args);echo '</pre>';
			$count_foot_left_col = 3;
			$count_foot_right_col = 2;
			$now = current_time('Y-m-d H:i:s');
			?>
            <div class="_fj_between _gap_xs_f_wrap">
                <div class="order_status_menu _gap_xxs">
                    <button class="_btn_light_green_pale_xs_text_nowrap  <?php echo esc_attr($data_status === 'all' ? 'abp_active' : ''); ?>" type="button" data-status="all" title="<?php esc_attr_e('All Booking', 'abp-rentalforge'); ?>">
						<?php echo esc_html(__('All Booking', 'abp-rentalforge') . ' (' . ABPRF_Query::get_booking_query($filter_args, 0, 0, true) . ' )') ?>
                    </button>
                    <button class="_btn_light_green_pale_xs_text_nowrap  <?php echo esc_attr(!$data_status ? 'abp_active' : ''); ?>" type="button" data-status="" title="<?php esc_attr_e('Booking Completed', 'abp-rentalforge'); ?>">
						<?php
						$filter_args['status'] = '';
						echo esc_html(__('Booking Completed', 'abp-rentalforge') . ' (' . ABPRF_Query::get_booking_query($filter_args, 0, 0, true) . ' )');
						?>
                    </button>
					<?php
					$all_status = wc_get_order_statuses();
					if (!empty($all_status) && is_array($all_status)) {
						foreach ($all_status as $key => $status) {
							?>
                            <button class="_btn_light_green_pale_xs_text_nowrap  <?php echo esc_attr($data_status === $key ? 'abp_active' : ''); ?>" type="button" data-status="<?php echo esc_attr($key); ?>">
								<?php
								$filter_args['status'] = sanitize_key($key);
								echo esc_html($status . ' (' . ABPRF_Query::get_booking_query($filter_args, 0, 0, true) . ')');
								?>
                            </button>
							<?php
						}
					}
					?>
                </div>
				<?php do_action('abprf_order_tab_action', $_filter_args); ?>
            </div>
            <div class="_ov_auto">
				<?php if (!empty($booking_lists) && is_array($booking_lists)) { ?>
                    <table class=" abp">
                        <thead>
                        <tr>
                            <th><?php esc_html_e('Action', 'abp-rentalforge'); ?></th>
                            <th><?php esc_html_e('Order ID/ Date', 'abp-rentalforge'); ?></th>
                            <th><?php ABPRF_Layout::image_icon($brand_icon); ?><?php echo esc_html($label); ?>&nbsp; & &nbsp;<?php esc_html_e('Rent Time', 'abp-rentalforge'); ?></th>
							<?php if (ABPRF_Function::on_off('location')) { ?>
                                <th><?php echo esc_html(ABPRF_Function::location_label()); ?><?php $count_foot_left_col++; ?></th>
							<?php } ?>
                            <th><?php esc_html_e('Property Info', 'abp-rentalforge'); ?></th>
							<?php if (ABPRF_Function::on_off('additional_info')) { ?>
                                <th><?php esc_html_e('Additional Info', 'abp-rentalforge'); ?></th>
							<?php } ?>
							<?php if (ABPRF_Function::on_off('deposit')) { ?>
                                <th><?php esc_html_e('Deposit ', 'abp-rentalforge'); ?></th>
							<?php } ?>
                            <th><?php esc_html_e('Total ', 'abp-rentalforge'); ?></th>
                            <th><?php esc_html_e('Payment & Status', 'abp-rentalforge'); ?></th>
                            <th><?php esc_html_e('Billing & Client  Info', 'abp-rentalforge'); ?></th>
                        </tr>
                        </thead>
                        <tbody>
						<?php foreach ($booking_lists as $booking_list) {
							$item_id = $booking_list['item_id'] ?? '';
							$_post_id = $booking_list['post_id'] ?? '';
							$order_id = $booking_list['order_id'] ?? '';
							$status = $booking_list['order_status'] ?? '';
							$order_time = $booking_list['created_at'] ?? '';
							$price_info = json_decode($booking_list['price_info'] ?? '', true) ?: [];
							$total_price = $price_info['item_total'] ?? 0;
							$rent = $price_info['rent'] ?? 0;
							$ex_price = $price_info['ex_price'] ?? 0;
							$deposit = $price_info['deposit'] ?? 0;
							$total_sale = $total_sale + (int)($total_price);
							$total_rent = $total_rent + (int)($rent);
							$total_additional = $total_additional + (int)($ex_price);
							$total_deposit = $total_deposit + (int)($deposit);
							$ticket_infos = json_decode($booking_list['property_info'] ?? '', true) ?: [];
							$passenger_infos = json_decode($booking_list['pass_info'] ?? '', true) ?: [];
							$additional_infos = json_decode($booking_list['ex_info'] ?? '', true) ?: [];
							$others = json_decode($booking_list['others'] ?? '', true) ?: [];
							$start_time = $booking_list['start_time'] ?? '';
							$start_date = !empty($start_time) ? gmdate('Y-m-d', strtotime($start_time)) : '';
							$end_time = $booking_list['end_time'] ?? '';
							$end_date = !empty($end_time) ? gmdate('Y-m-d', strtotime($end_time)) : '';
							$end_time_format = strtotime($start_date) === strtotime($end_date) ? 'time' : 'full';
							$book_status = (int)($booking_list['book_status'] ?? 0);
							$is_canceled = ($book_status === 5) || ($status === 'wc-cancelled');
							$is_overdue = !$is_canceled && $end_time !== '' && strtotime($end_time) < strtotime($now) && $book_status < 3;
							$overdue_label = '';
							if ($is_overdue) {
								$late = ABPRF_Function::get_date_time_difference($end_time, $now, '');
								$late_text = preg_replace('/\s+\d+\s+Seconds?/i', '', trim((string)($late['text'] ?? '')));
								/* translators: %s: overdue duration. */
								$overdue_label = $late_text !== '' ? sprintf(__('Overdue by %s', 'abp-rentalforge'), $late_text) : __('Overdue', 'abp-rentalforge');
							}
							?>
                            <tr>
                                <th>
                                    <div class="_group_content">
										<?php do_action('abprf_order_action', $item_id);
										if (in_array($status, $booked_status, true)) { ?>
                                            <button class="_btn_light_danger_xxs abprf_item_cancel" data-item_id="<?php echo esc_attr($item_id); ?>" title="<?php esc_attr_e('Rent Cancel', 'abp-rentalforge'); ?>" type="button"><?php ABPRF_Static::svg('close_1'); ?></button>
										<?php } ?>
                                    </div>
                                </th>
                                <th class="_text_left">
                                    <p class="abp"><?php echo esc_html($si . '. #' . $order_id); ?></p>
                                    <p class="abp_color_theme"><?php echo esc_html(ABPRF_Function::date_format($order_time)); ?></p>
                                </th>
                                <th class="_text_left">
                                    <p class="abp_fs_label_color_theme"><?php ABPRF_Layout::title([], $_post_id); ?></p>
                                    <p class="abp"><?php echo esc_html(ABPRF_Function::date_format($start_time, 'full') . '-' . ABPRF_Function::date_format($end_time, $end_time_format)); ?></p>
                                    <p class="abp_color_theme"><?php echo esc_html($others['duration'] ?? '') . '-' . esc_html(ABPRF_Layout::rent_rules($others['rent_rule'] ?? '')); ?></p>
									<?php if ($is_overdue) { ?>
                                        <p class="abp"><span class="dash_chip dash_chip_overdue"><i class="fas fa-exclamation-triangle"></i> <?php echo esc_html($overdue_label); ?></span></p>
									<?php } ?>
                                </th>
								<?php if (ABPRF_Function::on_off('location')) { ?>
                                    <td><?php echo esc_html(ABPRF_Function::location_value($booking_list['location'] ?? '')); ?></td>
								<?php } ?>
                                <td><?php ABPRF_Layout::ticket_info($ticket_infos); ?></td>
								<?php if (ABPRF_Function::on_off('additional_info')) { ?>
                                    <td><?php ABPRF_Layout::additional_info($additional_infos); ?></td>
								<?php } ?>
								<?php if (ABPRF_Function::on_off('deposit')) { ?>
                                    <th><?php echo $deposit > 0 ? wp_kses_post(wc_price($deposit)) : ''; ?></th>
								<?php } ?>
                                <th><?php echo $total_price > 0 ? wp_kses_post(wc_price($total_price)) : 0; ?>
									<?php do_action('abprf_order_list_partial_payment', $booking_list); ?>
                                </th>
                                <th class="_text_capitalize">
                                    <p class="abp_text_capitalize"><?php echo esc_html($booking_list['payment_method'] ?? ''); ?></p>
                                    <p class="abp <?php echo esc_attr(ABPRF_Layout::status_text($status)); ?>"> <?php echo esc_html(ABPRF_Layout::status_text($status)); ?></p>
									<?php if ($is_canceled || $book_status >= 3) { ?>
                                        <p class="abp <?php echo esc_attr($book_status); ?>"><?php echo esc_html(ABPRF_Layout::book_status_text($book_status)); ?></p>
									<?php } elseif ($book_status < 2) { ?>
                                        <button type="button" class="_btn_light_theme_xs dash_book_status_btn" data-item="<?php echo esc_attr($item_id); ?>" data-status="2"><?php esc_html_e('Mark Delivered', 'abp-rentalforge'); ?></button>
									<?php } else { ?>
                                        <button type="button" class="_btn_light_success_xs dash_book_status_btn" data-item="<?php echo esc_attr($item_id); ?>" data-status="3"><?php esc_html_e('Mark Received', 'abp-rentalforge'); ?></button>
									<?php } ?>
                                </th>
                                <td>
                                    <div class="load_more">
										<?php ABPRF_Layout::billing_info($booking_list); ?>
										<?php if (ABPRF_Function::on_off('client_info') && !empty($passenger_infos)) { ?>
                                            <div class="_divider_xxs"></div>
											<?php ABPRF_Layout::client_info($passenger_infos); ?>
										<?php } ?>
                                        <span class="load_more_action" data-less="<?php esc_attr_e('....Less ', 'abp-rentalforge'); ?>" data-more="<?php esc_attr_e('....More', 'abp-rentalforge'); ?>"><?php esc_html_e('.... More', 'abp-rentalforge'); ?></span>
                                    </div>
                                </td>
                            </tr>
							<?php $si++;
						} ?>
                        </tbody>
                        <tfoot>
                        <tr>
                            <th colspan="<?php echo esc_attr($count_foot_left_col); ?>"><?php esc_html_e('Total Summary', 'abp-rentalforge'); ?></th>
                            <th><?php echo (!empty($total_rent) && $total_rent > 0) ? wp_kses_post(wc_price($total_rent)) : 0; ?></th>
							<?php if (ABPRF_Function::on_off('additional_info')) { ?>
                                <th><?php echo (!empty($total_additional) && $total_additional > 0) ? wp_kses_post(wc_price($total_additional)) : 0; ?></th>
							<?php } ?>
							<?php if (ABPRF_Function::on_off('deposit')) { ?>
                                <th><?php echo (!empty($total_deposit) && $total_deposit > 0) ? wp_kses_post(wc_price($total_deposit)) : 0; ?></th>
							<?php } ?>
                            <th><?php echo (!empty($total_sale) && $total_sale > 0) ? wp_kses_post(wc_price($total_sale)) : 0; ?></th>
                            <th colspan="<?php echo esc_attr($count_foot_right_col); ?>"></th>
                        </tr>
                        </tfoot>
                    </table>
				<?php } else {
					ABPRF_Layout::layout_warning_info('no_order_found');
				} ?>
            </div>
			<?php
			do_action('abprf_pagination', ['page_item' => $limit, 'page_number' => $page_number, 'total' => $total_order, 'style' => 'ajax']);
		}
		public function load_order_list(): void {
			if (!check_ajax_referer('abprf_admin_ajax_nonce', 'nonce', false)) {
				wp_send_json_error(['html' => '', 'msg' => __('Invalid security token.', 'abp-rentalforge')], 403);
			}
			if (!current_user_can('manage_options')) {
				wp_send_json_error(['html' => '', 'msg' => __('Insufficient permissions.', 'abp-rentalforge')], 403);
			}
			ob_start();
			$filter_args = isset($_POST) ? array_map('sanitize_text_field', wp_unslash($_POST)) : [];
			$limit = isset($filter_args['page_item']) ? (int)$filter_args['page_item'] : 20;
			$data_limit = (int)ABPRF_Function::get_option('abprf_per_page_item', 20);
			$filter_args['page_item'] = $limit > 0 ? $limit : $data_limit;
			if ($limit > 0 && $data_limit !== $limit) {
				update_option('abprf_per_page_item', $limit);
			}
			$this->order_lists($filter_args);
			$html = ob_get_clean();
			wp_send_json_success(['html' => $html, 'msg' => esc_html__('Order Loaded Successfully !', 'abp-rentalforge')]);
		}
		public function item_cancel(): void {
			if (!check_ajax_referer('abprf_admin_ajax_nonce', 'nonce', false)) {
				wp_send_json_error(['html' => '', 'msg' => __('Invalid security token.', 'abp-rentalforge')], 403);
			}
			if (!current_user_can('manage_options')) {
				wp_send_json_error(['html' => '', 'msg' => __('Insufficient permissions.', 'abp-rentalforge')], 403);
			}
			$item_id = isset($_POST['item_id']) ? sanitize_text_field(wp_unslash($_POST['item_id'])) : '';
			if (!empty($item_id)) {
				global $wpdb;
				$table_name = $wpdb->prefix . 'abprf_orders';
				$booking_lists = ABPRF_Query::get_booking_query(['item_id' => $item_id]);
				if (!empty($booking_lists) && is_array($booking_lists)) {
					$value = current($booking_lists);
					$others = $value['others'] ?? '';
					if (!empty($others)) {
						$others = json_decode($others, true) ?: [];
						$user_id = get_current_user_id();
						$others['cancel_by'] = $user_id;
						$data = [
							'others' => wp_json_encode($others),
							'book_status' => 5,
							'order_status' => 'wc-cancelled',
							'updated_at' => current_time('Y-m-d H:i:s')
						];
						$where = ['item_id' => (int)$item_id];
						// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
						$wpdb->update($table_name, $data, $where, ['%s', '%s', '%s'], ['%d']);
					}
				}
				wp_send_json_success(['html' => '', 'msg' => esc_html__('Deleted Successfully !', 'abp-rentalforge')]);
			}
			wp_send_json_error(['html' => '', 'msg' => esc_html__('Something Error Occurred !', 'abp-rentalforge')]);
		}
	}
	new ABPRF_Orders();
}