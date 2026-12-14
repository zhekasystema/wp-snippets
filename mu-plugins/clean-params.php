<?php
/**
 * Plugin Name: Clean query params
 * Description: 301 на адрес без query-строки, если в ней есть неизвестные параметры (спам вида /?ID=2025-02-11/x.html, мусорные метки). Разрешённые параметры — фильтр wps_clean_params_allowed.
 * Version: 1.0.0
 * Author: Евгений Федь
 * Author URI: https://github.com/zhekasystema
 * Plugin URI: https://github.com/zhekasystema/wp-snippets
 * License: GPL-2.0-or-later
 *
 * ВНИМАНИЕ: перед включением добавьте параметры своих плагинов, иначе их адреса перестанут работать.
 * Например WooCommerce (add-to-cart, orderby, filter_*, min_price…), формы, мультиязычность (lang),
 * пагинация комментариев (cpage), свои предпросмотры:
 *   add_filter('wps_clean_params_allowed', fn($a) => array_merge($a, ['lang', 'add-to-cart', 'orderby']));
 * Залогиненные пользователи, админка, AJAX, REST, cron, WP-CLI, служебные адреса и *.xml не затрагиваются.
 * Откат: удалить файл.
 */
defined('ABSPATH') || exit;

add_action('init', function () {
	if (empty($_SERVER['QUERY_STRING'])) return;
	if (!in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)) return;
	if (is_admin() || wp_doing_ajax() || wp_doing_cron() || (defined('REST_REQUEST') && REST_REQUEST)) return;
	if (defined('WP_CLI') && WP_CLI) return;
	if (is_user_logged_in()) return;

	$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
	// служебные и системные адреса не трогаем
	if (preg_match('#^/(wp-admin|wp-login\.php|wp-json|wp-cron\.php|xmlrpc\.php|wp-content|wp-includes|sitemap|wp-sitemap|robots\.txt)#', $path)) return;
	if (preg_match('#\.xml$#', $path)) return;

	// допустимые параметры: поиск, пагинация, предпросмотр, ответы на комментарии, метки рекламных систем
	$allowed = (array) apply_filters('wps_clean_params_allowed', [
		's', 'p', 'page_id', 'cat', 'tag', 'paged', 'cpage', 'preview', 'preview_id', 'preview_nonce', 'replytocom',
		'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'yclid', 'ysclid', 'gclid', 'fbclid', '_openstat',
	]);
	foreach (array_keys($_GET) as $k) {
		if (!in_array((string) $k, $allowed, true)) {
			wp_redirect(home_url($path), 301);
			exit;
		}
	}
}, 1);
