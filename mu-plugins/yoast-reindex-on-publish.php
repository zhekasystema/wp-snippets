<?php
/**
 * Plugin Name: Yoast reindex on scheduled publish
 * Description: Когда запись выходит по расписанию (future → publish), пересоздаёт её индексируемую запись Yoast SEO. Иначе canonical и og:url могут остаться вида ?p=ID. Заодно сбрасывает кэш страницы в Super Page Cache, если он есть.
 * Version: 1.0.0
 * Author: Евгений Федь
 * Author URI: https://github.com/zhekasystema
 * Plugin URI: https://github.com/zhekasystema/wp-snippets
 * License: GPL-2.0-or-later
 *
 * Хук wps_yoast_reindexed ($post_id) — для сброса других кэшей.
 */
defined('ABSPATH') || exit;

add_action('transition_post_status', function ($new, $old, $post) {
	if ($new !== 'publish' || $old === 'publish' || $post->post_type !== 'post' || !function_exists('YoastSEO')) {
		return;
	}
	global $wpdb;
	$wpdb->delete($wpdb->prefix . 'yoast_indexable', ['object_type' => 'post', 'object_id' => $post->ID]);
	YoastSEO()->classes->get('Yoast\WP\SEO\Repositories\Indexable_Repository')->find_by_id_and_type($post->ID, 'post');

	global $sw_cloudflare_pagecache;
	if (is_object($sw_cloudflare_pagecache) && method_exists($sw_cloudflare_pagecache, 'get_objects')) {
		$o = $sw_cloudflare_pagecache->get_objects();
		if (!empty($o['cache_controller'])) {
			$err = '';
			$o['cache_controller']->purge_urls([get_permalink($post->ID)], $err);
		}
	}
	do_action('wps_yoast_reindexed', $post->ID);
}, 999, 3);
