<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/admin/termine')->assertRedirect('/admin/login');
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertOk()->assertSee('Anmelden')->assertSee('noindex, nofollow', false);
    }

    public function test_login_and_logout(): void
    {
        $user = User::factory()->create(['email' => 'chef@example.com', 'password' => 'ein-langes-passwort']);

        $this->post('/admin/login', ['email' => 'chef@example.com', 'password' => 'ein-langes-passwort'])
            ->assertRedirect('/admin/termine');
        $this->assertAuthenticatedAs($user);

        $this->get('/admin/login')->assertRedirect('/admin/termine');

        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_wrong_password_shows_german_error(): void
    {
        User::factory()->create(['email' => 'chef@example.com']);

        $this->from('/admin/login')
            ->post('/admin/login', ['email' => 'chef@example.com', 'password' => 'falsch'])
            ->assertRedirect('/admin/login')
            ->assertSessionHasErrors(['email' => 'Diese Zugangsdaten sind ungültig.']);
        $this->assertGuest();
    }

    public function test_login_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/login', ['email' => 'x@example.com', 'password' => 'falsch']);
        }

        $this->post('/admin/login', ['email' => 'x@example.com', 'password' => 'falsch'])->assertTooManyRequests();
    }

    public function test_admin_routes_use_session_and_csrf_but_public_pages_do_not(): void
    {
        $cookies = collect($this->get('/admin/login')->headers->getCookies())->map->getName();
        $this->assertContains(config('session.cookie'), $cookies);
        $this->assertContains('XSRF-TOKEN', $cookies);

        $this->assertSame([], $this->get('/')->headers->getCookies());

        $route = app('router')->getRoutes()->getByName('admin.login.store');
        $this->assertContains('admin', $route->gatherMiddleware());
        $this->assertNotContains('admin', app('router')->getRoutes()->getByName('appointments.cancel')->gatherMiddleware());
    }

    public function test_admin_create_command(): void
    {
        $this->artisan('admin:create', ['--name' => 'Khaled', '--email' => 'chef@example.com'])
            ->expectsQuestion('Passwort (mind. 12 Zeichen)', 'zu-kurz')
            ->expectsQuestion('Passwort wiederholen', 'zu-kurz')
            ->expectsOutput('Das Passwort muss mindestens 12 Zeichen lang sein.')
            ->assertFailed();

        $this->artisan('admin:create', ['--name' => 'Khaled', '--email' => 'chef@example.com'])
            ->expectsQuestion('Passwort (mind. 12 Zeichen)', 'ein-langes-passwort')
            ->expectsQuestion('Passwort wiederholen', 'ein-langes-passwort')
            ->assertSuccessful();

        $this->assertTrue(Hash::check('ein-langes-passwort', User::sole()->password));
    }
}
