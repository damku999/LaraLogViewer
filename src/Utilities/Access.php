<?php

declare(strict_types=1);

namespace Webmonks\LaraLogViewer\Utilities;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * The password and one-time link checks.
 */
class Access
{
    /**
     * Is any of the built-in rules set?
     */
    public static function hasRules(): bool
    {
        return config('laravel-log-viewer.security.password')
            || config('laravel-log-viewer.security.link-only')
            || static::users();
    }

    /**
     * Get the email addresses that may see the logs.
     */
    public static function users(): array
    {
        $users = config('laravel-log-viewer.security.users');
        $users = is_string($users) ? explode(',', $users) : (array) $users;

        return array_values(array_filter(array_map(function ($email) {
            return Str::lower(trim($email));
        }, $users)));
    }

    public static function allowsUser($user): bool
    {
        $users = static::users();

        return ! $users || ($user && in_array(Str::lower((string) $user->email), $users, true));
    }

    /**
     * Compare with the password in the config, which may be plain or hashed.
     */
    public static function checkPassword(string $given): bool
    {
        $password = (string) config('laravel-log-viewer.security.password');

        if ($password === '') {
            return false;
        }

        return password_get_info($password)['algoName'] !== 'unknown'
            ? password_verify($given, $password)
            : hash_equals($password, $given);
    }

    /**
     * Remember in the session that a step was passed.
     */
    public static function open(Request $request, string $step): void
    {
        $request->session()->regenerate();
        $request->session()->put("laravel-log-viewer.{$step}", [
            'until' => time() + 60 * max(1, (int) config('laravel-log-viewer.security.minutes', 30)),
            'key'   => static::fingerprint(),
        ]);
    }

    public static function isOpen(Request $request, string $step): bool
    {
        $open = $request->session()->get("laravel-log-viewer.{$step}");

        return is_array($open) && $open['until'] > time() && hash_equals(static::fingerprint(), $open['key']);
    }

    /**
     * Create the token of a one-time link. Only its hash is stored.
     */
    public static function createToken(int $minutes): string
    {
        $token = Str::random(48);

        Cache::put(static::cacheKey($token), true, $minutes * 60);

        return $token;
    }

    /**
     * Use a token. It works once.
     */
    public static function useToken(string $token): bool
    {
        $key = static::cacheKey($token);

        // "add" succeeds for one request only, even when two arrive together.
        return Cache::has($key) && Cache::add("{$key}:used", true, 86400) && Cache::forget($key);
    }

    private static function cacheKey(string $token): string
    {
        return 'laravel-log-viewer:link:'.hash('sha256', $token);
    }

    /**
     * Changes with the password, so a new password closes open sessions.
     */
    private static function fingerprint(): string
    {
        return hash_hmac('sha256', (string) config('laravel-log-viewer.security.password'), (string) config('app.key'));
    }
}
