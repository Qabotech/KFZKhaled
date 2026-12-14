<?php

namespace Tests\Feature;

use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    public function test_pages_api_and_admin_send_security_headers(): void
    {
        foreach (['/', '/impressum', '/api/opening-hours', '/admin/login', '/does-not-exist'] as $uri) {
            $response = $this->get($uri);
            $response->assertHeader('X-Frame-Options', 'SAMEORIGIN')
                ->assertHeader('X-Content-Type-Options', 'nosniff')
                ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
                ->assertHeader('Content-Security-Policy', "frame-ancestors 'self'")
                ->assertHeaderMissing('X-Powered-By');
            $this->assertStringContainsString('camera=()', (string) $response->headers->get('Permissions-Policy'), $uri);
        }
    }

    public function test_hsts_only_over_https(): void
    {
        $this->get('/')->assertHeaderMissing('Strict-Transport-Security');
        $this->get('https://localhost/')->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    }

    public function test_public_pages_still_set_no_cookies(): void
    {
        $this->assertSame([], $this->get('/')->headers->getCookies());
    }
}
