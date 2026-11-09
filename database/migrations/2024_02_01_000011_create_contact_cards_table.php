<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contact_cards', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('phones')->nullable();
            $table->text('whatsapps')->nullable();
            $table->text('emails')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('active')->default(true);
            $table->text('hours')->nullable();
            $table->text('address')->nullable();
            $table->text('maps_embed')->nullable();
            $table->string('image_path')->nullable();
            $table->string('image_filename')->nullable();
            $table->string('local_image_path')->nullable();
            $table->string('local_image_filename')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_cards');
    }
};
