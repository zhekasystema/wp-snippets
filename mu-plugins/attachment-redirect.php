<?php
/**
 * Plugin Name: Attachment pages redirect
 * Description: Страницы вложений (/запись/название-фото/, /?attachment_id=123) перенаправляет 301 на запись, к которой прикреплён файл, а если её нет или она не опубликована — на сам файл. Убирает из индекса тысячи пустых страниц. PHP 7.1+.
 * Version: 1.0.0
 * Author: Евгений Федь
 * Author URI: https://github.com/zhekasystema
 * Plugin URI: https://github.com/zhekasystema/wp-snippets
 * License: GPL-2.0-or-later
 *
 * Выключить: удалить этот файл.
 */
defined('ABSPATH') || exit;

function wps_att_target($id) {
	$parent = wp_get_post_parent_id($id);
	if ($parent) {
		$status = get_post_status_object(get_post_field('post_status', $parent));
		// Только на открытую всем запись или страницу: черновик дал бы 404.
		if ($status && $status->public && in_array(get_post_type($parent), array('post', 'page'), true)) return get_permalink($parent);
	}
	return (string) wp_get_attachment_url($id);
}

add_action('template_redirect', function () {
	if (!is_attachment()) return;
	$to = wps_att_target(get_queried_object_id());
	if ($to === '') return;
	wp_safe_redirect($to, 301);
	exit;
}, 1);
