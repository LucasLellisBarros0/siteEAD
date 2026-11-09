<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Columns the legacy ContactModel added on the fly and the first migration missed:
 *  - icon_config: per-section icon + color of the card detail (hours, phone, whatsapp, email, address);
 *  - show_tutors: the card opens the "Tutoria" section instead of its own details.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contact_cards', function (Blueprint $table) {
            $table->json('icon_config')->nullable()->after('maps_embed');
            $table->boolean('show_tutors')->default(false)->after('icon_config');
        });
    }

    public function down(): void
    {
        Schema::table('contact_cards', function (Blueprint $table) {
            $table->dropColumn(['icon_config', 'show_tutors']);
        });
    }
};
