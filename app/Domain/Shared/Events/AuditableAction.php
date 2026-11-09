<?php

declare(strict_types=1);

namespace App\Domain\Shared\Events;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * Dispatched by actions/services whenever something worth auditing happens
 * (login, logout, CRUD on sensitive resources, CSRF failures...). Decouples
 * "doing the thing" from "recording that it happened" — replaces the
 * sprinkled audit_log() calls from the legacy includes/security.php.
 */
class AuditableAction
{
    use Dispatchable;

    public function __construct(
        public readonly string $eventType,
        public readonly string $severity = 'info',
        public readonly ?string $user = null,
        public readonly string $description = '',
        public readonly array $context = [],
    ) {
    }
}
