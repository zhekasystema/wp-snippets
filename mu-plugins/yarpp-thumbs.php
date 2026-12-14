<?php
/**
 * Plugin Name: YARPP 16:9 thumbnails
 * Description: Похожие записи YARPP (вид «миниатюры»): картинки 16:9 (нарезка 285×160 и 570×320), на ПК две карточки на ширину колонки, на телефоне одна в строке.
 * Version: 1.0.0
 * Author: Евгений Федь
 * Author URI: https://github.com/zhekasystema
 * Plugin URI: https://github.com/zhekasystema/wp-snippets
 * License: GPL-2.0-or-later
 *
 * После установки: в настройках YARPP выберите размер миниатюр «wps-related» (опция yarpp → thumbnail_size_display)
 * и пересоздайте миниатюры (например, wp media regenerate --only-missing).
 * Ширина карточки на ПК для sizes — константа WPS_YARPP_CARD_WIDTH (по умолчанию 370 px, колонка ~750 px).
 * Откат: удалить файл и вернуть размер миниатюр medium в настройках YARPP.
 */
defined( 'ABSPATH' ) || exit;

defined( 'WPS_YARPP_CARD_WIDTH' ) || define( 'WPS_YARPP_CARD_WIDTH', 370 );

add_action( 'after_setup_theme', function () {
	add_image_size( 'wps-related', 285, 160, true );
	add_image_size( 'wps-related-2x', 570, 320, true );
} );

add_action( 'wp_enqueue_scripts', function () {
	if ( ! wp_style_is( 'yarpp-thumbnails', 'registered' ) ) {
		return;
	}
	// ПК: 2 карточки на ширину колонки с промежутком 14 px; ≤640 px — одна карточка в строке.
	$css = '.yarpp-thumbnails-horizontal{display:flex;flex-wrap:wrap;gap:14px}'
		. '.yarpp-thumbnails-horizontal .yarpp-thumbnail{box-sizing:border-box;width:calc(50% - 7px);height:auto;margin:0}'
		. '.yarpp-thumbnails-horizontal .yarpp-thumbnail picture{display:block}'
		. '.yarpp-thumbnails-horizontal .yarpp-thumbnail img{display:block;width:100%;height:auto;aspect-ratio:285/160;margin:0;object-fit:cover}'
		. '.yarpp-thumbnails-horizontal .yarpp-thumbnail-title{display:-webkit-box;-webkit-box-orient:vertical;-webkit-line-clamp:3;max-height:none;width:auto;margin:8px 10px 10px}'
		. '@media (max-width:640px){'
		. '.yarpp-thumbnails-horizontal .yarpp-thumbnail{width:100%}'
		. '}';
	wp_add_inline_style( 'yarpp-thumbnails', $css );
}, 100 );

// Карточка шире 285 px — браузеру нужен верный sizes, иначе он возьмёт 285w и картинка будет мутной.
add_filter( 'wp_get_attachment_image_attributes', function ( $attr, $attachment, $size ) {
	if ( 'wps-related' === $size ) {
		$attr['sizes'] = '(max-width: 640px) 100vw, ' . (int) WPS_YARPP_CARD_WIDTH . 'px';
	}
	return $attr;
}, 10, 3 );
