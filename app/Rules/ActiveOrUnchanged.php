<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * Accepts the id of an active record. A record deactivated later stays valid where it is already used.
 */
final readonly class ActiveOrUnchanged implements ValidationRule
{
    /**
     * @param  Builder<covariant Model>  $choices
     */
    public function __construct(
        private Builder $choices,
        private ?int $currentId,
    ) {}

    /**
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ((int) $value === $this->currentId) {
            return;
        }

        if ($this->choices->clone()->whereKey($value)->where('is_active', true)->doesntExist()) {
            $fail(__('The selected :attribute is not available.'));
        }
    }
}
