<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_profiles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();

            // Personal Information (RULES.md §6.1)
            $table->string('father_name', 150);
            $table->string('mother_name', 150);
            $table->date('date_of_birth')->index();
            $table->string('marital_status', 30);
            $table->string('sect', 100);
            $table->foreignId('caste_id')->constrained('castes')->restrictOnDelete();
            $table->string('education', 150);
            $table->string('job_business', 150);
            $table->unsignedInteger('monthly_income_pkr')->nullable()->index();
            $table->string('height', 30);
            $table->string('complexion', 50);
            $table->foreignId('city_id')->constrained('cities')->restrictOnDelete();
            $table->text('residential_address')->nullable();
            $table->string('photo_path', 255)->nullable();

            // Family Information (RULES.md §6.1)
            $table->string('father_profession', 150)->nullable();
            $table->string('mother_profession', 150)->nullable();
            $table->unsignedTinyInteger('total_siblings')->nullable();
            $table->unsignedTinyInteger('brothers_count')->nullable();
            $table->unsignedTinyInteger('sisters_count')->nullable();
            $table->unsignedTinyInteger('sibling_position')->nullable();
            $table->text('family_details')->nullable();

            // Required Partner Information (RULES.md §6.1)
            $table->string('partner_preferred_age', 50)->nullable();
            $table->string('partner_preferred_education', 150)->nullable();
            $table->string('partner_preferred_location', 150)->nullable();
            $table->string('partner_caste_preference', 150)->nullable();
            $table->string('partner_sect_preference', 100)->nullable();
            $table->string('partner_preferred_height', 50)->nullable();
            $table->string('partner_marital_status', 30)->nullable();
            $table->string('partner_job_preference', 150)->nullable();
            $table->text('partner_family_preference')->nullable();
            $table->text('partner_other_preferences')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_profiles');
    }
};
