<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RoutesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Tests must not depend on a built Vite manifest.
        $this->withoutVite();
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function pages(): array
    {
        return [
            'home' => ['/', 'Kfz Meisterbetrieb Khaled - Auto Reparaturen, Inspektionen &amp; Service', 'https://kfzmeisterkhaled.de/'],
            'impressum' => ['/impressum', 'Impressum - Kfz Meisterbetrieb Khaled', 'https://kfzmeisterkhaled.de/impressum'],
            'datenschutz' => ['/datenschutz', 'Datenschutz - Kfz Meisterbetrieb Khaled', 'https://kfzmeisterkhaled.de/datenschutz'],
            'agb' => ['/agb', 'AGB - Kfz Meisterbetrieb Khaled', 'https://kfzmeisterkhaled.de/agb'],
            'ueber uns' => ['/ueber-uns', 'Über uns - Kfz Meisterbetrieb Khaled', 'https://kfzmeisterkhaled.de/ueber-uns'],
            'kontakt' => ['/kontakt', 'Kontakt - Kfz Meisterbetrieb Khaled', 'https://kfzmeisterkhaled.de/kontakt'],
            'leistungen' => ['/leistungen', 'Leistungen - Kfz Meisterbetrieb Khaled', 'https://kfzmeisterkhaled.de/leistungen'],
        ];
    }

    #[DataProvider('pages')]
    public function test_page_renders_shell_with_its_own_seo_meta(string $uri, string $title, string $canonical): void
    {
        $response = $this->get($uri);

        $response->assertOk();
        $response->assertSee("<title>{$title}</title>", false);
        $response->assertSee('<link rel="canonical" href="'.$canonical.'">', false);
        $response->assertSee('<meta property="og:url" content="'.$canonical.'">', false);
        $response->assertSee('<meta property="og:image" content="https://kfzmeisterkhaled.de/media/Logo.png">', false);
        $response->assertSee('<meta name="description"', false);
        $response->assertSee('<div id="app"', false);
        $response->assertDontSee('name="robots"', false);
    }

    public function test_html_document_starts_with_doctype(): void
    {
        $this->assertStringStartsWith('<!DOCTYPE html>', $this->get('/')->getContent());
    }

    public function test_loader_is_rendered_on_home_only(): void
    {
        $this->get('/')->assertSee('id="loader-wrapper"', false);
        $this->get('/impressum')->assertDontSee('id="loader-wrapper"', false);
    }

    public function test_loader_has_no_artificial_delay(): void
    {
        $html = $this->get('/')->getContent();

        $this->assertStringContainsString("window.addEventListener('load', hideLoader);", $html);
        $this->assertStringNotContainsString('1500', $html);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function legacyRedirects(): array
    {
        return [
            'index.html' => ['/index.html', '/'],
            'impressum.html' => ['/impressum.html', '/impressum'],
            'datenschutz.html' => ['/datenschutz.html', '/datenschutz'],
            'AGB.html' => ['/AGB.html', '/agb'],
            'agb.html' => ['/agb.html', '/agb'],
            'nav.html' => ['/nav.html', '/'],
            'footer.html' => ['/footer.html', '/'],
            'head.html' => ['/head.html', '/'],
        ];
    }

    #[DataProvider('legacyRedirects')]
    public function test_legacy_url_redirects_permanently(string $from, string $to): void
    {
        $this->get($from)->assertStatus(301)->assertRedirect($to);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function allResponses(): array
    {
        return [
            'home' => ['/'],
            'impressum' => ['/impressum'],
            'datenschutz' => ['/datenschutz'],
            'agb' => ['/agb'],
            'ueber uns' => ['/ueber-uns'],
            'kontakt' => ['/kontakt'],
            'leistungen' => ['/leistungen'],
            'konto' => ['/konto'],
            'konto anmelden' => ['/konto/anmelden'],
            'konto registrieren' => ['/konto/registrieren'],
            'konto passwort vergessen' => ['/konto/passwort-vergessen'],
            'konto passwort neu' => ['/konto/passwort-neu?token=abc&email=a%40b.de'],
            'popup api' => ['/api/popup'],
            'opening hours api' => ['/api/opening-hours'],
            'redirect' => ['/index.html'],
            '404' => ['/does-not-exist'],
        ];
    }

    #[DataProvider('allResponses')]
    public function test_no_cookies_are_set_before_consent(string $uri): void
    {
        $response = $this->get($uri);

        $this->assertSame([], $response->headers->getCookies(), "{$uri} must not set cookies");
        $this->assertFalse($response->headers->has('Set-Cookie'), "{$uri} must not send Set-Cookie");
    }

    public function test_home_does_not_load_google_fonts(): void
    {
        $this->get('/')->assertDontSee('fonts.googleapis.com', false)->assertDontSee('fonts.gstatic.com', false);
    }

    public function test_about_page_does_not_load_google_fonts(): void
    {
        $this->get('/ueber-uns')->assertOk()->assertDontSee('fonts.googleapis.com', false);
    }

    public function test_no_page_loads_fonts_or_styles_from_third_parties(): void
    {
        foreach (['/', '/leistungen', '/kontakt', '/ueber-uns', '/termin', '/impressum', '/datenschutz', '/agb', '/konto/anmelden', '/does-not-exist'] as $uri) {
            $this->get($uri)
                ->assertDontSee('fonts.googleapis.com', false)
                ->assertDontSee('fonts.gstatic.com', false)
                ->assertDontSee('cdnjs.cloudflare.com', false);
        }
    }

    public function test_unknown_url_returns_404_with_noindex_shell(): void
    {
        $response = $this->get('/does-not-exist');

        $response->assertNotFound();
        $response->assertSee('<title>Seite nicht gefunden - Kfz Meisterbetrieb Khaled</title>', false);
        $response->assertSee('<meta name="robots" content="noindex">', false);
        $response->assertDontSee('rel="canonical"', false);
        $response->assertSee('data-page="notFound"', false);
    }

    public static function accountPages(): array
    {
        return [
            'konto' => ['/konto', 'Mein Konto - Kfz Meisterbetrieb Khaled'],
            'anmelden' => ['/konto/anmelden', 'Anmelden - Kfz Meisterbetrieb Khaled'],
            'registrieren' => ['/konto/registrieren', 'Konto erstellen - Kfz Meisterbetrieb Khaled'],
            'passwort vergessen' => ['/konto/passwort-vergessen', 'Passwort vergessen - Kfz Meisterbetrieb Khaled'],
            'passwort neu' => ['/konto/passwort-neu', 'Neues Passwort - Kfz Meisterbetrieb Khaled'],
        ];
    }

    #[DataProvider('accountPages')]
    public function test_account_pages_render_the_spa_shell_with_noindex(string $uri, string $title): void
    {
        $this->get($uri)
            ->assertOk()
            ->assertSee("<title>{$title}</title>", false)
            ->assertSee('<meta name="robots" content="noindex">', false)
            ->assertSee('<div id="app"', false);
    }
}
