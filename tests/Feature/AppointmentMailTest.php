<?php

namespace Tests\Feature;

use App\Mail\AppointmentBookedMail;
use App\Mail\AppointmentNotificationMail;
use App\Models\Appointment;
use App\Models\Service;
use App\Support\IcsCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\TestCase;

class AppointmentMailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2027-03-17 08:00', 'Europe/Berlin'));
        config(['shop.notification_email' => 'werkstatt@example.com', 'app.url' => 'https://kfzmeisterkhaled.de']);
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    private function book(): void
    {
        $service = Service::factory()->create(['name' => 'Klimaservice', 'duration_minutes' => 60]);

        $this->postJson('/api/appointments', [
            'services' => [$service->id],
            'vehicle_plate' => 'ESW-AB 123',
            'vehicle_make' => 'Opel',
            'starts_at' => '2027-03-18T10:00',
            'customer_name' => 'Erika Muster',
            'email' => 'erika@example.com',
            'phone' => '05656 123',
            'notes' => 'Klimaanlage riecht',
            'privacy' => true,
        ])->assertCreated();
    }

    public function test_booking_sends_customer_and_shop_mail(): void
    {
        Mail::fake();

        $this->book();
        $appointment = Appointment::sole();

        Mail::assertSent(AppointmentBookedMail::class, function (AppointmentBookedMail $mail) use ($appointment): bool {
            $mail->assertTo('erika@example.com');
            $mail->assertHasSubject("Ihre Terminbestätigung bei Kfz Meisterbetrieb Khaled ({$appointment->reference})");
            $mail->assertSeeInHtml('Donnerstag, 18. März 2027');
            $mail->assertSeeInHtml('10:00 – 11:00 Uhr');
            $mail->assertSeeInHtml('Landstraße 54');
            $this->assertStringEndsWith("/termin/{$appointment->cancellation_token}/stornieren", $mail->cancelUrl());
            $mail->assertSeeInHtml($mail->cancelUrl(), false);
            $mail->assertHasAttachedData(
                IcsCalendar::forAppointment($appointment, $mail->cancelUrl()),
                "termin-{$appointment->reference}.ics",
                ['mime' => 'text/calendar; charset=UTF-8; method=PUBLISH'],
            );

            return true;
        });

        Mail::assertSent(AppointmentNotificationMail::class, function (AppointmentNotificationMail $mail): bool {
            $mail->assertTo('werkstatt@example.com');
            $mail->assertHasReplyTo('erika@example.com');
            $mail->assertHasSubject('Neue Online-Terminbuchung: 18.03.2027 10:00 – ESW-AB 123');
            $mail->assertSeeInHtml('Klimaanlage riecht');
            $mail->assertSeeInHtml('05656 123');

            return true;
        });
    }

    public function test_customer_cancellation_notifies_the_shop(): void
    {
        Mail::fake();
        $this->book();
        $token = Appointment::sole()->cancellation_token;

        $this->postJson("/termin/{$token}/stornieren")->assertOk();

        Mail::assertSent(AppointmentNotificationMail::class, fn (AppointmentNotificationMail $mail): bool => $mail->cancelled
            && $mail->hasSubject('Termin storniert: 18.03.2027 10:00 – ESW-AB 123'));
    }

    public function test_mail_failure_does_not_fail_the_booking(): void
    {
        Mail::shouldReceive('to')->andThrow(new RuntimeException('SMTP down'));

        $this->book();

        $this->assertSame(1, Appointment::count());
    }

    public function test_ics_file_is_valid_utc_and_folded(): void
    {
        $service = Service::factory()->create(['name' => str_repeat('Sehr lange Leistungsbezeichnung, ', 4)]);
        $appointment = Appointment::factory()->at('2027-03-29 09:00', 90)->create();
        $appointment->services()->attach($service, ['duration_minutes' => 90]);

        $ics = IcsCalendar::forAppointment($appointment->load('services'), 'https://example.com/x');

        $this->assertStringStartsWith("BEGIN:VCALENDAR\r\n", $ics);
        $this->assertStringEndsWith("END:VCALENDAR\r\n", $ics);
        $this->assertStringContainsString("DTSTART:20270329T070000Z\r\n", $ics);
        $this->assertStringContainsString("DTEND:20270329T083000Z\r\n", $ics);
        $this->assertStringContainsString('UID:'.$appointment->cancellation_token.'@kfzmeisterkhaled.de', $ics);
        $this->assertStringContainsString('LOCATION:Kfz Meisterbetrieb Khaled\, Landstraße 54\, 37284 Waldkappel', $ics);

        foreach (explode("\r\n", rtrim($ics)) as $line) {
            $this->assertLessThanOrEqual(75, strlen($line), $line);
            $this->assertTrue(mb_check_encoding($line, 'UTF-8'), 'Folding split a UTF-8 character');
        }

        $unfolded = str_replace("\r\n ", '', $ics);
        $this->assertStringContainsString('Leistungsbezeichnung\, Sehr', $unfolded);
    }
}
