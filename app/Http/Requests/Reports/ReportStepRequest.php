<?php

namespace App\Http\Requests\Reports;

use App\Enums\ReportPartType;
use App\Enums\ReportStep;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class ReportStepRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('takeStep', [$this->route('report'), $this->step()]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, string|Enum>>
     */
    public function rules(): array
    {
        return [
            'last_event_id' => ['present', 'nullable', 'integer'],
            'note' => $this->step()->needsNote() ? ['bail', 'required', 'string', 'max:1000'] : ['exclude'],
            'confirmed_zero' => ['nullable', 'list'],
            'confirmed_zero.*' => [Rule::enum(ReportPartType::class)->only(ReportPartType::confirmableAsZero())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['note' => __('Note')];
    }

    public function lastEventId(): ?int
    {
        return $this->filled('last_event_id') ? $this->integer('last_event_id') : null;
    }

    /**
     * @return list<ReportPartType>
     */
    public function confirmedZero(): array
    {
        return array_values($this->enums('confirmed_zero', ReportPartType::class));
    }

    private function step(): ReportStep
    {
        /** @var ReportStep */
        return $this->route('step');
    }
}
