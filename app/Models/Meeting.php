<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Meeting extends Model
{
    protected $fillable = [
        'zoom_meeting_id', 'host_email', 'topic', 'curso', 'professor',
        'recurring', 'join_url', 'start_url', 'scheduled_at',
    ];

    protected function casts(): array
    {
        return [
            'recurring' => 'boolean',
            'scheduled_at' => 'datetime',
        ];
    }

    public function alternativeHosts(): HasMany
    {
        return $this->hasMany(AlternativeHost::class)->orderBy('email');
    }
}
