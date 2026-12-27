<?php

declare(strict_types=1);

namespace Webmonks\LaraLogViewer\Http\Middleware;

use Closure;

/**
 * Keeps log pages out of caches, search engines, frames and referrers.
 */
class PrivatePage
{
    public function handle($request, Closure $next)
    {
        $response = $next($request);

        $response->headers->add([
            'Cache-Control'   => 'no-store, private',
            'X-Robots-Tag'    => 'noindex, nofollow',
            'X-Frame-Options' => 'DENY',
            'Referrer-Policy' => 'same-origin',
        ]);

        return $response;
    }
}
