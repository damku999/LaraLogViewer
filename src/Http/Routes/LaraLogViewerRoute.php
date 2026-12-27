<?php

declare (strict_types = 1);

namespace Webmonks\LaraLogViewer\Http\Routes;

use Webmonks\LaraLogViewer\Http\Controllers\AccessController;
use Webmonks\LaraLogViewer\Http\Controllers\LaraLogViewerController;
use Webmonks\LaraLogViewer\Http\Middleware\BlockWhenUnprotected;
use Webmonks\LaraLogViewer\Http\Middleware\CheckAccess;
use Webmonks\LaraLogViewer\Http\Middleware\PrivatePage;
use Webmonks\LaraLogViewer\Utilities\Access;
use Webmonks\Support\Routing\RouteRegistrar;

/**
 * Class     LaraLogViewerRoute
 *
 * @author   Darshan Baraiya <webmonks.in@gmail.com>
 */
class LaraLogViewerRoute extends RouteRegistrar
{
    /* -----------------------------------------------------------------
    |  Main Methods
    | -----------------------------------------------------------------
     */

    /**
     * Map all routes.
     */
    public function map(): void
    {
        $attributes = (array) config('laravel-log-viewer.route.attributes');
        $middleware = array_values(array_filter((array) ($attributes['middleware'] ?? [])));

        // The built-in rules need a session, and allowed users need a login.
        if (Access::users() && ! preg_grep('/^auth\b/', $middleware)) {
            array_unshift($middleware, 'auth');
        }

        if (Access::hasRules() && ! in_array('web', $middleware, true)) {
            array_unshift($middleware, 'web');
        }

        $attributes['middleware'] = array_merge([PrivatePage::class, BlockWhenUnprotected::class], $middleware);

        $this->group($attributes, function () {
            $this->name('laravel-log-viewer::')->group(function () {
                if (Access::hasRules()) {
                    $this->mapAccessRoutes();
                }

                $this->middleware(Access::hasRules() ? [CheckAccess::class] : [])->group(function () {
                    $this->get('/', [LaraLogViewerController::class, 'index'])
                        ->name('dashboard'); // laravel-log-viewer::dashboard

                    $this->mapLogsRoutes();
                });
            });
        });
    }

    /**
     * Map the password and one-time link pages.
     */
    private function mapAccessRoutes(): void
    {
        $this->get('unlock', [AccessController::class, 'showPassword'])
            ->name('unlock'); // laravel-log-viewer::unlock
        $this->post('unlock', [AccessController::class, 'checkPassword']);

        $this->get('link/{token}', [AccessController::class, 'showLink'])
            ->name('link'); // laravel-log-viewer::link
        $this->post('link/{token}', [AccessController::class, 'useLink']);
    }

    /**
     * Map the logs routes.
     */
    private function mapLogsRoutes(): void
    {
        $this->prefix('logs')->name('logs.')->group(function () {
            $this->get('/', [LaraLogViewerController::class, 'listLogs'])
                ->name('list'); // laravel-log-viewer::logs.list

            $this->delete('delete', [LaraLogViewerController::class, 'delete'])
                ->name('delete'); // laravel-log-viewer::logs.delete

            // Must stay above the {date} routes.
            $this->get('search', [LaraLogViewerController::class, 'searchAll'])
                 ->name('search-all'); // laravel-log-viewer::logs.search-all

            $this->prefix('{date}')->group(function () {
                $this->get('/', [LaraLogViewerController::class, 'show'])
                    ->name('show'); // laravel-log-viewer::logs.show

                $this->get('download', [LaraLogViewerController::class, 'download'])
                    ->name('download'); // laravel-log-viewer::logs.download

                $this->get('{level}', [LaraLogViewerController::class, 'showByLevel'])
                    ->name('filter'); // laravel-log-viewer::logs.filter

                $this->get('{level}/search', [LaraLogViewerController::class, 'search'])
                    ->name('search'); // laravel-log-viewer::logs.search
            });
        });
    }
}
