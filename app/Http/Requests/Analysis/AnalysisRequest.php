<?php

namespace App\Http\Requests\Analysis;

use App\Enums\BranchGroup;
use Closure;
use Illuminate\Validation\Rule;

class AnalysisRequest extends AnalysisFilterRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('view-analysis');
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
            'group' => ['bail', 'nullable', 'required_with:id', Rule::enum(BranchGroup::class)],
            'id' => ['bail', 'nullable', 'required_with:group', 'integer', function (string $attribute, mixed $value, Closure $fail): void {
                if ($this->selection() === null) {
                    $fail(__('This choice is not available.'));
                }
            }],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            ...parent::attributes(),
            'group' => __('Show'),
            'id' => __('Choice'),
        ];
    }

    public function group(): ?BranchGroup
    {
        return is_string($this->query('group')) ? BranchGroup::tryFrom($this->query('group')) : null;
    }

    /**
     * The branch, region or sub-region to analyse, or null for all branches.
     *
     * @return array{group: BranchGroup, id: int, name: string}|null
     */
    public function selection(): ?array
    {
        $group = $this->group();
        $option = $group === null ? null : $this->options()->find($group, $this->integer('id'));

        return $option === null ? null : ['group' => $group, ...$option];
    }
}
