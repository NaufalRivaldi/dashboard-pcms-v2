<?php

namespace App\Http\Requests\Analysis;

use App\Enums\PeriodUnit;
use App\Support\Analysis\AnalysisRange;
use App\Support\Analysis\BranchOptions;
use App\Support\Reports\ReportMonths;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Reads what to analyse from the address.
 */
abstract class AnalysisFilterRequest extends FormRequest
{
    private const int MAX_MONTHS = 36;

    private ?BranchOptions $options = null;

    private ?AnalysisRange $chosenRange = null;

    public function options(): BranchOptions
    {
        return $this->options ??= new BranchOptions($this->user());
    }

    /**
     * The chosen dates, also when they are refused, so that the form shows what the error is about.
     */
    public function range(): AnalysisRange
    {
        return $this->chosenRange ?? AnalysisRange::lastTwelveMonths();
    }

    /**
     * The first error per field. The page shows them itself, because redirecting back to a wrong address would never end.
     *
     * @return array<string, string>
     */
    public function filterErrors(): array
    {
        return array_map(fn (array $messages): string => $messages[0], $this->getValidatorInstance()->errors()->messages());
    }

    /**
     * @return array{first: string, latest: string}
     */
    public function limits(): array
    {
        return [
            'first' => ReportMonths::first()->format('Y-m'),
            'latest' => ReportMonths::latest()->format('Y-m'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'unit' => __('Per'),
            'from' => __('From'),
            'to' => __('To'),
        ];
    }

    /**
     * @return array<string, list<mixed>>
     */
    protected function rangeRules(): array
    {
        $period = $this->periodRules();

        return [
            'unit' => ['bail', 'nullable', 'required_with:from,to', Rule::enum(PeriodUnit::class)],
            'from' => ['bail', 'nullable', 'required_with:unit,to', ...$period],
            'to' => ['bail', 'nullable', 'required_with:unit,from', ...$period],
        ];
    }

    /**
     * @return list<string>
     */
    protected function periodRules(): array
    {
        $format = $this->unit()->format();

        return [
            "date_format:{$format}",
            'after_or_equal:'.ReportMonths::first()->format($format),
            'before_or_equal:'.ReportMonths::latest()->format($format),
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->hasAny(['unit', 'from', 'to']) || ! $this->filled('unit')) {
                return;
            }

            [$from, $to] = [$this->month('from'), $this->month('to')];
            $this->chosenRange = new AnalysisRange($this->unit(), $from, $to);

            if ($to < $from) {
                $validator->errors()->add('to', __('The end cannot be before the start.'));
            } elseif ($this->unit() === PeriodUnit::Month && $from->addMonths(self::MAX_MONTHS) <= $to) {
                $validator->errors()->add('to', __('Choose at most :count months, or show the figures per year.', ['count' => self::MAX_MONTHS]));
            }
        }];
    }

    protected function failedValidation(Validator $validator): void
    {
        // The page is shown with the errors. See filterErrors().
    }

    protected function unit(): PeriodUnit
    {
        $unit = $this->query('unit');

        return (is_string($unit) ? PeriodUnit::tryFrom($unit) : null) ?? PeriodUnit::Month;
    }

    protected function month(string $field): CarbonImmutable
    {
        $period = $this->string($field)->toString();

        return CarbonImmutable::parse($this->unit() === PeriodUnit::Year ? "{$period}-01-01" : "{$period}-01");
    }
}
