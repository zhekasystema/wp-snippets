<?php
/**
 * Plugin Name: Login limit
 * Description: После 5 неудачных входов с одного IP за 15 минут — пауза 15 минут. Действует на форму входа и XML-RPC. Без таблиц, на transient.
 * Version: 1.0.0
 * Author: Евгений Федь
 * Author URI: https://github.com/zhekasystema
 * Plugin URI: https://github.com/zhekasystema/wp-snippets
 * License: GPL-2.0-or-later
 *
 * Настройка в wp-config.php: WPS_LL_MAX (попыток, по умолчанию 5), WPS_LL_TIME (секунд окна и паузы, 900).
 * Выключить без правки кода: создать файл wp-content/login-limit.off.
 * ВАЖНО: IP берётся из REMOTE_ADDR. За прокси или CDN (Cloudflare и т. п.) это адрес прокси, общий для всех,
 * и после 5 ошибок вход закроется всем. В таком случае настройте веб-сервер так, чтобы REMOTE_ADDR был адресом
 * посетителя (real_ip / mod_remoteip). X-Forwarded-For намеренно не используется: его легко подделать. PHP 7.1+.
 */
defined('ABSPATH') || exit;

defined('WPS_LL_MAX') || define('WPS_LL_MAX', 5);
defined('WPS_LL_TIME') || define('WPS_LL_TIME', 900);

function wps_ll_key() {
	$ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
	if ($ip === '' || file_exists(WP_CONTENT_DIR . '/login-limit.off')) return '';
	return 'wps_ll_' . md5($ip);
}

function wps_ll_state($key) {
	$s = get_transient($key);
	return (is_array($s) && $s['until'] > time()) ? $s : array('n' => 0, 'until' => time() + WPS_LL_TIME);
}

// После всех штатных проверок: во время паузы отказ даже с верным паролем.
add_filter('authenticate', function ($user, $username) {
	$key = wps_ll_key();
	if ($key === '' || $username === '' || $username === null) return $user;
	$s = wps_ll_state($key);
	if ($s['n'] < WPS_LL_MAX) return $user;
	$min = max(1, (int) ceil(($s['until'] - time()) / 60));
	return new WP_Error('wps_login_locked', 'Слишком много неудачных попыток входа. Подождите ' . $min . ' мин. и попробуйте снова.');
}, 1000, 2);

add_action('wp_login_failed', function ($username, $error = null) {
	$key = wps_ll_key();
	if ($key === '') return;
	$s = wps_ll_state($key);
	if ($s['n'] >= WPS_LL_MAX) return; // пока пауза идёт, не продлеваем
	$s['n']++;
	if ($s['n'] >= WPS_LL_MAX) $s['until'] = time() + WPS_LL_TIME;
	set_transient($key, $s, max(1, $s['until'] - time()));
}, 10, 2);

add_action('wp_login', function () {
	$key = wps_ll_key();
	if ($key !== '') delete_transient($key);
});
