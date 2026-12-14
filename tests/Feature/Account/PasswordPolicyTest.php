<?php

namespace Tests\Feature\Account;

use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordPolicyTest extends TestCase
{
    use RefreshDatabase;

    private function register(string $password, string $email = 'neu@example.com')
    {
        return $this->postJson('/konto/api/registrieren', [
            'name' => 'Max Mustermann',
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $password,
            'privacy' => true,
        ]);
    }

    public function test_weak_passwords_are_rejected_with_one_german_message(): void
    {
        foreach (['password', 'aaaaaaaaaaaa', '123456789012', 'abc123'] as $weak) {
            $this->register($weak)
                ->assertUnprocessable()
                ->assertJsonPath('errors.password.0', 'Das Passwort muss mindestens 10 Zeichen lang sein und Buchstaben und Zahlen enthalten.');
        }
    }

    public function test_long_password_with_letters_and_numbers_is_accepted(): void
    {
        Notification::fake();

        $this->register('werkstatt2027')->assertCreated();
    }

    public function test_login_is_also_limited_per_account_across_ips(): void
    {
        Customer::factory()->create(['email' => 'max@example.com']);

        for ($i = 0; $i < 20; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.'.($i + 1)])
                ->postJson('/konto/api/anmelden', ['email' => 'max@example.com', 'password' => 'falsch'])
                ->assertUnprocessable();
        }

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.1.1'])
            ->postJson('/konto/api/anmelden', ['email' => 'MAX@example.com', 'password' => 'falsch'])
            ->assertStatus(429);

        // Other accounts are not affected.
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.1.2'])
            ->postJson('/konto/api/anmelden', ['email' => 'other@example.com', 'password' => 'falsch'])
            ->assertUnprocessable();
    }
}
