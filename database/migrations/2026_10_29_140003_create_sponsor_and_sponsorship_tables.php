<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sponsors', function (Blueprint $table) {
            $table->id();
            $table->string('sponsor_code', 30)->unique()->index();
            $table->enum('type', ['individual', 'organization'])->default('individual');
            $table->string('name');
            $table->string('organization_name')->nullable();
            $table->string('national_id_or_tax', 50)->nullable()->index();
            $table->string('phone', 30);
            $table->string('email')->nullable();
            $table->string('address')->nullable();
            $table->string('preferred_payment_method', 50)->default('cash');
            $table->enum('status', ['active', 'inactive', 'paused'])->default('active')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('sponsorships', function (Blueprint $table) {
            $table->id();
            $table->string('sponsorship_code', 30)->unique()->index();
            $table->foreignId('sponsor_id')->constrained('sponsors')->restrictOnDelete();
            $table->foreignId('orphan_id')->constrained('orphans')->restrictOnDelete();
            $table->unsignedBigInteger('commitment_amount'); // centimes
            $table->enum('frequency', ['monthly', 'quarterly', 'semi_annual', 'annual'])->default('monthly');
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->enum('status', ['active', 'completed', 'cancelled', 'paused'])->default('active')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('sponsorship_payments', function (Blueprint $table) {
            $table->id();
            $table->string('payment_code', 30)->unique()->index();
            $table->foreignId('sponsorship_id')->constrained('sponsorships')->restrictOnDelete();
            $table->string('receipt_number', 50)->unique()->index();
            $table->date('payment_date')->index();
            $table->unsignedBigInteger('amount'); // centimes
            $table->string('payment_method', 50)->default('cash');
            $table->string('transaction_reference', 100)->nullable();
            $table->enum('status', ['confirmed', 'cancelled', 'reversed'])->default('confirmed')->index();
            $table->text('cancellation_reason')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sponsorship_payments');
        Schema::dropIfExists('sponsorships');
        Schema::dropIfExists('sponsors');
    }
};
