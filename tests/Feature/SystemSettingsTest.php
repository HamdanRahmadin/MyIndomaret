<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use App\Models\Setting;
use Livewire\Livewire;
use App\Livewire\Manager\Settings;

class SystemSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_manager_can_access_settings_page()
    {
        $admin = User::create([
            'email' => 'admin@indomaret.test',
            'username' => 'admin',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'status' => 'active',
        ]);

        $manager = User::create([
            'email' => 'manager@indomaret.test',
            'username' => 'manager',
            'password' => bcrypt('password'),
            'role' => 'manager',
            'status' => 'active',
        ]);

        // Guest is redirected to login
        $this->get(route('manager.settings'))
            ->assertRedirect(route('login'));

        // Admin gets redirected to admin dashboard with error
        $this->actingAs($admin)
            ->get(route('manager.settings'))
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('error');

        // Manager gets 200
        $this->actingAs($manager)
            ->get(route('manager.settings'))
            ->assertStatus(200);
    }

    public function test_manager_can_save_settings()
    {
        $manager = User::create([
            'email' => 'manager@indomaret.test',
            'username' => 'manager',
            'password' => bcrypt('password'),
            'role' => 'manager',
            'status' => 'active',
        ]);

        $this->actingAs($manager);

        Livewire::test(Settings::class)
            ->set('scanner_fps', 30)
            ->set('scanner_box_width', 500)
            ->set('scanner_box_height', 250)
            ->set('scanner_cooldown', 2000)
            ->set('scanner_beep', false)
            ->set('allow_username_login', false)
            ->call('save')
            ->assertHasNoErrors();

        // Check values in DB
        $this->assertEquals(30, Setting::get('scanner_fps'));
        $this->assertEquals(500, Setting::get('scanner_box_width'));
        $this->assertEquals(250, Setting::get('scanner_box_height'));
        $this->assertEquals(2000, Setting::get('scanner_cooldown'));
        $this->assertFalse(Setting::get('scanner_beep', false));
        $this->assertFalse(Setting::get('allow_username_login', false));
    }

    public function test_settings_validation_errors()
    {
        $manager = User::create([
            'email' => 'manager@indomaret.test',
            'username' => 'manager',
            'password' => bcrypt('password'),
            'role' => 'manager',
            'status' => 'active',
        ]);

        $this->actingAs($manager);

        Livewire::test(Settings::class)
            ->set('scanner_fps', 99) // Invalid (between 1,60)
            ->set('scanner_box_width', 50) // Invalid (between 100,800)
            ->call('save')
            ->assertHasErrors(['scanner_fps', 'scanner_box_width']);
    }
}
