<?php

namespace App\Services;

use App\Helpers\Currency;
use App\Models\Donation;
use App\Models\Expense;
use App\Models\SponsorshipPayment;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class FinancialService
{
    /**
     * Get financial metrics for a specific date range or all time.
     */
    public static function getSummary(?Carbon $startDate = null, ?Carbon $endDate = null): array
    {
        // 1. General donations (cash / bank / postal check)
        $donationsQuery = Donation::where('status', 'confirmed')
            ->where('donation_type', '!=', 'in_kind');

        // 2. Sponsorship payments (actual receipts)
        $sponsorshipPaymentsQuery = SponsorshipPayment::where('status', 'confirmed');

        // 3. Expenses
        $expensesQuery = Expense::where('status', 'confirmed');

        // Apply date filters if provided
        if ($startDate && $endDate) {
            $donationsQuery->whereBetween('donation_date', [$startDate->toDateString(), $endDate->toDateString()]);
            $sponsorshipPaymentsQuery->whereBetween('payment_date', [$startDate->toDateString(), $endDate->toDateString()]);
            $expensesQuery->whereBetween('expense_date', [$startDate->toDateString(), $endDate->toDateString()]);
        }

        $donationsTotal = (int) $donationsQuery->sum('amount');
        $sponsorshipPaymentsTotal = (int) $sponsorshipPaymentsQuery->sum('amount');
        $totalReceived = $donationsTotal + $sponsorshipPaymentsTotal;

        $expensesTotal = (int) $expensesQuery->sum('amount');
        $netBalance = $totalReceived - $expensesTotal;

        // Restricted vs Unrestricted donations
        $restrictedDonations = (int) (clone $donationsQuery)->where('fund_type', 'restricted')->sum('amount');
        $unrestrictedDonations = (int) (clone $donationsQuery)->where('fund_type', 'unrestricted')->sum('amount');

        // In-kind donations summary
        $inKindQuery = Donation::where('status', 'confirmed')->where('donation_type', 'in_kind');
        if ($startDate && $endDate) {
            $inKindQuery->whereBetween('donation_date', [$startDate->toDateString(), $endDate->toDateString()]);
        }
        $inKindCount = $inKindQuery->count();
        $inKindEstimatedValue = (int) $inKindQuery->sum('in_kind_estimated_value');

        return [
            'donations_total' => $donationsTotal,
            'donations_formatted' => Currency::format($donationsTotal),

            'sponsorship_payments_total' => $sponsorshipPaymentsTotal,
            'sponsorship_payments_formatted' => Currency::format($sponsorshipPaymentsTotal),

            'total_received' => $totalReceived,
            'total_received_formatted' => Currency::format($totalReceived),

            'expenses_total' => $expensesTotal,
            'expenses_formatted' => Currency::format($expensesTotal),

            'net_balance' => $netBalance,
            'net_balance_formatted' => Currency::format($netBalance),

            'restricted_donations' => $restrictedDonations,
            'restricted_donations_formatted' => Currency::format($restrictedDonations),

            'unrestricted_donations' => $unrestrictedDonations,
            'unrestricted_donations_formatted' => Currency::format($unrestrictedDonations),

            'in_kind_count' => $inKindCount,
            'in_kind_estimated_value' => $inKindEstimatedValue,
            'in_kind_estimated_formatted' => Currency::format($inKindEstimatedValue),
        ];
    }

    /**
     * Get monthly cash flow comparison for the current year.
     */
    public static function getMonthlyChart(int $year): array
    {
        $months = [];
        $incomeData = [];
        $expenseData = [];

        $arabicMonths = [
            1 => 'جانفي',
            2 => 'فيفري',
            3 => 'مارس',
            4 => 'أفريل',
            5 => 'ماي',
            6 => 'جوان',
            7 => 'جويلية',
            8 => 'أوت',
            9 => 'سبتمبر',
            10 => 'أكتوبر',
            11 => 'نوفمبر',
            12 => 'ديسمبر',
        ];

        for ($m = 1; $m <= 12; $m++) {
            $start = Carbon::create($year, $m, 1)->startOfMonth();
            $end = Carbon::create($year, $m, 1)->endOfMonth();

            $summary = self::getSummary($start, $end);

            $months[] = $arabicMonths[$m];
            $incomeData[] = Currency::toDzd($summary['total_received']);
            $expenseData[] = Currency::toDzd($summary['expenses_total']);
        }

        return [
            'labels' => $months,
            'income' => $incomeData,
            'expenses' => $expenseData,
        ];
    }
}
