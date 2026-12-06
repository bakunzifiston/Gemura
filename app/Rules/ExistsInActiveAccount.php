<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Validates that an id refers to a record the active account may see. Uses the
 * model's scoped query, so ids of other accounts fail exactly like unknown ids.
 */
class ExistsInActiveAccount implements ValidationRule
{
    /**
     * @param  class-string<Model>  $model
     */
    public function __construct(private readonly string $model, private readonly ?Closure $scope = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! Str::isUuid($value) || ! $this->query()->whereKey($value)->exists()) {
            $fail('validation.exists')->translate();
        }
    }

    private function query()
    {
        $query = $this->model::query();

        if ($this->scope) {
            ($this->scope)($query);
        }

        return $query;
    }
}
