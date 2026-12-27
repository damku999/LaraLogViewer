<?php

declare(strict_types=1);

namespace Webmonks\LaraLogViewer;

use Webmonks\Support\Providers\PackageServiceProvider;

/**
 * Class     LaraLogViewerServiceProvider
 *
 * @author   Darshan Baraiya <webmonks.in@gmail.com>
 */
class LaraLogViewerServiceProvider extends PackageServiceProvider
{
    /* -----------------------------------------------------------------
     |  Properties
     | -----------------------------------------------------------------
     */

    /**
     * Package name.
     *
     * @var string
     */
    protected $package = 'laravel-log-viewer';

    /* -----------------------------------------------------------------
     |  Main Methods
     | -----------------------------------------------------------------
     */

    /**
     * Register the service provider.
     */
    public function register(): void
    {
        parent::register();

        $this->registerConfig();

        $this->registerProvider(Providers\RouteServiceProvider::class);

        $this->registerCommands([
            Commands\PublishCommand::class,
            Commands\StatsCommand::class,
            Commands\CheckCommand::class,
            Commands\ClearCommand::class,
            Commands\LinkCommand::class,
            Commands\PasswordCommand::class,
        ]);
    }

    /**
     * Hide secrets in everything the file channels write.
     */
    private function maskLogFiles(): void
    {
        $config = $this->app['config'];

        if ( ! $config->get('laravel-log-viewer.mask.when-writing')) {
            return;
        }

        foreach ((array) $config->get('logging.channels') as $name => $channel) {
            if (in_array($channel['driver'] ?? null, ['single', 'daily'], true)) {
                $tap = (array) ($channel['tap'] ?? []);

                if ( ! in_array(Logging\MaskSecrets::class, $tap, true)) {
                    $config->set("logging.channels.{$name}.tap", array_merge($tap, [Logging\MaskSecrets::class]));
                }
            }
        }
    }

    /**
     * Boot the service provider.
     */
    public function boot(): void
    {
        $this->maskLogFiles();
        $this->loadTranslations();
        $this->loadViews();

        if ($this->app->runningInConsole()) {
            $this->publishConfig();
            $this->publishTranslations();
            $this->publishViews();
        }
    }
}
