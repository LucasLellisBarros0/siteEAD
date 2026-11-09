<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Nivelamento extends Model
{
    const UPDATED_AT = null;
    protected $table = 'nivelamento';

    protected $fillable = [
        'title', 'carga_horaria', 'ementa', 'instructor_name', 'instructor_email',
        'registration_start', 'registration_end', 'classes_start', 'enrollment_url',
        'cover_path', 'cover_filename',
        'certificate_path', 'certificate_filename',
        'instructor_photo_path', 'instructor_photo_filename',
        'edital_path', 'edital_filename',
        'sort_order', 'active',
    ];

    protected function casts(): array
    {
        return [
            'registration_start' => 'date',
            'registration_end' => 'date',
            'classes_start' => 'date',
            'active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function fileUrl(string $field): ?string
    {
        $path = $this->{$field . '_path'} ?? null;

        return $path ? \Illuminate\Support\Facades\Storage::url($path) : null;
    }

    /**
     * Ementa as HTML. It comes from the admin rich editor (trusted, like news/pages);
     * plain text saved before the editor existed keeps its line breaks.
     */
    public function ementaHtml(): string
    {
        $ementa = (string) $this->ementa;

        return preg_match('#</?[a-z][a-z0-9]*(\s[^>]*)?/?>#i', $ementa) ? $ementa : nl2br(e($ementa));
    }

    public function hasEmenta(): bool
    {
        return trim(strip_tags((string) $this->ementa)) !== '';
    }
}
