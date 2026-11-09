<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Zoom module (formerly the standalone "zoom adm" Flask app), merged
     * into the same database/app as the rest of the CMS.
     */
    public function up(): void
    {
        Schema::create('meetings', function (Blueprint $table) {
            $table->id();
            $table->string('zoom_meeting_id', 32)->unique();
            $table->string('host_email');
            $table->string('topic');
            $table->string('curso')->nullable();
            $table->string('professor')->nullable();
            $table->boolean('recurring')->default(false);
            $table->string('join_url', 500)->nullable();
            $table->text('start_url')->nullable();
            $table->dateTime('scheduled_at');
            $table->timestamps();

            $table->index('host_email');
            $table->index('scheduled_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meetings');
    }
};
