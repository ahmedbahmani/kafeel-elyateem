<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('donors', function (Blueprint $table) {
            $table->id();
            $table->string('donor_code', 30)->unique()->index();
            $table->enum('type', ['individual', 'organization', 'anonymous'])->default('individual');
            $table->string('name')->default('فاعل خير');
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->string('address')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('donations', function (Blueprint $table) {
            $table->id();
            $table->string('donation_code', 30)->unique()->index();
            $table->string('receipt_number', 50)->unique()->index();
            $table->foreignId('donor_id')->nullable()->constrained('donors')->nullOnDelete();
            $table->enum('donation_type', ['cash', 'bank_transfer', 'postal_check', 'in_kind'])->default('cash');
            $table->unsignedBigInteger('amount')->default(0); // centimes (cash value)
            $table->text('in_kind_description')->nullable();
            $table->integer('in_kind_quantity')->nullable();
            $table->string('in_kind_unit', 30)->nullable();
            $table->unsignedBigInteger('in_kind_estimated_value')->default(0); // centimes
            $table->enum('fund_type', ['unrestricted', 'restricted'])->default('unrestricted')->index();
            $table->string('purpose_category')->default('عام')->index();
            $table->date('donation_date')->index();
            $table->string('payment_method', 50)->default('نقداً');
            $table->string('bank_reference', 100)->nullable();
            $table->enum('status', ['confirmed', 'cancelled', 'reversed'])->default('confirmed')->index();
            $table->text('cancellation_reason')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('donation_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('donation_id')->constrained('donations')->cascadeOnDelete();
            $table->string('purpose');
            $table->unsignedBigInteger('amount'); // centimes
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('donation_allocations');
        Schema::dropIfExists('donations');
        Schema::dropIfExists('donors');
    }
};
