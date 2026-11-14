<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

/**
 * Serves the Vue SPA shell with server-rendered, per-page SEO meta.
 */
final class SpaController extends Controller
{
    public function show(string $page): Response
    {
        return $this->render($page);
    }

    public function notFound(): Response
    {
        return $this->render('notFound', 404);
    }

    private function render(string $page, int $status = 200): Response
    {
        $seo = config('seo');
        $meta = $seo['pages'][$page];
        $baseUrl = rtrim($seo['baseUrl'], '/');

        return response()->view('app', [
            'page' => $page,
            'meta' => $meta,
            'canonical' => $meta['path'] !== null ? $baseUrl.$meta['path'] : null,
            'ogImage' => $baseUrl.$seo['ogImage'],
        ], $status);
    }
}
