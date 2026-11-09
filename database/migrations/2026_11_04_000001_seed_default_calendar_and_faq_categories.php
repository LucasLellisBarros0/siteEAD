<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The legacy CalendarModel/FaqModel seeded these categories whenever their
 * table was empty. Without them a fresh install shows an empty FAQ (the public
 * page only lists categories that exist) and events fall back to "Outros".
 * Only inserts into empty tables, so imported or edited categories are kept.
 */
return new class extends Migration
{
    private const CALENDAR = [
        'enrollment' => ['Matrícula', '#6366f1'],
        'exam' => ['Provas', '#ef4444'],
        'enade' => ['ENADE', '#a855f7'],
        'recess' => ['Recesso', '#22c55e'],
        'financial' => ['Financeiro', '#f59e0b'],
        'event' => ['Eventos', '#06b6d4'],
        'other' => ['Outros', '#6b7280'],
    ];

    private const FAQ = [
        'matricula' => 'Matrícula',
        'ava' => 'AVA / Plataforma',
        'financeiro' => 'Financeiro',
        'documentos' => 'Documentos',
        'estagio' => 'Estágio / TCC',
        'other' => 'Outros',
    ];

    public function up(): void
    {
        if (DB::table('calendar_categories')->count() === 0) {
            $i = 0;
            foreach (self::CALENDAR as $slug => [$name, $color]) {
                DB::table('calendar_categories')->insert([
                    'slug' => $slug, 'name' => $name, 'color_primary' => $color, 'color_secondary' => $color, 'sort_order' => $i++,
                ]);
            }
        }

        if (DB::table('faq_categories')->count() === 0) {
            $i = 0;
            foreach (self::FAQ as $slug => $name) {
                DB::table('faq_categories')->insert(['slug' => $slug, 'name' => $name, 'sort_order' => $i++]);
            }
        }
    }

    public function down(): void
    {
        // Seed data only; nothing to undo structurally.
    }
};
