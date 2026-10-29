<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expense_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('code', 30)->unique()->index();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->string('expense_code', 30)->unique()->index();
            $table->foreignId('category_id')->constrained('expense_categories')->restrictOnDelete();
            $table->string('voucher_or_invoice_ref', 100)->nullable();
            $table->string('payee_name');
            $table->unsignedBigInteger('amount'); // centimes
            $table->string('payment_method', 50)->default('نقداً');
            $table->date('expense_date')->index();
            $table->foreignId('orphan_id')->nullable()->constrained('orphans')->nullOnDelete();
            $table->foreignId('family_id')->nullable()->constrained('families')->nullOnDelete();
            $table->enum('status', ['confirmed', 'cancelled', 'reversed'])->default('confirmed')->index();
            $table->text('cancellation_reason')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('expense_categories');
    }
};
