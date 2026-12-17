<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('packages', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 50)->unique();
            $table->string('name', 100);
            $table->text('description')->nullable();
            $table->json('features')->nullable();
            $table->string('image_path', 255)->nullable();
            $table->decimal('price_pkr', 10, 2)->default(0);
            $table->unsignedInteger('daily_profile_view_limit')->default(0);
            $table->unsignedInteger('daily_request_limit')->default(0);
            $table->unsignedTinyInteger('display_order')->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('packages');
    }
};
