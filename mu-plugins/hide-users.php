<?php
/**
 * Plugin Name: Hide user logins
 * Description: Закрывает для посторонних перечень пользователей: REST /wp/v2/users, адреса ?author=N и карту сайта пользователей. Всё это раскрывает логины для подбора паролей. Вошедшие в админку и REST-запросы с авторизацией работают как обычно. PHP 7.1+.
 * Version: 1.0.0
 * Author: Евгений Федь
 * Author URI: https://github.com/zhekasystema
 * Plugin URI: https://github.com/zhekasystema/wp-snippets
 * License: GPL-2.0-or-later
 *
 * Дополнительно убирает форматы записей (/type/video, /type/aside) из карты сайта WordPress: поиску они не нужны,
 * сами страницы продолжают открываться. Оставить их в карте: define('WPS_SITEMAP_KEEP_POST_FORMAT', true);
 */
defined('ABSPATH') || exit;

add_filter('rest_endpoints', function ($endpoints) {
	if (is_user_logged_in()) return $endpoints;
	foreach (array_keys($endpoints) as $route) {
		if (strpos($route, '/wp/v2/users') === 0) unset($endpoints[$route]);
	}
	return $endpoints;
});

// ?author=1 иначе редиректит на /author/логин
add_action('template_redirect', function () {
	if (is_user_logged_in() || is_admin()) return;
	if (isset($_GET['author']) && !is_array($_GET['author'])) {
		wp_safe_redirect(home_url('/'), 301);
		exit;
	}
}, 0);

add_filter('wp_sitemaps_add_provider', function ($provider, $name) {
	return $name === 'users' ? false : $provider;
}, 10, 2);

add_filter('wp_sitemaps_taxonomies', function ($taxonomies) {
	if (!(defined('WPS_SITEMAP_KEEP_POST_FORMAT') && WPS_SITEMAP_KEEP_POST_FORMAT)) unset($taxonomies['post_format']);
	return $taxonomies;
});
