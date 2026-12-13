<?php

namespace Tests\Feature\Account;

use App\Models\Customer;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AccountEmailTest extends TestCase
{
    use RefreshDatabase;

    private function verifyUrl(Customer $customer): string
    {
        return URL::temporarySignedRoute('customer.verify', now()->addHour(), [
            'id' => $customer->id,
            'hash' => sha1($customer->email),
        ]);
    }

    public function test_confirmation_mail_is_german_and_links_to_the_signed_route(): void
    {
        $customer = Customer::factory()->unverified()->create();
        $mail = (new VerifyEmail)->toMail($customer);

        $this->assertStringStartsWith('Bitte bestätigen Sie Ihre E-Mail-Adresse', $mail->subject);
        $this->assertStringContainsString('/konto/email/bestaetigen/'.$customer->id.'/', $mail->actionUrl);
        $this->assertStringContainsString('signature=', $mail->actionUrl);
    }

    public function test_rendered_mails_contain_no_english_layout_text(): void
    {
        $customer = Customer::factory()->unverified()->create();

        foreach ([(new VerifyEmail)->toMail($customer), (new ResetPassword('token'))->toMail($customer)] as $mail) {
            $html = (string) $mail->render();

            $this->assertStringContainsString('kopieren Sie bitte diesen Link in Ihren Browser', $html);
            $this->assertStringContainsString('Alle Rechte vorbehalten.', $html);
            $this->assertStringNotContainsString('trouble clicking', $html);
            $this->assertStringNotContainsString('All rights reserved', $html);
        }
    }

    public function test_signed_link_confirms_the_email_without_login(): void
    {
        $customer = Customer::factory()->unverified()->create();

        $this->get($this->verifyUrl($customer))->assertRedirect('/konto?bestaetigt=1');

        $this->assertTrue($customer->fresh()->hasVerifiedEmail());
    }

    public function test_tampered_or_foreign_links_are_rejected(): void
    {
        $customer = Customer::factory()->unverified()->create();
        $other = Customer::factory()->unverified()->create();

        $this->get($this->verifyUrl($customer).'x')->assertRedirect('/konto?bestaetigt=ungueltig');
        $this->get(URL::temporarySignedRoute('customer.verify', now()->addHour(), [
            'id' => $customer->id,
            'hash' => sha1($other->email),
        ]))->assertRedirect('/konto?bestaetigt=ungueltig');

        $this->assertFalse($customer->fresh()->hasVerifiedEmail());
    }

    public function test_resend_confirmation(): void
    {
        Notification::fake();
        $customer = Customer::factory()->unverified()->create();

        $this->actingAs($customer, 'customer')->postJson('/konto/api/email/erneut-senden')->assertOk();

        Notification::assertSentTo($customer, VerifyEmail::class);
    }

    public function test_forgot_password_answers_the_same_for_unknown_addresses(): void
    {
        Notification::fake();
        $customer = Customer::factory()->create(['email' => 'max@example.com']);

        $known = $this->postJson('/konto/api/passwort-vergessen', ['email' => 'max@example.com'])->assertOk()->json('message');
        $unknown = $this->postJson('/konto/api/passwort-vergessen', ['email' => 'nobody@example.com'])->assertOk()->json('message');

        $this->assertSame($known, $unknown);
        Notification::assertSentTo($customer, ResetPassword::class, function (ResetPassword $notification) use ($customer): bool {
            $url = $notification->toMail($customer)->actionUrl;

            return str_contains($url, '/konto/passwort-neu?token=') && str_contains($url, 'email=max%40example.com');
        });
    }

    public function test_reset_sets_a_new_password_and_confirms_the_email(): void
    {
        Notification::fake();
        $customer = Customer::factory()->unverified()->create(['email' => 'max@example.com']);
        $this->postJson('/konto/api/passwort-vergessen', ['email' => 'max@example.com']);

        $token = null;
        Notification::assertSentTo($customer, ResetPassword::class, function (ResetPassword $n) use (&$token): bool {
            $token = $n->token;

            return true;
        });

        $this->postJson('/konto/api/passwort-neu', [
            'token' => 'wrong', 'email' => 'max@example.com', 'password' => 'neues-pass1', 'password_confirmation' => 'neues-pass1',
        ])->assertUnprocessable();

        $this->postJson('/konto/api/passwort-neu', [
            'token' => $token, 'email' => 'max@example.com', 'password' => 'neues-pass1', 'password_confirmation' => 'neues-pass1',
        ])->assertOk();

        $customer->refresh();
        $this->assertTrue(Hash::check('neues-pass1', $customer->password));
        $this->assertTrue($customer->hasVerifiedEmail());
    }
}
