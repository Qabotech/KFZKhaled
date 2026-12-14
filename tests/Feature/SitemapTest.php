<?php

namespace Tests\Feature;

use Tests\TestCase;

class SitemapTest extends TestCase
{
    public function test_sitemap_lists_indexable_pages_only(): void
    {
        $response = $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8');

        foreach (['/', '/leistungen', '/kontakt', '/ueber-uns', '/termin', '/impressum', '/datenschutz', '/agb'] as $path) {
            $response->assertSee('<loc>https://kfzmeisterkhaled.de'.$path.'</loc>', false);
        }
        $response->assertDontSee('/konto', false);

        $this->assertNotFalse(simplexml_load_string($response->getContent()));
        $this->assertSame([], $response->headers->getCookies());
    }
}
