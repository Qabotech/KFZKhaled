<?php

namespace Tests\Feature;

use App\Mail\ContactMessageMail;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Kontakt page form: POST /api/contact, e-mailed to the shop, not stored. */
class ContactFormTest extends TestCase
{
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Erika Muster',
            'email' => 'erika@example.com',
            'phone' => '05656 123',
            'message' => "Hallo,\nmein Auto quietscht beim Bremsen.",
            'privacy' => true,
            'website' => '',
        ], $overrides);
    }

    public function test_message_is_mailed_to_the_shop_with_reply_to_the_visitor(): void
    {
        Mail::fake();
        config(['shop.notification_email' => 'werkstatt@example.com']);

        $this->postJson('/api/contact', $this->payload())->assertOk()->assertJson(['sent' => true]);

        Mail::assertSent(ContactMessageMail::class, function (ContactMessageMail $mail): bool {
            $html = $mail->render();

            return $mail->hasTo('werkstatt@example.com')
                && $mail->hasReplyTo('erika@example.com', 'Erika Muster')
                && $mail->hasSubject('Kontaktanfrage über die Website: Erika Muster')
                && str_contains($html, 'mein Auto quietscht')
                && str_contains($html, '05656 123');
        });
    }

    public function test_phone_is_optional(): void
    {
        Mail::fake();

        $this->postJson('/api/contact', $this->payload(['phone' => '']))->assertOk();

        Mail::assertSent(ContactMessageMail::class);
    }

    public function test_validation_errors_are_german(): void
    {
        Mail::fake();

        $this->postJson('/api/contact', $this->payload(['name' => ' ', 'email' => 'nope', 'phone' => 'abc', 'message' => 'kurz', 'privacy' => false]))
            ->assertUnprocessable()
            ->assertJsonPath('errors.name.0', 'Bitte geben Sie Ihren Namen ein.')
            ->assertJsonPath('errors.email.0', 'Bitte geben Sie eine gültige E-Mail-Adresse ein.')
            ->assertJsonPath('errors.phone.0', 'Bitte geben Sie eine gültige Telefonnummer ein.')
            ->assertJsonPath('errors.message.0', 'Ihre Nachricht ist etwas kurz – bitte mindestens 10 Zeichen.')
            ->assertJsonPath('errors.privacy.0', 'Bitte stimmen Sie der Datenschutzerklärung zu.');

        Mail::assertNothingSent();
    }

    public function test_honeypot_pretends_success_but_sends_nothing(): void
    {
        Mail::fake();

        $this->postJson('/api/contact', $this->payload(['website' => 'http://spam.example']))->assertOk();

        Mail::assertNothingSent();
    }

    public function test_mail_failure_tells_the_visitor_to_call(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP down'));

        $this->postJson('/api/contact', $this->payload())
            ->assertStatus(503)
            ->assertJsonPath('message', 'Ihre Nachricht konnte leider nicht gesendet werden. Bitte rufen Sie uns an: '.config('shop.phone'));
    }

    public function test_rate_limited_and_sets_no_cookies(): void
    {
        Mail::fake();

        for ($i = 0; $i < 3; $i++) {
            $response = $this->postJson('/api/contact', $this->payload());
            $response->assertOk();
            $this->assertSame([], $response->headers->getCookies());
        }

        $this->postJson('/api/contact', $this->payload())->assertStatus(429);
    }
}
