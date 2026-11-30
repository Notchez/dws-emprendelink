<?php

namespace Tests\Feature;

use App\Http\Middleware\AddSecurityHeaders;
use App\Http\Middleware\TrustDeploymentProxy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use InvalidArgumentException;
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

    public function test_only_the_configured_proxy_can_indicate_https(): void
    {
        config()->set('security.trusted_proxy_cidrs', '192.0.2.10, 2001:db8::/64');
        $middleware = app(TrustDeploymentProxy::class);
        try {
            foreach (['192.0.2.10' => true, '2001:db8::a' => true, '192.0.2.99' => false] as $ip => $secure) {
                $request = Request::create('http://emprendelink.test/', server: [
                    'REMOTE_ADDR' => $ip,
                    'HTTP_X_FORWARDED_PROTO' => 'https',
                    'HTTP_X_FORWARDED_HOST' => 'forwarded.example.test',
                ]);

                $middleware->handle($request, fn (): Response => response('ok'));
                $this->assertSame($secure, $request->isSecure());
                $this->assertSame('emprendelink.test', $request->getHost());
            }
        } finally {
            Request::setTrustedProxies([], 0);
        }
    }

    public function test_proxy_configuration_rejects_unrestricted_trust(): void
    {
        try {
            foreach (['*', 'REMOTE_ADDR', '0.0.0.0/0', '::/0'] as $entry) {
                config()->set('security.trusted_proxy_cidrs', $entry);
                try {
                    app(TrustDeploymentProxy::class)->handle(Request::create('/'), fn (): Response => response('ok'));
                    $this->fail('El proxy sin restricción debe rechazarse.');
                } catch (InvalidArgumentException $exception) {
                    $this->assertStringContainsString('TRUSTED_PROXY_CIDRS', $exception->getMessage());
                }
            }
        } finally {
            Request::setTrustedProxies([], 0);
        }
    }
}
