<?php

declare(strict_types=1);

namespace App\Rules;

use App\Models\ContactCard;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Accepts a Google Maps embed URL or a pasted Google Maps <iframe> (its src is kept). */
final class GoogleMapsEmbed implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (trim((string) $value) === '') {
            return;
        }
        if (ContactCard::normalizeMapsEmbed((string) $value) === null) {
            $fail('Cole o código de incorporação do Google Maps (Compartilhar → Incorporar um mapa) ou só o endereço do src, que começa com https://www.google.com/maps/embed?');
        }
    }
}
