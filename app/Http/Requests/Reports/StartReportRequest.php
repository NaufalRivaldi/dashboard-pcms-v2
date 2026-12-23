<?php

namespace App\Http\Requests\Reports;

use App\Models\Branch;
use App\Models\MonthlyReport;
use App\Rules\ActiveOrUnchanged;
use App\Support\Reports\ReportMonths;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StartReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', MonthlyReport::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'period' => [
                'bail', 'required', 'date_format:Y-m',
                'after_or_equal:'.ReportMonths::first()->format('Y-m'),
                'before_or_equal:'.ReportMonths::latest()->format('Y-m'),
            ],
            'branch_id' => ['bail', 'required', 'integer', new ActiveOrUnchanged(Branch::query(), null)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'period' => __('Month'),
            'branch_id' => __('Branch'),
        ];
    }

    public function branchId(): int
    {
        return $this->integer('branch_id');
    }

    public function period(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->string('period').'-01');
    }

    /**
     * Only admins choose a branch. Branch users always report for their own.
     */
    protected function prepareForValidation(): void
    {
        if (! $this->user()->isAdmin()) {
            $this->merge(['branch_id' => $this->user()->branch_id]);
        }
    }
}
