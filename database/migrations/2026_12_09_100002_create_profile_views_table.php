<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profile_views', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('viewer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('viewed_user_id')->constrained('users')->cascadeOnDelete();
            $table->date('pkt_date');
            $table->unsignedInteger('quota_cycle')->default(1);
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['viewer_id', 'viewed_user_id', 'pkt_date', 'quota_cycle'], 'profile_views_unique_day_cycle');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profile_views');
    }
};
