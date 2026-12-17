<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_usage_counters', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('pkt_date');
            $table->unsignedInteger('quota_cycle')->default(1);
            $table->unsignedInteger('profile_views_used')->default(0);
            $table->unsignedInteger('requests_sent_used')->default(0);
            $table->timestamps();

            $table->unique(['user_id', 'pkt_date', 'quota_cycle'], 'daily_usage_unique_cycle');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_usage_counters');
    }
};
