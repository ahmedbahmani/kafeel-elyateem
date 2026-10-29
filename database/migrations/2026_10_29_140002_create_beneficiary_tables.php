<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('families', function (Blueprint $table) {
            $table->id();
            $table->string('family_code', 30)->unique()->index();
            $table->string('name');
            $table->string('address');
            $table->string('city')->nullable();
            $table->string('wilaya')->default('الجزائر');
            $table->string('phone', 30)->nullable();
            $table->string('housing_type', 50)->default('rented');
            $table->unsignedBigInteger('monthly_rent')->default(0); // centimes
            $table->string('living_condition', 50)->default('poor');
            $table->string('status', 30)->default('active')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('guardians', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->constrained('families')->cascadeOnDelete();
            $table->string('national_id', 50)->nullable()->index();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('gender', 10)->default('female');
            $table->string('relationship_to_orphan', 50)->default('أم');
            $table->date('birth_date')->nullable();
            $table->string('phone_primary', 30);
            $table->string('phone_secondary', 30)->nullable();
            $table->string('occupation')->nullable();
            $table->unsignedBigInteger('monthly_income')->default(0); // centimes
            $table->boolean('is_primary')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('orphans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->constrained('families')->cascadeOnDelete();
            $table->foreignId('guardian_id')->nullable()->constrained('guardians')->nullOnDelete();
            $table->string('reference_number', 50)->unique()->index();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('gender', 10)->default('male');
            $table->date('birth_date');
            $table->date('father_death_date')->nullable();
            $table->string('academic_level')->nullable();
            $table->string('school_name')->nullable();
            $table->string('health_status')->nullable();
            $table->string('shoe_size', 20)->nullable();
            $table->string('clothes_size', 20)->nullable();
            $table->boolean('is_sponsored')->default(false)->index();
            $table->string('status', 30)->default('active')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('social_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->constrained('families')->cascadeOnDelete();
            $table->string('evaluator_name');
            $table->date('assessment_date');
            $table->unsignedTinyInteger('financial_rating')->default(3); // 1 (best) to 5 (most critical)
            $table->unsignedTinyInteger('housing_rating')->default(3);
            $table->unsignedTinyInteger('health_rating')->default(3);
            $table->text('urgent_needs')->nullable();
            $table->text('recommendations')->nullable();
            $table->date('next_review_date')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('social_assessments');
        Schema::dropIfExists('orphans');
        Schema::dropIfExists('guardians');
        Schema::dropIfExists('families');
    }
};
