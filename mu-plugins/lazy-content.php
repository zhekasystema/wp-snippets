<?php
/**
 * Plugin Name: Lazy content images
 * Description: Картинки и iframe в тексте записи грузятся отложенно (loading="lazy"). WordPress с версии 6.4 оставляет первые три картинки без отложенной загрузки; здесь отложены все, кроме первой, если у записи нет главной картинки (тогда первая может оказаться на первом экране).
 * Version: 1.0.0
 * Author: Евгений Федь
 * Author URI: https://github.com/zhekasystema
 * Plugin URI: https://github.com/zhekasystema/wp-snippets
 * License: GPL-2.0-or-later
 */
defined('ABSPATH') || exit;

add_filter('the_content', function ($html) {
	if (is_admin() || !is_singular('post') || get_the_ID() !== get_queried_object_id() || strpos($html, '<img') === false && strpos($html, '<iframe') === false) {
		return $html;
	}
	$skip_first = !has_post_thumbnail();
	$n = 0;
	$html = preg_replace_callback('/<img\b[^>]*>/i', function ($m) use (&$n, $skip_first) {
		$n++;
		$tag = $m[0];
		if (preg_match('/\sloading\s*=/i', $tag)) return $tag;
		if ($skip_first && $n === 1) return $tag;
		return preg_replace('/<img\b/i', '<img loading="lazy"', $tag, 1);
	}, $html);
	$html = preg_replace_callback('/<iframe\b[^>]*>/i', function ($m) {
		return preg_match('/\sloading\s*=/i', $m[0]) ? $m[0] : preg_replace('/<iframe\b/i', '<iframe loading="lazy"', $m[0], 1);
	}, $html);
	return $html;
}, 99);
