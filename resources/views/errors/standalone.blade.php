<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex,nofollow">
        <meta name="theme-color" content="#2e3192">
        <title>{{ $status }} {{ $title }} • {{ config('app.name') }}</title>
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        {{-- Same storage key as resources/js/lib/theme.ts, so the active theme carries over. --}}
        <script @if ($nonce = \Illuminate\Support\Facades\Vite::cspNonce()) nonce="{{ $nonce }}" @endif>
            try {
                var storedTheme = window.localStorage.getItem('catatancakadi:theme');
                document.documentElement.setAttribute('data-theme', storedTheme || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'));
            } catch (error) {}
        </script>
        <style>
            :root { --bg: #fff; --fg: #212529; --muted: #5c636a; --brand: #22c55e; --brand-fg: #052e16; --accent: #15803d; --soft: rgb(21 128 61 / .14); --border: #ced4da; }
            [data-theme='dark'] { --bg: #0b1220; --fg: #e5e7eb; --muted: #aab2bd; --accent: #4ade80; --soft: rgb(74 222 128 / .16); --border: #3b4656; color-scheme: dark; }
            * { box-sizing: border-box; }
            html, body { margin: 0; }
            body { display: flex; flex-direction: column; min-height: 100vh; min-height: 100dvh; background: var(--bg); color: var(--fg); font: 16px/1.5 system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif; }
            header, footer { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .5rem 1rem; padding: 1rem clamp(1rem, 4vw, 2.5rem); }
            header a { color: var(--fg); font-weight: 700; text-decoration: none; }
            footer { color: var(--muted); font-size: .875rem; }
            main { position: relative; display: flex; flex: 1 1 auto; align-items: center; justify-content: center; overflow: hidden; padding: 1.5rem 1rem; text-align: center; }
            .decor { position: absolute; top: 50%; left: 50%; width: min(150vmin, 62rem); aspect-ratio: 1; transform: translate(-50%, -50%); pointer-events: none; fill: none; stroke: var(--accent); stroke-width: 1.5; }
            .content { position: relative; z-index: 1; max-width: 40rem; }
            .status { margin: 0; color: var(--accent); font-size: clamp(6rem, 26vw, 12rem); font-weight: 800; letter-spacing: -.05em; line-height: .9; }
            h1 { margin: .75rem 0; font-size: clamp(1.5rem, 5vw, 2.5rem); line-height: 1.15; text-wrap: balance; }
            p.text { max-width: 34rem; margin: 0 auto 1.75rem; color: var(--muted); font-size: clamp(1rem, 2.4vw, 1.125rem); line-height: 1.6; }
            .actions { display: flex; flex-wrap: wrap; gap: .75rem; justify-content: center; }
            .btn { display: inline-flex; align-items: center; justify-content: center; min-height: 2.75rem; padding: .5rem 1.25rem; border: 1px solid var(--brand); border-radius: .375rem; background: var(--brand); color: var(--brand-fg); font: inherit; font-weight: 500; text-decoration: none; cursor: pointer; }
            .btn.secondary { background: transparent; color: var(--fg); border-color: var(--border); }
            .btn:hover { filter: brightness(.95); }
            .btn:focus-visible, header a:focus-visible { outline: 3px solid var(--accent); outline-offset: 2px; }
            .caption { margin: 1.5rem 0 0; color: var(--muted); font-size: .9375rem; font-style: italic; }
            @media (max-width: 480px) { .actions { flex-direction: column; max-width: 20rem; margin-inline: auto; } }
            @media (prefers-reduced-motion: no-preference) { .content { animation: rise .5s ease-out both; } @keyframes rise { from { opacity: 0; transform: translateY(.75rem); } } }
        </style>
    </head>
    <body>
        <header>
            <a href="/">{{ __('errors.tagline') }}</a>
        </header>
        <main id="main-content">
            <svg class="decor" viewBox="0 0 800 800" aria-hidden="true" focusable="false">
                <circle cx="400" cy="400" r="150" opacity=".22" /><circle cx="400" cy="400" r="260" opacity=".14" /><circle cx="400" cy="400" r="370" opacity=".08" />
            </svg>
            <div class="content">
                <p class="status" role="img" aria-label="HTTP {{ $status }}">{{ $status }}</p>
                <h1>{{ $title }}</h1>
                <p class="text">{{ $text }}</p>
                <div class="actions">
                    @foreach (array_filter([$primary, $secondary]) as $index => $action)
                        @php($class = $index === 0 ? 'btn' : 'btn secondary')
                        @if ($action['type'] === 'retry')
                            <button type="button" class="{{ $class }}" data-action="retry">{{ $action['label'] }}</button>
                        @elseif ($action['type'] === 'back')
                            <button type="button" class="{{ $class }}" data-action="back">{{ $action['label'] }}</button>
                        @else
                            <a class="{{ $class }}" href="{{ $action['type'] === 'login' ? '/login' : '/' }}">{{ $action['label'] }}</a>
                        @endif
                    @endforeach
                </div>
                @if ($caption)
                    <p class="caption">{{ $caption }}</p>
                @endif
            </div>
        </main>
        <footer>
            <span>&copy; {{ date('Y') }} {{ __('errors.tagline') }}</span>
            <span>HTTP {{ $status }} &middot; {{ $statusName }}</span>
        </footer>
        {{-- Inline handlers would violate the CSP; bind through the nonce'd script instead. --}}
        <script @if ($nonce) nonce="{{ $nonce }}" @endif>
            document.querySelectorAll('[data-action]').forEach(function (button) {
                button.addEventListener('click', function () {
                    if (button.dataset.action === 'retry') {
                        window.location.reload();
                    } else if (window.history.length > 1 && document.referrer.indexOf(window.location.origin) === 0) {
                        window.history.back();
                    } else {
                        window.location.assign('/');
                    }
                });
            });
        </script>
    </body>
</html>
