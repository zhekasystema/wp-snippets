<?php
/**
 * Plugin Name: Disable comments
 * Description: Полностью отключает комментарии и пинги: форма не выводится, прямые POST на wp-comments-post.php и методы XML-RPC для комментариев отклоняются. Старые комментарии в базе не удаляются. PHP 7.1+.
 * Version: 1.0.0
 * Author: Евгений Федь
 * Author URI: https://github.com/zhekasystema
 * Plugin URI: https://github.com/zhekasystema/wp-snippets
 * License: GPL-2.0-or-later
 */
defined('ABSPATH') || exit;

add_filter('comments_open', '__return_false', 99);
add_filter('pings_open', '__return_false', 99);

add_action('pre_comment_on_post', function () {
	wp_die('Комментарии отключены.', 'Комментарии отключены', array('response' => 403));
}, 0);

add_filter('xmlrpc_methods', function ($methods) {
	foreach (array('wp.newComment', 'wp.getComments', 'wp.getComment', 'wp.editComment', 'wp.deleteComment', 'pingback.ping', 'pingback.extensions.getPingbacks') as $m) {
		unset($methods[$m]);
	}
	return $methods;
});
