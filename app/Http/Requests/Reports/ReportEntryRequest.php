<?php

namespace App\Http\Requests\Reports;

use App\Enums\ReportPartType;
use App\Models\MonthlyReport;
use App\Support\Reports\PartData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;

class ReportEntryRequest extends FormRequest
{
    private const array AMOUNT = ['bail', 'required', 'decimal:0,2', 'min:0', 'max:9999999999999.99'];

    private const array STUDENTS = ['integer', 'min:0', 'max:999999'];

    public function authorize(): bool
    {
        return $this->user()->can('update', $this->report());
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, string|In>>
     */
    public function rules(): array
    {
        return match ($this->part()) {
            ReportPartType::Payments => [
                'registration_revenue' => self::AMOUNT,
                'course_revenue' => self::AMOUNT,
            ],
            ReportPartType::Subjects, ReportPartType::EducationLevels => [
                'counts' => ['bail', 'required', 'list'],
                'counts.*.id' => [
                    'bail', 'required', 'integer', 'distinct',
                    Rule::in($this->report()->countableRecords($this->part())->modelKeys()),
                ],
                'counts.*.students_count' => ['nullable', ...self::STUDENTS],
            ],
            default => [
                'students_count' => ['bail', 'required', ...self::STUDENTS],
            ],
        };
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'registration_revenue' => __('Registration'),
            'course_revenue' => __('Course'),
            'counts' => __('Students'),
            'counts.*.id' => __('Name'),
            'counts.*.students_count' => __('Students'),
            'students_count' => __('Students'),
        ];
    }

    public function partData(): PartData
    {
        return match ($this->part()) {
            ReportPartType::Payments => new PartData(revenue: [
                'registration_revenue' => $this->string('registration_revenue')->value(),
                'course_revenue' => $this->string('course_revenue')->value(),
            ]),
            ReportPartType::Subjects, ReportPartType::EducationLevels => $this->countData(),
            default => new PartData(count: $this->integer('students_count')),
        };
    }

    /**
     * Only subjects and levels with students are kept.
     */
    private function countData(): PartData
    {
        /** @var list<array{id: int|string, students_count?: int|string|null}> $counts */
        $counts = $this->validated('counts');
        $rows = [];

        foreach ($counts as $count) {
            $students = (int) ($count['students_count'] ?? 0);

            if ($students > 0) {
                $rows[] = ['id' => (int) $count['id'], 'students_count' => $students];
            }
        }

        return new PartData(rows: $rows, count: array_sum(array_column($rows, 'students_count')));
    }

    private function report(): MonthlyReport
    {
        /** @var MonthlyReport */
        return $this->route('report');
    }

    private function part(): ReportPartType
    {
        /** @var ReportPartType */
        return $this->route('part');
    }
}
