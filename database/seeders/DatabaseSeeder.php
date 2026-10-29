<?php

namespace Database\Seeders;

use App\Helpers\Currency;
use App\Models\AuditLog;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Family;
use App\Models\Guardian;
use App\Models\Orphan;
use App\Models\Setting;
use App\Models\Sponsor;
use App\Models\Sponsorship;
use App\Models\SponsorshipPayment;
use App\Models\User;
use App\Services\ReferenceNumberService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Administrative Users
        $admin = User::firstOrCreate(
            ['email' => 'admin@kafil-elyateem.dz'],
            [
                'name' => 'مدير النظام المكتبي',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        $socialWorker = User::firstOrCreate(
            ['email' => 'social@kafil-elyateem.dz'],
            [
                'name' => 'المساعد الاجتماعي',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        // 2. Initial Association Settings
        Setting::set('association_name', 'جمعية كافل اليتيم الخيرية', 'general');
        Setting::set('association_address', 'حي 1 نوفمبر، الجزائر العاصمة', 'general');
        Setting::set('association_phone', '021 55 44 33', 'general');
        Setting::set('association_email', 'contact@kafil-elyateem.dz', 'general');
        Setting::set('currency_symbol', 'د.ج', 'general');
        Setting::set('receipt_header', 'الجمهورية الجزائرية الديمقراطية الشعبية - ولاية الجزائر', 'print');

        // 3. Expense Categories
        $catSponsorships = ExpenseCategory::firstOrCreate(
            ['code' => 'CAT-SPON'],
            ['name' => 'كفالات الأيتام النقدية المباشرة', 'description' => 'المنح الشهرية الموزعة مباشرة على أمهات وأولياء الأيتام']
        );

        $catFood = ExpenseCategory::firstOrCreate(
            ['code' => 'CAT-FOOD'],
            ['name' => 'المساعدات والطرود الغذائية', 'description' => 'قفة رمضان والمساعدات التموينية الدورية']
        );

        $catSchool = ExpenseCategory::firstOrCreate(
            ['code' => 'CAT-SCHL'],
            ['name' => 'الحقيبة والأدوات المدرسية', 'description' => 'كسوة ومحافظ الدخول المدرسي']
        );

        $catAdmin = ExpenseCategory::firstOrCreate(
            ['code' => 'CAT-ADM'],
            ['name' => 'مصاريف المقر والتسيير الإداري', 'description' => 'فواتير الكهرباء، الهاتف، واللوازم المكتبية']
        );

        // 4. Beneficiary Families
        $fam1 = Family::firstOrCreate(
            ['family_code' => 'FAM-2026-0001'],
            [
                'name' => 'عائلة المرحوم أحمد بلقاسم',
                'address' => 'شارع الشهداء، عمارة ب، باب الوادي',
                'city' => 'باب الوادي',
                'wilaya' => 'الجزائر',
                'phone' => '0550 11 22 33',
                'housing_type' => 'rented',
                'monthly_rent' => Currency::toCentimes(18000),
                'living_condition' => 'poor',
                'status' => 'active',
                'notes' => 'وفاة الوالد إثر حادث عمل، الأم ترعى 3 أطفال',
            ]
        );

        $fam2 = Family::firstOrCreate(
            ['family_code' => 'FAM-2026-0002'],
            [
                'name' => 'عائلة المرحوم كريم شريف',
                'address' => 'حي السلام، رقم 45، الحراش',
                'city' => 'الحراش',
                'wilaya' => 'الجزائر',
                'phone' => '0661 44 55 66',
                'housing_type' => 'family_hosted',
                'monthly_rent' => 0,
                'living_condition' => 'very_poor',
                'status' => 'active',
                'notes' => 'تسكن في غرفة واحدة عند الجد، حالة مستعجلة',
            ]
        );

        // 5. Guardians
        $guard1 = Guardian::firstOrCreate(
            ['family_id' => $fam1->id, 'national_id' => '1984160012345'],
            [
                'first_name' => 'فاطمة',
                'last_name' => 'بلقاسم',
                'gender' => 'female',
                'relationship_to_orphan' => 'أم',
                'birth_date' => '1984-05-12',
                'phone_primary' => '0550 11 22 33',
                'occupation' => 'ماكثة بالبيت',
                'monthly_income' => Currency::toCentimes(12000), // منحة التقاعد النسبي
                'is_primary' => true,
            ]
        );

        $guard2 = Guardian::firstOrCreate(
            ['family_id' => $fam2->id, 'national_id' => '1988160054321'],
            [
                'first_name' => 'سامية',
                'last_name' => 'شريف',
                'gender' => 'female',
                'relationship_to_orphan' => 'أم',
                'birth_date' => '1988-11-20',
                'phone_primary' => '0661 44 55 66',
                'occupation' => 'خياطة حرة غير منتظمة',
                'monthly_income' => Currency::toCentimes(8000),
                'is_primary' => true,
            ]
        );

        // 6. Orphans
        $orph1 = Orphan::firstOrCreate(
            ['reference_number' => 'ORPH-2026-0001'],
            [
                'family_id' => $fam1->id,
                'guardian_id' => $guard1->id,
                'first_name' => 'محمد الأمين',
                'last_name' => 'بلقاسم',
                'gender' => 'male',
                'birth_date' => '2015-06-15',
                'father_death_date' => '2021-03-10',
                'academic_level' => 'السنة الخامسة ابتدائي',
                'school_name' => 'مدرسة الأمير عبد القادر',
                'health_status' => 'سليم معافى',
                'shoe_size' => '34',
                'clothes_size' => '12 سنة',
                'is_sponsored' => true,
                'status' => 'active',
                'notes' => 'تلميذ متفوق في دراسته',
            ]
        );

        $orph2 = Orphan::firstOrCreate(
            ['reference_number' => 'ORPH-2026-0002'],
            [
                'family_id' => $fam1->id,
                'guardian_id' => $guard1->id,
                'first_name' => 'إيناس',
                'last_name' => 'بلقاسم',
                'gender' => 'female',
                'birth_date' => '2018-09-04',
                'father_death_date' => '2021-03-10',
                'academic_level' => 'السنة الثانية ابتدائي',
                'school_name' => 'مدرسة الأمير عبد القادر',
                'health_status' => 'سليمة',
                'shoe_size' => '30',
                'clothes_size' => '8 سنوات',
                'is_sponsored' => false,
                'status' => 'active',
                'notes' => 'في قائمة الانتظار لكفالة تعليمية',
            ]
        );

        $orph3 = Orphan::firstOrCreate(
            ['reference_number' => 'ORPH-2026-0003'],
            [
                'family_id' => $fam2->id,
                'guardian_id' => $guard2->id,
                'first_name' => 'يوسف',
                'last_name' => 'شريف',
                'gender' => 'male',
                'birth_date' => '2019-01-18',
                'father_death_date' => '2023-08-15',
                'academic_level' => 'قسم التحضيري',
                'school_name' => 'مدرسة ابن خلدون',
                'health_status' => 'حساسية صدرية مزمنة (ربو)',
                'shoe_size' => '29',
                'clothes_size' => '6 سنوات',
                'is_sponsored' => true,
                'status' => 'active',
                'notes' => 'يحتاج متابعة وتغطية مصاريف أدوية دورية',
            ]
        );

        // 7. Sponsors
        $spon1 = Sponsor::firstOrCreate(
            ['sponsor_code' => 'SPN-2026-0001'],
            [
                'type' => 'individual',
                'name' => 'عبد الرحمن بن زادي',
                'phone' => '0555 77 88 99',
                'email' => 'benzadi.a@example.com',
                'address' => 'حي الأبيار، الجزائر',
                'preferred_payment_method' => 'cash',
                'status' => 'active',
                'notes' => 'كفيل ملتزم يسدد شهرياً بمقر الجمعية',
            ]
        );

        $spon2 = Sponsor::firstOrCreate(
            ['sponsor_code' => 'SPN-2026-0002'],
            [
                'type' => 'organization',
                'name' => 'مؤسسة النور للتجارة والتوزيع',
                'organization_name' => 'شركة النور ش.ذ.م.م',
                'phone' => '021 66 77 88',
                'email' => 'contact@elnoor-dz.com',
                'address' => 'المنطقة الصناعية، الرويبة',
                'preferred_payment_method' => 'bank_transfer',
                'status' => 'active',
                'notes' => 'تكفل يتيمين وتدفع فصلياً عبر تحويل بنكي',
            ]
        );

        // 8. Sponsorship Agreements
        $agr1 = Sponsorship::firstOrCreate(
            ['sponsorship_code' => 'AGR-2026-0001'],
            [
                'sponsor_id' => $spon1->id,
                'orphan_id' => $orph1->id,
                'commitment_amount' => Currency::toCentimes(6000),
                'frequency' => 'monthly',
                'start_date' => '2026-01-01',
                'status' => 'active',
                'notes' => 'كفالة شاملة شهرية لليتيم محمد الأمين',
            ]
        );

        $agr2 = Sponsorship::firstOrCreate(
            ['sponsorship_code' => 'AGR-2026-0002'],
            [
                'sponsor_id' => $spon2->id,
                'orphan_id' => $orph3->id,
                'commitment_amount' => Currency::toCentimes(10000),
                'frequency' => 'monthly',
                'start_date' => '2026-02-01',
                'status' => 'active',
                'notes' => 'كفالة مع تغطية مصاريف أدوية الحساسية',
            ]
        );

        // 9. Sponsorship Payments
        SponsorshipPayment::firstOrCreate(
            ['receipt_number' => 'REC-SPN-2026-0001'],
            [
                'payment_code' => 'PAY-2026-0001',
                'sponsorship_id' => $agr1->id,
                'payment_date' => '2026-09-05',
                'amount' => Currency::toCentimes(6000),
                'payment_method' => 'نقداً',
                'status' => 'confirmed',
                'recorded_by' => $admin->id,
                'notes' => 'سداد شهر سبتمبر 2026',
            ]
        );

        SponsorshipPayment::firstOrCreate(
            ['receipt_number' => 'REC-SPN-2026-0002'],
            [
                'payment_code' => 'PAY-2026-0002',
                'sponsorship_id' => $agr1->id,
                'payment_date' => '2026-10-02',
                'amount' => Currency::toCentimes(6000),
                'payment_method' => 'نقداً',
                'status' => 'confirmed',
                'recorded_by' => $admin->id,
                'notes' => 'سداد شهر أكتوبر 2026',
            ]
        );

        SponsorshipPayment::firstOrCreate(
            ['receipt_number' => 'REC-SPN-2026-0003'],
            [
                'payment_code' => 'PAY-2026-0003',
                'sponsorship_id' => $agr2->id,
                'payment_date' => '2026-10-10',
                'amount' => Currency::toCentimes(20000), // شهرين
                'payment_method' => 'تحويل بنكي',
                'transaction_reference' => 'VIR-BNA-882910',
                'status' => 'confirmed',
                'recorded_by' => $admin->id,
                'notes' => 'سداد شهري سبتمبر وأكتوبر 2026',
            ]
        );

        // 10. Donors & General Donations
        $donor1 = Donor::firstOrCreate(
            ['donor_code' => 'DNR-2026-0001'],
            [
                'type' => 'individual',
                'name' => 'الحاج مصطفى تواتي',
                'phone' => '0770 12 34 56',
                'notes' => 'متبرع دائم في المواسم الخيرية',
            ]
        );

        $donorAnonymous = Donor::firstOrCreate(
            ['donor_code' => 'DNR-2026-0002'],
            [
                'type' => 'anonymous',
                'name' => 'فاعل خير',
            ]
        );

        Donation::firstOrCreate(
            ['receipt_number' => 'REC-DON-2026-0001'],
            [
                'donation_code' => 'DON-2026-0001',
                'donor_id' => $donor1->id,
                'donation_type' => 'cash',
                'amount' => Currency::toCentimes(50000),
                'fund_type' => 'unrestricted',
                'purpose_category' => 'عام',
                'donation_date' => '2026-10-01',
                'payment_method' => 'نقداً',
                'status' => 'confirmed',
                'recorded_by' => $admin->id,
                'notes' => 'تبرع عام لدعم أنشطة الجمعية',
            ]
        );

        Donation::firstOrCreate(
            ['receipt_number' => 'REC-DON-2026-0002'],
            [
                'donation_code' => 'DON-2026-0002',
                'donor_id' => $donorAnonymous->id,
                'donation_type' => 'cash',
                'amount' => Currency::toCentimes(25000),
                'fund_type' => 'restricted',
                'purpose_category' => 'الحقيبة المدرسية',
                'donation_date' => '2026-09-15',
                'payment_method' => 'نقداً',
                'status' => 'confirmed',
                'recorded_by' => $admin->id,
                'notes' => 'مخصص لشراء أدوات مدرسية',
            ]
        );

        Donation::firstOrCreate(
            ['receipt_number' => 'REC-DON-2026-0003'],
            [
                'donation_code' => 'DON-2026-0003',
                'donor_id' => $donorAnonymous->id,
                'donation_type' => 'in_kind',
                'amount' => 0,
                'in_kind_description' => 'طرود غذائية متكاملة (زيت، سكر، دقيق، حليب)',
                'in_kind_quantity' => 15,
                'in_kind_unit' => 'طرد غذائي',
                'in_kind_estimated_value' => Currency::toCentimes(60000),
                'fund_type' => 'restricted',
                'purpose_category' => 'قفة رمضان',
                'donation_date' => '2026-10-18',
                'payment_method' => 'عيني',
                'status' => 'confirmed',
                'recorded_by' => $admin->id,
                'notes' => 'تم استلامها في مخزن الجمعية',
            ]
        );

        // 11. Expenses
        Expense::firstOrCreate(
            ['expense_code' => 'EXP-2026-0001'],
            [
                'category_id' => $catSponsorships->id,
                'voucher_or_invoice_ref' => 'VCH-001',
                'payee_name' => 'فاطمة بلقاسم (أم اليتيم محمد الأمين)',
                'amount' => Currency::toCentimes(12000),
                'payment_method' => 'نقداً',
                'expense_date' => '2026-10-05',
                'orphan_id' => $orph1->id,
                'family_id' => $fam1->id,
                'status' => 'confirmed',
                'approved_by' => $admin->id,
                'recorded_by' => $admin->id,
                'notes' => 'تسليم منحة الكفالة النقدية لشهر أكتوبر',
            ]
        );

        Expense::firstOrCreate(
            ['expense_code' => 'EXP-2026-0002'],
            [
                'category_id' => $catSchool->id,
                'voucher_or_invoice_ref' => 'INV-LIB-449',
                'payee_name' => 'مكتبة النجاح - باب الوادي',
                'amount' => Currency::toCentimes(22000),
                'payment_method' => 'صك بريدي',
                'expense_date' => '2026-09-20',
                'status' => 'confirmed',
                'approved_by' => $admin->id,
                'recorded_by' => $admin->id,
                'notes' => 'شراء 10 محافظ وكراريس لأيتام الطور الابتدائي',
            ]
        );

        Expense::firstOrCreate(
            ['expense_code' => 'EXP-2026-0003'],
            [
                'category_id' => $catAdmin->id,
                'voucher_or_invoice_ref' => 'SONELGAZ-Q3',
                'payee_name' => 'شركة سونلغاز (فاتورة كهرباء المقر)',
                'amount' => Currency::toCentimes(6500),
                'payment_method' => 'نقداً',
                'expense_date' => '2026-10-12',
                'status' => 'confirmed',
                'approved_by' => $admin->id,
                'recorded_by' => $admin->id,
                'notes' => 'تسديد فاتورة الثلاثي الثالث لمقر الجمعية',
            ]
        );
    }
}
