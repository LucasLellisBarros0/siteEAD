<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tutor extends Model
{
    protected $fillable = [
        'name', 'email', 'ava_chat_url', 'schedule', 'courses', 'modalities',
        'active', 'sort_order', 'photo_path',
    ];

    protected function casts(): array
    {
        return [
            'courses' => 'array',
            'modalities' => 'array',
            'active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
