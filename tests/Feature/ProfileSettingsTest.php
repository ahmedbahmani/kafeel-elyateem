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
     * Test updating user name and email without modifying password.
     */
    public function test_admin_can_update_name_and_email_without_changing_password(): void
    {
        $unique = uniqid();
        $user = User::create([
            'name' => 'المشرف الأول',
            'email' => "super_{$unique}@test-profile.dz",
            'password' => Hash::make('my_secret_password'),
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
        $this->assertTrue(Hash::check('my_secret_password', $user->password));
    }

    /**
     * Test that updating password fails if current password is missing.
     */
    public function test_admin_cannot_update_password_without_current_password(): void
    {
        $user = User::create([
            'name' => 'مشرف بدون كلمة حالية',
            'email' => 'no_curr_' . uniqid() . '@test-profile.dz',
            'password' => Hash::make('original_pwd_123'),
        ]);

        $this->actingAs($user);

        Livewire::test(EditProfile::class)
            ->set('data.password', 'new_password_2026')
            ->set('data.passwordConfirmation', 'new_password_2026')
            ->call('save')
            ->assertHasErrors(['data.current_password']);

        $user->refresh();
        $this->assertTrue(Hash::check('original_pwd_123', $user->password));
    }

    /**
     * Test that updating password fails if current password is incorrect.
     */
    public function test_admin_cannot_update_password_with_incorrect_current_password(): void
    {
        $user = User::create([
            'name' => 'مشرف كلمة خاطئة',
            'email' => 'wrong_curr_' . uniqid() . '@test-profile.dz',
            'password' => Hash::make('correct_current_123'),
        ]);

        $this->actingAs($user);

        Livewire::test(EditProfile::class)
            ->set('data.current_password', 'wrong_attempt_456')
            ->set('data.password', 'new_password_2026')
            ->set('data.passwordConfirmation', 'new_password_2026')
            ->call('save')
            ->assertHasErrors(['data.current_password']);

        $user->refresh();
        $this->assertTrue(Hash::check('correct_current_123', $user->password));
    }

    /**
     * Test that updating password fails if confirmation does not match.
     */
    public function test_admin_cannot_update_password_if_confirmation_does_not_match(): void
    {
        $user = User::create([
            'name' => 'مشرف عدم تطابق التأكيد',
            'email' => 'mismatch_' . uniqid() . '@test-profile.dz',
            'password' => Hash::make('current_pass_123'),
        ]);

        $this->actingAs($user);

        Livewire::test(EditProfile::class)
            ->set('data.current_password', 'current_pass_123')
            ->set('data.password', 'new_password_2026')
            ->set('data.passwordConfirmation', 'different_password_999')
            ->call('save')
            ->assertHasErrors(['data.password']);

        $user->refresh();
        $this->assertTrue(Hash::check('current_pass_123', $user->password));
    }

    /**
     * Test that entering current password requires entering new password and confirmation.
     */
    public function test_admin_cannot_enter_only_current_password_without_new_password(): void
    {
        $user = User::create([
            'name' => 'مشرف كلمة حالية فقط',
            'email' => 'only_curr_' . uniqid() . '@test-profile.dz',
            'password' => Hash::make('current_pass_123'),
        ]);

        $this->actingAs($user);

        Livewire::test(EditProfile::class)
            ->set('data.current_password', 'current_pass_123')
            ->call('save')
            ->assertHasErrors(['data.password']);

        $user->refresh();
        $this->assertTrue(Hash::check('current_pass_123', $user->password));
    }

    /**
     * Test successfully updating password with correct current password and confirmation.
     */
    public function test_admin_can_update_password_with_correct_current_and_confirmation(): void
    {
        $user = User::create([
            'name' => 'مشرف تغيير كلمة المرور بنجاح',
            'email' => 'success_pwd_' . uniqid() . '@test-profile.dz',
            'password' => Hash::make('valid_old_pass_123'),
        ]);

        $this->actingAs($user);

        Livewire::test(EditProfile::class)
            ->set('data.current_password', 'valid_old_pass_123')
            ->set('data.password', 'super_new_pass_2026')
            ->set('data.passwordConfirmation', 'super_new_pass_2026')
            ->call('save')
            ->assertHasNoErrors();

        $user->refresh();
        $this->assertTrue(Hash::check('super_new_pass_2026', $user->password));
        $this->assertFalse(Hash::check('valid_old_pass_123', $user->password));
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
