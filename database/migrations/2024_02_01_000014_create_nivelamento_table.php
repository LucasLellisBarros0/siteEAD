<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nivelamento', function (Blueprint $table) {
            $table->id();
            $table->string('title')->default('');
            $table->string('carga_horaria', 100)->default('');
            $table->text('ementa');
            $table->string('instructor_name')->default('');
            $table->string('instructor_email')->default('');
            $table->date('registration_start')->nullable();
            $table->date('registration_end')->nullable();
            $table->date('classes_start')->nullable();
            $table->string('enrollment_url', 500)->nullable();
            $table->string('cover_path')->nullable();
            $table->string('cover_filename')->nullable();
            $table->string('certificate_path')->nullable();
            $table->string('certificate_filename')->nullable();
            $table->string('instructor_photo_path')->nullable();
            $table->string('instructor_photo_filename')->nullable();
            $table->string('edital_path')->nullable();
            $table->string('edital_filename')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nivelamento');
    }
};
