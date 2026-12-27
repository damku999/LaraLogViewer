<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Log viewer</title>
    <style>
        :root { color-scheme: light dark; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; font: 1rem/1.5 system-ui, sans-serif; }
        main { width: min(22rem, calc(100% - 2.5rem)); }
        h1 { font-size: 1.5rem; margin: 0 0 .5rem; }
        label { display: block; font-weight: 600; margin: 1.25rem 0 .35rem; }
        input, button { box-sizing: border-box; width: 100%; font: inherit; padding: .65rem .8rem; border-radius: .5rem; }
        input { border: 1px solid GrayText; }
        button { margin-top: 1rem; border: 0; font-weight: 600; background: #1d3fbb; color: #fff; cursor: pointer; }
        [role=alert] { color: #b3170d; margin: .4rem 0 0; }
        @media (prefers-color-scheme: dark) { button { background: #a9bcff; color: #10183a; } [role=alert] { color: #ff9d94; } }
    </style>
</head>
<body>
<main>
    @if ($mode === 'password')
        <h1>Log viewer</h1>
        <p>Enter the log viewer password to continue.</p>
        <form method="POST" action="{{ route('laravel-log-viewer::unlock') }}">
            @csrf
            <label for="password">Password</label>
            <input id="password" type="password" name="password" autocomplete="current-password" required autofocus
                   @if ($errors->has('password')) aria-invalid="true" aria-describedby="password-error" @endif>
            @if ($errors->has('password'))
                <p id="password-error" role="alert">{{ $errors->first('password') }}</p>
            @endif
            <button>Open logs</button>
        </form>
    @elseif ($mode === 'link')
        <h1>Log viewer</h1>
        <p>This link opens the logs once.</p>
        <form method="POST">
            @csrf
            <button>Open logs</button>
        </form>
    @else
        <h1>A new link is needed</h1>
        <p>The logs open with a one-time link. Yours is missing, used or expired. Ask for a new one.</p>
    @endif
</main>
</body>
</html>
