<?php

namespace App\Http\Controllers\Reports;

use App\Enums\ReportPartType;
use App\Enums\ReportStatus;
use App\Enums\ReportStep;
use App\Http\Controllers\Controller;
use App\Http\Requests\Reports\StartReportRequest;
use App\Models\Branch;
use App\Models\MonthlyReport;
use App\Models\ReportEducationCount;
use App\Models\ReportEvent;
use App\Models\ReportSubjectCount;
use App\Models\User;
use App\Support\Reports\ReportMonths;
use App\Support\TableQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    /**
     * Show the reports of all branches the user may see.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', MonthlyReport::class);

        $visible = MonthlyReport::query()->visibleTo($request->user());

        /** @var list<string> $periods */
        $periods = $visible->clone()->distinct()->orderByDesc('period')->toBase()->pluck('period')->all();

        $reports = $visible
            ->select(['id', 'branch_id', 'period', 'status', 'active_students_count'])
            ->selectRaw('registration_revenue + course_revenue as revenue')
            ->withCasts(['revenue' => 'decimal:2'])
            ->withCount('parts')
            ->with('branch:id,code,name');

        $table = TableQuery::for($reports, $request)
            ->searchableRelation('branch', 'code', 'name')
            ->sortable(['period', 'status', 'active_students_count', 'submitted_at'], default: '-period')
            ->filterable([
                'period' => $periods,
                'status' => array_column(ReportStatus::cases(), 'value'),
            ])
            ->filterableAs('approval', 'waiting', fn (Builder $query) => $query->awaitingApproval());

        return Inertia::render('reports/index', [
            'reports' => $table->paginate()->through(fn (MonthlyReport $report): array => [
                'id' => $report->id,
                'period' => $report->period->toDateString(),
                'branch' => $report->branch->only(['code', 'name']),
                'status' => $report->status,
                'parts_count' => $report->getAttribute('parts_count'),
                'revenue' => $report->getAttribute('revenue'),
                'active_students_count' => $report->active_students_count,
            ]),
            'table' => $table->state(),
            'options' => [
                'periods' => $periods,
                'branches' => $this->branchesFor($request->user()),
                'firstYear' => ReportMonths::first()->year,
                'latestPeriod' => ReportMonths::latest()->toDateString(),
            ],
            'can' => ['create' => $request->user()->can('create', MonthlyReport::class)],
        ]);
    }

    /**
     * Start the report of a month, or open it when it already exists.
     */
    public function store(StartReportRequest $request): RedirectResponse
    {
        $report = MonthlyReport::query()->firstOrCreate([
            'branch_id' => $request->branchId(),
            'period' => $request->period()->toDateString(),
        ]);

        return to_route('reports.show', $report);
    }

    /**
     * Show one report with its six parts.
     */
    public function show(Request $request, MonthlyReport $report): Response
    {
        Gate::authorize('view', $report);

        $report->load([
            'branch:id,code,name,is_active',
            'parts' => ['user:id,name', 'editor:id,name'],
            'subjectCounts.subject:id,name',
            'educationCounts.educationLevel:id,name,sort_order',
            'events' => fn ($events) => $events->with('user:id,name')->orderByDesc('id'),
        ]);

        return Inertia::render('reports/show', [
            'report' => [
                ...$report->only([
                    'id', 'status', 'registration_revenue', 'course_revenue', 'active_students_count',
                    'new_students_count', 'leaving_students_count', 'on_leave_students_count',
                ]),
                'education_students_count' => $report->educationStudentsCount(),
                'has_payments' => $report->payments()->exists(),
                'period' => $report->period->toDateString(),
                'branch' => $report->branch->only(['code', 'name']),
                'parts' => array_map(fn (ReportPartType $type): array => $this->part($report, $type), ReportPartType::cases()),
                'subjects' => $report->subjectCounts
                    ->sortBy('subject.name')
                    ->map(fn (ReportSubjectCount $count): array => [
                        'id' => $count->subject_id,
                        'name' => $count->subject->name,
                        'students_count' => $count->students_count,
                    ])
                    ->values(),
                'education_levels' => $report->educationCounts
                    ->sortBy('educationLevel.sort_order')
                    ->map(fn (ReportEducationCount $count): array => [
                        'id' => $count->education_level_id,
                        'name' => $count->educationLevel->name,
                        'students_count' => $count->students_count,
                    ])
                    ->values(),
                'warnings' => $report->warnings(),
                'last_event_id' => $report->events->first()?->id,
                'events' => $report->events->map(fn (ReportEvent $event): array => [
                    ...$event->only(['id', 'step', 'note', 'created_at']),
                    'user' => $event->user->name,
                ]),
            ],
            'options' => [
                'subjects' => $report->countableRecords(ReportPartType::Subjects),
                'education_levels' => $report->countableRecords(ReportPartType::EducationLevels),
            ],
            'can' => [
                'update' => $request->user()->can('update', $report),
                'delete' => $request->user()->can('delete', $report),
                'export' => $request->user()->can('exportPdf', $report),
                'steps' => $this->possibleSteps($request->user(), $report),
            ],
        ]);
    }

    /**
     * Delete a report with everything in it.
     */
    public function destroy(Request $request, MonthlyReport $report): RedirectResponse
    {
        Gate::authorize('delete', $report);

        DB::transaction(function () use ($request, $report): void {
            if (! $request->user()->isAdmin()) {
                $report->lockDraft();
            }

            $report->delete();
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Report deleted.')]);

        return to_route('reports.index');
    }

    /**
     * @return list<ReportStep>
     */
    private function possibleSteps(User $user, MonthlyReport $report): array
    {
        return array_values(array_filter(
            ReportStep::cases(),
            fn (ReportStep $step): bool => $step->startsAt() === $report->status && $user->can('takeStep', [$report, $step]),
        ));
    }

    /**
     * @return array<string, mixed>
     */
    private function part(MonthlyReport $report, ReportPartType $type): array
    {
        $part = $report->parts->firstWhere('type', $type);

        return [
            'type' => $type,
            'expected_filename' => $report->expectedFilename($type),
            'source' => $part?->source,
            'original_filename' => $part?->original_filename,
            'provided_by' => $part?->user->name,
            'provided_at' => $part?->created_at,
            'edited_by' => $part?->editor?->name,
            'edited_at' => $part?->edited_at,
        ];
    }

    /**
     * The branches to choose from when starting a report. Only admins choose one.
     *
     * @return Collection<int, Branch>|array{}
     */
    private function branchesFor(User $user): Collection|array
    {
        return $user->isAdmin()
            ? Branch::query()->where('is_active', true)->orderBy('code')->get(['id', 'code', 'name', 'is_active'])
            : [];
    }
}
