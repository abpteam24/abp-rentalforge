<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}
if (!class_exists('ABPRF_Hooks')) {
	class ABPRF_Hooks {
		public function __construct() {
			add_action('abprf_property_item', [$this, 'property_item'], 10, 2);
			add_action('abprf_property_item_group', [$this, 'property_item_group'], 10, 2);
			add_action('abprf_rental_duration', [$this, 'rental_duration'], 10, 2);
			add_action('abprf_slider', [$this, 'slider'], 10, 3);
			add_action('abprf_slider_popup', [$this, 'slider_popup'], 10, 3);
		}
		public function property_item($abprf_infos, $property = []): void {
			include_once ABPRF_Function::template_path('layout/property_item.php');
			do_action('abprf_property_item_template', $abprf_infos, $property);
		}
		public function property_item_group($abprf_infos, $properties = []): void {
			include_once ABPRF_Function::template_path('layout/property_item_group.php');
			do_action('abprf_property_item_group_template', $abprf_infos, $properties);
		}
		public function rental_duration($abprf_infos = []): void {
			include_once ABPRF_Function::template_path('layout/rental_duration.php');
			do_action('abprf_rental_duration_template', $abprf_infos);
		}
		public function slider($img_infos = [], $params = []): void {
			if (!empty($img_infos)) {
				$style = $params['slider_style'] ?? '';
				$column = $params['column'] ?? '';
				$image_column = is_numeric($column) ? (int)$column : '';
				$show = $params['show'] ?? null;
				$abprf_slider = ABPRF_Function::get_option('abprf_slider');
				if (!empty($image_column)) {
					$abprf_slider['image_column'] = $image_column;
					$abprf_slider['show_item'] = !empty($show) ? $show : $image_column * 3;
				}
				if (!empty($style)) {
					$slider_style = $style == 'gallery' ? 'gallery' : 'slider';
				} else {
					$slider_style = ($abprf_slider['slider_style'] ?? null) ?: 'gallery';
				}
				include_once ABPRF_Function::template_path('layout/' . $slider_style . '.php');
				do_action('abprf_' . $slider_style . '_template', $img_infos, $abprf_slider);
			}
		}
		public function slider_popup($abprf_slider, $img_infos, $popup_id = '#abprf_slider_'): void {
			include_once ABPRF_Function::template_path('layout/slider_popup.php');
			do_action('abprf_slider_popup_template', $abprf_slider, $img_infos, $popup_id);
		}
	}
	new ABPRF_Hooks();
}