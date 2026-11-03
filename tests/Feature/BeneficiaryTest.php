<?php

namespace Tests\Feature;

use App\Models\Family;
use App\Models\Guardian;
use App\Models\Orphan;
use App\Models\SocialAssessment;
use App\Models\User;
use App\Services\ReferenceNumberService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BeneficiaryTest extends TestCase
{
    /**
     * Test Family creation and reference code generation.
     */
    public function test_family_creation_and_orphans_relationship(): void
    {
        $code = ReferenceNumberService::generateFamilyCode();
        $this->assertStringStartsWith('FAM-', $code);

        $family = Family::create([
            'family_code' => $code,
            'name' => 'عائلة بوعلام التجريبية',
            'state' => 'الجزائر',
            'city' => 'الرويبة',
            'address' => 'حي السلام عمارة 4',
            'housing_type' => 'rented',
            'housing_status' => 'precarious',
            'financial_situation' => 'poor',
            'status' => 'active',
        ]);

        $this->assertDatabaseHas('families', [
            'id' => $family->id,
            'family_code' => $code,
            'name' => 'عائلة بوعلام التجريبية',
        ]);

        // Add a Guardian
        $guardian = Guardian::create([
            'family_id' => $family->id,
            'first_name' => 'فاطمة',
            'last_name' => 'بوعلام',
            'relationship_to_orphan' => 'أم',
            'is_primary' => true,
            'phone_primary' => '0550123456',
            'national_id' => '1029384756',
            'occupation' => 'ماكثة بالبيت',
        ]);

        $this->assertDatabaseHas('guardians', [
            'id' => $guardian->id,
            'family_id' => $family->id,
            'first_name' => 'فاطمة',
        ]);

        // Add an Orphan
        $orphanCode = ReferenceNumberService::generateOrphanCode();
        $orphan = Orphan::create([
            'family_id' => $family->id,
            'guardian_id' => $guardian->id,
            'reference_number' => $orphanCode,
            'first_name' => 'أحمد',
            'last_name' => 'بوعلام',
            'gender' => 'male',
            'birth_date' => '2015-06-15',
            'academic_level' => 'السنة الخامسة ابتدائي',
            'health_status' => 'جيدة',
            'is_sponsored' => false,
            'status' => 'active',
        ]);

        $this->assertEquals('أحمد بوعلام', $orphan->full_name);
        $this->assertEquals($family->id, $orphan->family->id);
        $this->assertEquals($guardian->id, $orphan->guardian->id);
        $this->assertCount(1, $family->orphans);
        $this->assertCount(1, $family->guardians);

        // Add Social Assessment
        $assessment = SocialAssessment::create([
            'family_id' => $family->id,
            'assessment_date' => now()->toDateString(),
            'evaluator_name' => 'المساعد الاجتماعي',
            'financial_rating' => 5,
            'housing_rating' => 4,
            'urgent_needs' => 'سكن غير لائق وحاجة ملحة لكسوة وأغطية شتوية',
            'recommendations' => 'كفالة شهرية مستمرة مع قفة غذائية دورية',
        ]);

        $this->assertEquals(5, $assessment->financial_rating);
        $this->assertEquals($family->id, $assessment->family->id);
    }

    /**
     * Test Filament UI pages for beneficiaries.
     */
    public function test_filament_beneficiary_routes_accessible_for_admin(): void
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin_test@kafil-elyateem.dz'],
            [
                'name' => 'مدير تجريبي',
                'password' => bcrypt('password'),
            ]
        );

        $responseFamilies = $this->actingAs($admin)->get('/admin/families');
        $responseFamilies->assertStatus(200);

        $responseGuardians = $this->actingAs($admin)->get('/admin/guardians');
        $responseGuardians->assertStatus(200);

        $responseOrphans = $this->actingAs($admin)->get('/admin/orphans');
        $responseOrphans->assertStatus(200);
    }

    /**
     * Test direct document attachments for orphans, families, expenses, sponsors (images, pdfs, word docs).
     */
    public function test_direct_document_attachments_with_allowed_types(): void
    {
        $family = Family::create([
            'family_code' => ReferenceNumberService::generateFamilyCode(),
            'name' => 'عائلة تجريبية للوثائق',
            'state' => 'الجزائر',
            'city' => 'الجزائر',
            'address' => 'عنوان تجريبي',
            'housing_type' => 'rented',
            'housing_status' => 'precarious',
            'financial_situation' => 'poor',
            'status' => 'active',
        ]);

        $orphan = Orphan::create([
            'family_id' => $family->id,
            'reference_number' => ReferenceNumberService::generateOrphanCode(),
            'first_name' => 'يونس',
            'last_name' => 'مختبر',
            'gender' => 'male',
            'birth_date' => '2016-01-01',
            'academic_level' => 'ابتدائي',
            'status' => 'active',
        ]);

        // 1. PDF Document
        $pdfDoc = $orphan->documents()->create([
            'title' => 'شهادة ميلاد رسمية',
            'document_type' => 'شهادة_ميلاد',
            'file_name' => 'birth_cert.pdf',
            'original_name' => 'birth_cert.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 102400, // 100 KB
            'storage_path' => 'documents/birth_cert.pdf',
        ]);

        // 2. Image Document (JPG/PNG)
        $imgDoc = $orphan->documents()->create([
            'title' => 'صورة شمسية',
            'document_type' => 'صورة_شخصية',
            'file_name' => 'photo.jpg',
            'original_name' => 'photo.jpg',
            'mime_type' => 'image/jpeg',
            'file_size' => 204800, // 200 KB
            'storage_path' => 'documents/photo.jpg',
        ]);

        // 3. Word Document (.docx / .doc)
        $wordDoc = $family->documents()->create([
            'title' => 'تقرير المساعد الاجتماعي',
            'document_type' => 'تقرير_اجتماعي',
            'file_name' => 'social_report.docx',
            'original_name' => 'social_report.docx',
            'mime_type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'file_size' => 51200, // 50 KB
            'storage_path' => 'documents/social_report.docx',
        ]);

        $this->assertCount(2, $orphan->documents);
        $this->assertCount(1, $family->documents);
        $this->assertEquals('100 كيلوبايت', $pdfDoc->formatted_size);
        $this->assertEquals('200 كيلوبايت', $imgDoc->formatted_size);
        $this->assertEquals('50 كيلوبايت', $wordDoc->formatted_size);

        // Verify relation managers are configured on resources
        $this->assertContains(
            \App\Filament\RelationManagers\DocumentsRelationManager::class,
            \App\Filament\Resources\OrphanResource::getRelations()
        );
        $this->assertContains(
            \App\Filament\RelationManagers\DocumentsRelationManager::class,
            \App\Filament\Resources\FamilyResource::getRelations()
        );
        $this->assertContains(
            \App\Filament\RelationManagers\DocumentsRelationManager::class,
            \App\Filament\Resources\SponsorResource::getRelations()
        );
        $this->assertContains(
            \App\Filament\RelationManagers\DocumentsRelationManager::class,
            \App\Filament\Resources\ExpenseResource::getRelations()
        );
    }
}
