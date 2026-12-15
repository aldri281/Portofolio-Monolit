<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Testing\AssertableInertia as Assert;
use RuntimeException;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_admin_login_for_protected_routes(): void
    {
        $this->get('/admin/projects')->assertRedirect('/admin/login');
        $this->get('/admin/skills')->assertRedirect('/admin/login');
        $this->get('/admin/certificates')->assertRedirect('/admin/login');
        $this->get('/admin/settings')->assertRedirect('/admin/login');
        $this->post('/admin/projects', [])->assertRedirect('/admin/login');
        $this->post('/admin/settings', [])->assertRedirect('/admin/login');
    }

    public function test_guest_can_view_login_page(): void
    {
        $this->get('/admin/login')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page->component('admin/login'));
    }

    public function test_authenticated_admin_is_redirected_away_from_login(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/admin/login')
            ->assertRedirect('/admin/projects');

        $this->actingAs($user)
            ->post('/admin/login', [
                'email' => $user->email,
                'password' => 'password',
            ])
            ->assertRedirect('/admin/projects');
    }

    public function test_admin_can_login_with_valid_credentials_and_logout(): void
    {
        $user = User::factory()->create([
            'email' => 'admin@example.com',
            'password' => 'secret123',
        ]);

        $this->post('/admin/login', [
            'email' => 'admin@example.com',
            'password' => 'secret123',
        ])->assertRedirect('/admin/projects');

        $this->assertAuthenticatedAs($user);

        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_invalid_credentials_return_422_inertia_error(): void
    {
        User::factory()->create([
            'email' => 'admin@example.com',
            'password' => 'secret123',
        ]);

        $this->post('/admin/login', [
            'email' => 'admin@example.com',
            'password' => 'wrong-password',
        ])
            ->assertStatus(422)
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/login')
                ->where('errors.email', 'Email atau password salah.')
            );

        $this->assertGuest();
    }

    public function test_login_is_rate_limited_after_five_failed_attempts(): void
    {
        RateLimiter::clear('login-attempt:admin@example.com|127.0.0.1');
        RateLimiter::clear('login-ip:127.0.0.1');

        User::factory()->create([
            'email' => 'admin@example.com',
            'password' => 'secret123',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/login', [
                'email' => 'admin@example.com',
                'password' => 'wrong-password',
            ])->assertStatus(422);
        }

        $this->post('/admin/login', [
            'email' => 'admin@example.com',
            'password' => 'wrong-password',
        ])
            ->assertStatus(429)
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/login')
                ->has('errors.email')
            );
    }

    public function test_user_seeder_is_idempotent_and_fails_closed_in_production(): void
    {
        config()->set('auth.admin_seed.email', 'seeded@example.com');
        config()->set('auth.admin_seed.password', 'strong-pass');

        $this->seed(UserSeeder::class);
        $this->seed(UserSeeder::class);

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseHas('users', ['email' => 'seeded@example.com']);

        config()->set('auth.admin_seed.email', null);
        config()->set('auth.admin_seed.password', null);
        $this->app->detectEnvironment(fn () => 'production');

        $this->expectException(RuntimeException::class);
        (new UserSeeder())->run();
    }
}
