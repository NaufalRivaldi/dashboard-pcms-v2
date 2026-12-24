<?php

namespace App\Http\Requests\Analysis;

use App\Enums\PeriodUnit;
use App\Models\MonthlyReport;
use App\Support\Analysis\AnalysisRange;
use App\Support\Reports\ReportMonths;
use Carbon\CarbonImmutable;
use Illuminate\Validation\Rule;

class RankingRequest extends AnalysisFilterRequest
{
    private const string TOP = 'top';

    private const string BOTTOM = 'bottom';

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
            'order' => ['bail', 'nullable', Rule::in([self::TOP, self::BOTTOM])],
            'unit' => ['bail', 'nullable', 'required_with:period', Rule::enum(PeriodUnit::class)],
            'period' => ['bail', 'nullable', 'required_with:unit', ...$this->periodRules()],
        ];
    }

    public function after(): array
    {
        return [];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'order' => __('Show'),
            'unit' => __('Per'),
            'period' => __('Period'),
        ];
    }

    public function isTop(): bool
    {
        return $this->query('order') !== self::BOTTOM;
    }

    public function order(): string
    {
        return $this->isTop() ? self::TOP : self::BOTTOM;
    }

    /**
     * The chosen month or year, or else the newest month with numbers to rank.
     */
    public function range(): AnalysisRange
    {
        if ($this->filterErrors() === [] && $this->filled('period')) {
            return new AnalysisRange($this->unit(), $this->month('period'), $this->month('period'));
        }

        $newest = MonthlyReport::query()->countedFor($this->user())->toBase()->max('period');
        $month = is_string($newest) ? CarbonImmutable::parse($newest) : ReportMonths::latest();

        return new AnalysisRange(PeriodUnit::Month, $month, $month);
    }
}
