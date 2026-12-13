<?php

namespace Tests\Feature\Admin;

use App\Models\Popup;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminPopupTest extends TestCase
{
    use RefreshDatabase;

    /** 1×1 PNG (fake()->image() needs the gd extension, which is not installed). */
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('public');
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2027-03-17 12:00', 'Europe/Berlin'));
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    private function admin(): static
    {
        return $this->actingAs(User::factory()->create());
    }

    private function png(string $name = 'aktion.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode(self::PNG));
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Reifenwechsel-Aktion',
            'body' => "20 % Rabatt\nbis Monatsende",
            'button_label' => 'Termin buchen',
            'button_url' => '/termin',
            'starts_on' => '2027-03-01',
            'ends_on' => '2027-03-31',
            'active' => '1',
        ], $overrides);
    }

    public function test_requires_login(): void
    {
        $this->get('/admin/popups')->assertRedirect('/admin/login');
        $this->post('/admin/popups', $this->payload())->assertRedirect('/admin/login');
        $this->assertDatabaseCount('popups', 0);
    }

    public function test_index_and_forms_render(): void
    {
        $popup = Popup::factory()->create(['title' => 'Betriebsurlaub']);

        $this->admin()->get('/admin/popups')->assertOk()->assertSee('Betriebsurlaub')->assertSee('Live')->assertSee('wird angezeigt');
        $this->get('/admin/popups/neu')->assertOk()->assertSee('Neues Popup');
        $this->get("/admin/popups/{$popup->id}/bearbeiten")->assertOk()->assertSee('Betriebsurlaub');
        $this->get('/admin/termine')->assertSee('href="'.route('admin.popups.index').'"', false);
    }

    public function test_create_with_image_update_and_replace_image(): void
    {
        $this->admin()->post('/admin/popups', $this->payload(['image' => $this->png()]))
            ->assertRedirect('/admin/popups');

        $popup = Popup::sole();
        $this->assertSame('Reifenwechsel-Aktion', $popup->title);
        $this->assertSame('2027-03-31', $popup->ends_on->toDateString());
        $this->assertTrue($popup->active);
        Storage::disk('public')->assertExists($popup->image_path);
        $oldImage = $popup->image_path;

        $this->put("/admin/popups/{$popup->id}", $this->payload(['title' => 'Neu', 'image' => $this->png('neu.png')]))
            ->assertRedirect('/admin/popups');

        $popup->refresh();
        $this->assertSame('Neu', $popup->title);
        Storage::disk('public')->assertMissing($oldImage);
        Storage::disk('public')->assertExists($popup->image_path);

        $this->put("/admin/popups/{$popup->id}", $this->payload(['remove_image' => '1']));
        Storage::disk('public')->assertMissing($popup->image_path);
        $this->assertNull($popup->fresh()->image_path);
    }

    public function test_large_images_are_accepted(): void
    {
        // No size cap of our own: only the server's PHP upload limit applies.
        $big = $this->png('gross.png')->size(10 * 1024);

        $this->admin()->post('/admin/popups', $this->payload(['image' => $big]))
            ->assertSessionHasNoErrors()
            ->assertRedirect('/admin/popups');

        Storage::disk('public')->assertExists(Popup::sole()->image_path);
    }

    public function test_toggle_and_delete(): void
    {
        $popup = Popup::factory()->create(['image_path' => UploadedFile::fake()->create('x.png')->store('popups', 'public')]);

        $this->admin()->post("/admin/popups/{$popup->id}/umschalten")->assertRedirect('/admin/popups');
        $this->assertFalse($popup->fresh()->active);

        $this->delete("/admin/popups/{$popup->id}")->assertRedirect('/admin/popups');
        $this->assertModelMissing($popup);
        Storage::disk('public')->assertMissing($popup->image_path);
    }

    public function test_validation_is_german(): void
    {
        $this->admin()->from('/admin/popups/neu')->post('/admin/popups', $this->payload([
            'title' => '',
            'button_url' => '',
            'starts_on' => '2027-03-10',
            'ends_on' => '2027-03-01',
        ]))->assertRedirect('/admin/popups/neu')->assertSessionHasErrors([
            'title' => 'Bitte einen Titel angeben.',
            'button_url' => 'Bitte einen Link für den Button angeben (oder die Beschriftung leeren).',
            'ends_on' => 'Das Enddatum darf nicht vor dem Startdatum liegen.',
        ]);
    }

    public function test_only_site_paths_and_https_links_are_allowed(): void
    {
        $this->admin();

        foreach (['javascript:alert(1)', 'http://example.com', '//evil.example', 'termin', 'https://'] as $url) {
            $this->post('/admin/popups', $this->payload(['button_url' => $url]))
                ->assertSessionHasErrors(['button_url' => 'Der Link muss mit / (z. B. /termin) oder https:// beginnen.']);
        }

        foreach (['/termin', '/#contact', 'https://www.instagram.com/kfzmeisterbetriebkhaled/'] as $url) {
            $this->post('/admin/popups', $this->payload(['button_url' => $url]))->assertSessionHasNoErrors();
        }
    }

    public function test_non_images_are_rejected(): void
    {
        // A real temp file: the content is sniffed (fake() would trust the ".png" name).
        $path = tempnam(sys_get_temp_dir(), 'popup');
        file_put_contents($path, '<?php echo 1;');

        $this->admin()->post('/admin/popups', $this->payload([
            'image' => new UploadedFile($path, 'aktion.png', null, null, true),
        ]))->assertSessionHasErrors('image');

        $this->assertDatabaseCount('popups', 0);
    }
}
