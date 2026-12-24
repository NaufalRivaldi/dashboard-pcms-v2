<?php

namespace App\Models;

use App\Enums\PaymentType;
use App\Enums\ReportPartType;
use App\Enums\ReportStatus;
use App\Support\Reports\Royalty;
use Brick\Math\BigDecimal;
use Carbon\CarbonImmutable;
use Database\Factories\MonthlyReportFactory;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * The numbers of one branch in one month. A total is null until its part is provided.
 *
 * @property int $id
 * @property int $branch_id
 * @property CarbonImmutable $period
 * @property ReportStatus $status
 * @property string|null $registration_revenue
 * @property string|null $course_revenue
 * @property int|null $active_students_count
 * @property int|null $new_students_count
 * @property int|null $leaving_students_count
 * @property int|null $on_leave_students_count
 * @property int|null $submitted_by
 * @property Carbon|null $submitted_at
 * @property int|null $approved_by
 * @property Carbon|null $approved_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'branch_id', 'period', 'registration_revenue', 'course_revenue', 'active_students_count',
    'new_students_count', 'leaving_students_count', 'on_leave_students_count',
])]
class MonthlyReport extends Model
{
    /** @use HasFactory<MonthlyReportFactory> */
    use HasFactory;

    /** @var array<string, mixed> */
    protected $attributes = ['status' => ReportStatus::Draft->value];

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * @return HasMany<ReportPart, $this>
     */
    public function parts(): HasMany
    {
        return $this->hasMany(ReportPart::class);
    }

    /**
     * @return HasMany<ReportPayment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(ReportPayment::class);
    }

    /**
     * @return HasMany<ReportSubjectCount, $this>
     */
    public function subjectCounts(): HasMany
    {
        return $this->hasMany(ReportSubjectCount::class);
    }

    /**
     * @return HasMany<ReportEducationCount, $this>
     */
    public function educationCounts(): HasMany
    {
        return $this->hasMany(ReportEducationCount::class);
    }

    /**
     * @return HasMany<ReportEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(ReportEvent::class);
    }

    /**
     * @return HasOne<ReportEvent, $this>
     */
    public function latestEvent(): HasOne
    {
        return $this->hasOne(ReportEvent::class)->latestOfMany();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function isDraft(): bool
    {
        return $this->status === ReportStatus::Draft;
    }

    /**
     * Identifies what has happened to the report so far.
     */
    public function lastEventId(): ?int
    {
        $id = $this->events()->max('id');

        return $id === null ? null : (int) $id;
    }

    /**
     * Read the report again and hold it until the transaction ends, so that changes happen one after the other.
     *
     * @throws AuthorizationException When the report stopped being a draft in the meantime.
     */
    public function lockDraft(): self
    {
        $report = self::query()->lockForUpdate()->findOrFail($this->id);

        if (! $report->isDraft()) {
            throw new AuthorizationException;
        }

        return $report;
    }

    /**
     * Set both revenue totals to the sum of the payments.
     */
    public function recalculateRevenue(): void
    {
        $this->update([
            'registration_revenue' => $this->sumPayments(PaymentType::Registration),
            'course_revenue' => $this->sumPayments(PaymentType::Course),
        ]);
    }

    /**
     * All revenue together, or null while the payments are missing.
     */
    public function revenue(): ?string
    {
        if ($this->registration_revenue === null || $this->course_revenue === null) {
            return null;
        }

        return (string) BigDecimal::of($this->registration_revenue)->plus($this->course_revenue);
    }

    /**
     * What the branch pays to the franchise for this month.
     */
    public function royalty(): ?string
    {
        $revenue = $this->revenue();

        return $revenue === null ? null : Royalty::of($revenue);
    }

    /**
     * The subjects or education levels whose students can be entered. An inactive subject stays while the report uses it.
     *
     * @return Collection<int, Subject>|Collection<int, EducationLevel>
     */
    public function countableRecords(ReportPartType $type): Collection
    {
        return $type === ReportPartType::Subjects
            ? Subject::query()
                ->where('is_active', true)
                ->orWhereIn('id', $this->subjectCounts()->select('subject_id'))
                ->orderBy('name')
                ->get(['id', 'name'])
            : EducationLevel::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'name']);
    }

    public function expectedFilename(ReportPartType $type): string
    {
        return "{$this->branch->code}-{$type->fileLabel()}-{$this->period->format('Ym')}.CSV";
    }

    /**
     * The students counted per education level, or null when that part is missing.
     */
    public function educationStudentsCount(): ?int
    {
        return $this->parts->contains('type', ReportPartType::EducationLevels)
            ? (int) $this->educationCounts->sum('students_count')
            : null;
    }

    /**
     * What looks wrong in the numbers without being forbidden.
     *
     * @return list<string>
     */
    public function warnings(): array
    {
        $active = $this->active_students_count;

        if ($active === null) {
            return [];
        }

        $warnings = [];
        $perLevel = $this->educationStudentsCount();

        if ($perLevel !== null && $perLevel !== $active) {
            $warnings[] = __('Subjects count :subjects students, education levels count :levels.', [
                'subjects' => $active,
                'levels' => $perLevel,
            ]);
        }

        if ($this->new_students_count > $active) {
            $warnings[] = __('There are more new students than active students.');
        }

        if ($this->leaving_students_count > $active) {
            $warnings[] = __('There are more leaving students than active students.');
        }

        if ($this->on_leave_students_count > $active) {
            $warnings[] = __('There are more students on leave than active students.');
        }

        return $warnings;
    }

    private function sumPayments(PaymentType $type): string
    {
        return (string) $this->payments()->where('type', $type)->sum('amount');
    }

    /**
     * @param  Builder<MonthlyReport>  $query
     * @return Builder<MonthlyReport>
     */
    #[Scope]
    protected function visibleTo(Builder $query, User $user): Builder
    {
        return $query->whereIn('branch_id', Branch::query()->visibleTo($user)->select('id'));
    }

    /**
     * Submitted reports that an approver can decide on.
     *
     * @param  Builder<MonthlyReport>  $query
     * @return Builder<MonthlyReport>
     */
    #[Scope]
    protected function awaitingApproval(Builder $query): Builder
    {
        return $query->where('status', ReportStatus::Submitted)->whereRelation('branch', 'is_active', true);
    }

    /**
     * The reports whose numbers count in analysis and rankings.
     *
     * @param  Builder<MonthlyReport>  $query
     * @return Builder<MonthlyReport>
     */
    #[Scope]
    protected function countedFor(Builder $query, User $user): Builder
    {
        return $query
            ->where($query->qualifyColumn('status'), ReportStatus::Approved)
            ->whereIn($query->qualifyColumn('branch_id'), Branch::query()->where('is_active', true)->visibleTo($user)->select('id'));
    }

    /**
     * Stored without a time, so that every database compares months in the same way.
     *
     * @return Attribute<CarbonImmutable, CarbonImmutable|string>
     */
    protected function period(): Attribute
    {
        return Attribute::make(
            get: fn (string $value): CarbonImmutable => CarbonImmutable::parse($value),
            set: fn (CarbonImmutable|string $value): string => CarbonImmutable::parse($value)->startOfMonth()->toDateString(),
        );
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ReportStatus::class,
            'registration_revenue' => 'decimal:2',
            'course_revenue' => 'decimal:2',
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }
}
