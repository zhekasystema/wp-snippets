<?php
/**
 * Plugin Name: Zen Feed fixes
 * Description: Правки ленты Дзена плагина Zen Feed (mihdan-mailru-pulse-feed): относительные адреса картинок и ссылок (/images/…) становятся абсолютными — Дзен принимает только их; guid записи — её постоянный адрес. По желанию — отбор статей галочкой «Отправить в Дзен» в редакторе.
 * Version: 1.0.0
 * Author: Евгений Федь
 * Author URI: https://github.com/zhekasystema
 * Plugin URI: https://github.com/zhekasystema/wp-snippets
 * License: GPL-2.0-or-later
 *
 * Отбор галочкой: define('WPS_ZEN_OPT_IN', true); — тогда в ленту идут только записи с отмеченной галочкой (мета _wps_zen = 1).
 * Исключить записи по своей мете (например, перенесённые со старой CMS): define('WPS_ZEN_EXCLUDE_META', '_joomla_id');
 */
defined('ABSPATH') || exit;

add_filter('mihdan_mailru_pulse_feed_item', function ($item, $post_id) {
	$home = untrailingslashit(home_url());
	if (!empty($item['content:encoded'])) {
		$item['content:encoded'] = preg_replace('~\b(src|href)=(["\'])/(?!/)~i', '$1=$2' . $home . '/', $item['content:encoded']);
	}
	if (!empty($item['enclosure']) && is_array($item['enclosure'])) {
		foreach ($item['enclosure'] as &$e) {
			if (isset($e['@url']) && preg_match('~^/(?!/)~', $e['@url'])) $e['@url'] = $home . $e['@url'];
		}
		unset($e);
	}
	$item['guid'] = get_permalink($post_id);
	return $item;
}, 999, 2);

add_action('pre_get_posts', function ($q) {
	if (!$q->is_main_query() || !class_exists('\\Mihdan\\MailRuPulseFeed\\Main')
		|| !$q->is_feed(\Mihdan\MailRuPulseFeed\Main::get_feed_name())) return;
	$mq = (array) $q->get('meta_query');
	if (defined('WPS_ZEN_EXCLUDE_META') && WPS_ZEN_EXCLUDE_META) $mq[] = array('key' => WPS_ZEN_EXCLUDE_META, 'compare' => 'NOT EXISTS');
	if (defined('WPS_ZEN_OPT_IN') && WPS_ZEN_OPT_IN) $mq[] = array('key' => '_wps_zen', 'value' => '1');
	$q->set('meta_query', $mq);
}, 20);

if (defined('WPS_ZEN_OPT_IN') && WPS_ZEN_OPT_IN) {
	add_action('add_meta_boxes_post', function () {
		add_meta_box('wps-zen', 'Дзен', function ($post) {
			wp_nonce_field('wps_zen_save', 'wps_zen_nonce');
			printf('<label><input type="checkbox" name="wps_zen" value="1"%s> Отправить в Дзен</label>',
				checked(get_post_meta($post->ID, '_wps_zen', true), '1', false));
			echo '<p class="description">Статья попадёт в ленту Дзена после публикации.</p>';
		}, 'post', 'side', 'high');
	});
	add_action('save_post_post', function ($post_id) {
		if (!isset($_POST['wps_zen_nonce']) || !wp_verify_nonce($_POST['wps_zen_nonce'], 'wps_zen_save')
			|| (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || wp_is_post_revision($post_id)
			|| !current_user_can('edit_post', $post_id)) return;
		if (!empty($_POST['wps_zen'])) update_post_meta($post_id, '_wps_zen', '1');
		else delete_post_meta($post_id, '_wps_zen');
	});
}
