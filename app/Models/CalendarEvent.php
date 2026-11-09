<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CalendarEvent extends Model
{
    const UPDATED_AT = null;
    protected $table = 'calendar_events';

    protected $fillable = ['title', 'description', 'date_start', 'date_end', 'category', 'active'];

    protected function casts(): array
    {
        return [
            'date_start' => 'date',
            'date_end' => 'date',
            'active' => 'boolean',
        ];
    }
}
