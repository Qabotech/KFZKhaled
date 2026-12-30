<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Mail\AppointmentBookedMail;
use App\Mail\AppointmentNotificationMail;
use App\Models\Appointment;
use App\Models\Service;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** Fahrzeugschein upload in booking step 4 (Kontakt); required unless switched off. */
class VehicleRegistrationUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2027-03-17 08:00', 'Europe/Berlin'));
        Storage::fake(Appointment::REGISTRATION_DISK);
        Mail::fake();
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    /** Multipart booking as the wizard sends it when a file is attached. */
    private function book(?UploadedFile $file, string $startsAt = '2027-03-18T10:00'): TestResponse
    {
        $service = Service::factory()->create(['duration_minutes' => 60]);

        return $this->post('/api/appointments', array_filter([
            'services' => [$service->id],
            'vehicle_plate' => 'ESW-AB 123',
            'vehicle_make' => 'Opel',
            'starts_at' => $startsAt,
            'customer_name' => 'Erika Muster',
            'email' => 'erika@example.com',
            'phone' => '05656 123',
            'privacy' => '1',
            'vehicle_registration' => $file,
        ]), ['Accept' => 'application/json']);
    }

    private function storedFiles(): array
    {
        return Storage::disk(Appointment::REGISTRATION_DISK)->allFiles(Appointment::REGISTRATION_DIR);
    }

    public function test_upload_is_stored_privately_and_attached_to_the_shop_mail_only(): void
    {
        $this->book(UploadedFile::fake()->create('schein.pdf', 300, 'application/pdf'))->assertCreated();

        $appointment = Appointment::sole();
        $this->assertNotNull($appointment->vehicle_registration_path);
        $this->assertStringStartsWith('fahrzeugscheine/', $appointment->vehicle_registration_path);
        $this->assertSame([$appointment->vehicle_registration_path], $this->storedFiles());
        $this->assertFalse(Storage::disk('public')->exists($appointment->vehicle_registration_path));

        Mail::assertSent(AppointmentNotificationMail::class, function (AppointmentNotificationMail $mail) use ($appointment): bool {
            $attachments = $mail->attachments();

            return count($attachments) === 1
                && $attachments[0]->as === $appointment->vehicleRegistrationFilename()
                && $attachments[0]->attachWith(fn () => null, fn ($data) => $data())
                    === Storage::disk(Appointment::REGISTRATION_DISK)->get($appointment->vehicle_registration_path);
        });
        Mail::assertSent(AppointmentBookedMail::class, fn (AppointmentBookedMail $mail): bool => count($mail->attachments()) === 1); // only the .ics
    }

    public function test_photo_upload_works(): void
    {
        $this->book(UploadedFile::fake()->create('schein.jpg', 800, 'image/jpeg'))->assertCreated();

        $this->assertStringEndsWith('.jpg', Appointment::sole()->vehicleRegistrationFilename());
    }

    public function test_booking_without_upload_still_works(): void
    {
        $this->book(null)->assertCreated();

        $this->assertNull(Appointment::sole()->vehicle_registration_path);
        $this->assertSame([], $this->storedFiles());
        Mail::assertSent(AppointmentNotificationMail::class, fn (AppointmentNotificationMail $mail): bool => $mail->attachments() === []);
    }

    public function test_wrong_type_or_too_large_is_rejected_in_german(): void
    {
        $this->book(UploadedFile::fake()->create('schein.exe', 10, 'application/x-msdownload'))
            ->assertUnprocessable()
            ->assertJsonPath('errors.vehicle_registration.0', 'Bitte laden Sie den Fahrzeugschein als Foto (JPG, PNG, HEIC) oder PDF hoch.');

        $this->book(UploadedFile::fake()->create('schein.pdf', 10241, 'application/pdf'))
            ->assertUnprocessable()
            ->assertJsonPath('errors.vehicle_registration.0', 'Der Fahrzeugschein darf höchstens 10 MB groß sein.');

        $this->assertSame(0, Appointment::count());
        $this->assertSame([], $this->storedFiles());
    }

    public function test_file_is_discarded_when_the_slot_is_taken(): void
    {
        Appointment::factory()->at('2027-03-18 10:00')->create();

        $this->book(UploadedFile::fake()->create('schein.pdf', 100, 'application/pdf'))->assertStatus(409);

        $this->assertSame([], $this->storedFiles());
    }

    public function test_admin_can_download_and_guests_cannot(): void
    {
        $this->book(UploadedFile::fake()->create('schein.pdf', 100, 'application/pdf'))->assertCreated();
        $appointment = Appointment::sole();
        $url = "/admin/termine/{$appointment->id}/fahrzeugschein";

        $this->get($url)->assertRedirect();

        $this->actingAs(User::factory()->create());
        $this->get('/admin/termine?from=2027-03-17')->assertSee('Herunterladen');
        $this->get($url)
            ->assertOk()
            ->assertDownload($appointment->vehicleRegistrationFilename());

        $without = Appointment::factory()->at('2027-03-19 10:00')->create();
        $this->get("/admin/termine/{$without->id}/fahrzeugschein")->assertNotFound();
    }

    public function test_admin_can_view_images_and_pdfs_inline(): void
    {
        $this->book(UploadedFile::fake()->create('schein.jpg', 100, 'image/jpeg'))->assertCreated();
        $appointment = Appointment::sole();
        $url = "/admin/termine/{$appointment->id}/fahrzeugschein/ansehen";

        $this->get($url)->assertRedirect();

        $this->actingAs(User::factory()->create());
        $this->get('/admin/termine?from=2027-03-17')
            ->assertSee('Fahrzeugschein ansehen')
            ->assertSee('data-registration-kind="image"', false)
            ->assertSee('registration-viewer', false);

        $response = $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->assertStringStartsWith('inline', $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('sandbox', $response->headers->get('Content-Security-Policy'));
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));

        $pdf = Appointment::factory()->at('2027-03-19 10:00')->create(['vehicle_registration_path' => 'fahrzeugscheine/x.pdf']);
        Storage::disk(Appointment::REGISTRATION_DISK)->put('fahrzeugscheine/x.pdf', '%PDF-1.4');
        // PDFs must not be sandboxed (the browser's PDF viewer would break);
        // only the global anti-framing policy applies.
        $this->get("/admin/termine/{$pdf->id}/fahrzeugschein/ansehen")
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Security-Policy', "frame-ancestors 'self'");
    }

    public function test_heic_is_download_only(): void
    {
        $this->actingAs(User::factory()->create());
        $heic = Appointment::factory()->at('2027-03-19 10:00')->create(['vehicle_registration_path' => 'fahrzeugscheine/x.heic']);
        Storage::disk(Appointment::REGISTRATION_DISK)->put('fahrzeugscheine/x.heic', 'heic');

        $this->get('/admin/termine?from=2027-03-17')
            ->assertDontSee('Fahrzeugschein ansehen')
            ->assertSee('Herunterladen');
        $this->get("/admin/termine/{$heic->id}/fahrzeugschein/ansehen")->assertStatus(415);
    }

    public function test_file_is_deleted_on_cancellation(): void
    {
        $this->book(UploadedFile::fake()->create('schein.pdf', 100, 'application/pdf'))->assertCreated();
        $appointment = Appointment::sole();

        $this->postJson("/termin/{$appointment->cancellation_token}/stornieren")->assertOk();

        $this->assertNull($appointment->fresh()->vehicle_registration_path);
        $this->assertSame([], $this->storedFiles());
    }

    public function test_file_is_deleted_when_the_appointment_is_pruned(): void
    {
        $this->book(UploadedFile::fake()->create('schein.pdf', 100, 'application/pdf'))->assertCreated();
        $appointment = Appointment::sole();
        $appointment->update(['status' => AppointmentStatus::Completed]);
        $this->assertCount(1, $this->storedFiles());

        $this->travelTo(now()->addMonths(config('shop.booking.retention_months') + 1));
        $this->artisan('model:prune', ['--model' => [Appointment::class]])->assertSuccessful();

        $this->assertModelMissing($appointment);
        $this->assertSame([], $this->storedFiles());
    }

    public function test_upload_is_required_when_switched_on(): void
    {
        config(['shop.booking.registration_required' => true]);

        $this->getJson('/api/appointments/bootstrap')->assertJsonPath('booking.registrationRequired', true);

        $this->book(null)
            ->assertUnprocessable()
            ->assertJsonPath('errors.vehicle_registration.0', 'Bitte laden Sie Ihren Fahrzeugschein hoch.');
        $this->assertSame(0, Appointment::count());
        Mail::assertNothingSent();

        $this->book(UploadedFile::fake()->create('schein.pdf', 200, 'application/pdf'))->assertCreated();
        $this->assertCount(1, $this->storedFiles());
    }
}
