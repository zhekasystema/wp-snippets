<?php
/**
 * Plugin Name: Joomla legacy URLs
 * Description: Для сайтов, переехавших с Joomla на WordPress: старые адреса статей ?option=com_content&view=article&id=N → 301 на статью WP, прочие ?option=com_… (мусор в индексе) → 410, старый поиск /poisk.html?searchword=… → поиск WP. Без этого WordPress отдаёт на такие адреса копию главной с кодом 200.
 * Version: 1.0.0
 * Author: Евгений Федь
 * Author URI: https://github.com/zhekasystema
 * Plugin URI: https://github.com/zhekasystema/wp-snippets
 * License: GPL-2.0-or-later
 *
 * Статья находится по мете с ID из Joomla (её пишут импортёры): define('WPS_JOOMLA_ID_META', '_joomla_id'); — значение по умолчанию.
 * Адрес старой страницы поиска: define('WPS_JOOMLA_SEARCH_PATH', 'poisk.html'); — поставьте свой или '' чтобы не трогать.
 * Не перехватывать какой-то компонент (например, ленту, которую вы отдаёте сами): фильтр wps_joomla_keep_options.
 */
defined('ABSPATH') || exit;

defined('WPS_JOOMLA_ID_META') || define('WPS_JOOMLA_ID_META', '_joomla_id');
defined('WPS_JOOMLA_SEARCH_PATH') || define('WPS_JOOMLA_SEARCH_PATH', 'poisk.html');

add_action('init', function () {
	if (is_admin() || (defined('WP_CLI') && WP_CLI)) return;
	$path = trim((string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
	$opt  = isset($_GET['option']) && is_string($_GET['option']) ? $_GET['option'] : '';
	$root = ($path === '' || $path === 'index.php');

	// 1) Старая статья → 301 на статью WP
	if ($root && $opt === 'com_content' && ($_GET['view'] ?? '') === 'article' && ctype_digit((string) ($_GET['id'] ?? ''))) {
		global $wpdb;
		$pid = $wpdb->get_var($wpdb->prepare(
			"SELECT pm.post_id FROM {$wpdb->postmeta} pm JOIN {$wpdb->posts} p ON p.ID = pm.post_id
			 WHERE pm.meta_key = %s AND pm.meta_value = %s AND p.post_status = 'publish' LIMIT 1", WPS_JOOMLA_ID_META, $_GET['id']));
		if ($pid) { wp_redirect(get_permalink($pid), 301); exit; }
	}

	// 2) Старый поиск → поиск WP с тем же запросом
	if (WPS_JOOMLA_SEARCH_PATH !== '' && $path === WPS_JOOMLA_SEARCH_PATH) {
		$q = trim((string) ($_GET['searchword'] ?? ''));
		wp_redirect($q !== '' ? home_url('/?s=' . rawurlencode(wp_unslash($q))) : home_url('/'), 301);
		exit;
	}

	// 3) Прочие компоненты Joomla (com_mailto, com_search&format=opensearch…) → 410, чтобы выпали из индекса
	$keep = (array) apply_filters('wps_joomla_keep_options', array('com_content'));
	if ($root && strncmp($opt, 'com_', 4) === 0 && !in_array($opt, $keep, true)) {
		status_header(410);
		nocache_headers();
		header('Content-Type: text/plain; charset=utf-8');
		echo "410 Gone\n";
		exit;
	}
}, 1);
