<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * `image_data`/`pdf_data` BLOBs from the legacy schema become
     * `image_path`/`pdf_path` on the public disk (see Decisão "Mídia").
     */
    public function up(): void
    {
        Schema::create('manuals', function (Blueprint $table) {
            $table->id();
            $table->string('category', 50);
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('image_path')->nullable();
            $table->string('image_filename')->nullable();
            $table->enum('media_type', ['pdf', 'video'])->default('pdf');
            $table->string('pdf_url', 2000)->nullable();
            $table->string('pdf_path')->nullable();
            $table->string('pdf_filename')->nullable();
            $table->string('video_url', 2000)->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->foreign('category')->references('category_key')->on('manual_categories')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('manuals');
    }
};
