<?php

namespace App\Http\Requests\Analysis;

use App\Enums\BranchGroup;
use Closure;
use Illuminate\Validation\Rule;

class CompareRequest extends AnalysisFilterRequest
{
    private const int MIN_CHOICES = 2;

    private const int MAX_CHOICES = 4;

    public function authorize(): bool
    {
        return $this->user()->can('compare-branches');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            ...$this->rangeRules(),
            'group' => ['bail', 'nullable', 'required_with:ids', Rule::enum(BranchGroup::class)],
            'ids' => ['bail', 'nullable', function (string $attribute, mixed $value, Closure $fail): void {
                $message = $this->problemWith($value);

                if ($message !== null) {
                    $fail($message);
                }
            }],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [...parent::attributes(), 'group' => __('Compare')];
    }

    public function group(): BranchGroup
    {
        $group = $this->query('group');

        return (is_string($group) ? BranchGroup::tryFrom($group) : null) ?? BranchGroup::Branch;
    }

    /**
     * What to compare, in the chosen order.
     *
     * @return list<array{id: int, name: string}>
     */
    public function choices(): array
    {
        $choices = [];

        foreach ($this->filledIds($this->query('ids')) as $id) {
            $choice = is_numeric($id) ? $this->options()->find($this->group(), (int) $id) : null;

            if ($choice !== null) {
                $choices[] = $choice;
            }
        }

        return $choices;
    }

    private function problemWith(mixed $ids): ?string
    {
        $ids = $this->filledIds($ids);

        if (count($ids) < self::MIN_CHOICES || count($ids) > self::MAX_CHOICES) {
            return (string) __('Choose two to four to compare.');
        }

        $choices = $this->choices();

        if (count($choices) !== count($ids)) {
            return (string) __('This choice is not available.');
        }

        return count(array_unique(array_column($choices, 'id'))) === count($choices)
            ? null
            : (string) __('Choose every branch or region only once.');
    }

    /**
     * @return list<mixed>
     */
    private function filledIds(mixed $ids): array
    {
        return is_array($ids) ? array_values(array_filter($ids, filled(...))) : [];
    }
}
