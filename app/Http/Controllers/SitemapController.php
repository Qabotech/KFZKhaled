<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

/**
 * /sitemap.xml from the SEO page list (resources/js/data/seo.json): every
 * page with a path that is not marked noindex. New pages appear automatically.
 */
final class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $seo = config('seo');
        $baseUrl = rtrim($seo['baseUrl'], '/');

        $urls = collect($seo['pages'])
            ->filter(fn (array $page): bool => ($page['path'] ?? null) !== null && ! str_contains((string) ($page['robots'] ?? ''), 'noindex'))
            ->map(fn (array $page): string => $baseUrl.$page['path'])
            ->values();

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n"
            .$urls->map(fn (string $url): string => '  <url><loc>'.e($url).'</loc></url>')->implode("\n")."\n"
            .'</urlset>'."\n";

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
