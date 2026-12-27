<?php

declare(strict_types=1);

namespace Webmonks\LaraLogViewer\Http\Middleware;

use Closure;
use Webmonks\LaraLogViewer\Utilities\Access;

/**
 * Every rule that is set must pass: allowed users, one-time link, password.
 */
class CheckAccess
{
    public function handle($request, Closure $next)
    {
        abort_unless(Access::allowsUser($request->user()), 403);

        if (config('laravel-log-viewer.security.link-only') && ! Access::isOpen($request, 'link')) {
            return response()->view('laravel-log-viewer::access', ['mode' => 'blocked'], 403);
        }

        if (config('laravel-log-viewer.security.password') && ! Access::isOpen($request, 'password')) {
            abort_if($request->expectsJson() || ! $request->isMethod('GET'), 403);

            return redirect()->guest(route('laravel-log-viewer::unlock'));
        }

        return $next($request);
    }
}
