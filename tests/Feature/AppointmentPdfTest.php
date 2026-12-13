<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Appointments\AppointmentPdfController;
use App\Models\Appointment;
use App\Models\Service;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AppointmentPdfTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2027-03-17 08:00', 'Europe/Berlin'));
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    private function appointment(array $attributes = [], ?AppointmentStatus $status = null): Appointment
    {
        $factory = Appointment::factory()->at('2027-03-18 10:00');
        $appointment = ($status ? $factory->status($status) : $factory)->create($attributes + ['customer_name' => 'Jörg Müller']);
        $appointment->services()->attach(Service::factory()->create(['name' => 'Ölwechsel']), ['duration_minutes' => 60, 'price_from' => 89.5]);

        return $appointment->load('services');
    }

    private function html(Appointment $appointment): string
    {
        return view('pdf.appointment', AppointmentPdfController::viewData($appointment))->render();
    }

    public function test_download_is_a_private_pdf_without_cookies(): void
    {
        $appointment = $this->appointment();

        $response = $this->get("/termin/{$appointment->cancellation_token}/pdf")->assertOk();

        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringContainsString("attachment; filename=Termin-{$appointment->reference}.pdf", $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertStringStartsWith('%PDF', $response->getContent());
        $this->assertSame([], $response->headers->getCookies());
    }

    public function test_unknown_or_malformed_tokens_are_not_found(): void
    {
        $this->get('/termin/'.Str::uuid().'/pdf')->assertNotFound();
        $this->get('/termin/not-a-token/pdf')->assertNotFound();
    }

    public function test_content_is_german_and_complete(): void
    {
        $appointment = $this->appointment(['notes' => 'Quietscht beim Bremsen']);
        $html = $this->html($appointment);

        foreach ([
            'Terminbestätigung', $appointment->reference, 'Donnerstag, 18. März 2027', '10:00 – 11:00 Uhr',
            'Ölwechsel', 'ab 89,50 €', 'ESW-AB 123', 'VW Golf', 'Jörg Müller', 'Quietscht beim Bremsen',
            "/termin/{$appointment->cancellation_token}/stornieren",
        ] as $expected) {
            $this->assertStringContainsString(e($expected), $html, $expected);
        }
    }

    public function test_cancelled_appointment_is_stamped_and_has_no_cancel_link(): void
    {
        $html = $this->html($this->appointment(status: AppointmentStatus::Cancelled));

        $this->assertStringContainsString('STORNIERT', $html);
        $this->assertStringNotContainsString('/stornieren', $html);
    }

    public function test_pending_appointment_is_a_request(): void
    {
        $html = $this->html($this->appointment(status: AppointmentStatus::Pending));

        $this->assertStringContainsString('Terminanfrage', $html);
        $this->assertStringContainsString('noch nicht bestätigt', $html);
    }
}
