<?php

declare(strict_types=1);

namespace Webmonks\LaraLogViewer\Tests;

/**
 * Class     RoutesTest
 *
 * @author   ARCANEDEV <webmonks.in@gmail.com>
 */
class RoutesTest extends TestCase
{
    /* -----------------------------------------------------------------
     |  Tests
     | -----------------------------------------------------------------
     */

    public function test_it_can_see_dashboard_page(): void
    {
        $response = $this->get(route('laravel-log-viewer::dashboard'));
        $response->assertSuccessful();

        static::assertStringContainsString(
            '<h1>Dashboard</h1>',
            $response->getContent()
        );
    }

    public function test_it_is_closed_outside_local_until_middleware_is_set(): void
    {
        $this->app['env'] = 'production';

        $this->get(route('laravel-log-viewer::dashboard'))->assertStatus(403);
        $this->get(route('laravel-log-viewer::logs.download', ['2015-01-01']))->assertStatus(403);
        $this->delete(route('laravel-log-viewer::logs.delete'), ['date' => '2015-01-01'])->assertStatus(403);

        $this->app['config']->set('laravel-log-viewer.route.attributes.middleware', ['web']);

        $this->get(route('laravel-log-viewer::dashboard'))->assertSuccessful();
    }

    public function test_it_can_see_logs_page(): void
    {
        $response = $this->get(route('laravel-log-viewer::logs.list'));
        $response->assertSuccessful();

        static::assertStringContainsString(
            '<h1>Logs</h1>',
            $response->getContent()
        );
        // TODO: Add more assertion => list all logs
    }

    public function test_it_can_show_a_log_page(): void
    {
        $date = '2015-01-01';

        $response = $this->get(route('laravel-log-viewer::logs.show', [$date]));
        $response->assertSuccessful();

        static::assertStringContainsString(
            "<h1>Log [{$date}]</h1>",
            $response->getContent()
        );
        // TODO: Add more assertion => list all log entries
    }

    public function test_it_can_see_a_filtered_log_entries_page(): void
    {
        $date     = '2015-01-01';
        $level    = 'error';

        $response = $this->get(route('laravel-log-viewer::logs.filter', [$date, $level]));
        $response->assertSuccessful();

        static::assertStringContainsString(
            "<h1>Log [{$date}]</h1>",
            $response->getContent()
        );
        // TODO: Add more assertion => log entries is filtered by a level
    }

    public function test_it_can_search_if_log_entries_contains_same_header_page(): void
    {
        $date     = '2015-01-01';
        $level    = 'all';
        $query    = 'This is an error log.';

        $response = $this->get(route('laravel-log-viewer::logs.search', compact('date', 'level', 'query')));
        $response->assertSuccessful();

        /** @var \Illuminate\View\View $view */
        $view = $response->getOriginalContent();

        static::assertArrayHasKey('entries', $view->getData());

        /** @var  \Illuminate\Pagination\LengthAwarePaginator  $entries */
        $entries = $view->getData()['entries'];

        static::assertCount(1, $entries);
    }

    public function test_it_can_search_all_logs(): void
    {
        foreach (['bootstrap-3', 'bootstrap-4'] as $theme) {
            $this->app['config']->set('laravel-log-viewer.theme', $theme);

            $response = $this->get(route('laravel-log-viewer::logs.search-all', ['query' => 'error  THIS']));
            $response->assertSuccessful();

            $days = collect($response->getOriginalContent()->getData()['matches']->items())->pluck('date')->unique();
            static::assertGreaterThan(1, $days->count());
            static::assertSame($days->sortDesc()->values()->all(), $days->values()->all());

            $this->get(route('laravel-log-viewer::logs.search-all', ['query' => 'no-such-entry']))
                 ->assertSuccessful()
                 ->assertSee('No log entry contains all of these words.');

            $this->get(route('laravel-log-viewer::logs.list'))->assertSee('Search all logs');
        }

        $this->get(route('laravel-log-viewer::logs.search-all'))->assertRedirect(route('laravel-log-viewer::logs.list'));
    }

    public function test_delete_and_download_can_be_turned_off(): void
    {
        $download = route('laravel-log-viewer::logs.download', ['2015-01-01']);

        foreach (['bootstrap-3', 'bootstrap-4'] as $theme) {
            $this->app['config']->set('laravel-log-viewer.theme', $theme);

            foreach ([route('laravel-log-viewer::logs.list'), route('laravel-log-viewer::logs.show', ['2015-01-01'])] as $page) {
                $this->app['config']->set('laravel-log-viewer.allow', ['download' => true, 'delete' => true]);
                $this->get($page)->assertSee($download, false)->assertSee('href="#delete-log-modal"', false);

                $this->app['config']->set('laravel-log-viewer.allow', ['download' => false, 'delete' => false]);
                $this->get($page)->assertDontSee($download, false)->assertDontSee('href="#delete-log-modal"', false);
            }
        }

        $this->get($download)->assertStatus(403);
        $this->delete(route('laravel-log-viewer::logs.delete'), ['date' => '2015-01-01'], ['X-Requested-With' => 'XMLHttpRequest'])->assertStatus(403);
        static::assertFileExists(__DIR__.'/fixtures/logs/laravel-2015-01-01.log');
    }

    public function test_search_words_are_escaped(): void
    {
        $query = '"><script>alert(1)</script>';

        foreach (['bootstrap-3', 'bootstrap-4'] as $theme) {
            $this->app['config']->set('laravel-log-viewer.theme', $theme);

            $this->get(route('laravel-log-viewer::logs.search-all', compact('query')))->assertDontSee($query, false);
            $this->get(route('laravel-log-viewer::logs.search', ['2015-01-01', 'all', 'query' => $query]))->assertDontSee($query, false);
        }
    }

    public function test_searching_all_logs_is_closed_until_middleware_is_set(): void
    {
        $this->app['env'] = 'production';

        $this->get(route('laravel-log-viewer::logs.search-all', ['query' => 'error']))->assertStatus(403);
    }

    public function test_it_can_search_using_shuffled_query(): void
    {
        $date     = '2015-01-01';
        $level    = 'all';
        $query    = explode(' ', 'This is a error log');
        shuffle($query);
        $query    = implode(' ', $query);

        $response = $this->get(route('laravel-log-viewer::logs.search', compact('date', 'level', 'query')));
        $response->assertSuccessful();

        /** @var \Illuminate\View\View $view */
        $view = $response->getOriginalContent();

        static::assertArrayHasKey('entries', $view->getData());

        /** @var  \Illuminate\Pagination\LengthAwarePaginator  $entries */
        $entries = $view->getData()['entries'];

        static::assertCount(1, $entries);
    }

    public function test_it_can_search_using_case_insensitive_query(): void
    {
        $date     = '2015-01-01';
        $level    = 'all';
        $query    = explode(' ', 'ThiS Is A ErROr loG');
        shuffle($query);
        $query    = implode(' ', $query);

        $response = $this->get(route('laravel-log-viewer::logs.search', compact('date', 'level', 'query')));
        $response->assertSuccessful();

        /** @var \Illuminate\View\View $view */
        $view = $response->getOriginalContent();

        static::assertArrayHasKey('entries', $view->getData());

        /** @var  \Illuminate\Pagination\LengthAwarePaginator  $entries */
        $entries = $view->getData()['entries'];

        static::assertCount(1, $entries);
    }

    public function test_it_can_still_search_if_extra_spacing_is_in_query(): void
    {
        $date     = '2015-01-01';
        $level    = 'all';
        $query    = explode(' ', 'ThiS  Is  A  ErROr  loG');
        shuffle($query);
        $query    = implode(' ', $query);

        $response = $this->get(route('laravel-log-viewer::logs.search', compact('date', 'level', 'query')));
        $response->assertSuccessful();

        /** @var \Illuminate\View\View $view */
        $view = $response->getOriginalContent();

        static::assertArrayHasKey('entries', $view->getData());

        /** @var  \Illuminate\Pagination\LengthAwarePaginator  $entries */
        $entries = $view->getData()['entries'];

        static::assertCount(1, $entries);
    }

    public function test_it_must_redirect_if_search_query_is_not_available(): void
    {
        $date  = '2015-01-01';
        $level = 'notice';

        $this->get(route('laravel-log-viewer::logs.search', compact('date', 'level')))
             ->assertRedirect(route('laravel-log-viewer::logs.show', [$date]));
    }

    public function test_it_must_redirect_on_all_level(): void
    {
        $date     = '2015-01-01';
        $level    = 'all';

        $response = $this->get(route('laravel-log-viewer::logs.filter', [$date, $level]));

        static::assertTrue($response->isRedirection());
        static::assertEquals(302, $response->getStatusCode());
        // TODO: Add more assertion to check the redirect url
    }

    public function test_it_can_download_a_log_page(): void
    {
        $date = '2015-01-01';

        $response = $this->get(route('laravel-log-viewer::logs.download', [$date]));
        $response->assertSuccessful();

        static::assertStringContainsString("laravel-$date.log", $response->headers->get('Content-Disposition'));
        static::assertStringEqualsFile($this->getLogPath($date), $response->streamedContent());

        $this->app['config']->set('laravel-log-viewer.mask.when-reading', false);

        static::assertInstanceOf(
            \Symfony\Component\HttpFoundation\BinaryFileResponse::class,
            $this->get(route('laravel-log-viewer::logs.download', [$date]))->baseResponse
        );
    }

    public function test_it_can_show_files_without_a_date(): void
    {
        copy(storage_path('dummy.log'), $path = storage_path('logs/worker.log'));
        copy(storage_path('dummy.log'), $hidden = storage_path('logs/private.log'));
        $delete = function ($date) {
            return $this->call('DELETE', route('laravel-log-viewer::logs.delete', compact('date')), [], [], [], ['HTTP_X-Requested-With' => 'XMLHttpRequest']);
        };

        try {
            $show = route('laravel-log-viewer::logs.show', ['worker']);
            $this->get(route('laravel-log-viewer::logs.list'))->assertDontSee($show, false);

            $this->app['config']->set('laravel-log-viewer.files', ['work*', 'missing']);

            foreach (['bootstrap-3', 'bootstrap-4'] as $theme) {
                $this->app['config']->set('laravel-log-viewer.theme', $theme);
                $this->get(route('laravel-log-viewer::logs.list'))->assertSuccessful()->assertSee($show, false);
                static::assertMatchesRegularExpression('/\d{4}-\d\d-\d\d \d\d:\d\d:\d\d\s*</', $this->get($show)->assertSuccessful()->getContent());
            }

            $this->get(route('laravel-log-viewer::dashboard'))->assertSuccessful();
            $this->get(route('laravel-log-viewer::logs.download', ['worker']))->assertSuccessful();
            static::assertCount(1, array_keys($this->app->make(\Webmonks\LaraLogViewer\Contracts\LaraLogViewer::class)->dates(), 'worker', true));

            $delete('private');
            static::assertFileExists($hidden, 'only listed files can be deleted');
            $delete('worker')->assertExactJson(['result' => 'success']);
            static::assertFileDoesNotExist($path);
        } finally {
            @unlink($path);
            @unlink($hidden);
        }
    }

    public function test_it_can_delete_a_log(): void
    {
        static::createDummyLog(
            $date = date('Y-m-d')
        );

        $response = $this->call('DELETE', route('laravel-log-viewer::logs.delete', compact('date')), [], [], [], ['HTTP_X-Requested-With' => 'XMLHttpRequest']);
        $response->assertExactJson(['result' => 'success']);
    }

    public function test_it_must_throw_log_not_found_exception_on_show(): void
    {
        $response = $this->get(route('laravel-log-viewer::logs.show', ['0000-00-00']));

        static::assertInstanceOf(
            \Symfony\Component\HttpKernel\Exception\HttpException::class,
            $response->exception
        );

        static::assertSame(404, $response->getStatusCode());
        static::assertSame('Log not found in this date [0000-00-00]', $response->exception->getMessage());
    }

    public function test_it_must_throw_log_not_found_exception_on_delete(): void
    {
        $response = $this->delete(route('laravel-log-viewer::logs.delete'), ['date' => '0000-00-00'], ['HTTP_X-Requested-With' => 'XMLHttpRequest']);

        static::assertInstanceOf(\Webmonks\LaraLogViewer\Exceptions\FilesystemException::class, $response->exception);
        static::assertStringStartsWith('The log(s) could not be located at : ', $response->exception->getMessage());
    }

    public function test_it_must_throw_method_not_allowed_on_delete(): void
    {
        $response = $this->delete(route('laravel-log-viewer::logs.delete'));
        $response->assertStatus(405);

        static::assertInstanceOf(
            \Symfony\Component\HttpKernel\Exception\HttpException::class,
            $response->exception
        );
        static::assertSame('Method Not Allowed', $response->exception->getMessage());
    }
}
