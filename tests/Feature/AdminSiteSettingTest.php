<?php

namespace Tests\Feature;

use App\Models\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminSiteSettingTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_settings_page_passes_profile_prop(): void
    {
        $user = User::factory()->create();
        Profile::create(['bio' => 'Initial bio']);

        $this->actingAs($user)
            ->get('/admin/settings')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/settings')
                ->where('profile.bio', 'Initial bio')
            );
    }

    public function test_admin_can_update_settings_seeded_hash_links_tailwind_html_and_profile_bio(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from('/admin/settings')
            ->post('/admin/settings', [
                'settings' => [
                    'site_logo_text' => 'Aldri<span class="text-[var(--accent-primary)]">.</span>',
                    'hero_badge' => 'Data Engineering',
                    'social_email' => '#',
                    'social_link' => '#',
                    'resume_link_en' => 'https://example.com/resume-en.pdf',
                ],
                'bio' => 'Updated bio from admin panel.',
            ])
            ->assertRedirect('/admin/settings');

        $this->assertDatabaseHas('site_settings', [
            'key' => 'site_logo_text',
            'value' => 'Aldri<span class="text-[var(--accent-primary)]">.</span>',
        ]);
        $this->assertDatabaseHas('site_settings', ['key' => 'social_email', 'value' => '#']);
        $this->assertDatabaseHas('site_settings', ['key' => 'social_link', 'value' => '#']);
        $this->assertDatabaseCount('profiles', 1);
        $this->assertDatabaseHas('profiles', ['bio' => 'Updated bio from admin panel.']);

        // Updating bio again must update existing row, not create duplicate
        $this->actingAs($user)
            ->from('/admin/settings')
            ->post('/admin/settings', [
                'settings' => ['hero_badge' => 'Updated Badge'],
                'bio' => 'Second bio update.',
            ])
            ->assertRedirect('/admin/settings');

        $this->assertDatabaseCount('profiles', 1);
        $this->assertDatabaseHas('profiles', ['bio' => 'Second bio update.']);

        // Omitting bio must leave existing profile bio untouched
        $this->actingAs($user)
            ->from('/admin/settings')
            ->post('/admin/settings', [
                'settings' => ['hero_badge' => 'Third Badge'],
            ])
            ->assertRedirect('/admin/settings');

        $this->assertDatabaseHas('profiles', ['bio' => 'Second bio update.']);
    }

    public function test_bare_social_email_is_normalized_with_mailto_prefix(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from('/admin/settings')
            ->post('/admin/settings', [
                'settings' => [
                    'social_email' => 'aldri@example.com',
                ],
            ])
            ->assertRedirect('/admin/settings');

        $this->assertDatabaseHas('site_settings', [
            'key' => 'social_email',
            'value' => 'mailto:aldri@example.com',
        ]);
    }

    public function test_invalid_keys_non_scalar_values_unsafe_urls_and_oversized_bio_are_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from('/admin/settings')
            ->post('/admin/settings', [
                'settings' => [
                    'bad key!' => 'value',
                    'resume_link_en' => 'javascript:alert(1)',
                    'social_link' => 'ftp://bad.test',
                ],
            ])
            ->assertRedirect('/admin/settings')
            ->assertSessionHasErrors([
                'settings.bad key!',
                'settings.resume_link_en',
                'settings.social_link',
            ]);

        $this->actingAs($user)
            ->from('/admin/settings')
            ->post('/admin/settings', [
                'settings' => [
                    'hero_badge' => 'Valid Badge',
                ],
                'bio' => str_repeat('b', 2001),
            ])
            ->assertRedirect('/admin/settings')
            ->assertSessionHasErrors('bio');

        $this->actingAs($user)
            ->from('/admin/settings')
            ->post('/admin/settings', [
                'settings' => [
                    'hero_badge' => ['nested' => 'array'],
                ],
            ])
            ->assertRedirect('/admin/settings')
            ->assertSessionHasErrors('settings.hero_badge');
    }
}
