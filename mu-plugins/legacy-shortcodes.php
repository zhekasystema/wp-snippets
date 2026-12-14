<?php
/**
 * Plugin Name: Legacy shortcodes
 * Description: Заглушки для шорткодов удалённых плагинов и тем (WPBakery, Penci, BBSpoiler, AnyComment и др.), чтобы в статьях не печатались «[vc_row]», «[spoiler …]» и подобное. Текст записей в базе не меняется, даты не сдвигаются. PHP 7.1+.
 * Version: 1.0.0
 * Author: Евгений Федь
 * Author URI: https://github.com/zhekasystema
 * Plugin URI: https://github.com/zhekasystema/wp-snippets
 * License: GPL-2.0-or-later
 *
 * Списки расширяются фильтрами:
 *   wps_legacy_shortcodes_wrap  — шорткоды-обёртки: показываем вложенный текст без оформления;
 *   wps_legacy_shortcodes_empty — шорткоды, которые выводят пустоту.
 * Шорткод, который уже кем-то зарегистрирован, не перехватывается.
 */
defined('ABSPATH') || exit;

add_action('init', function () {
	// [spoiler title="…"]текст[/spoiler] → раскрывающийся блок <details>.
	if (!shortcode_exists('spoiler')) {
		add_shortcode('spoiler', function ($atts, $content = null) {
			$a = shortcode_atts(array('title' => 'Подробнее', 'style' => '', 'collapse_link' => ''), $atts, 'spoiler');
			return '<details class="wps-spoiler"><summary>' . esc_html($a['title']) . '</summary>'
				. '<div class="wps-spoiler__body">' . do_shortcode((string) $content) . '</div></details>';
		});
	}
	$wrap = (array) apply_filters('wps_legacy_shortcodes_wrap', array(
		'vc_row', 'vc_row_inner', 'vc_column', 'vc_column_inner', 'vc_column_text',
		'penci_container', 'penci_container_inner', 'penci_column', 'penci_column_inner', 'penci_text_block',
	));
	foreach ($wrap as $tag) {
		if (!shortcode_exists($tag)) {
			add_shortcode($tag, function ($atts, $content = null) { return do_shortcode((string) $content); });
		}
	}
	$empty = (array) apply_filters('wps_legacy_shortcodes_empty', array(
		'anycomment', 'wp_foxyerize', 'vc_raw_html', 'penci_block_2', 'penci_block_5', 'penci_block_7',
		'penci_block_12', 'penci_block_14', 'penci_block_video', 'penci_vc_button', 'penci_weather',
	));
	foreach ($empty as $tag) {
		if (!shortcode_exists($tag)) add_shortcode($tag, '__return_empty_string');
	}
}, 20);
