<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Family;
use App\Models\Orphan;
use App\Services\PdfService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProofOfConceptTest extends TestCase
{
    /**
     * Test SQLite database configuration and foreign key pragmas.
     */
    public function test_sqlite_pragmas_and_connectivity(): void
    {
        $this->assertEquals('sqlite', DB::connection()->getDriverName());

        // Enforce SQLite Foreign Keys
        DB::statement('PRAGMA foreign_keys = ON;');
        $fkStatus = DB::select('PRAGMA foreign_keys;');
        $this->assertEquals(1, $fkStatus[0]->foreign_keys);

        // Verify Journal Mode (WAL or MEMORY during tests)
        $journal = DB::select('PRAGMA journal_mode;');
        $this->assertNotEmpty($journal);
    }

    /**
     * Test creating, persisting, retrieving, and updating a record in SQLite.
     */
    public function test_orphan_record_persistence_lifecycle(): void
    {
        // 1. Create and persist record
        $family = Family::firstOrCreate(
            ['family_code' => 'FAM-TEST-001'],
            [
                'name' => 'عائلة بن علي التجريبية',
                'state' => 'الجزائر',
                'city' => 'الجزائر العاصمة',
                'address' => 'حي الشهداء رقم 15',
                'status' => 'active',
            ]
        );

        $refNumber = 'ORPH-POC-' . uniqid();
        $orphan = Orphan::create([
            'family_id' => $family->id,
            'reference_number' => $refNumber,
            'first_name' => 'يوسف',
            'last_name' => 'بن علي',
            'gender' => 'male',
            'birth_date' => '2016-04-10',
            'academic_level' => 'السنة الرابعة ابتدائي',
            'health_status' => 'جيدة والحمد لله',
            'is_sponsored' => false,
            'status' => 'active',
            'notes' => 'حالة اجتماعية مؤكدة - كفالة يتيم الأب',
        ]);

        $this->assertNotNull($orphan->id);
        $savedId = $orphan->id;

        // 2. Disconnect and simulate application restart / fresh connection
        DB::purge();
        DB::reconnect();

        // 3. Retrieve record from database
        $retrieved = Orphan::find($savedId);
        $this->assertNotNull($retrieved);
        $this->assertEquals($refNumber, $retrieved->reference_number);
        $this->assertEquals('يوسف', $retrieved->first_name);
        $this->assertEquals('بن علي', $retrieved->last_name);
        $this->assertEquals('يوسف بن علي', $retrieved->full_name);
        $this->assertEquals('active', $retrieved->status);

        // 4. Update record and confirm update persists
        $retrieved->update([
            'is_sponsored' => true,
            'notes' => 'تم ربط اليتيم بكفيل دائم',
        ]);

        DB::purge();
        DB::reconnect();

        $fresh = Orphan::findOrFail($savedId);
        $this->assertTrue($fresh->is_sponsored);
        $this->assertEquals('تم ربط اليتيم بكفيل دائم', $fresh->notes);
    }

    /**
     * Test admin authentication and access to Filament orphan resource.
     */
    public function test_admin_can_authenticate_and_access_orphans_list(): void
    {
        $user = User::firstOrCreate(
            ['email' => 'admin_test@kafil-elyateem.dz'],
            [
                'name' => 'مدير تجريبي',
                'password' => bcrypt('password'),
            ]
        );

        $response = $this->actingAs($user)->get('/admin/orphans');

        $response->assertStatus(200);
        $response->assertSee('سجل الأيتام');
    }

    /**
     * Test offline Arabic RTL PDF generation with beneficiary details.
     */
    public function test_offline_arabic_pdf_generation(): void
    {
        $family = Family::firstOrCreate(
            ['family_code' => 'FAM-TEST-PDF'],
            [
                'name' => 'عائلة قادري',
                'state' => 'الجزائر',
                'city' => 'الجزائر العاصمة',
                'address' => 'حي النصر',
                'status' => 'active',
            ]
        );

        $orphan = Orphan::create([
            'family_id' => $family->id,
            'reference_number' => 'ORPH-PDF-' . uniqid(),
            'first_name' => 'فاطمة الزهراء',
            'last_name' => 'قادري',
            'gender' => 'female',
            'birth_date' => '2018-09-20',
            'academic_level' => 'السنة الثانية ابتدائي',
            'health_status' => 'ممتازة',
            'is_sponsored' => true,
            'status' => 'active',
            'notes' => 'وثيقة فحص تجريبية للطباعة',
        ]);

        $service = new PdfService();
        $html = "
            <div style='font-family: dejavusans; direction: rtl;'>
                <h1>جمعية كافل اليتيم الخيرية</h1>
                <p>الاسم: {$orphan->full_name}</p>
                <p>الرقم المرجعي: {$orphan->reference_number}</p>
                <p>تاريخ الميلاد: {$orphan->birth_date->format('Y-m-d')}</p>
            </div>
        ";

        $pdfBinary = $service->generateArabicPdf($html, 'بطاقة يتيم تجريبية');

        $this->assertNotEmpty($pdfBinary);
        $this->assertStringStartsWith('%PDF-', substr($pdfBinary, 0, 5));
        $this->assertGreaterThan(5000, strlen($pdfBinary));
    }
}
