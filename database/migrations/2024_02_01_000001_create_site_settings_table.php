<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Flexible key/value store for the homepage builder content (hero slides,
     * menus, footer, courses, scholarships, generic pages...). Replaces the
     * legacy `content_store` table. Accessed only through
     * App\Domain\Cms\Repositories\SiteContentRepositoryInterface.
     */
    public function up(): void
    {
        Schema::create('site_settings', function (Blueprint $table) {
            $table->string('key', 100)->primary();
            $table->longText('value');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_settings');
    }
};
