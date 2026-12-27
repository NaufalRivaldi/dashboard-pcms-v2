<?php

namespace App\Rules;

use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * Refuses a status that would lock the signed-in user out.
 */
final readonly class KeepsOwnAccountActive implements ValidationRule
{
    public function __construct(
        private User $user,
        private ?Model $record,
    ) {}

    /**
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! filter_var($value, FILTER_VALIDATE_BOOLEAN) && $this->user->is($this->record)) {
            $fail(__('You cannot deactivate your own account.'));
        }
    }
}
