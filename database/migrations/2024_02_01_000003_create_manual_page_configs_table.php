<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('manual_page_configs', function (Blueprint $table) {
            $table->string('config_key', 100)->primary();
            $table->text('config_value')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('manual_page_configs');
    }
};
