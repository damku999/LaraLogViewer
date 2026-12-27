<?php

declare(strict_types=1);

namespace Webmonks\LaraLogViewer\Commands;

use Webmonks\LaraLogViewer\Utilities\Access;

class LinkCommand extends Command
{
    /** @var string */
    protected $signature = 'laravel-log-viewer:link {--minutes=15 : How long the link can be opened}';

    /** @var string */
    protected $description = 'Create a link that opens the log viewer once';

    public function handle(): int
    {
        if ( ! config('laravel-log-viewer.security.link-only')) {
            $this->error('Set WEBMONKS_LARAVEL_LOG_VIEWER_LINK_ONLY=true first. Without it the viewer does not ask for a link.');

            return 1;
        }

        $minutes = max(1, (int) $this->option('minutes'));

        $this->line(route('laravel-log-viewer::link', [Access::createToken($minutes)]));
        $this->info("Works once, within {$minutes} minutes.");

        return 0;
    }
}
