<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_requires_login(): void
    {
        $this->get('/admin/leistungen')->assertRedirect('/admin/login');
    }

    public function test_create_with_german_price(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post('/admin/leistungen', [
            'name' => 'Achsvermessung',
            'duration_minutes' => 45,
            'price_from' => '79,90',
            'active' => '1',
        ])->assertRedirect('/admin/leistungen');

        $service = Service::sole();
        $this->assertSame('79.90', $service->price_from);
        $this->assertTrue($service->active);
        $this->assertSame(0, $service->sort_order);

        $this->get('/admin/leistungen')->assertSee('Achsvermessung')->assertSee('79,90');
    }

    public function test_update_and_deactivate_keeps_existing_appointments(): void
    {
        $this->actingAs(User::factory()->create());
        $service = Service::factory()->create(['name' => 'Ölwechsel', 'duration_minutes' => 60, 'price_from' => 49]);
        $appointment = Appointment::factory()->create();
        $appointment->services()->attach($service, ['duration_minutes' => 60, 'price_from' => 49]);

        $this->put("/admin/leistungen/{$service->id}", [
            'name' => 'Ölwechsel inkl. Filter',
            'duration_minutes' => 30,
            'price_from' => '',
            'sort_order' => 5,
            'active' => '0',
        ])->assertRedirect('/admin/leistungen');

        $service->refresh();
        $this->assertSame('Ölwechsel inkl. Filter', $service->name);
        $this->assertNull($service->price_from);
        $this->assertFalse($service->active);
        $this->assertSame(60, $appointment->services()->first()->pivot->duration_minutes);

        $this->getJson('/api/appointments/bootstrap')->assertJsonCount(0, 'services');
    }

    public function test_validation(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post('/admin/leistungen', ['name' => '', 'duration_minutes' => 2, 'price_from' => 'abc'])
            ->assertSessionHasErrors([
                'name' => 'Bitte einen Namen angeben.',
                'duration_minutes' => 'Die Dauer muss zwischen 5 und 600 Minuten liegen.',
                'price_from' => 'Bitte einen gültigen Preis angeben (z. B. 49,90) oder leer lassen.',
            ]);

        $this->assertSame(0, Service::count());
    }
}
