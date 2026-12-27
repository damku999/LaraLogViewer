<?php

declare(strict_types=1);

namespace Webmonks\LaraLogViewer\Tests;

use Illuminate\Support\Facades\Log as Logger;
use Webmonks\LaraLogViewer\Logging\MaskSecrets;
use Webmonks\LaraLogViewer\Utilities\Masker;

class MaskerTest extends TestCase
{
    public function test_it_hides_secrets(): void
    {
        foreach ([
            '{"password":"S3CRET","name":"Asha"}',
            '{"password":"a\"S3CRET","name":"Asha"}',
            '{\"password\":\"S3CRET\",\"name\":\"Asha\"}',
            "'api_key' => 'S3CRET', 'name' => 'Asha'",
            'DB_PASSWORD=S3CRET Asha',
            '?access_token=S3CRET&name=Asha',
            '{"cookie":["a=1; b=S3CRET"],"name":"Asha"}',
            "Cookie: a=1; b=S3CRET\nAsha",
            "Authorization: Digest x S3CRET\nAsha",
            'sent Bearer abcdefS3CRET to Asha',
            'mysql://root:S3CRET@localhost/Asha',
            'redis://:S3CRET@localhost/Asha',
            'eyJhbGciOi.eyJzdS3CRET.sig-S3CRET Asha',
            'sk_live_12345678S3CRET Asha',
            "-----BEGIN RSA PRIVATE KEY-----\nS3CRET\n-----END RSA PRIVATE KEY-----\nAsha",
        ] as $text) {
            $masked = Masker::mask($text);

            static::assertStringNotContainsString('S3CRET', $masked, $text);
            static::assertStringContainsString('[hidden]', $masked, $text);
            static::assertStringContainsString('Asha', $masked, $text);
        }

        static::assertSame('paid with [hidden] today', Masker::mask('paid with 4111 1111 1111 1111 today'));
    }

    public function test_it_leaves_other_text_alone(): void
    {
        foreach ([
            '[2026-01-02 10:11:12] local.ERROR: Illuminate\Session\TokenMismatchException: CSRF at /app/Http/Token.php:12',
            '#0 /app/Token.php(12): App\Token::find(5)',
            'order 4111111111111112 at 1767225600',
            'https://example.com:8080/users/me@example.com',
        ] as $text) {
            static::assertSame($text, Masker::mask($text));
        }
    }

    public function test_an_open_quote_does_not_swallow_the_next_entry(): void
    {
        $next = "[2026-01-02 10:11:12] local.INFO: said \"hello\"";

        static::assertStringEndsWith($next, Masker::mask("token: \"broken\n".$next));
    }

    public function test_it_uses_your_own_patterns(): void
    {
        $this->app['config']->set('laravel-log-viewer.mask.patterns', ['/EMP-\d+/']);

        static::assertSame('user [hidden]', Masker::mask('user EMP-42'));
    }

    public function test_pages_and_downloads_are_masked_and_the_file_is_not(): void
    {
        $path = storage_path('logs/laravel-2015-02-01.log');
        file_put_contents($path, "[2015-02-01 10:00:00] local.ERROR: Login failed {\"password\":\"S3CRET\"} []\n");

        try {
            $this->get(route('laravel-log-viewer::logs.show', ['2015-02-01']))
                 ->assertSuccessful()->assertSee('Login failed')->assertDontSee('S3CRET');
            $this->get(route('laravel-log-viewer::logs.search-all', ['query' => 'S3CRET']))
                 ->assertSee('No log entry contains all of these words.');

            $download = $this->get(route('laravel-log-viewer::logs.download', ['2015-02-01']))->streamedContent();
            static::assertStringContainsString('"password":[hidden]', $download);
            static::assertStringContainsString('S3CRET', file_get_contents($path));
        } finally {
            unlink($path);
        }
    }

    public function test_secrets_can_be_hidden_before_they_are_written(): void
    {
        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'masked-'.getmypid().'.log';
        $this->app['config']->set('logging.channels.masked', ['driver' => 'single', 'path' => $path, 'tap' => [MaskSecrets::class]]);

        Logger::channel('masked')->error('Login failed', ['password' => 'S3CRET', 'exception' => new \RuntimeException('token=S3CRET')]);
        $written = file_get_contents($path);
        Logger::channel('masked')->getLogger()->close();
        unlink($path);

        static::assertStringContainsString('Login failed', $written);
        static::assertStringNotContainsString('S3CRET', $written);
    }
}
