<?php

declare(strict_types=1);

namespace App\Domain\Zoom\Exceptions;

class ZoomApiException extends \RuntimeException
{
    public function __construct(string $message, public readonly ?int $statusCode = null)
    {
        parent::__construct($message);
    }
}
