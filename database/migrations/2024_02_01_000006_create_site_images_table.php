<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Named media slots (favicon, logo_nav, logo_footer, ...), keyed by `image_key`. */
    public function up(): void
    {
        Schema::create('site_images', function (Blueprint $table) {
            $table->string('image_key', 100)->primary();
            $table->string('image_path');
            $table->string('image_filename')->nullable();
            $table->integer('image_size')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_images');
    }
};
