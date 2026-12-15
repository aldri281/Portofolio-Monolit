<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminSkillCertificateTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_crud_skills_and_validation_enforces_column_limits(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from('/admin/skills')
            ->post('/admin/skills', [
                'name' => 'PostgreSQL',
                'category' => 'Database',
                'icon' => 'database',
            ])
            ->assertRedirect('/admin/skills');

        $skill = Skill::firstOrFail();
        $this->assertDatabaseHas('skills', ['name' => 'PostgreSQL']);

        $this->actingAs($user)
            ->get('/admin/skills')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/skills/index')
                ->has('skills', 1)
            );

        $this->actingAs($user)
            ->from('/admin/skills')
            ->put("/admin/skills/{$skill->id}", [
                'name' => 'PostgreSQL 16',
                'category' => 'Database',
                'icon' => 'storage',
            ])
            ->assertRedirect('/admin/skills');

        $this->assertDatabaseHas('skills', ['id' => $skill->id, 'name' => 'PostgreSQL 16']);

        $this->actingAs($user)
            ->from('/admin/skills')
            ->post('/admin/skills', [
                'name' => 'Invalid Icon Skill',
                'category' => 'Tools',
                'icon' => str_repeat('x', 256),
            ])
            ->assertRedirect('/admin/skills')
            ->assertSessionHasErrors('icon');

        $this->actingAs($user)
            ->from('/admin/skills')
            ->delete("/admin/skills/{$skill->id}")
            ->assertRedirect('/admin/skills');

        $this->assertDatabaseMissing('skills', ['id' => $skill->id]);
    }

    public function test_admin_can_crud_certificates_and_validation_rejects_unsafe_or_long_links(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from('/admin/certificates')
            ->post('/admin/certificates', [
                'name' => 'AWS Data Analytics',
                'organizer' => 'Amazon',
                'duration' => '2025',
                'link' => 'https://example.com/aws',
            ])
            ->assertRedirect('/admin/certificates');

        $cert = Certificate::firstOrFail();
        $this->assertDatabaseHas('certificates', ['name' => 'AWS Data Analytics']);

        $this->actingAs($user)
            ->get('/admin/certificates')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/certificates/index')
                ->has('certs', 1)
            );

        $this->actingAs($user)
            ->from('/admin/certificates')
            ->put("/admin/certificates/{$cert->id}", [
                'name' => 'AWS Data Engineer',
                'organizer' => 'Amazon',
                'duration' => '2026',
                'link' => 'https://example.com/aws-2',
            ])
            ->assertRedirect('/admin/certificates');

        $this->assertDatabaseHas('certificates', ['id' => $cert->id, 'name' => 'AWS Data Engineer']);

        $this->actingAs($user)
            ->from('/admin/certificates')
            ->post('/admin/certificates', [
                'name' => 'Bad Scheme Cert',
                'organizer' => 'Org',
                'duration' => '2026',
                'link' => 'ftp://example.com/cert',
            ])
            ->assertRedirect('/admin/certificates')
            ->assertSessionHasErrors('link');

        $this->actingAs($user)
            ->from('/admin/certificates')
            ->post('/admin/certificates', [
                'name' => 'Long Link Cert',
                'organizer' => 'Org',
                'duration' => '2026',
                'link' => 'https://example.com/' . str_repeat('a', 250),
            ])
            ->assertRedirect('/admin/certificates')
            ->assertSessionHasErrors('link');

        $this->actingAs($user)
            ->from('/admin/certificates')
            ->delete("/admin/certificates/{$cert->id}")
            ->assertRedirect('/admin/certificates');

        $this->assertDatabaseMissing('certificates', ['id' => $cert->id]);
    }
}
