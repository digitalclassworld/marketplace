<?php

namespace Tests\Feature;

use App\Models\AppFeature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AppManagementTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::create([
            'name'              => 'Super Admin App',
            'email'             => 'app.admin@digitalclass.test',
            'password'          => Hash::make('AdminPass123!'),
            'role'              => 'admin',
            'email_verified_at' => now(),
        ]);
    }

    public function test_admin_app_studio_tabs_modules_assets_config_and_api_work_end_to_end(): void
    {
        $admin = $this->createAdmin();

        // 1. Load studio page (seeds default platforms & features cleanly)
        $this->actingAs($admin)->get('/admin/app')
            ->assertOk()
            ->assertSee('App Management')
            ->assertSee('Features & Modules')
            ->assertSee('Branding & Design')
            ->assertSee('Content Management')
            ->assertSee('App Configuration')
            ->assertSee('Versions & Releases')
            ->assertSee('Support & Feedback')
            ->assertDontSee("alert('Icon upload dialog opened')", false)
            ->assertDontSee("alert('Configuring settings for", false);

        // 2. Add a new feature module
        $this->actingAs($admin)->post('/admin/app/features', [
            'platform'    => 'android',
            'name'        => 'Mock Tests',
            'description' => 'Practice quizzes and exam tests',
            'icon'        => 'fa-clipboard-check',
            'color'       => '#16a34a',
            'order_index' => 9,
            'platforms'   => ['android', 'ios'],
        ])->assertRedirect();

        $feat = AppFeature::where('key', 'mock_tests')->firstOrFail();

        // 3. Edit the module
        $this->actingAs($admin)->post("/admin/app/features/{$feat->id}/update", [
            'platform'          => 'android',
            'name'              => 'Mock Tests Pro',
            'description'       => 'Updated quiz engine',
            'icon'              => 'fa-check-double',
            'color'             => '#059669',
            'order_index'       => 10,
            'platforms'         => ['android', 'ios'],
            'has_enabled_field' => '1',
            'is_enabled'        => '1',
        ])->assertRedirect();

        $this->assertDatabaseHas('app_features', [
            'id'   => $feat->id,
            'name' => 'Mock Tests Pro',
        ]);

        // 4. Update branding & screen URLs
        $this->actingAs($admin)->post('/admin/app/assets', [
            'platform'      => 'android',
            'icon_url'      => 'https://cdn.example.com/icon.png',
            'splash_url'    => 'https://cdn.example.com/splash.png',
            'primary_color' => '#1d4ed8',
            'accent_color'  => '#f59e0b',
        ])->assertRedirect();

        // 5. Update remote app config, hero content, store URLs & support contact
        $this->actingAs($admin)->post('/admin/app/config', [
            'platform'           => 'android',
            'redirect_tab'       => 'config',
            'has_config_toggles' => '1',
            'play_store_url'     => 'https://play.google.com/store/apps/details?id=com.digitalclass.app',
            'min_supported_ver'  => 'v2.0.0',
            'force_update'       => '1',
            'hero_banner_title'  => 'Master Tech Skills Today',
            'hero_banner_cta'    => 'Start Learning',
            'support_email'      => 'care@digitalclassworld.in',
        ])->assertRedirect();

        // 6. Schedule then publish version
        $this->actingAs($admin)->post('/admin/app/publish', [
            'platform'    => 'android',
            'action_type' => 'schedule',
            'version'     => 'v2.6.0-rc1',
            'notes'       => 'Release candidate rollout',
        ])->assertRedirect();

        $this->assertDatabaseHas('app_settings', [
            'platform'        => 'android',
            'current_version' => 'v2.6.0-rc1',
            'status'          => 'Scheduled',
        ]);

        // 7. Verify /api/app/config returns live modules, assets & config
        $api = $this->getJson('/api/app/config?platform=android');
        $api->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.current_version', 'v2.6.0-rc1')
            ->assertJsonPath('data.min_supported_ver', 'v2.0.0')
            ->assertJsonPath('data.force_update', true)
            ->assertJsonPath('data.assets.icon_url', 'https://cdn.example.com/icon.png')
            ->assertJsonPath('data.branding.hero_banner_title', 'Master Tech Skills Today')
            ->assertJsonPath('data.support_contact.email', 'care@digitalclassworld.in');

        $keys = collect($api->json('data.features'))->pluck('key')->all();
        $this->assertContains('mock_tests', $keys);

        // 8. Delete the custom module cleanly
        $this->actingAs($admin)->delete("/admin/app/features/{$feat->id}", [
            'platform' => 'android',
        ])->assertRedirect();

        $this->assertDatabaseMissing('app_features', ['id' => $feat->id]);
    }
}
