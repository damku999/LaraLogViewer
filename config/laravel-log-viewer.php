<?php

use Webmonks\LaraLogViewer\Contracts\Utilities\Filesystem;

return [

    /* -----------------------------------------------------------------
     |  Log files storage path
     | -----------------------------------------------------------------
     */

    'storage-path'  => storage_path('logs'),

    /* -----------------------------------------------------------------
     |  Log files pattern
     | -----------------------------------------------------------------
     */

    'pattern'       => [
        'prefix'    => Filesystem::PATTERN_PREFIX,    // 'laravel-'
        'date'      => Filesystem::PATTERN_DATE,      // '[0-9][0-9][0-9][0-9]-[0-9][0-9]-[0-9][0-9]'
        'extension' => Filesystem::PATTERN_EXTENSION, // '.log'
    ],

    // Other files to show, by name without extension. "*" matches anything: ['laravel', 'worker-*'].
    // The viewer reads whole files, so leave out files that grow without a limit.
    'files'         => [],

    /* -----------------------------------------------------------------
     |  Locale
     | -----------------------------------------------------------------
     |  Supported locales :
     |    'auto', 'ar', 'bg', 'de', 'en', 'es', 'et', 'fa', 'fr', 'hu', 'hy', 'id', 'it', 'ja', 'ko', 'nl',
     |    'pl', 'pt-BR', 'ro', 'ru', 'sv', 'th', 'tr', 'zh-TW', 'zh'
     */

    'locale'        => 'auto',

    /* -----------------------------------------------------------------
     |  Theme
     | -----------------------------------------------------------------
     |  Supported themes :
     |    'bootstrap-3', 'bootstrap-4'
     |  Make your own theme by adding a folder to the views directory and specifying it here.
     */

    'theme'         => 'bootstrap-4',

    /* -----------------------------------------------------------------
     |  Route settings
     | -----------------------------------------------------------------
     */

    'route'         => [
        'enabled'    => true,

        'attributes' => [
            'prefix'     => 'laravel-log-viewer',

            'middleware' => env('WEBMONKS_LARAVEL_LOG_VIEWER_MIDDLEWARE') ? explode(',', env('WEBMONKS_LARAVEL_LOG_VIEWER_MIDDLEWARE')) : null,
        ],
    ],

    /* -----------------------------------------------------------------
     |  Security
     | -----------------------------------------------------------------
     |  Every rule you set must pass.
     */

    'security'      => [
        // Email addresses that may see the logs. They must sign in to your app.
        'users'     => env('WEBMONKS_LARAVEL_LOG_VIEWER_USERS'),

        // Ask for this password. Plain, or a hash from: php artisan laravel-log-viewer:password
        'password'  => env('WEBMONKS_LARAVEL_LOG_VIEWER_PASSWORD'),

        // Open only with a one-time link from: php artisan laravel-log-viewer:link
        'link-only' => env('WEBMONKS_LARAVEL_LOG_VIEWER_LINK_ONLY', false),

        // How long the password or link keeps the viewer open.
        'minutes'   => env('WEBMONKS_LARAVEL_LOG_VIEWER_MINUTES', 30),
    ],

    /* -----------------------------------------------------------------
     |  Hide secrets
     | -----------------------------------------------------------------
     |  Private keys, bearer tokens, JWTs, common API keys, passwords in URLs
     |  and card numbers are always included.
     */

    'mask'          => [
        // On the pages and in downloads. The log file itself does not change.
        'when-reading' => env('WEBMONKS_LARAVEL_LOG_VIEWER_MASK', true),

        // Before a line is saved by the "single" and "daily" channels. The value is gone for good.
        'when-writing' => env('WEBMONKS_LARAVEL_LOG_VIEWER_MASK_FILES', false),

        // Hide the value that follows a name ending in one of these.
        'keys'         => [
            'password', 'password_confirmation', 'passwd', 'pwd', 'passphrase', 'secret', 'token',
            'api_key', 'api-key', 'apikey', 'app_key', 'access_key', 'private_key', 'encryption_key',
            'authorization', 'cookie', 'card_number', 'cvv', 'cvc', 'otp',
        ],

        // Your own regular expressions. The whole match is hidden.
        'patterns'     => [
            // '/[\w.+-]+@[\w-]+\.[\w.]+/', // email addresses
        ],
    ],

    /* -----------------------------------------------------------------
     |  Log entries per page
     | -----------------------------------------------------------------
     |  This defines how many logs & entries are displayed per page.
     */

    'per-page'      => 30,

    /* -----------------------------------------------------------------
     |  Allowed actions
     | -----------------------------------------------------------------
     |  Set one to false to hide its button and block its route.
     */

    'allow'         => [
        'download' => env('WEBMONKS_LARAVEL_LOG_VIEWER_DOWNLOAD', true),
        'delete'   => env('WEBMONKS_LARAVEL_LOG_VIEWER_DELETE', true),
    ],

    /* -----------------------------------------------------------------
     |  Download settings
     | -----------------------------------------------------------------
     */

    'download'      => [
        'prefix'    => 'laravel-',

        'extension' => 'log',
    ],

    /* -----------------------------------------------------------------
     |  Menu settings
     | -----------------------------------------------------------------
     */

    'menu'  => [
        'filter-route'  => 'laravel-log-viewer::logs.filter',

        'icons-enabled' => true,
    ],

    /* -----------------------------------------------------------------
     |  Icons
     | -----------------------------------------------------------------
     */

    'icons' =>  [
        /**
         * Font awesome >= 4.3
         * http://fontawesome.io/icons/
         */
        'all'       => 'fa fa-fw fa-list',                 // http://fontawesome.io/icon/list/
        'emergency' => 'fa fa-fw fa-bug',                  // http://fontawesome.io/icon/bug/
        'alert'     => 'fa fa-fw fa-bullhorn',             // http://fontawesome.io/icon/bullhorn/
        'critical'  => 'fa fa-fw fa-heartbeat',            // http://fontawesome.io/icon/heartbeat/
        'error'     => 'fa fa-fw fa-times-circle',         // http://fontawesome.io/icon/times-circle/
        'warning'   => 'fa fa-fw fa-exclamation-triangle', // http://fontawesome.io/icon/exclamation-triangle/
        'notice'    => 'fa fa-fw fa-exclamation-circle',   // http://fontawesome.io/icon/exclamation-circle/
        'info'      => 'fa fa-fw fa-info-circle',          // http://fontawesome.io/icon/info-circle/
        'debug'     => 'fa fa-fw fa-life-ring',            // http://fontawesome.io/icon/life-ring/
    ],

    /* -----------------------------------------------------------------
     |  Colors
     | -----------------------------------------------------------------
     */

    'colors' =>  [
        'levels'    => [
            'empty'     => '#D1D1D1',
            'all'       => '#8A8A8A',
            'emergency' => '#B71C1C',
            'alert'     => '#D32F2F',
            'critical'  => '#F44336',
            'error'     => '#FF5722',
            'warning'   => '#FF9100',
            'notice'    => '#4CAF50',
            'info'      => '#1976D2',
            'debug'     => '#90CAF9',
        ],
    ],

    /* -----------------------------------------------------------------
     |  Strings to highlight in stack trace
     | -----------------------------------------------------------------
     */

    'highlight' => [
        '^#\d+',
        '^Stack trace:',
    ],

];
