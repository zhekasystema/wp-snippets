<?php
/**
 * Plugin Name: 410 Gone
 * Description: Отдаёт код 410 «Удалено навсегда» для заданных адресов. Поисковики убирают такие страницы из индекса быстрее, чем при 404. Список — в константе WPS_GONE_PATHS или фильтре wps_gone_paths.
 * Version: 1.0.0
 * Author: Евгений Федь
 * Author URI: https://github.com/zhekasystema
 * Plugin URI: https://github.com/zhekasystema/wp-snippets
 * License: GPL-2.0-or-later
 *
 * Пути — от корня сайта, без «/» в конце: '/old-page', '/category/old-post.html'.
 * Задать в wp-config.php:
 *   define('WPS_GONE_PATHS', ['/old-page', '/category/old-post.html']);
 * или в теме / другом mu-плагине:
 *   add_filter('wps_gone_paths', fn($paths) => array_merge($paths, ['/old-page']));
 */
defined('ABSPATH') || exit;

add_action('template_redirect', function () {
	$gone = defined('WPS_GONE_PATHS') && is_array(WPS_GONE_PATHS) ? WPS_GONE_PATHS : [];
	$gone = (array) apply_filters('wps_gone_paths', $gone);
	if (!$gone) {
		return;
	}
	$gone = array_map(fn($p) => rtrim((string) $p, '/'), $gone);
	$path = rtrim((string) wp_parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
	if (!in_array($path, $gone, true)) {
		return;
	}
	status_header(410);
	nocache_headers();
	header('X-Robots-Tag: noindex');
	echo '<!doctype html><meta charset="utf-8"><title>410 Gone</title><p>Страница удалена. <a href="' . esc_url(home_url('/')) . '">На главную</a></p>';
	exit;
}, 0);
