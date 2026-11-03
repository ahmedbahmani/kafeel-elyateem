<?php

namespace Tests\Feature;

use App\Helpers\Currency;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Family;
use App\Models\Orphan;
use App\Models\Sponsor;
use App\Models\Sponsorship;
use App\Models\SponsorshipPayment;
use App\Services\FinancialService;
use App\Services\ReferenceNumberService;
use Illuminate\Database\QueryException;
use Tests\TestCase;

class FinancialTest extends TestCase
{
    /**
     * Test currency conversions and integer centimes storage (no floating-point rounding errors).
     */
    public function test_currency_centimes_conversion_accuracy(): void
    {
        $dzd = 12500.50;
        $centimes = Currency::dzdToCentimes($dzd);
        $this->assertEquals(1250050, $centimes);

        $backToDzd = Currency::centimesToDzd($centimes);
        $this->assertEquals(12500.50, $backToDzd);

        $formatted = Currency::formatCentimes($centimes);
        $this->assertEquals('12500,50', $formatted);

        $withSymbol = Currency::formatCentimes($centimes, true);
        $this->assertStringContainsString('12500,50', $withSymbol);
        $this->assertStringContainsString('دج', $withSymbol);
    }

    /**
     * Test sequential donation receipt numbering and duplicate prevention.
     */
    public function test_donation_receipt_sequential_and_uniqueness(): void
    {
        $donor = Donor::create([
            'donor_code' => ReferenceNumberService::donorCode(),
            'name' => 'فاعل خير تجريبي',
            'type' => 'individual',
            'phone' => '0661000111',
        ]);

        $receipt1 = ReferenceNumberService::generateDonationReceiptNumber();
        $this->assertStringStartsWith('REC-DON-', $receipt1);

        $donation1 = Donation::create([
            'donation_code' => ReferenceNumberService::donationCode(),
            'receipt_number' => $receipt1,
            'donor_id' => $donor->id,
            'donation_date' => now()->toDateString(),
            'amount' => Currency::dzdToCentimes(10000), // 10,000 DZD = 1,000,000 centimes
            'payment_method' => 'نقداً',
            'purpose_category' => 'عام',
            'fund_type' => 'unrestricted',
            'status' => 'confirmed',
        ]);

        $this->assertEquals(1000000, $donation1->amount);
        $this->assertEquals(10000.0, $donation1->amount_dzd);

        // Attempting to create duplicate receipt number must fail due to unique constraint
        $this->expectException(QueryException::class);
        Donation::create([
            'donation_code' => ReferenceNumberService::donationCode(),
            'receipt_number' => $receipt1,
            'donor_id' => $donor->id,
            'donation_date' => now()->toDateString(),
            'amount' => Currency::dzdToCentimes(5000),
            'payment_method' => 'نقداً',
            'purpose_category' => 'عام',
            'fund_type' => 'unrestricted',
            'status' => 'confirmed',
        ]);
    }

    /**
     * Test sponsorship payment lifecycle and audit trail.
     */
    public function test_sponsorship_payment_lifecycle(): void
    {
        $family = Family::firstOrCreate(
            ['family_code' => 'FAM-FIN-01'],
            ['name' => 'عائلة تجريبية مالية', 'city' => 'الجزائر', 'state' => 'الجزائر', 'address' => 'الجزائر']
        );

        $orphan = Orphan::firstOrCreate(
            ['reference_number' => 'ORPH-FIN-01'],
            [
                'family_id' => $family->id,
                'first_name' => 'عمر',
                'last_name' => 'تجريبي',
                'gender' => 'male',
                'birth_date' => '2017-01-01',
                'academic_level' => 'الابتدائي',
                'health_status' => 'جيدة',
                'is_sponsored' => true,
                'status' => 'active',
            ]
        );

        $sponsor = Sponsor::create([
            'sponsor_code' => ReferenceNumberService::generateSponsorCode(),
            'name' => 'المحسن كريم بن سالم',
            'type' => 'individual',
            'phone' => '0770998877',
            'status' => 'active',
        ]);

        $sponsorship = Sponsorship::create([
            'sponsorship_code' => ReferenceNumberService::generateSponsorshipCode(),
            'sponsor_id' => $sponsor->id,
            'orphan_id' => $orphan->id,
            'commitment_amount' => Currency::dzdToCentimes(6000), // 6,000 DZD/month
            'frequency' => 'monthly',
            'start_date' => now()->startOfYear()->toDateString(),
            'status' => 'active',
        ]);

        $receiptNumber = ReferenceNumberService::generateSponsorshipPaymentReceiptNumber();

        $payment = SponsorshipPayment::create([
            'payment_code' => ReferenceNumberService::next('PAY', 'sponsorship_payments', 'payment_code'),
            'receipt_number' => $receiptNumber,
            'sponsorship_id' => $sponsorship->id,
            'amount' => Currency::dzdToCentimes(6000),
            'payment_date' => now()->toDateString(),
            'payment_method' => 'نقداً',
            'status' => 'confirmed',
        ]);

        $this->assertEquals(600000, $payment->amount);
        $this->assertEquals(6000.0, $payment->amount_dzd);
        $this->assertEquals('confirmed', $payment->status);
    }

    /**
     * Test financial summary calculations and cancellation/reversal impact.
     */
    public function test_financial_summary_and_cancellation(): void
    {
        $donor = Donor::create([
            'donor_code' => ReferenceNumberService::donorCode(),
            'name' => 'متبرع حسابات',
            'type' => 'anonymous',
        ]);

        // 1. Initial confirmed donation of 50,000 DZD
        $d1 = Donation::create([
            'donation_code' => ReferenceNumberService::donationCode(),
            'receipt_number' => 'REC-FIN-' . uniqid(),
            'donor_id' => $donor->id,
            'donation_date' => now()->toDateString(),
            'amount' => Currency::dzdToCentimes(50000),
            'payment_method' => 'نقداً',
            'purpose_category' => 'عام',
            'fund_type' => 'unrestricted',
            'status' => 'confirmed',
        ]);

        // 2. Expense of 20,000 DZD
        $category = ExpenseCategory::firstOrCreate(
            ['code' => 'TEST-EXP-CAT'],
            ['name' => 'مصاريف تجريبية']
        );

        $expense = Expense::create([
            'expense_code' => ReferenceNumberService::generateExpenseVoucherNumber(),
            'category_id' => $category->id,
            'payee_name' => 'مؤسسة الأثاث المكتبي',
            'expense_date' => now()->toDateString(),
            'amount' => Currency::dzdToCentimes(20000),
            'payment_method' => 'نقداً',
            'status' => 'confirmed',
        ]);

        // Net balance should include Donations - Expenses
        $summaryBefore = FinancialService::getSummary();
        $this->assertGreaterThanOrEqual(5000000, $summaryBefore['donations_total']);
        $this->assertGreaterThanOrEqual(2000000, $summaryBefore['expenses_total']);

        // 3. Financial correction/cancellation test:
        // When donation is cancelled, it must NOT be included in confirmed total
        $totalDonationsBefore = $summaryBefore['donations_total'];
        $d1->update([
            'status' => 'cancelled',
            'cancellation_reason' => 'تم إلغاء السند بطلب المحاسب لخطأ في تسجيل الإيداع',
        ]);

        $summaryAfter = FinancialService::getSummary();
        $this->assertEquals(
            $totalDonationsBefore - 5000000,
            $summaryAfter['donations_total']
        );
    }

    /**
     * Test form amount_dzd input persistence for Donations, Expenses, and Sponsorship Payments.
     */
    public function test_form_amount_dzd_persistence_across_financial_models(): void
    {
        // 1. Donation created via amount_dzd
        $donor = Donor::create([
            'donor_code' => ReferenceNumberService::donorCode(),
            'name' => 'فاعل خير اختبار المبالغ',
            'type' => 'individual',
        ]);

        $donation = Donation::create([
            'donation_code' => ReferenceNumberService::donationCode(),
            'receipt_number' => ReferenceNumberService::generateDonationReceiptNumber(),
            'donor_id' => $donor->id,
            'donation_type' => 'cash',
            'amount_dzd' => 6000,
            'donation_date' => now()->toDateString(),
            'status' => 'confirmed',
        ]);

        $this->assertEquals(600000, $donation->amount);
        $this->assertEquals(6000.0, $donation->amount_dzd);
        $this->assertStringContainsString('6000,00', $donation->formatted_amount);

        // Update amount_dzd
        $donation->update(['amount_dzd' => 8500]);
        $donation->refresh();
        $this->assertEquals(850000, $donation->amount);
        $this->assertEquals(8500.0, $donation->amount_dzd);

        // 2. Expense created via amount_dzd
        $category = ExpenseCategory::firstOrCreate(
            ['code' => 'EXP-CAT-TEST'],
            ['name' => 'باب تجريبي']
        );

        $expense = Expense::create([
            'expense_code' => ReferenceNumberService::expenseCode(),
            'category_id' => $category->id,
            'payee_name' => 'مستفيد تجريبي',
            'amount_dzd' => 15000,
            'expense_date' => now()->toDateString(),
            'status' => 'confirmed',
        ]);

        $this->assertEquals(1500000, $expense->amount);
        $this->assertEquals(15000.0, $expense->amount_dzd);
        $this->assertStringContainsString('15000,00', $expense->formatted_amount);

        // 3. SponsorshipPayment created via amount_dzd
        $family = Family::create([
            'family_code' => ReferenceNumberService::familyCode(),
            'name' => 'عائلة اختبار',
            'address' => 'العاصمة',
            'monthly_rent_dzd' => 12000,
            'status' => 'active',
        ]);
        $this->assertEquals(1200000, $family->monthly_rent);
        $this->assertEquals(12000.0, $family->monthly_rent_dzd);

        $orphan = Orphan::create([
            'reference_number' => ReferenceNumberService::orphanReference(),
            'family_id' => $family->id,
            'first_name' => 'سارة',
            'last_name' => 'اختبار',
            'gender' => 'female',
            'birth_date' => '2015-05-10',
            'status' => 'active',
        ]);

        $sponsor = Sponsor::create([
            'sponsor_code' => ReferenceNumberService::sponsorCode(),
            'name' => 'كفيل تجريبي',
            'type' => 'individual',
            'phone' => '0550123456',
            'status' => 'active',
        ]);

        $sponsorship = Sponsorship::create([
            'sponsorship_code' => ReferenceNumberService::sponsorshipCode(),
            'sponsor_id' => $sponsor->id,
            'orphan_id' => $orphan->id,
            'commitment_amount_dzd' => 6000,
            'frequency' => 'monthly',
            'start_date' => now()->toDateString(),
            'status' => 'active',
        ]);
        $this->assertEquals(600000, $sponsorship->commitment_amount);
        $this->assertEquals(6000.0, $sponsorship->commitment_amount_dzd);

        $payment = SponsorshipPayment::create([
            'payment_code' => ReferenceNumberService::next('PAY', 'sponsorship_payments', 'payment_code'),
            'sponsorship_id' => $sponsorship->id,
            'receipt_number' => ReferenceNumberService::sponsorshipReceipt(),
            'amount_dzd' => 6000,
            'payment_date' => now()->toDateString(),
            'payment_method' => 'نقداً',
            'status' => 'confirmed',
        ]);
        $this->assertEquals(600000, $payment->amount);
        $this->assertEquals(6000.0, $payment->amount_dzd);
        $this->assertStringContainsString('6000,00', $payment->formatted_amount);
    }
}
