<?php

declare(strict_types=1);

namespace Webmonks\LaraLogViewer\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\RateLimiter;
use Webmonks\LaraLogViewer\Utilities\Access;

class AccessController extends Controller
{
    const MAX_ATTEMPTS = 5;

    public function showPassword()
    {
        return view('laravel-log-viewer::access', ['mode' => 'password']);
    }

    public function checkPassword(Request $request)
    {
        $request->validate(['password' => 'required|string|max:255']);

        $key = 'laravel-log-viewer:password:'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, static::MAX_ATTEMPTS)) {
            return back()->withErrors(['password' => 'Too many attempts. Try again in '.RateLimiter::availableIn($key).' seconds.']);
        }

        RateLimiter::hit($key);

        if ( ! Access::checkPassword($request->input('password'))) {
            return back()->withErrors(['password' => 'That password is wrong.']);
        }

        RateLimiter::clear($key);
        Access::open($request, 'password');

        return redirect()->intended(route('laravel-log-viewer::dashboard'));
    }

    /**
     * Only shows a button: chat and mail apps open links to preview them,
     * and that must not use up the link.
     */
    public function showLink()
    {
        return view('laravel-log-viewer::access', ['mode' => 'link']);
    }

    public function useLink(Request $request, $token)
    {
        abort_unless(Access::allowsUser($request->user()), 403);

        if ( ! Access::useToken($token)) {
            return response()->view('laravel-log-viewer::access', ['mode' => 'blocked'], 403);
        }

        Access::open($request, 'link');

        return redirect()->route('laravel-log-viewer::dashboard');
    }
}
