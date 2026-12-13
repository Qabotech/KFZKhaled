<?php

namespace Tests\Feature\Account;

use App\Models\Appointment;
use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_appointments_match_the_confirmed_email_case_insensitively(): void
    {
        $customer = Customer::factory()->create(['email' => 'max@example.com']);
        $mine = Appointment::factory()->create(['email' => 'Max@Example.com']);
        Appointment::factory()->create(['email' => 'someone-else@example.com']);

        $this->assertSame([$mine->id], $customer->appointments()->pluck('id')->all());
    }

    public function test_unconfirmed_accounts_see_no_appointments(): void
    {
        $customer = Customer::factory()->unverified()->create(['email' => 'max@example.com']);
        Appointment::factory()->create(['email' => 'max@example.com']);

        $this->assertSame(0, $customer->appointments()->count());
    }

    public function test_only_old_unconfirmed_accounts_are_pruned(): void
    {
        $oldUnverified = Customer::factory()->unverified()->create(['created_at' => now()->subDays(8)]);
        $newUnverified = Customer::factory()->unverified()->create(['created_at' => now()->subDays(6)]);
        $oldVerified = Customer::factory()->create(['created_at' => now()->subYear()]);

        $this->artisan('model:prune', ['--model' => [Customer::class]])->assertSuccessful();

        $this->assertModelMissing($oldUnverified);
        $this->assertModelExists($newUnverified);
        $this->assertModelExists($oldVerified);
    }

    public function test_customers_use_their_own_guard_and_password_broker(): void
    {
        $this->assertSame('users', config('auth.guards.web.provider'));
        $this->assertSame('customers', config('auth.guards.customer.provider'));
        $this->assertSame(Customer::class, config('auth.providers.customers.model'));
        $this->assertSame('customer_password_reset_tokens', config('auth.passwords.customers.table'));
    }
}
