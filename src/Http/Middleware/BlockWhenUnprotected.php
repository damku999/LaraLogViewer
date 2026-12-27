<?php

declare(strict_types=1);

namespace Webmonks\LaraLogViewer\Http\Middleware;

use Closure;
use Webmonks\LaraLogViewer\Utilities\Access;

/**
 * Logs often hold private data, so outside local development the viewer
 * stays closed until the project sets a password, allowed users, one-time
 * links or its own route middleware.
 */
class BlockWhenUnprotected
{
    public function handle($request, Closure $next)
    {
        $middleware = array_filter((array) config('laravel-log-viewer.route.attributes.middleware'));

        abort_if(
            ! $middleware && ! Access::hasRules() && ! app()->environment('local'),
            403,
            'Set a password, allowed users or route middleware to open the log viewer.'
        );

        return $next($request);
    }
}
