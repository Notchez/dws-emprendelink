<?php

namespace Tests\Feature;

use App\Http\Middleware\AddSecurityHeaders;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    public function test_web_responses_include_baseline_security_headers(): void
    {
        $this->get(route('catalog.index'))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), geolocation=(), microphone=()')
            ->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_hsts_is_only_added_to_secure_production_responses_with_safe_defaults(): void
    {
        app()->detectEnvironment(fn (): string => 'production');
        config()->set('security.hsts_max_age', 60);
        config()->set('security.hsts_include_subdomains', false);

        try {
            $request = Request::create('https://example.test/catalogo');
            $response = app(AddSecurityHeaders::class)->handle(
                $request,
                fn (): Response => response('ok'),
            );

            $this->assertSame('max-age=60', $response->headers->get('Strict-Transport-Security'));
        } finally {
            app()->detectEnvironment(fn (): string => 'testing');
        }
    }
}
