<?php

namespace App\Services;

use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class ErrorPageService
{
    /**
     * Statuses that get a dedicated page: Lucide icon (kebab-case name), the primary and
     * secondary recovery action, and whether the copy has an extra caption.
     *
     * Actions: `home`, `back`, `login`, `retry` (reload the same URL; only offered for safe GET requests).
     *
     * @var array<int, array{icon: string, primary: string, secondary: string|null, caption: bool}>
     */
    private const PAGES = [
        400 => ['icon' => 'circle-alert', 'primary' => 'back', 'secondary' => 'home', 'caption' => false],
        401 => ['icon' => 'user-round', 'primary' => 'login', 'secondary' => 'home', 'caption' => false],
        403 => ['icon' => 'shield-ban', 'primary' => 'back', 'secondary' => 'home', 'caption' => false],
        404 => ['icon' => 'compass', 'primary' => 'home', 'secondary' => null, 'caption' => true],
        405 => ['icon' => 'route-off', 'primary' => 'back', 'secondary' => 'home', 'caption' => false],
        419 => ['icon' => 'timer-off', 'primary' => 'retry', 'secondary' => 'login', 'caption' => false],
        429 => ['icon' => 'gauge', 'primary' => 'retry', 'secondary' => 'home', 'caption' => false],
        500 => ['icon' => 'server-crash', 'primary' => 'home', 'secondary' => 'retry', 'caption' => false],
        502 => ['icon' => 'unplug', 'primary' => 'retry', 'secondary' => 'home', 'caption' => false],
        503 => ['icon' => 'construction', 'primary' => 'home', 'secondary' => 'retry', 'caption' => false],
        504 => ['icon' => 'hourglass', 'primary' => 'retry', 'secondary' => 'home', 'caption' => false],
    ];

    /**
     * @return list<int>
     */
    public function statuses(): array
    {
        return array_keys(self::PAGES);
    }

    /**
     * Build the props for the given HTTP status, or null when the status has no dedicated page.
     *
     * A `retry` action reloads the URL, which would replay a non-idempotent request, so it
     * is dropped for anything but GET/HEAD and the page falls back to the homepage.
     *
     * @return array{status: int, statusName: string, icon: string, title: string, text: string, caption: string|null, primary: array{type: string, label: string}, secondary: array{type: string, label: string}|null, retryAfter: int|null, retryInLabel: string}|null
     */
    public function propsFor(int $status, ?Request $request = null, ?int $retryAfter = null): ?array
    {
        $page = self::PAGES[$status] ?? null;

        if ($page === null) {
            return null;
        }

        $canRetry = $request === null || $request->isMethodSafe();

        $actions = collect([$page['primary'], $page['secondary']])
            ->filter()
            ->reject(fn (string $type): bool => $type === 'retry' && ! $canRetry)
            ->unique()
            ->whenEmpty(fn ($actions) => $actions->push('home'))
            ->map(fn (string $type): array => ['type' => $type, 'label' => __("errors.action.{$type}")])
            ->values();

        return [
            'status' => $status,
            'statusName' => Response::$statusTexts[$status] ?? '',
            'icon' => $page['icon'],
            'title' => __("errors.{$status}.title"),
            'text' => __("errors.{$status}.text"),
            'caption' => $page['caption'] ? __("errors.{$status}.caption") : null,
            'primary' => $actions->first(),
            'secondary' => $actions->get(1),
            'retryAfter' => $status === 429 && $canRetry && $retryAfter > 0 ? min($retryAfter, 3600) : null,
            'retryInLabel' => __('errors.action.retry_in', ['seconds' => ':seconds']),
        ];
    }

    /**
     * Turn an exception response into the branded error page, keeping its status and
     * `Retry-After`. Falls back to a dependency-free Blade page when the Inertia
     * stack itself fails (database, cache or session down), so an error never turns into another error.
     */
    public function render(Request $request, Response $response): ?Response
    {
        $status = $response->getStatusCode();
        $retryAfter = (int) $response->headers->get('Retry-After');
        $props = $this->propsFor($status, $request, $retryAfter);

        if ($props === null) {
            return null;
        }

        try {
            // A 404 matches no route, so the `web` middleware group never ran: share the
            // translations, locales and layout props by running the Inertia middleware here.
            $rendered = app(HandleInertiaRequests::class)->handle(
                $request,
                fn (Request $request) => Inertia::render('error', $props)->toResponse($request),
            );
        } catch (Throwable) {
            $rendered = response()->view('errors.standalone', $props);
        }

        $rendered->setStatusCode($status);
        $rendered->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $rendered->headers->set('Cache-Control', 'no-store, private');

        if ($retryAfter > 0) {
            $rendered->headers->set('Retry-After', (string) $retryAfter);
        }

        return $rendered;
    }
}
