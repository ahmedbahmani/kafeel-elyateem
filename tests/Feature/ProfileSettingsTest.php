<?php

namespace Tests\Feature;

use App\Filament\Pages\Auth\EditProfile;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ProfileSettingsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        User::where('email', 'like', '%@test-profile.dz')->delete();
    }

    protected function tearDown(): void
    {
        User::where('email', 'like', '%@test-profile.dz')->delete();
        parent::tearDown();
    }

    /**
     * Test that the profile page route is accessible for authenticated users.
     */
    public function test_profile_page_is_accessible_by_authenticated_admin(): void
    {
        $admin = User::create([
            'name' => 'مدير تجريبي للملف الشخصي',
            'email' => 'admin_' . uniqid() . '@test-profile.dz',
            'password' => bcrypt('password'),
        ]);

        $response = $this->actingAs($admin)->get('/admin/profile');
        $response->assertStatus(200);
    }

    /**
     * Test updating user name and email via the profile form.
     */
    public function test_admin_can_update_name_and_email(): void
    {
        $unique = uniqid();
        $user = User::create([
            'name' => 'المشرف الأول',
            'email' => "super_{$unique}@test-profile.dz",
            'password' => Hash::make('old_password'),
        ]);

        $newEmail = "updated_{$unique}@test-profile.dz";

        $this->actingAs($user);

        Livewire::test(EditProfile::class)
            ->set('data.name', 'المشرف العام المحدث')
            ->set('data.email', $newEmail)
            ->call('save')
            ->assertHasNoErrors();

        $user->refresh();
        $this->assertEquals('المشرف العام المحدث', $user->name);
        $this->assertEquals($newEmail, $user->email);
    }

    /**
     * Test updating user password and verifying the new hash.
     */
    public function test_admin_can_update_password(): void
    {
        $user = User::create([
            'name' => 'مشرف كلمة المرور',
            'email' => 'pwd_' . uniqid() . '@test-profile.dz',
            'password' => Hash::make('initial_secret_123'),
        ]);

        $this->actingAs($user);

        Livewire::test(EditProfile::class)
            ->set('data.password', 'new_secure_password_2026')
            ->set('data.passwordConfirmation', 'new_secure_password_2026')
            ->call('save')
            ->assertHasNoErrors();

        $user->refresh();
        $this->assertTrue(Hash::check('new_secure_password_2026', $user->password));
        $this->assertFalse(Hash::check('initial_secret_123', $user->password));
    }

    /**
     * Test updating avatar and checking getFilamentAvatarUrl().
     */
    public function test_admin_can_update_avatar_and_get_url(): void
    {
        Storage::fake('public');

        $user = User::create([
            'name' => 'مشرف الصورة',
            'email' => 'avatar_' . uniqid() . '@test-profile.dz',
            'password' => Hash::make('password'),
        ]);

        $this->actingAs($user);

        $fakeImage = UploadedFile::fake()->image('admin_avatar.jpg', 300, 300);

        Livewire::test(EditProfile::class)
            ->set('data.avatar_url', $fakeImage)
            ->call('save')
            ->assertHasNoErrors();

        $user->refresh();
        $this->assertNotNull($user->avatar_url);
        $this->assertNotNull($user->getFilamentAvatarUrl());
        $this->assertStringContainsString('storage', $user->getFilamentAvatarUrl());
    }
}
