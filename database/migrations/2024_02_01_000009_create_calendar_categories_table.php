<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calendar_categories', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 50)->default('');
            $table->string('name', 100);
            $table->string('color_primary', 20)->default('#6b7280');
            $table->string('color_secondary', 20)->default('#6b7280');
            $table->integer('sort_order')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calendar_categories');
    }
};
