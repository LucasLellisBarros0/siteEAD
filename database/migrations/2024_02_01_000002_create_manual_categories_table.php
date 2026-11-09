<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('manual_categories', function (Blueprint $table) {
            $table->string('category_key', 50)->primary();
            $table->string('title')->default('');
            $table->string('manuals_title')->nullable();
            $table->string('videos_title')->nullable();
            $table->integer('sort_order')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('manual_categories');
    }
};
