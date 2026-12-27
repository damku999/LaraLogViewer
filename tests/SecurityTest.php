<?php

declare(strict_types=1);

namespace Webmonks\LaraLogViewer\Tests;

use Illuminate\Foundation\Auth\User;
use Webmonks\LaraLogViewer\Logging\MaskSecrets;

class SecurityTest extends TestCase
{
    protected function getEnvironmentSetUp($app): void
    {
        parent::getEnvironmentSetUp($app);

        $app['env'] = 'production';
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
        $app['config']->set('laravel-log-viewer.security', [
            'users' => 'admin@example.com', 'password' => 'master password', 'link-only' => true, 'minutes' => 30,
        ]);
        $app['config']->set('laravel-log-viewer.mask', ['when-writing' => true]);
    }

    private function rules(array $rules): void
    {
        foreach ($rules + ['users' => null, 'password' => null, 'link-only' => false] as $rule => $value) {
            $this->app['config']->set("laravel-log-viewer.security.{$rule}", $value);
        }
    }

    private function signIn(string $email = 'admin@example.com'): void
    {
        $this->actingAs((new User)->forceFill(['id' => 1, 'email' => $email]));
    }

    private function send(string $url, array $data = [])
    {
        return $this->withSession(['_token' => 't'])->post($url, $data + ['_token' => 't']);
    }

    private function link(): string
    {
        \Illuminate\Support\Facades\Artisan::call('laravel-log-viewer:link');

        return trim(strtok(\Illuminate\Support\Facades\Artisan::output(), "\n"));
    }

    public function test_only_listed_users_get_in(): void
    {
        $this->rules(['users' => 'boss@example.com, admin@example.com']);
        $page = route('laravel-log-viewer::dashboard');

        $this->getJson($page)->assertStatus(401);

        $this->signIn('other@example.com');
        $this->get($page)->assertStatus(403);

        $this->signIn('Admin@Example.com');
        $response = $this->get($page)->assertSuccessful();
        static::assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }

    public function test_password_opens_the_viewer_for_a_while(): void
    {
        $this->signIn();
        $page   = route('laravel-log-viewer::logs.list');
        $unlock = route('laravel-log-viewer::unlock');

        foreach (['master password', password_hash('master password', PASSWORD_BCRYPT, ['cost' => 4])] as $stored) {
            $this->rules(['password' => $stored]);

            $this->get($page)->assertRedirect($unlock);
            $this->get($unlock)->assertSuccessful()->assertSee('Password');
            $this->send($unlock, ['password' => 'wrong'])->assertSessionHasErrors('password');
            $this->send($unlock, ['password' => $stored.'x'])->assertSessionHasErrors('password');
            $this->get($page)->assertRedirect($unlock);

            $this->send($unlock, ['password' => 'master password'])->assertRedirect($page);
            $this->get($page)->assertSuccessful();
        }

        $this->app['config']->set('laravel-log-viewer.security.password', 'changed');
        $this->get($page)->assertRedirect($unlock);
        $this->get(route('laravel-log-viewer::logs.download', ['2015-01-01']))->assertRedirect($unlock);
        $this->withSession(['_token' => 't'])->delete(route('laravel-log-viewer::logs.delete'), ['_token' => 't'])->assertStatus(403);
    }

    public function test_password_expires(): void
    {
        $this->signIn();
        $this->rules(['password' => 'master password']);
        $this->app['config']->set('laravel-log-viewer.security.minutes', 1);

        $this->send(route('laravel-log-viewer::unlock'), ['password' => 'master password']);
        $open = session('laravel-log-viewer.password');
        static::assertLessThanOrEqual(time() + 60, $open['until']);

        $this->withSession(['laravel-log-viewer.password' => ['until' => time() - 1] + $open])
             ->get(route('laravel-log-viewer::dashboard'))->assertRedirect(route('laravel-log-viewer::unlock'));
    }

    public function test_password_guessing_is_limited(): void
    {
        $this->signIn();
        $this->rules(['password' => 'master password']);
        $unlock = route('laravel-log-viewer::unlock');

        for ($i = 0; $i < 5; $i++) {
            $this->send($unlock, ['password' => "wrong{$i}"]);
        }

        $this->send($unlock, ['password' => 'master password'])->assertSessionHasErrors('password');
        $this->get(route('laravel-log-viewer::dashboard'))->assertRedirect($unlock);
    }

    public function test_link_works_once(): void
    {
        $this->signIn();
        $this->rules(['link-only' => true]);
        $page = route('laravel-log-viewer::dashboard');
        $link = $this->link();

        $this->get($page)->assertStatus(403);
        $this->get($link)->assertSuccessful()->assertSee('Open logs'); // a preview does not use it
        $this->get($page)->assertStatus(403);

        $this->send($link)->assertRedirect($page);
        $this->get($page)->assertSuccessful();

        $this->flushSession();
        $this->signIn();
        $this->send($link)->assertStatus(403);
        $this->get($page)->assertStatus(403);
    }

    public function test_link_needs_an_allowed_user(): void
    {
        $this->signIn('other@example.com');
        $link = $this->link();
        $this->send($link)->assertStatus(403);

        $this->signIn();
        $this->send($link)->assertRedirect(); // still unused
    }

    public function test_all_rules_together(): void
    {
        $this->signIn();
        $page = route('laravel-log-viewer::dashboard');

        $this->send(route('laravel-log-viewer::unlock'), ['password' => 'master password']);
        $this->get($page)->assertStatus(403);

        $this->send($this->link());
        $this->get($page)->assertSuccessful();
    }

    public function test_file_channels_mask_when_writing(): void
    {
        static::assertContains(MaskSecrets::class, $this->app['config']->get('logging.channels.single.tap'));
    }

    public function test_password_command_prints_a_hash(): void
    {
        $this->artisan('laravel-log-viewer:password')
             ->expectsQuestion('Password for the log viewer (12 characters or more)', 'short')
             ->assertExitCode(1);
        $this->artisan('laravel-log-viewer:password')
             ->expectsQuestion('Password for the log viewer (12 characters or more)', 'long enough one')
             ->assertExitCode(0);
    }
}
