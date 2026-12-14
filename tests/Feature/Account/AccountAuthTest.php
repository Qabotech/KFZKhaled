<?php

namespace Tests\Feature\Account;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AccountAuthTest extends TestCase
{
    use RefreshDatabase;

    private function registration(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Max Mustermann',
            'email' => 'Max@Example.com',
            'phone' => '0170 1234567',
            'password' => 'geheim12345',
            'password_confirmation' => 'geheim12345',
            'privacy' => true,
        ], $overrides);
    }

    public function test_register_creates_an_unconfirmed_customer_logs_in_and_sends_the_confirmation(): void
    {
        Notification::fake();

        $this->postJson('/konto/api/registrieren', $this->registration())
            ->assertCreated()
            ->assertJsonPath('customer.email', 'max@example.com')
            ->assertJsonPath('customer.emailVerified', false);

        $customer = Customer::sole();
        $this->assertAuthenticatedAs($customer, 'customer');
        $this->assertGuest('web');
        Notification::assertSentTo($customer, VerifyEmail::class);
    }

    public function test_register_validation_is_german(): void
    {
        Customer::factory()->create(['email' => 'max@example.com']);

        $this->postJson('/konto/api/registrieren', $this->registration([
            'email' => 'max@example.com',
            'password' => 'kurz',
            'password_confirmation' => 'kurz',
            'privacy' => false,
        ]))
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'Für diese E-Mail-Adresse gibt es bereits ein Konto. Bitte melden Sie sich an.')
            ->assertJsonPath('errors.password.0', 'Das Passwort muss mindestens 10 Zeichen lang sein und Buchstaben und Zahlen enthalten.')
            ->assertJsonPath('errors.privacy.0', 'Bitte bestätigen Sie die Datenschutzerklärung.');
    }

    public function test_login_me_and_logout(): void
    {
        Customer::factory()->create(['email' => 'max@example.com']);

        $this->getJson('/konto/api/me')->assertOk()->assertJsonPath('customer', null);

        $this->postJson('/konto/api/anmelden', ['email' => 'MAX@example.com', 'password' => 'geheim123'])
            ->assertOk()
            ->assertJsonPath('customer.emailVerified', true);
        $this->getJson('/konto/api/me')->assertJsonPath('customer.email', 'max@example.com');

        $this->postJson('/konto/api/abmelden')->assertOk();
        $this->assertGuest('customer');
    }

    public function test_wrong_password_is_refused_and_throttled(): void
    {
        Customer::factory()->create(['email' => 'max@example.com']);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/konto/api/anmelden', ['email' => 'max@example.com', 'password' => 'falsch'])
                ->assertUnprocessable()
                ->assertJsonPath('errors.email.0', 'E-Mail-Adresse oder Passwort ist falsch.');
        }

        $this->postJson('/konto/api/anmelden', ['email' => 'max@example.com', 'password' => 'geheim123'])->assertTooManyRequests();
    }

    public function test_customers_and_admins_are_separate(): void
    {
        Customer::factory()->create(['email' => 'max@example.com']);

        // A real customer login (not actingAs, which also switches the default guard)
        // does not open the admin area …
        $this->postJson('/konto/api/anmelden', ['email' => 'max@example.com', 'password' => 'geheim123'])->assertOk();
        $this->get('/admin/termine')->assertRedirect(route('admin.login'));

        // … not even if the default guard were the customer guard: admin routes name their guard.
        $this->app['auth']->shouldUse('customer');
        $this->get('/admin/termine')->assertRedirect(route('admin.login'));
        $this->app['auth']->shouldUse('web');
    }

    public function test_admin_credentials_do_not_work_on_the_customer_side(): void
    {
        $admin = User::factory()->create(['email' => 'chef@example.com', 'password' => 'admin-pass']);
        $this->postJson('/konto/api/anmelden', ['email' => 'chef@example.com', 'password' => 'admin-pass'])->assertUnprocessable();
        $this->assertGuest('customer');
        $this->assertDatabaseMissing('customers', ['email' => $admin->email]);
    }

    public function test_account_endpoints_need_a_login(): void
    {
        $this->getJson('/konto/api/termine')->assertUnauthorized();
        $this->postJson('/konto/api/abmelden')->assertUnauthorized();
        $this->deleteJson('/konto/api/konto')->assertUnauthorized();
    }

    public function test_delete_account_requires_the_password(): void
    {
        $customer = Customer::factory()->create();

        $this->actingAs($customer, 'customer')
            ->deleteJson('/konto/api/konto', ['password' => 'falsch'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.password.0', 'Das Passwort ist falsch.');

        $this->deleteJson('/konto/api/konto', ['password' => 'geheim123'])->assertOk();

        $this->assertModelMissing($customer);
        $this->assertGuest('customer');
    }
}
