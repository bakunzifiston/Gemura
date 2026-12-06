<?php

namespace Tests\Feature;

use Illuminate\Routing\Route as LaravelRoute;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Gate G9: no route can be added without deliberate protection.
 */
class RouteProtectionTest extends TestCase
{
    /** Routes that are intentionally reachable without authentication. */
    private const PUBLIC = [
        'GET /login', 'POST /login',
        'GET /forgot-password', 'POST /forgot-password',
        'GET /reset-password/{token}', 'POST /reset-password',
        'GET /locale/{locale}',
        'GET /up',
    ];

    public function test_every_route_requires_authentication_unless_explicitly_public(): void
    {
        $unprotected = [];

        foreach (Route::getRoutes() as $route) {
            /** @var LaravelRoute $route */
            $uri = '/'.ltrim($route->uri(), '/');

            foreach (array_diff($route->methods(), ['HEAD']) as $method) {
                $key = "{$method} {$uri}";
                $middleware = Route::gatherRouteMiddleware($route);
                $protected = in_array('auth', $middleware, true);

                if (! $protected && ! in_array($key, self::PUBLIC, true)) {
                    $unprotected[] = $key;
                }
            }
        }

        $this->assertSame([], $unprotected, 'Routes without auth middleware that are not on the public allow-list.');
    }

    public function test_every_state_changing_route_goes_through_csrf_protection(): void
    {
        foreach (Route::getRoutes() as $route) {
            if (array_intersect($route->methods(), ['POST', 'PUT', 'PATCH', 'DELETE'])) {
                $this->assertContains('web', $route->gatherMiddleware(), $route->uri().' must be in the web group (CSRF + session)');
            }
        }
    }

    public function test_account_scoped_and_platform_routes_carry_their_guards(): void
    {
        foreach (Route::getRoutes() as $route) {
            $uri = $route->uri();
            $middleware = Route::gatherRouteMiddleware($route);

            if (str_starts_with($uri, 'platform/')) {
                $this->assertNotEmpty(array_filter($middleware, fn ($m) => is_string($m) && str_starts_with($m, 'can:platform.')), "{$uri} needs a platform permission");
            }

            foreach (config('crud.resources') as $class) {
                $resource = app($class);
                $isAccountRoute = $resource->scope() === 'account' && ($uri === $resource->slug() || str_starts_with($uri, $resource->slug().'/'));
                $isPlatformRoute = $resource->scope() === 'platform' && str_starts_with($uri, 'platform/'.$resource->slug());

                if ($isAccountRoute) {
                    $this->assertContains('account', $middleware, "{$uri} needs the active-account middleware");
                }

                if ($isPlatformRoute) {
                    $this->assertContains('can:'.$resource->platformPermission(), $middleware, "{$uri} needs its platform permission");
                }
            }
        }
    }

    public function test_security_headers_are_sent(): void
    {
        $response = $this->get('/login');

        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_a_content_security_policy_blocks_inline_script_and_framing(): void
    {
        $csp = (string) $this->get('/login')->headers->get('Content-Security-Policy');

        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertDoesNotMatchRegularExpression("/script-src[^;]*'unsafe-inline'/", $csp);
    }

    public function test_views_contain_no_inline_scripts_inline_handlers_or_unescaped_output(): void
    {
        $offenders = [];

        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views'))) as $file) {
            if (! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }

            $source = file_get_contents($file->getPathname());

            if (preg_match('/<script\b|\son(click|change|submit|load|error|mouseover)\s*=|javascript:|\{!!/i', $source)) {
                $offenders[] = str_replace(resource_path('views').'/', '', $file->getPathname());
            }
        }

        $this->assertSame([], $offenders, 'Inline scripts/handlers and {!! !!} are forbidden: they defeat the CSP and output escaping.');
    }

    public function test_session_cookie_is_http_only_and_same_site(): void
    {
        $this->assertTrue(config('session.http_only'));
        $this->assertContains(config('session.same_site'), ['lax', 'strict']);
    }
}
