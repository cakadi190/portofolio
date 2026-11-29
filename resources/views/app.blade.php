<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <script nonce="{{ Vite::cspNonce() }}">document.documentElement.classList.add('js');</script>

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="icon" href="/favicon-32x32.png" type="image/png" sizes="32x32">
        <link rel="icon" href="/favicon-16x16.png" type="image/png" sizes="16x16">
        <link rel="icon" href="/favicon-196x196.png" type="image/png" sizes="196x196">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">
        <link rel="apple-touch-icon" sizes="152x152" href="/apple-touch-icon-152x152.png">
        <link rel="apple-touch-icon" sizes="120x120" href="/apple-touch-icon-120x120.png">
        <meta name="msapplication-TileColor" content="#2e3192">
        <meta name="msapplication-TileImage" content="/mstile-144x144.png">
        <meta name="theme-color" content="#2e3192">

        @fonts

        {{--
            Anti-FOUC boot script for the admin sidebar: mirrors the persisted
            desktop collapse preference onto <html> before first paint, so the
            sidebar never flashes expanded and then snaps collapsed once the JS
            bundle boots. AdminSidebarState (resources/js/layouts/admin/sidebar-state.svelte.ts)
            keeps this class in sync at runtime. The storage key must match
            COLLAPSED_STORAGE_KEY and the class name below must match the
            `sidebar--collapsed` presentation applied by admin-sidebar.svelte;
            the media query mirrors DESKTOP_BREAKPOINT.
        --}}
        <script nonce="{{ Vite::cspNonce() }}">
            try {
                if (
                    window.matchMedia('(min-width: 992px)').matches &&
                    window.localStorage.getItem('sidebar:collapsed') === '1'
                ) {
                    document.documentElement.classList.add('sidebar-toggled');
                }
            } catch (error) {}

            // Suppress transitions during boot/hydration; lifted after first paint.
            document.documentElement.classList.add('no-transitions');
            window.addEventListener('load', function () {
                requestAnimationFrame(function () {
                    requestAnimationFrame(function () {
                        document.documentElement.classList.remove('no-transitions');
                    });
                });
            });
        </script>

        {{--
            Anti-FOUC boot script for the light/dark theme: sets `data-bs-theme`
            on <html> before first paint, so the page never flashes light and
            then snaps to dark once the JS bundle boots. theme-toggler.svelte
            (resources/js/components/theme-toggler.svelte) keeps this in sync
            at runtime — the storage key must match THEME_STORAGE_KEY in
            resources/js/lib/theme.ts.
        --}}
        <script nonce="{{ Vite::cspNonce() }}">
            try {
                var storedTheme = window.localStorage.getItem('catatancakadi:theme');
                var theme = storedTheme || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
                document.documentElement.setAttribute('data-bs-theme', theme);
            } catch (error) {}
        </script>

        {{--
            Anti-FOUC: fetch the brand artwork with the document (so the sidebar
            logo/icon don't pop in after JS boots) and keep modals/dropdowns that
            are only revealed by Bootstrap JS hidden until the stylesheet arrives.
            Offcanvas is deliberately not listed: Bootstrap already hides it with
            `visibility` + `transform`, and forcing `display: none` on it makes the
            open transition start from a just-displayed element, so the slide-in
            animation never plays.
        --}}
        <link rel="preload" as="image" href="{{ Vite::asset('resources/images/brands/logo-white.svg') }}" type="image/svg+xml">
        <link rel="preload" as="image" href="{{ Vite::asset('resources/images/brands/logo-color.svg') }}" type="image/svg+xml">
        {{-- Icon logo only renders in the admin/auth layouts; preloading it on public pages is wasted and triggers a console warning. --}}
        @if (request()->routeIs('admin.*', 'dashboard', 'login', 'register', 'password.*', 'verification.*', 'two-factor.*'))
            <link rel="preload" as="image" href="{{ Vite::asset('resources/images/brands/icon-white.svg') }}" type="image/svg+xml">
        @endif
        <style>
            .no-transitions *, .no-transitions *::before, .no-transitions *::after { transition: none !important; }
            .modal:not(.show),
            .dropdown-menu:not(.show) { display: none; }
        </style>

        @php
            $isCertificationViewer = request()->routeIs('certifications.show') && request()->attributes->get('pdfViewer') === true;
        @endphp

        @if (request()->routeIs('resume.show', 'resume.profile') || $isCertificationViewer)
            {{-- Anti-FOUC for the PDF viewer: paint its shell (and preload the generated resume PDF) before the JS bundle boots. --}}
            @unless ($isCertificationViewer)
                <link rel="preload" as="fetch" href="{{ request()->route('profile') ? route('resume.profile.pdf', request()->route('profile')) : route('resume.pdf') }}" crossorigin="use-credentials">
            @endunless
            <style id="pdf-viewer-preboot">
                html, body { height: 100%; margin: 0; overflow: hidden; }
                body { background: var(--neo-tertiary-bg, #f1f5f9); }
                #root:empty::before { display: block; height: 3.75rem; content: ''; background: #22c55e; }
            </style>
        @endif

        @if (request()->routeIs('home'))
            {{-- LCP element of the home page: responsive photo, fetched at high priority. --}}
            <link rel="preload" as="image" href="{{ \App\Support\HeroPhoto::fallbackUrl() }}" imagesrcset="{{ \App\Support\HeroPhoto::srcset() }}" imagesizes="{{ \App\Support\HeroPhoto::SIZES }}" fetchpriority="high">
        @endif
        <link rel="dns-prefetch" href="https://api.iconify.design">
        <link rel="dns-prefetch" href="https://api.simplesvg.com">

        <x-analytics />
        <script defer src="https://cloud.umami.is/script.js" data-website-id="10c805e0-d6c0-48c3-bb4c-2237269955ed"></script>
        <x-sentry />

        {{-- A page's own chunk CSS is otherwise only injected by JS after boot; link it in <head> so these pages are styled on first paint. --}}
        @php
            $entries = ['resources/css/app.scss', 'resources/js/app.ts'];

            if (request()->routeIs('admin.*', 'dashboard')) {
                $entries[] = 'resources/css/admin.scss';
            }

            if (request()->routeIs('resume.show', 'resume.profile')) {
                $entries[] = 'resources/js/pages/resume/index.svelte';
            } elseif ($isCertificationViewer) {
                $entries[] = 'resources/js/pages/certification/show.svelte';
            } elseif (request()->routeIs('home')) {
                // Fetched with the document instead of after app.ts resolves the page, which saves a request round trip.
                $entries[] = 'resources/js/pages/app/index.svelte';
            } elseif (request()->routeIs('admin.posts.create', 'admin.posts.edit')) {
                $entries[] = 'resources/js/pages/admin/posts/form.svelte';
            } elseif (isset($page['component']) && ! str_starts_with($page['component'], 'admin/') && ! str_starts_with($page['component'], 'dashboard/')) {
                // Public pages (blog, notes, portfolio…): hydration is deferred, so a page chunk's own CSS
                // (content.scss, scoped <style>) must be linked in <head> or the SSR HTML flashes unstyled.
                $pageEntry = "resources/js/pages/{$page['component']}.svelte";

                if (is_file(base_path($pageEntry))) {
                    $entries[] = $pageEntry;
                }
            }
        @endphp
        @vite($entries)
        <x-seo />
        <x-inertia::head />
    </head>
    <body>
        <x-inertia::app id="root" />
    </body>
</html>
