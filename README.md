# Laravel Log Viewer

Browse, filter, search, download and delete your Laravel log files from the browser.

[![Version](https://img.shields.io/packagist/v/webmonks/laravel-log-viewer.svg?style=flat-square)](https://packagist.org/packages/webmonks/laravel-log-viewer)
[![Downloads](https://img.shields.io/packagist/dt/webmonks/laravel-log-viewer.svg?style=flat-square)](https://packagist.org/packages/webmonks/laravel-log-viewer)
[![Stars](https://img.shields.io/github/stars/damku999/LaraLogViewer?style=flat-square&label=stars)](https://github.com/damku999/LaraLogViewer)
![Laravel](https://img.shields.io/badge/Laravel-8%20to%2013-ff2d20?style=flat-square)
![PHP](https://img.shields.io/badge/PHP-%5E7.3%7C%5E8.0-777bb4?style=flat-square)

**[Open the interactive guide](https://damku999.github.io/LaraLogViewer/)** to pick your Laravel version and copy the matching steps.

![Dashboard](docs/dashboard.png)

<details>
<summary>More screenshots</summary>

![Log files by day](docs/logs.png)

![Entries filtered by level](docs/entries.png)

</details>

## Versions

| Laravel | PHP that Laravel supports | This package |
|---|---|---|
| 13 | 8.3 to 8.5 | Tested on PHP 8.5 |
| 12 | 8.2 to 8.5 | Tested on PHP 8.4 |
| 11 | 8.2 to 8.4 | Tested on PHP 8.2 |
| 10 | 8.1 to 8.3 | Tested on PHP 8.1 |
| 9 | 8.0 to 8.2 | Tested on PHP 8.0 |
| 8 | 7.3 to 8.1 | Tested on PHP 7.4 |

Package PHP requirement: `^7.3|^8.0`. The full test suite passes on every version marked as tested.

## Setup

### 1. Install

There is no tagged release yet, so ask for `dev-main`. Laravel 9 and newer also need `webmonks/support` 1.1 or newer.

```bash
composer require webmonks/laravel-log-viewer:dev-main
```

### 2. Write one log file per day

The viewer reads files named `laravel-YYYY-MM-DD.log`.

```env
LOG_CHANNEL=daily
```

### 3. Protect the page

Outside `local`, the viewer shows a 403 page until this is set. `auth` lets in every signed-in user, so add your own admin middleware if you need one.

```env
WEBMONKS_LARAVEL_LOG_VIEWER_MIDDLEWARE=web,auth
```

### 4. Open the viewer

```text
https://your-app.test/laravel-log-viewer
```

## Usage

<details>
<summary><strong>Artisan commands</strong></summary>

```bash
php artisan laravel-log-viewer:stats     # entries per level and day
php artisan laravel-log-viewer:check     # check that log files can be read
php artisan laravel-log-viewer:clear     # delete all log files
php artisan laravel-log-viewer:publish   # publish config and translations
```

</details>

<details>
<summary><strong>Change the URL, theme or page size</strong></summary>

Publish the config first, then edit the matching keys.

```php
// config/laravel-log-viewer.php
'theme'    => 'bootstrap-4',          // or 'bootstrap-3'
'per-page' => 30,
'route'    => ['attributes' => ['prefix' => 'admin/logs']],
```

</details>

## Good to know

- The page loads Bootstrap, Font Awesome, jQuery, Chart.js and Google Fonts from public CDNs, so it needs internet access.
- More detail: [configuration](_docs/2.Configuration.md) and [FAQ](_docs/4.FAQ.md).

## About WebMonks Technologies

<a href="https://webmonks.in"><img src="docs/webmonks-technologies.png" alt="WebMonks Technologies" height="48"></a>

[WebMonks Technologies](https://webmonks.in) has built web apps, mobile apps and SaaS products since 2012, from Ahmedabad, India. Need help with a Laravel project? [Get in touch](https://webmonks.in) or email [info@webmonks.in](mailto:info@webmonks.in).

Our other Laravel packages: [Exception Email](https://github.com/damku999/excptionemail), [Exception Notifier](https://github.com/damku999/exception-notifier), [Laravel Odoo](https://github.com/damku999/laravelodoo), [Webmonks Support](https://github.com/damku999/support), [Laravel 2FA](https://github.com/webmonks-technologies/laravel-2fa), [Laravel API Modules](https://github.com/damku999/laravel-api-modules).

## License

MIT. See [LICENSE.md](LICENSE.md).
