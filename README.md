<div align="center">

# WP Snippets

**Небольшие универсальные mu-плагины для WordPress: по одному файлу на задачу, без настроек в админке.**<br>
**Small, general-purpose WordPress must-use plugins: one file per task, no admin UI.**

![WordPress 6.0+](https://img.shields.io/badge/WordPress-6.0%2B-21759b?logo=wordpress)
![PHP 7.4+](https://img.shields.io/badge/PHP-7.4%2B-777bb4?logo=php)
![mu-plugins](https://img.shields.io/badge/type-mu--plugins-blue)
![License: GPL-2.0-or-later](https://img.shields.io/badge/license-GPL--2.0--or--later-lightgrey)

[Русский](#русский) · [English](#english)

</div>

---

## Русский

Каждый файл в папке [`mu-plugins/`](mu-plugins) — самостоятельный плагин. Берите только нужные.

### Установка

1. Скопируйте нужный файл в `wp-content/mu-plugins/` (создайте папку, если её нет).
2. Всё: mu-плагины включаются сами и видны в «Плагины → Обязательные».
3. Отключить — удалить файл.

Настройки задаются константами в `wp-config.php` или фильтрами в теме. Подробности — в шапке каждого файла.

### Что внутри

| Файл | Что делает | Настройка |
|---|---|---|
| [`gone-410.php`](mu-plugins/gone-410.php) | Код **410 Gone** для удалённых адресов: поисковики убирают их из индекса быстрее, чем при 404. Удобно, когда плагин переадресаций отдаёт 404 вместо 410 | `WPS_GONE_PATHS` или фильтр `wps_gone_paths` |
| [`readmore-orphans.php`](mu-plugins/readmore-orphans.php) | Блок **«Читать далее»** со ссылками на статьи без входящих ссылок. Когда на статью появляется ссылка из текста другой записи, она сама убирается из блоков (при сохранении и ежедневной сверкой) | Карта в опции `wps_readmore` (через WP-CLI), `WPS_READMORE_TITLE`, `WPS_READMORE_COLOR`, хук `wps_readmore_changed` |
| [`yarpp-thumbs.php`](mu-plugins/yarpp-thumbs.php) | Похожие записи **YARPP**: миниатюры 16:9, на ПК две карточки в ряд, на телефоне одна | Размер `wps-related` в настройках YARPP, `WPS_YARPP_CARD_WIDTH` |
| [`yoast-reindex-on-publish.php`](mu-plugins/yoast-reindex-on-publish.php) | Пересоздаёт данные **Yoast SEO** для записи, вышедшей по расписанию, чтобы canonical и og:url не остались вида `?p=ID` | Хук `wps_yoast_reindexed` |
| [`login-limit.php`](mu-plugins/login-limit.php) | **Ограничение входа:** после 5 ошибок с одного IP за 15 минут — пауза 15 минут. Форма входа и XML-RPC | `WPS_LL_MAX`, `WPS_LL_TIME`, файл `wp-content/login-limit.off` |
| [`attachment-redirect.php`](mu-plugins/attachment-redirect.php) | **Страницы вложений** → 301 на запись, к которой прикреплён файл, или на сам файл | — |
| [`lazy-content.php`](mu-plugins/lazy-content.php) | **Отложенная загрузка** всех картинок и iframe в тексте записи, кроме первой картинки, если у записи нет главного изображения | — |
| [`clean-params.php`](mu-plugins/clean-params.php) | **Очистка адресов:** 301 на адрес без query-строки, если в ней есть неизвестные параметры (спам вида `/?ID=…`) | Фильтр `wps_clean_params_allowed` |
| [`hide-users.php`](mu-plugins/hide-users.php) | **Скрывает логины:** закрывает для посторонних REST `/wp/v2/users`, `?author=N` и карту сайта пользователей. Заодно убирает форматы записей из карты сайта | `WPS_SITEMAP_KEEP_POST_FORMAT` |
| [`disable-comments.php`](mu-plugins/disable-comments.php) | **Отключает комментарии** полностью: форма, прямые POST и XML-RPC | — |
| [`legacy-shortcodes.php`](mu-plugins/legacy-shortcodes.php) | **Заглушки шорткодов** удалённых плагинов (WPBakery, Penci, BBSpoiler…): в статьях не печатаются `[vc_row]` и подобное | Фильтры `wps_legacy_shortcodes_wrap`, `wps_legacy_shortcodes_empty` |
| [`zen-feed-fixes.php`](mu-plugins/zen-feed-fixes.php) | **Лента Дзена** (плагин Zen Feed): абсолютные адреса картинок, верный guid, по желанию — галочка «Отправить в Дзен» | `WPS_ZEN_OPT_IN`, `WPS_ZEN_EXCLUDE_META` |
| [`joomla-legacy-urls.php`](mu-plugins/joomla-legacy-urls.php) | **После переезда с Joomla:** старые адреса статей → 301, прочие `?option=com_…` → 410, старый поиск → поиск WP | `WPS_JOOMLA_ID_META`, `WPS_JOOMLA_SEARCH_PATH`, фильтр `wps_joomla_keep_options` |

### Важно

- **login-limit.php** берёт IP из `REMOTE_ADDR`. За прокси или CDN это адрес прокси, общий для всех посетителей, и после пяти ошибок вход закроется всем. Сначала настройте веб-сервер, чтобы `REMOTE_ADDR` был адресом посетителя.
- **clean-params.php** перенаправляет всё, чего нет в списке разрешённых. Перед включением добавьте параметры своих плагинов: WooCommerce (`add-to-cart`, `orderby`, `filter_*`…), формы, мультиязычность (`lang`). Иначе их адреса перестанут работать.
- **yarpp-thumbs.php** добавляет новые размеры картинок: после установки пересоздайте миниатюры (`wp media regenerate --only-missing`).
- После включения сниппетов, влияющих на вывод, сбросьте кэш страниц.

### Лицензия

[GPL-2.0-or-later](LICENSE) © 2026 Евгений Федь

---

## English

Each file in [`mu-plugins/`](mu-plugins) is a standalone must-use plugin. Copy the ones you need into `wp-content/mu-plugins/`; delete a file to disable it. Configuration is done with constants in `wp-config.php` or filters; see each file's header. Front-end messages are in Russian.

| File | What it does |
|---|---|
| `gone-410.php` | Returns **410 Gone** for listed URLs (`WPS_GONE_PATHS` or `wps_gone_paths` filter) |
| `readmore-orphans.php` | **"Read more"** box linking to orphan posts; a target is removed automatically once another post links to it (on save and by a daily check). Map in the `wps_readmore` option |
| `yarpp-thumbs.php` | 16:9 **YARPP** thumbnails, two cards per row on desktop, one on mobile |
| `yoast-reindex-on-publish.php` | Rebuilds the **Yoast SEO** indexable when a scheduled post goes live, so canonical/og:url are not left as `?p=ID` |
| `login-limit.php` | **Login throttling:** 5 failures per IP in 15 minutes → 15-minute lockout (login form and XML-RPC). Uses `REMOTE_ADDR`; behind a proxy/CDN configure real IP first |
| `attachment-redirect.php` | **Attachment pages** → 301 to the parent post or the file itself |
| `lazy-content.php` | **Lazy-loads** all images and iframes in post content, except the first image when there is no featured image |
| `clean-params.php` | **Strips unknown query parameters** with a 301 (spam like `/?ID=…`). Extend the allow-list via `wps_clean_params_allowed` before enabling on WooCommerce or multilingual sites |
| `hide-users.php` | **Hides user logins** from REST `/wp/v2/users`, `?author=N` and the users sitemap; also drops post formats from the sitemap |
| `disable-comments.php` | **Disables comments** completely: form, direct POSTs and XML-RPC |
| `legacy-shortcodes.php` | **Stubs for shortcodes** of removed plugins (WPBakery, Penci, BBSpoiler…), extendable via filters |
| `zen-feed-fixes.php` | **Yandex Zen feed** (Zen Feed plugin): absolute image URLs, proper guid, optional opt-in checkbox |
| `joomla-legacy-urls.php` | **After a Joomla migration:** old article URLs → 301, other `?option=com_…` → 410, old search → WP search |

### License

[GPL-2.0-or-later](LICENSE) © 2026 Евгений Федь
