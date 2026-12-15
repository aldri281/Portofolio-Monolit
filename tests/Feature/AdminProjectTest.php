<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminProjectTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_crud_projects(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/admin/projects/create')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page->component('admin/projects/create'));

        $this->actingAs($user)
            ->post('/admin/projects', [
                'title' => 'ETL Warehouse',
                'description' => 'End-to-end ETL pipeline.',
                'datastack' => 'PostgreSQL · Laravel',
                'icon' => 'account_tree',
                'tools' => ['PostgreSQL', 'Redis'],
                'repo_link' => 'https://github.com/example/repo',
                'demo_link' => 'https://example.com',
                'highlights' => ['badge_label' => 'Deep Dive'],
            ])
            ->assertRedirect('/admin/projects');

        $project = Project::firstOrFail();
        $this->assertDatabaseHas('projects', ['title' => 'ETL Warehouse']);

        $this->actingAs($user)
            ->get('/admin/projects')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/projects/index')
                ->has('projects', 1)
            );

        $this->actingAs($user)
            ->get("/admin/projects/{$project->id}/edit")
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/projects/edit')
                ->where('project.id', $project->id)
            );

        // Partial update should preserve description while updating title
        $this->actingAs($user)
            ->put("/admin/projects/{$project->id}", [
                'title' => 'ETL Warehouse v2',
            ])
            ->assertRedirect('/admin/projects');

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'title' => 'ETL Warehouse v2',
            'description' => 'End-to-end ETL pipeline.',
        ]);

        $this->actingAs($user)
            ->delete("/admin/projects/{$project->id}")
            ->assertRedirect('/admin/projects');

        $this->assertDatabaseMissing('projects', ['id' => $project->id]);
    }

    public function test_project_validation_rejects_oversized_fields_unsafe_urls_and_invalid_tools(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from('/admin/projects/create')
            ->post('/admin/projects', [
                'title' => 'Bad Project',
                'description' => 'Desc',
                'datastack' => str_repeat('a', 256),
                'repo_link' => 'javascript:alert(1)',
                'demo_link' => 'ftp://example.com/file',
                'tools' => [['nested']],
            ])
            ->assertRedirect('/admin/projects/create')
            ->assertSessionHasErrors(['datastack', 'repo_link', 'demo_link', 'tools.0']);
    }

    public function test_lazy_shared_props_do_not_query_site_settings_or_profiles_on_redirect(): void
    {
        $user = User::factory()->create();

        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->actingAs($user)
            ->post('/admin/projects', [
                'title' => 'Lazy Query Check',
                'description' => 'Ensure no eager middleware queries run on 302.',
            ])
            ->assertRedirect('/admin/projects');

        $queries = collect(DB::getQueryLog())->pluck('query');
        DB::disableQueryLog();

        $this->assertFalse(
            $queries->contains(fn (string $sql) => str_contains($sql, 'site_settings') || str_contains($sql, 'profiles')),
            'Expected no queries against site_settings or profiles during a 302 redirect.'
        );
    }
}
