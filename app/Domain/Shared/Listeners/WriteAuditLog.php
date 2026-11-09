<?php

declare(strict_types=1);

namespace App\Domain\Shared\Listeners;

use App\Domain\Shared\Events\AuditableAction;
use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Request;

/**
 * Synchronous on purpose (like the legacy audit_log()): user, IP and
 * user-agent only exist in the HTTP request — a queued listener would read
 * them in the worker and record nothing.
 */
class WriteAuditLog
{
    public function handle(AuditableAction $event): void
    {
        $user = $event->user ?? Auth::user()?->username;

        try {
            AuditLog::create([
                'event_type' => $event->eventType,
                'severity' => $event->severity,
                'user' => $user,
                'ip' => Request::ip(),
                'user_agent' => substr((string) Request::header('User-Agent', ''), 0, 500),
                'description' => $event->description,
                'context' => $event->context ?: null,
            ]);
        } catch (\Throwable $e) {
            // Audit logging must never break the triggering action.
            Log::warning("[AUDIT] [{$event->severity}] {$event->eventType} | user={$user} | {$event->description}", [
                'exception' => $e->getMessage(),
            ]);
        }
    }
}
