<?php

declare(strict_types=1);

namespace Webmonks\LaraLogViewer\Tests\Commands;

use Webmonks\LaraLogViewer\Tests\TestCase;

/**
 * Class     PublishCommandTest
 *
 * @author   ARCANEDEV <webmonks.in@gmail.com>
 */
class PublishCommandTest extends TestCase
{
    /* -----------------------------------------------------------------
     |  Main Methods
     | -----------------------------------------------------------------
     */

    protected function tearDown(): void
    {
        $this->deleteConfig();
        $this->deleteLocalizations();

        parent::tearDown();
    }

    /* -----------------------------------------------------------------
     |  Tests
     | -----------------------------------------------------------------
     */

    public function test_it_can_publish_all(): void
    {
        $this->artisan('laravel-log-viewer:publish')
             ->assertExitCode(0);

        static::assertHasConfigFile();
        static::assertHasLocalizationFiles();
        // TODO: Add views assertions
    }

    public function test_it_can_publish_all_with_force(): void
    {
        $this->artisan('laravel-log-viewer:publish', ['--force'   => true])
             ->assertExitCode(0);

        static::assertHasConfigFile();
        static::assertHasLocalizationFiles();
        // TODO: Add views assertions
    }

    public function test_it_can_publish_only_config(): void
    {
        $this->artisan('laravel-log-viewer:publish', ['--tag' => 'config'])
             ->assertExitCode(0);

        static::assertHasConfigFile();
        static::assertHasNotLocalizationFiles();
        // TODO: Add views assertions
    }

    /**
     * @dataProvider  providePublishableTranslationsTags
     *
     * @param  string  $tag
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('providePublishableTranslationsTags')]
    public function test_it_can_publish_only_translations(string $tag): void
    {
        $this->artisan('laravel-log-viewer:publish', ['--tag' => $tag])
             ->assertExitCode(0);

        static::assertHasNotConfigFile();
        static::assertHasLocalizationFiles();
        // TODO: Add views assertions
    }

    public static function providePublishableTranslationsTags(): array
    {
        return [
            ['translations'],
            ['laravel-log-viewer-translations'],
        ];
    }

    /* -----------------------------------------------------------------
     |  Custom Assertions
     | -----------------------------------------------------------------
     */

    /**
     * Assert config file publishes
     */
    protected function assertHasConfigFile(): void
    {
        static::assertFileExists($this->getConfigFilePath());
        static::assertTrue($this->isConfigExists());
    }

    /**
     * Assert config file publishes
     */
    protected function assertHasNotConfigFile(): void
    {
        static::assertFileDoesNotExist($this->getConfigFilePath());
        static::assertFalse($this->isConfigExists());
    }

    /**
     * Assert lang files publishes
     */
    protected function assertHasLocalizationFiles(): void
    {
        $path        = $this->getLocalizationFolder();
        $directories = $this->illuminateFile()->directories($path);
        $locales     = array_map('basename', $directories);

        static::assertEmpty(
            $missing = array_diff($locales, static::$locales),
            'The locales ['.implode(', ', $missing).'] are missing in the Arcanedev\\LogViewer\\Tests\\TestCase::$locales (line 29) for tests purposes.'
        );

        foreach ($directories as $directory) {
            static::assertFileExists($directory . '/levels.php');
        }
    }

    /**
     * Assert lang files publishes
     */
    protected function assertHasNotLocalizationFiles(): void
    {
        static::assertFalse($this->getLocalizationFolder());
    }

    /* -----------------------------------------------------------------
     |  Other Methods
     | -----------------------------------------------------------------
     */

    private function deleteConfig(): void
    {
        $config = $this->getConfigFilePath();

        if ($this->isConfigExists()) {
            $this->illuminateFile()->delete($config);
        }
    }

    /**
     * Check if LogViewer config file exists
     *
     * @return bool
     */
    private function isConfigExists(): bool
    {
        $path = $this->getConfigFilePath();

        return $this->illuminateFile()->exists($path);
    }

    /**
     * Get LogViewer config file path.
     *
     * @return string
     */
    private function getConfigFilePath(): string
    {
        return $this->getConfigPath().'/laravel-log-viewer.php';
    }

    /**
     * Get LogViewer lang folder
     *
     * @return string
     */
    private function getLocalizationFolder()
    {
        return realpath($this->app['path.lang'].'/vendor/laravel-log-viewer');
    }

    /**
     * Delete lang folder
     */
    private function deleteLocalizations(): void
    {
        $path = $this->getLocalizationFolder();

        if ($path) {
            $this->illuminateFile()->deleteDirectory(dirname($path));
        }
    }
}
