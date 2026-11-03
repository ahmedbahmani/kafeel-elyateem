<?php

namespace Tests\Feature;

use App\Filament\Pages\BackupPage;
use App\Filament\Pages\FinancialOverviewPage;
use App\Filament\Pages\SettingsPage;
use App\Filament\Resources\AuditLogResource;
use App\Filament\Resources\DocumentResource;
use App\Filament\Resources\DonationResource;
use App\Filament\Resources\DonorResource;
use App\Filament\Resources\ExpenseCategoryResource;
use App\Filament\Resources\ExpenseResource;
use App\Filament\Resources\FamilyResource;
use App\Filament\Resources\GuardianResource;
use App\Filament\Resources\OrphanResource;
use App\Filament\Resources\SponsorResource;
use App\Filament\Resources\SponsorshipPaymentResource;
use App\Filament\Resources\SponsorshipResource;
use App\Filament\Widgets\LatestDonationsWidget;
use App\Filament\Widgets\LatestOrphansWidget;
use App\Models\Setting;
use App\Models\User;
use Livewire\Livewire;
use Tests\TestCase;

class MenuCustomizationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Setting::where('key', 'like', 'menu%')->delete();
        Setting::clearRuntimeCache();
    }

    protected function tearDown(): void
    {
        Setting::where('key', 'like', 'menu%')->delete();
        Setting::clearRuntimeCache();
        parent::tearDown();
    }

    /**
     * Test that all navigation items are enabled by default.
     */
    public function test_all_navigation_items_are_enabled_by_default(): void
    {
        $this->assertTrue(FamilyResource::shouldRegisterNavigation());
        $this->assertTrue(GuardianResource::shouldRegisterNavigation());
        $this->assertTrue(OrphanResource::shouldRegisterNavigation());
        $this->assertTrue(SponsorResource::shouldRegisterNavigation());
        $this->assertTrue(SponsorshipResource::shouldRegisterNavigation());
        $this->assertTrue(SponsorshipPaymentResource::shouldRegisterNavigation());
        $this->assertTrue(DonorResource::shouldRegisterNavigation());
        $this->assertTrue(DonationResource::shouldRegisterNavigation());
        $this->assertTrue(ExpenseCategoryResource::shouldRegisterNavigation());
        $this->assertTrue(ExpenseResource::shouldRegisterNavigation());
        $this->assertTrue(FinancialOverviewPage::shouldRegisterNavigation());
        $this->assertTrue(DocumentResource::shouldRegisterNavigation());
        $this->assertTrue(AuditLogResource::shouldRegisterNavigation());
        $this->assertTrue(BackupPage::shouldRegisterNavigation());
        $this->assertTrue(SettingsPage::shouldRegisterNavigation());
    }

    /**
     * Test that disabling a parent group hides all resources in that group.
     */
    public function test_disabling_parent_group_hides_all_associated_resources(): void
    {
        Setting::set('menu_group_sponsorships', false, 'menu');
        Setting::clearRuntimeCache();

        $this->assertFalse(SponsorResource::shouldRegisterNavigation());
        $this->assertFalse(SponsorshipResource::shouldRegisterNavigation());
        $this->assertFalse(SponsorshipPaymentResource::shouldRegisterNavigation());

        // Other groups should remain active
        $this->assertTrue(OrphanResource::shouldRegisterNavigation());
        $this->assertTrue(DonationResource::shouldRegisterNavigation());

        // Restore
        Setting::set('menu_group_sponsorships', true, 'menu');
        Setting::clearRuntimeCache();
        $this->assertTrue(SponsorResource::shouldRegisterNavigation());
    }

    /**
     * Test that an individual menu item can be disabled while parent group remains active.
     */
    public function test_individual_menu_item_can_be_disabled_selectively(): void
    {
        Setting::set('menu_group_beneficiaries', true, 'menu');
        Setting::set('menu_item_guardians', false, 'menu');
        Setting::clearRuntimeCache();

        $this->assertFalse(GuardianResource::shouldRegisterNavigation());
        $this->assertTrue(OrphanResource::shouldRegisterNavigation());
        $this->assertTrue(FamilyResource::shouldRegisterNavigation());

        // Re-enable guardians
        Setting::set('menu_item_guardians', true, 'menu');
        Setting::clearRuntimeCache();
        $this->assertTrue(GuardianResource::shouldRegisterNavigation());
    }

    /**
     * Test widget visibility mirrors section settings.
     */
    public function test_widget_visibility_follows_menu_settings(): void
    {
        Setting::set('menu_group_donations', false, 'menu');
        Setting::clearRuntimeCache();

        $this->assertFalse(LatestDonationsWidget::canView());

        Setting::set('menu_group_donations', true, 'menu');
        Setting::clearRuntimeCache();
        $this->assertTrue(LatestDonationsWidget::canView());
    }

    /**
     * Test settings page is always accessible and can be rendered by admin.
     */
    public function test_settings_page_is_always_accessible(): void
    {
        $this->assertTrue(SettingsPage::shouldRegisterNavigation());

        $admin = User::firstOrCreate(
            ['email' => 'admin_test@kafil-elyateem.dz'],
            [
                'name' => 'مدير تجريبي',
                'password' => bcrypt('password'),
            ]
        );

        $response = $this->actingAs($admin)->get('/admin/settings-page');
        $response->assertStatus(200);
        $response->assertSee('تخصيص القائمة الجانبية');
        $response->assertSee('معلومات الجمعية والطباعة');
    }

    /**
     * Test saving menu settings via SettingsPage Livewire form.
     */
    public function test_saving_menu_customization_via_livewire(): void
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin_test@kafil-elyateem.dz'],
            [
                'name' => 'مدير تجريبي',
                'password' => bcrypt('password'),
            ]
        );

        $this->actingAs($admin);

        Livewire::test(SettingsPage::class)
            ->set('data.menu_group_expenses', false)
            ->set('data.menu_item_guardians', false)
            ->call('save');

        Setting::clearRuntimeCache();

        $this->assertFalse(ExpenseResource::shouldRegisterNavigation());
        $this->assertFalse(ExpenseCategoryResource::shouldRegisterNavigation());
        $this->assertFalse(GuardianResource::shouldRegisterNavigation());

        // Restore back to true
        Setting::set('menu_group_expenses', true, 'menu');
        Setting::set('menu_item_guardians', true, 'menu');
        Setting::clearRuntimeCache();
    }

    /**
     * Test navigation groups order matches user request.
     */
    public function test_navigation_groups_are_ordered_correctly(): void
    {
        $panel = \Filament\Facades\Filament::getPanel('admin');
        $rawGroups = $panel->getNavigationGroups();

        $groupLabels = array_map(
            fn ($group) => $group instanceof \Filament\Navigation\NavigationGroup ? $group->getLabel() : $group,
            $rawGroups
        );

        $expectedOrder = [
            'التقارير والمتابعة العامة',
            'إدارة المداخيل والتبرعات',
            'إدارة النفقات والمصاريف',
            'إدارة المستفيدين والعائلات',
            'إدارة الكفلاء والكفالات',
            'إدارة الوثائق والأرشيف',
            'الأمان والنسخ الاحتياطي',
        ];

        $this->assertEquals($expectedOrder, $groupLabels);
    }
}
