<?php

namespace Tests\Feature;

use App\Models\Popup;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PopupApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        // 23:30 in Berlin is already the next day in UTC: dates must follow the shop timezone.
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2027-03-17 23:30', 'Europe/Berlin'));
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    public function test_null_without_a_live_popup_and_no_cookies(): void
    {
        Popup::factory()->create(['active' => false]);
        Popup::factory()->create(['ends_on' => '2027-03-16']);
        Popup::factory()->create(['starts_on' => '2027-03-18']);

        $response = $this->getJson('/api/popup')->assertOk()->assertExactJson(['popup' => null]);

        $this->assertSame([], $response->headers->getCookies());
    }

    public function test_date_window_is_inclusive_in_shop_time(): void
    {
        $popup = Popup::factory()->create(['starts_on' => '2027-03-17', 'ends_on' => '2027-03-17']);

        $this->getJson('/api/popup')->assertJsonPath('popup.id', $popup->id);
    }

    public function test_newest_live_popup_wins_and_shape(): void
    {
        Popup::factory()->create(['title' => 'Alt']);
        $new = Popup::factory()->create([
            'title' => 'Neu',
            'body' => "Zeile 1\nZeile 2",
            'button_label' => 'Mehr',
            'button_url' => '/#services',
            'image_path' => 'popups/bild.png',
        ]);
        Storage::disk('public')->put('popups/bild.png', 'x');

        $this->getJson('/api/popup')
            ->assertOk()
            ->assertHeader('Cache-Control', 'max-age=60, public')
            ->assertJsonPath('popup.id', $new->id)
            ->assertJsonPath('popup.version', $new->updated_at->timestamp)
            ->assertJsonPath('popup.title', 'Neu')
            ->assertJsonPath('popup.body', "Zeile 1\nZeile 2")
            ->assertJsonPath('popup.button', ['label' => 'Mehr', 'url' => '/#services'])
            ->assertJsonPath('popup.imageUrl', "/popup-bild/{$new->id}?v={$new->updated_at->timestamp}");
    }

    public function test_no_button_without_label_and_url(): void
    {
        Popup::factory()->create(['button_label' => null, 'button_url' => null]);

        $this->getJson('/api/popup')->assertJsonPath('popup.button', null)->assertJsonPath('popup.imageUrl', null);
    }

    public function test_image_route_streams_the_file_or_404(): void
    {
        Storage::disk('public')->put('popups/bild.png', 'PNGDATA');
        $withImage = Popup::factory()->create(['image_path' => 'popups/bild.png']);
        $withoutImage = Popup::factory()->create();

        $response = $this->get("/popup-bild/{$withImage->id}")->assertOk();
        $this->assertSame('PNGDATA', $response->streamedContent());
        $this->assertSame([], $response->headers->getCookies());

        $this->get("/popup-bild/{$withoutImage->id}")->assertNotFound();
        $this->get('/popup-bild/999')->assertNotFound();
    }
}
