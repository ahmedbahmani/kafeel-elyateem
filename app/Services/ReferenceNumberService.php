<?php

namespace App\Services;

use App\Models\Donation;
use App\Models\Expense;
use App\Models\Family;
use App\Models\Orphan;
use App\Models\Sponsor;
use App\Models\Sponsorship;
use App\Models\SponsorshipPayment;
use App\Models\Donor;
use Illuminate\Support\Facades\DB;

class ReferenceNumberService
{
    /**
     * Generate next sequential reference code.
     */
    public static function next(string $prefix, string $table, string $column = 'reference_number', int $padding = 4): string
    {
        return DB::transaction(function () use ($prefix, $table, $column, $padding) {
            $year = date('Y');
            $likePattern = "{$prefix}-{$year}-%";

            $latest = DB::table($table)
                ->where($column, 'like', $likePattern)
                ->orderByDesc('id')
                ->value($column);

            $sequence = 1;
            if ($latest) {
                $parts = explode('-', $latest);
                $lastNum = (int) end($parts);
                $sequence = $lastNum + 1;
            }

            $padded = str_pad((string) $sequence, $padding, '0', STR_PAD_LEFT);

            return "{$prefix}-{$year}-{$padded}";
        });
    }

    public static function familyCode(): string
    {
        return self::next('FAM', 'families', 'family_code');
    }

    public static function orphanReference(): string
    {
        return self::next('ORPH', 'orphans', 'reference_number');
    }

    public static function sponsorCode(): string
    {
        return self::next('SPN', 'sponsors', 'sponsor_code');
    }

    public static function sponsorshipCode(): string
    {
        return self::next('AGR', 'sponsorships', 'sponsorship_code');
    }

    public static function sponsorshipReceipt(): string
    {
        return self::next('REC-SPN', 'sponsorship_payments', 'receipt_number');
    }

    public static function donorCode(): string
    {
        return self::next('DNR', 'donors', 'donor_code');
    }

    public static function donationCode(): string
    {
        return self::next('DON', 'donations', 'donation_code');
    }

    public static function donationReceipt(): string
    {
        return self::next('REC-DON', 'donations', 'receipt_number');
    }

    public static function expenseCode(): string
    {
        return self::next('EXP', 'expenses', 'expense_code');
    }

    // Convenience aliases
    public static function generateFamilyCode(): string
    {
        return self::familyCode();
    }

    public static function generateOrphanCode(): string
    {
        return self::orphanReference();
    }

    public static function generateSponsorCode(): string
    {
        return self::sponsorCode();
    }

    public static function generateSponsorshipCode(): string
    {
        return self::sponsorshipCode();
    }

    public static function generateSponsorshipPaymentReceiptNumber(): string
    {
        return self::sponsorshipReceipt();
    }

    public static function generateDonorCode(): string
    {
        return self::donorCode();
    }

    public static function generateDonationReceiptNumber(): string
    {
        return self::donationReceipt();
    }

    public static function generateExpenseVoucherNumber(): string
    {
        return self::expenseCode();
    }
}
