# Laravel Log Viewer

Browse, search and download your Laravel log files in the browser, with secrets hidden and access under your control.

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

## Why this package

The original supports one Laravel version per release and stopped at Laravel 11. We maintain many projects on different Laravel versions, so we needed one package that installs on all of them and is safe if someone forgets to protect it.

| | ARCANEDEV/LogViewer | This package |
|---|---|---|
| Laravel versions | One per release, up to 11 | 8 to 13 in one release |
| Page left without middleware | Open to everyone | Closed outside `local` until you protect it |
| Who can open it | Your own middleware | Your own middleware, a list of users, a master password and one-time links |
| Passwords, tokens and keys in logs | Shown as they are | Hidden on the pages and in downloads, and in the files if you turn it on |
| Search | One day at a time, message only | Also every day at once, including stack traces |
| Turn off deleting or downloading | No setting | One setting for each |
| Bootstrap 5 theme | Yes | No, Bootstrap 3 and 4 only |
| Community | Large, over 2,000 GitHub stars | Small |

If you use Laravel 11 or older and want the Bootstrap 5 theme, the original is a good choice.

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

```bash
composer require webmonks/laravel-log-viewer
```

### 2. Write one log file per day

The viewer reads files named `laravel-YYYY-MM-DD.log`.

```env
LOG_CHANNEL=daily
```

To show other files as well, publish the config file and list their names without `.log`:

```php
'files' => ['laravel', 'worker-*'],
```

The viewer reads whole files, so leave out a file that grows without a limit. `clear` deletes the listed files too, but `clear --days` leaves them alone.

### 3. Protect the page

Outside `local`, the viewer shows a 403 page until you set at least one rule. These two ask for a sign-in with a listed email address, and then for the password. See Usage for the other rules.

```env
WEBMONKS_LARAVEL_LOG_VIEWER_USERS=admin@example.com
WEBMONKS_LARAVEL_LOG_VIEWER_PASSWORD='your master password'
```

### 4. Open the viewer

```text
https://your-app.test/laravel-log-viewer
```

## Usage

<details>
<summary><strong>Choose who can open the logs</strong></summary>

Every rule you set must pass. Listed users sign in to your app first. Make sure users cannot change their email address without confirming it.

```env
# only these signed-in users
WEBMONKS_LARAVEL_LOG_VIEWER_USERS=admin@example.com,dev@example.com

# ask for a password again after this many minutes
WEBMONKS_LARAVEL_LOG_VIEWER_PASSWORD='your master password'
WEBMONKS_LARAVEL_LOG_VIEWER_MINUTES=30

# or use your own middleware
WEBMONKS_LARAVEL_LOG_VIEWER_MIDDLEWARE=web,auth,can:view-logs
```

</details>

<details>
<summary><strong>Store the password as a hash</strong></summary>

The command asks for a password and prints the line for your `.env` file. Keep the single quotes. Five wrong tries block an address for a minute, and a new password closes open sessions.

```bash
php artisan laravel-log-viewer:password
```

</details>

<details>
<summary><strong>Open the logs with a one-time link</strong></summary>

Set `WEBMONKS_LARAVEL_LOG_VIEWER_LINK_ONLY=true`, then create a link on the server. It works once. A preview in a chat or mail app does not use it up. The command line and the website must share a cache store, so do not use `array`.

```bash
php artisan laravel-log-viewer:link --minutes=15
```

</details>

<details>
<summary><strong>Hide secrets</strong></summary>

Pages and downloads hide passwords, tokens, cookies, API keys, private keys and card numbers. The first setting also hides them before the `single` and `daily` channels write a line, and the original value is then gone for good. Old log files do not change. To change the lists, publish the config and edit these two keys, but keep the other `mask` keys. Text without a clear name or format, such as "my password is blue", cannot be found.

```php
# .env
WEBMONKS_LARAVEL_LOG_VIEWER_MASK_FILES=true

// config/laravel-log-viewer.php
'mask' => [
    'keys'     => ['password', 'token', 'secret', 'aadhaar'],   // replaces the default list
    'patterns' => ['/[\w.+-]+@[\w-]+\.[\w.]+/'],                 // also hide email addresses
],
```

</details>

<details>
<summary><strong>Search every log file</strong></summary>

Open the log list and use **Search all logs**, or link to it. An entry must contain all your words, in its message or stack trace. It shows the newest 500 results.

```text
https://your-app.test/laravel-log-viewer/logs/search?query=payment+timeout
```

</details>

<details>
<summary><strong>Turn off deleting or downloading</strong></summary>

The button disappears and the route answers 403.

```env
WEBMONKS_LARAVEL_LOG_VIEWER_DELETE=false
WEBMONKS_LARAVEL_LOG_VIEWER_DOWNLOAD=false
```

</details>

<details>
<summary><strong>Artisan commands</strong></summary>

```bash
php artisan laravel-log-viewer:stats     # entries per level and day
php artisan laravel-log-viewer:link      # create a one-time link
php artisan laravel-log-viewer:password  # hash a password
php artisan laravel-log-viewer:check     # check that log files can be read
php artisan laravel-log-viewer:clear     # delete all log files
php artisan laravel-log-viewer:clear --days=30 --force   # delete files older than 30 days, without asking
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

- If you use `config:cache` or `route:cache`, run it again after you change these settings.
- The page loads Bootstrap, Font Awesome, jQuery, Chart.js and Google Fonts from public CDNs, so it needs internet access.
- More detail: [configuration](_docs/2.Configuration.md) and [FAQ](_docs/4.FAQ.md).

## Credits

Based on [LogViewer](https://github.com/ARCANEDEV/LogViewer) by ARCANEDEV (MIT). Most of the code is theirs. WebMonks maintains this version and added the points in the table above.

## About WebMonks Technologies

<a href="https://webmonks.in"><img src="docs/webmonks-technologies.png" alt="WebMonks Technologies" height="48"></a>

[WebMonks Technologies](https://webmonks.in) has built web apps, mobile apps and SaaS products since 2015, from Ahmedabad, India. Need help with a Laravel project? [Get in touch](https://webmonks.in) or email [info@webmonks.in](mailto:info@webmonks.in).

Our other Laravel packages: [Exception Email](https://github.com/damku999/excptionemail), [Exception Notifier](https://github.com/damku999/exception-notifier), [Laravel Odoo](https://github.com/damku999/laravelodoo), [Webmonks Support](https://github.com/damku999/support), [Laravel 2FA](https://github.com/webmonks-technologies/laravel-2fa), [Laravel API Modules](https://github.com/damku999/laravel-api-modules), [India Toolkit](https://github.com/webmonks-technologies/india-toolkit), [Laravel Document Numbers](https://github.com/webmonks-technologies/laravel-document-numbers), [Laravel Activity Log](https://github.com/webmonks-technologies/laravel-activitylog), [Laravel Encrypted API Logs](https://github.com/webmonks-technologies/laravel-encrypted-api-logs).

## License

MIT. See [LICENSE.md](LICENSE.md).
