<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\BlockedSlot;
use App\Models\Service;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminBlockedSlotTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2027-03-17 08:00', 'Europe/Berlin'));
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    public function test_requires_login(): void
    {
        $this->get('/admin/sperrzeiten')->assertRedirect('/admin/login');
        $this->post('/admin/sperrzeiten', ['date_from' => '2027-03-18', 'whole_day' => '1'])->assertRedirect('/admin/login');
        $this->assertSame(0, BlockedSlot::count());
    }

    public function test_block_whole_days_range_removes_them_from_booking(): void
    {
        $this->actingAs(User::factory()->create());
        $service = Service::factory()->create();

        $this->post('/admin/sperrzeiten', ['date_from' => '2027-03-18', 'date_to' => '2027-03-20', 'whole_day' => '1', 'reason' => 'Urlaub'])
            ->assertRedirect('/admin/sperrzeiten')
            ->assertSessionHas('status', 'Sperrzeit gespeichert.');

        $this->assertSame(['2027-03-18', '2027-03-19', '2027-03-20'], BlockedSlot::orderBy('date')->get()->map(fn ($b) => $b->date->toDateString())->all());

        $days = collect($this->getJson('/api/appointments/days?month=2027-03&services[]='.$service->id)->json('days'))->pluck('bookable', 'date');
        $this->assertFalse($days['2027-03-19']);
        $this->assertTrue($days['2027-03-22']);

        $this->get('/admin/sperrzeiten')->assertSee('Urlaub')->assertSee('Ganzer Tag');
    }

    public function test_partial_block_and_conflict_warning(): void
    {
        $this->actingAs(User::factory()->create());
        $appointment = Appointment::factory()->at('2027-03-18 10:00')->create();

        $this->post('/admin/sperrzeiten', ['date_from' => '2027-03-18', 'whole_day' => '0', 'start_time' => '09:00', 'end_time' => '12:00'])
            ->assertSessionHas('status', fn (string $s) => str_contains($s, 'wurden NICHT storniert') && str_contains($s, $appointment->reference));

        $block = BlockedSlot::sole();
        $this->assertFalse($block->isWholeDay());
        $this->get('/admin/sperrzeiten')->assertSee('09:00–12:00 Uhr');
    }

    public function test_validation(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post('/admin/sperrzeiten', ['date_from' => '2027-03-16', 'whole_day' => '1'])
            ->assertSessionHasErrors(['date_from' => 'Das Datum darf nicht in der Vergangenheit liegen.']);
        $this->post('/admin/sperrzeiten', ['date_from' => '2027-03-18', 'whole_day' => '0', 'start_time' => '12:00', 'end_time' => '10:00'])
            ->assertSessionHasErrors(['end_time' => 'Die Endzeit muss nach der Startzeit liegen.']);
        $this->post('/admin/sperrzeiten', ['date_from' => '2027-03-18', 'whole_day' => '0'])
            ->assertSessionHasErrors(['start_time', 'end_time']);
        $this->post('/admin/sperrzeiten', ['date_from' => '2027-03-18', 'date_to' => '2027-06-30', 'whole_day' => '1'])
            ->assertSessionHasErrors(['date_to' => 'Bitte höchstens 60 Tage auf einmal sperren.']);

        $this->assertSame(0, BlockedSlot::count());
    }

    public function test_delete(): void
    {
        $this->actingAs(User::factory()->create());
        $block = BlockedSlot::factory()->create(['date' => '2027-03-18']);

        $this->delete("/admin/sperrzeiten/{$block->id}")->assertRedirect('/admin/sperrzeiten');
        $this->assertModelMissing($block);
    }
}
