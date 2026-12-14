<?php
/**
 * Plugin Name: Read more for orphan posts
 * Description: Блок «Читать далее» после текста записи со ссылками на статьи без входящих ссылок («сироты»). Как только на статью появляется ссылка из текста другой записи, она сама убирается из всех блоков (при сохранении записи и ежедневной сверкой). Карта — опция wps_readmore, журнал — wps_readmore_log.
 * Version: 1.0.0
 * Author: Евгений Федь
 * Author URI: https://github.com/zhekasystema
 * Plugin URI: https://github.com/zhekasystema/wp-snippets
 * License: GPL-2.0-or-later
 *
 * Карта: [ID записи, где показать блок => [ID статьи-сироты, ...], ...]. Интерфейса нет, заполнить через WP-CLI:
 *   wp option update wps_readmore '{"120":[455,456],"131":[457]}' --format=json
 * Заголовок блока и цвет полосы: константы WPS_READMORE_TITLE и WPS_READMORE_COLOR.
 * После изменения карты вызывается действие wps_readmore_changed (ID записей, где менялся блок) — повесьте сброс кэша страниц.
 */
defined('ABSPATH') || exit;

defined('WPS_READMORE_TITLE') || define('WPS_READMORE_TITLE', 'Читать далее');
defined('WPS_READMORE_COLOR') || define('WPS_READMORE_COLOR', '#c0392b');

function wps_rm_map() {
	$m = get_option('wps_readmore', []);
	return is_array($m) ? $m : [];
}

add_filter('the_content', function ($c) {
	if (!is_singular('post') || !in_the_loop() || !is_main_query()) return $c;
	$m = wps_rm_map();
	$id = get_the_ID();
	if (empty($m[$id])) return $c;
	$li = '';
	foreach ((array) $m[$id] as $t) {
		if (get_post_status($t) !== 'publish') continue;
		$li .= '<li><a href="' . esc_url(get_permalink($t)) . '">' . esc_html(get_the_title($t)) . '</a></li>';
	}
	if (!$li) return $c;
	return $c . '<div class="wps-readmore"><p class="wps-readmore__title">' . esc_html(WPS_READMORE_TITLE) . '</p><ul>' . $li . '</ul></div>';
}, 50);

add_action('wp_head', function () {
	if (!is_singular('post') || empty(wps_rm_map()[get_queried_object_id()])) return;
	echo '<style>.wps-readmore{margin:24px 0;padding:12px 16px;border-left:4px solid ' . esc_attr(WPS_READMORE_COLOR) . ';background:#f7f7f7}.wps-readmore__title{margin:0 0 6px;font-weight:bold}.wps-readmore ul{margin:0;padding-left:20px}.wps-readmore li{margin:4px 0}</style>';
});

// Какие из $targets уже имеют ссылку в тексте $content (относительную или с доменом сайта).
function wps_rm_linked($content, $targets) {
	$host = preg_quote(preg_replace('~^www\.~i', '', (string) wp_parse_url(home_url(), PHP_URL_HOST)), '~');
	$hit = [];
	foreach ($targets as $t) {
		$path = wp_parse_url(get_permalink($t), PHP_URL_PATH);
		if ($path && preg_match('~href=["\'](?:https?://(?:www\.)?' . $host . ')?' . preg_quote($path, '~') . '["\'#?]~i', $content)) $hit[] = (int) $t;
	}
	return $hit;
}

function wps_rm_targets() {
	$all = [];
	foreach (wps_rm_map() as $L) $all = array_merge($all, (array) $L);
	return array_values(array_unique(array_map('intval', $all)));
}

function wps_rm_remove($tids, $donor) {
	$m = wps_rm_map();
	$touched = [];
	foreach ($m as $s => $L) {
		$n = array_values(array_diff((array) $L, $tids));
		if (count($n) === count((array) $L)) continue;
		$touched[] = (int) $s;
		if ($n) $m[$s] = $n; else unset($m[$s]);
	}
	if (!$touched) return;
	update_option('wps_readmore', $m, true);
	$log = get_option('wps_readmore_log', []);
	if (!is_array($log)) $log = [];
	foreach ($tids as $t) $log[] = ['time' => current_time('mysql'), 'target' => (int) $t, 'donor' => (int) $donor, 'blocks' => $touched];
	update_option('wps_readmore_log', array_slice($log, -500), false);
	do_action('wps_readmore_changed', $touched);
}

// Сброс кэша плагина Super Page Cache (Cloudflare), если он установлен.
add_action('wps_readmore_changed', function ($touched) {
	$cc = isset($GLOBALS['sw_cloudflare_pagecache']) && is_object($GLOBALS['sw_cloudflare_pagecache']) && method_exists($GLOBALS['sw_cloudflare_pagecache'], 'get_objects')
		? ($GLOBALS['sw_cloudflare_pagecache']->get_objects()['cache_controller'] ?? null) : null;
	if ($cc && method_exists($cc, 'purge_urls')) $cc->purge_urls(array_map('get_permalink', $touched));
	elseif ($cc && method_exists($cc, 'purge_all')) $cc->purge_all();
});

// Ссылка появилась при сохранении записи.
add_action('save_post', function ($id, $post) {
	if (wp_is_post_revision($id) || $post->post_status !== 'publish' || !in_array($post->post_type, ['post', 'page'], true)) return;
	$targets = array_diff(wps_rm_targets(), [(int) $id]);
	if (!$targets) return;
	$hit = wps_rm_linked($post->post_content, $targets);
	if ($hit) wps_rm_remove($hit, $id);
}, 20, 2);

// Ежедневная сверка: ловит правки в обход save_post (импорт, прямые запросы в базу).
function wps_rm_full_check() {
	global $wpdb;
	$removed = [];
	foreach (wps_rm_targets() as $t) {
		$path = wp_parse_url(get_permalink($t), PHP_URL_PATH);
		if (!$path) continue;
		$rows = $wpdb->get_results($wpdb->prepare(
			"SELECT ID, post_content FROM {$wpdb->posts} WHERE post_status='publish' AND post_type IN ('post','page') AND ID<>%d AND post_content LIKE %s",
			$t, '%' . $wpdb->esc_like($path) . '%'));
		foreach ($rows as $r) {
			if (wps_rm_linked($r->post_content, [$t])) { wps_rm_remove([$t], $r->ID); $removed[$t] = (int) $r->ID; break; }
		}
	}
	return $removed;
}
add_action('wps_readmore_check', 'wps_rm_full_check');
add_action('init', function () {
	if (!wp_next_scheduled('wps_readmore_check')) wp_schedule_event(time() + HOUR_IN_SECONDS, 'daily', 'wps_readmore_check');
});
