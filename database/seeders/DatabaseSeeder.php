<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Orphan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Initial administrative user
        User::firstOrCreate(
            ['email' => 'admin@kafil-elyateem.dz'],
            [
                'name' => 'مدير النظام',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        // 2. Fictional sample orphan records for proof of concept
        Orphan::firstOrCreate(
            ['reference_number' => 'ORPH-2026-0001'],
            [
                'first_name' => 'محمد الأمين',
                'last_name' => 'بلقاسم',
                'gender' => 'male',
                'birth_date' => '2015-06-15',
                'academic_level' => 'السنة الخامسة ابتدائي',
                'health_status' => 'سليم معافى',
                'is_sponsored' => true,
                'status' => 'active',
                'notes' => 'حالة عائلية تامة - الأب متوفى، 3 إخوة في العائلة',
            ]
        );

        Orphan::firstOrCreate(
            ['reference_number' => 'ORPH-2026-0002'],
            [
                'first_name' => 'مريم',
                'last_name' => 'شريف',
                'gender' => 'female',
                'birth_date' => '2017-03-22',
                'academic_level' => 'السنة الثالثة ابتدائي',
                'health_status' => 'سليمة معافاة',
                'is_sponsored' => false,
                'status' => 'active',
                'notes' => 'في قائمة انتظار الكفالة الشهرية',
            ]
        );
    }
}
