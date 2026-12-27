<?php

declare(strict_types=1);

namespace Webmonks\LaraLogViewer\Http\Middleware;

use Closure;

/**
 * Logs often hold private data, so outside local development the viewer
 * stays closed until the project sets its own route middleware.
 */
class BlockWhenUnprotected
{
    public function handle($request, Closure $next)
    {
        $middleware = array_filter((array) config('laravel-log-viewer.route.attributes.middleware'));

        abort_if(
            ! $middleware && ! app()->environment('local'),
            403,
            'Set WEBMONKS_LARAVEL_LOG_VIEWER_MIDDLEWARE to open the log viewer.'
        );

        return $next($request);
    }
}
