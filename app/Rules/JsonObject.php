<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * The value must decode to a JSON object (not a scalar or list) of reasonable size.
 */
class JsonObject implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $decoded = is_string($value) ? json_decode($value, true) : null;

        if (! is_array($decoded) || ($decoded !== [] && array_is_list($decoded)) || strlen((string) $value) > 5000) {
            $fail('validation.json')->translate();
        }
    }
}
