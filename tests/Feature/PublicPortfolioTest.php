<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\Profile;
use App\Models\Project;
use App\Models\SiteSetting;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PDO;
use Tests\TestCase;

class PublicPortfolioTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_renders_portfolio_data_and_shared_props(): void
    {
        Project::create([
            'title' => 'Data Platform',
            'description' => 'Warehouse pipeline',
            'datastack' => 'PostgreSQL',
            'tools' => ['PostgreSQL', 'Laravel'],
        ]);

        Skill::create([
            'name' => 'PostgreSQL',
            'category' => 'Database',
            'icon' => 'database',
        ]);

        Certificate::create([
            'name' => 'Data Engineering',
            'organizer' => 'Dicoding',
            'duration' => '2025',
            'link' => 'https://example.com/cert',
        ]);

        Profile::create([
            'bio' => 'Data Engineer bio text.',
        ]);

        SiteSetting::create([
            'key' => 'hero_badge',
            'value' => 'Data Engineering',
        ]);

        $response = $this->get('/');

        $response->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('index')
                ->has('projects', 1)
                ->has('skills', 1)
                ->has('certificates', 1)
                ->where('profile.bio', 'Data Engineer bio text.')
                ->where('settings.hero_badge', 'Data Engineering')
            );
    }

    public function test_legacy_api_routes_are_removed(): void
    {
        $this->get('/api/projects')->assertStatus(404);
        $this->get('/api/profile')->assertStatus(404);
        $this->post('/api/login', ['email' => 'a@b.com', 'password' => 'secret'])->assertStatus(404);
    }

    public function test_authenticated_user_shared_prop_only_exposes_minimal_fields(): void
    {
        $user = User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
        ]);

        $this->actingAs($user)
            ->get('/')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('index')
                ->where('auth.user.id', $user->id)
                ->where('auth.user.name', 'Admin User')
                ->where('auth.user.email', 'admin@example.com')
                ->missing('auth.user.created_at')
                ->missing('auth.user.updated_at')
            );
    }

    public function test_pgsql_connection_enables_emulate_prepares_for_transaction_pooler(): void
    {
        if (!extension_loaded('pdo_pgsql')) {
            $this->markTestSkipped('pdo_pgsql extension is not loaded.');
        }

        $options = config('database.connections.pgsql.options');

        $this->assertIsArray($options);
        $this->assertTrue($options[PDO::ATTR_EMULATE_PREPARES]);
    }
}
