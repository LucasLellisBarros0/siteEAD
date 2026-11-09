<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    const UPDATED_AT = null;
    protected $table = 'audit_log';

    protected $fillable = ['event_type', 'severity', 'user', 'ip', 'user_agent', 'description', 'context'];

    protected function casts(): array
    {
        return ['context' => 'array'];
    }
}
