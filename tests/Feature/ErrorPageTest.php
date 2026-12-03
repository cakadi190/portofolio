<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Services\ErrorPageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use Symfony\Component\HttpKernel\Exception\HttpException;

beforeEach(function () {
    // Laravel's debug page replaces 5xx responses while debugging; production behaviour is under test.
    config(['app.debug' => false]);

    foreach ([400, 401, 403, 405, 419, 429, 500, 502, 503, 504] as $status) {
        Route::get("/_test-error/{$status}", fn () => abort($status));
    }
    Route::post('/_test-error/post-419', fn () => abort(419));
    Route::get('/_test-error/retry-after', fn () => abort(429, '', ['Retry-After' => '30']));
});

test('an unknown public url renders the inertia error page with a 404 status', function () {
    $this->get('/halaman-yang-tidak-ada')
        ->assertNotFound()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertInertia(fn (Assert $page) => $page
            ->component('error')
            ->where('status', 404)
            ->where('statusName', 'Not Found')
            ->where('icon', 'compass')
            ->where('title', 'HIHU!!!! Halaman Gak Ketemu!')
            ->where('caption', 'Wis, daripada kesasar tambah adoh.')
            ->where('primary.type', 'home')
            ->where('secondary', null));
});

test('every supported status keeps its real status code and has copy in both languages', function (int $status) {
    $this->get("/_test-error/{$status}")
        ->assertStatus($status)
        ->assertInertia(fn (Assert $page) => $page->component('error')->where('status', $status));

    foreach (['id', 'en'] as $locale) {
        app()->setLocale($locale);
        $props = app(ErrorPageService::class)->propsFor($status);

        expect($props['title'])->not->toStartWith('errors.')
            ->and($props['text'])->not->toStartWith('errors.')
            ->and($props['primary']['label'])->not->toStartWith('errors.');
    }
})->with([400, 401, 403, 405, 419, 429, 500, 502, 503, 504]);

test('copy follows the active locale', function () {
    $this->get('/en/blog/slug-yang-tidak-ada')
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page
            ->where('title', 'WHOOPS!!!! Page Not Found!')
            ->where('primary.label', 'Back to Home'));
});

test('recovery actions are contextual', function () {
    $service = app(ErrorPageService::class);

    expect($service->propsFor(401)['primary']['type'])->toBe('login')
        ->and($service->propsFor(405)['primary']['type'])->toBe('back')
        ->and($service->propsFor(502)['primary']['type'])->toBe('retry');
});

test('retry is never offered for non-idempotent requests', function () {
    $props = app(ErrorPageService::class)->propsFor(504, Request::create('/x', 'POST'));

    expect($props['primary']['type'])->toBe('home')
        ->and($props['secondary'])->toBeNull();

    $this->post('/_test-error/post-419')
        ->assertStatus(419)
        ->assertInertia(fn (Assert $page) => $page->where('primary.type', 'login'));
});

test('retry-after is preserved and exposed to the countdown', function () {
    $this->get('/_test-error/retry-after')
        ->assertStatus(429)
        ->assertHeader('Retry-After', '30')
        ->assertInertia(fn (Assert $page) => $page->where('retryAfter', 30));
});

test('json requests keep the structured json error response', function () {
    $this->getJson('/halaman-yang-tidak-ada')
        ->assertNotFound()
        ->assertJsonStructure(['message'])
        ->assertJsonMissingPath('component');

    $this->getJson('/_test-error/403')->assertForbidden()->assertJsonStructure(['message']);
});

test('the error page does not leak internals in production mode', function () {
    Route::get('/_test-error/boom', fn () => throw new RuntimeException('secret-db-password'));

    $this->get('/_test-error/boom')
        ->assertStatus(500)
        ->assertDontSee('secret-db-password')
        ->assertDontSee('RuntimeException');
});

test('a standalone page is rendered when the inertia stack fails', function () {
    $this->mock(HandleInertiaRequests::class)
        ->shouldReceive('handle')->andThrow(new HttpException(500, 'database down'));

    $this->get('/halaman-yang-tidak-ada')
        ->assertNotFound()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertSee('HIHU!!!! Halaman Gak Ketemu!')
        ->assertSee('noindex,nofollow', false)
        ->assertSee('HTTP 404 &middot; Not Found', false)
        ->assertSee('Balik ke Beranda')
        ->assertDontSee('<nav', false)
        ->assertDontSee('database down');
});

test('unmapped statuses have no dedicated page', function () {
    expect(app(ErrorPageService::class)->propsFor(418))->toBeNull();
});
