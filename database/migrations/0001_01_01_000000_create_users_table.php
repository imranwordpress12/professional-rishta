<?php

use App\Enums\AccountStatus;
use App\Enums\UserRole;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('role', 20)->default(UserRole::User->value)->index();
            $table->string('registration_number', 20)->nullable()->unique();
            $table->string('name', 150);
            $table->string('email')->unique();
            $table->string('password');
            $table->text('cnic_encrypted')->nullable();
            $table->char('cnic_hash', 64)->nullable()->unique();
            $table->char('cnic_last4', 4)->nullable();
            $table->string('whatsapp_number', 20)->nullable();
            $table->string('gender', 10)->nullable()->index();
            $table->string('status', 30)->default(AccountStatus::PendingApproval->value)->index();
            $table->string('inactive_reason', 40)->nullable();
            $table->text('rejection_reason')->nullable();
            $table->text('suspension_reason')->nullable();
            $table->timestamp('deletion_requested_at')->nullable();
            $table->foreignId('current_package_id')->nullable()->constrained('packages')->nullOnDelete();
            $table->date('subscription_starts_on')->nullable();
            $table->date('subscription_expires_on')->nullable()->index();
            $table->date('expiry_reminder_3d_sent_for')->nullable();
            $table->date('expiry_notice_sent_for')->nullable();
            $table->unsignedInteger('quota_cycle')->default(1);
            $table->timestamp('profile_completed_at')->nullable()->index();
            $table->rememberToken();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table): void {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table): void {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
    }
};
