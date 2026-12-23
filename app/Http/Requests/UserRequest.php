<?php

namespace App\Http\Requests;

use App\Concerns\ProfileValidationRules;
use App\Enums\UserRole;
use App\Models\Branch;
use App\Models\User;
use App\Rules\ActiveOrUnchanged;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UserRequest extends FormRequest
{
    use ProfileValidationRules;

    public function authorize(): bool
    {
        $subject = $this->subject();

        return $subject === null
            ? $this->user()->can('create', User::class)
            : $this->user()->can('update', $subject);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, Closure|ValidationRule|\Stringable|array<mixed>|string>>
     */
    public function rules(): array
    {
        $subject = $this->subject();

        return [
            ...$this->profileRules($subject?->id),
            'username' => $this->usernameRules(),
            'role' => ['bail', 'required', Rule::enum(UserRole::class), $this->roleCanChange(...)],
            'is_active' => ['bail', 'required', 'boolean', $this->statusCanChange(...)],
            'branch_id' => [
                'bail',
                'exclude_unless:role,'.UserRole::BranchUser->value,
                'required',
                'integer',
                new ActiveOrUnchanged(Branch::query(), $subject?->branch_id),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'role' => __('Role'),
            'branch_id' => __('Branch'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'username.regex' => __('A username has only letters, digits, dots, hyphens and underscores.'),
        ];
    }

    protected function prepareForValidation(): void
    {
        foreach (['username', 'email'] as $field) {
            $value = $this->input($field);

            if (is_string($value)) {
                $this->merge([$field => Str::lower($value)]);
            }
        }
    }

    private function subject(): ?User
    {
        $subject = $this->route('user');

        return $subject instanceof User ? $subject : null;
    }

    /**
     * Some usernames from the old application do not follow the format. They may stay until they are changed.
     *
     * @return array<int, \Stringable|string>
     */
    private function usernameRules(): array
    {
        $subject = $this->subject();
        $formatRules = $subject !== null && $this->input('username') === $subject->username
            ? []
            : ['between:3,50', 'regex:/^[a-z0-9._-]+$/'];

        return ['bail', 'required', 'string', ...$formatRules, Rule::unique(User::class)->ignore($subject)];
    }

    private function roleCanChange(string $attribute, string $role, Closure $fail): void
    {
        $subject = $this->subject();

        if ($subject === null || $role === $subject->role->value) {
            return;
        }

        if ($subject->is($this->user())) {
            $fail(__('You cannot change your own role.'));

            return;
        }

        $ownedBranches = $subject->ownedBranches()->count();

        if ($ownedBranches > 0) {
            $fail(__('This user still owns branches (:count). Give them another owner first.', ['count' => $ownedBranches]));
        }
    }

    private function statusCanChange(string $attribute, mixed $isActive, Closure $fail): void
    {
        if (! $this->boolean('is_active') && $this->subject()?->is($this->user())) {
            $fail(__('You cannot deactivate your own account.'));
        }
    }
}
