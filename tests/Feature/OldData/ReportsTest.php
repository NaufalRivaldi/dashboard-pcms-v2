<?php

use App\Enums\ReportStatus;
use App\Models\MonthlyReport;
use App\Models\ReportPart;
use App\Models\User;
use App\Support\OldData\ImportOldData;
use App\Support\OldData\OldDataException;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\OldDataSample;

beforeEach(function () {
    $this->travelTo('2026-12-24 05:00:00');
    $this->sample = OldDataSample::create();
});

test('an approved month keeps its figures and people', function () {
    app(ImportOldData::class)->handle();

    $report = MonthlyReport::query()->with(['parts', 'subjectCounts', 'educationCounts', 'payments'])->findOrFail(101);

    expect($report->only([
        'branch_id', 'status', 'registration_revenue', 'course_revenue', 'active_students_count', 'new_students_count',
        'leaving_students_count', 'on_leave_students_count', 'submitted_by', 'approved_by',
    ]))->toBe([
        'branch_id' => 11, 'status' => ReportStatus::Approved, 'registration_revenue' => '500000.00', 'course_revenue' => '1500000.50',
        'active_students_count' => 10, 'new_students_count' => 2, 'leaving_students_count' => 3, 'on_leave_students_count' => 1,
        'submitted_by' => 4, 'approved_by' => 3,
    ])
        ->and($report->period->toDateString())->toBe('2024-03-01')
        ->and($report->submitted_at?->toDateTimeString())->toBe('2024-04-02 03:00:00')
        ->and($report->approved_at?->toDateTimeString())->toBe('2024-04-05 06:00:00')
        ->and($report->parts->map(fn (ReportPart $part) => $part->source->value)->all())->toBe(array_fill(0, 6, 'migrated'))
        ->and($report->events()->exists())->toBeFalse()
        ->and($report->subjectCounts->pluck('students_count', 'subject_id')->all())->toBe([1 => 6, 2 => 4])
        ->and($report->educationCounts->pluck('students_count', 'education_level_id')->all())->toBe([1 => 3, 2 => 7])
        ->and($report->payments->sortBy('id')->values()->map->only(['order_code', 'payer_name', 'amount'])->all())->toBe([
            ['order_code' => null, 'payer_name' => 'Secret Payer', 'amount' => '500000.00'],
            ['order_code' => null, 'payer_name' => 'Secret Payer', 'amount' => '1000000.00'],
            ['order_code' => null, 'payer_name' => null, 'amount' => '500000.50'],
        ]);
});

test('a month that was not approved waits for approval', function () {
    $this->sample->addSummary(102, '2026', '11', ['status' => 0, 'user_approve_id' => null]);

    app(ImportOldData::class)->handle();

    expect(MonthlyReport::query()->findOrFail(102)->only(['status', 'submitted_by', 'approved_by', 'approved_at']))
        ->toBe(['status' => ReportStatus::Submitted, 'submitted_by' => 4, 'approved_by' => null, 'approved_at' => null])
        ->and(MonthlyReport::query()->awaitingApproval()->pluck('id')->all())->toBe([102]);
});

test('demo rows and rows without a report are left out', function () {
    $this->sample->addSummary(24, '2021', '05');
    $this->sample->add('summary_sa_materi', ['summary_id' => 24, 'materi_id' => 1, 'jumlah' => 6]);
    $this->sample->add('summary_sa_materi', ['summary_id' => 555, 'materi_id' => 1, 'jumlah' => 6]);
    $this->sample->add('summary_sa_pendidikan', ['summary_id' => 555, 'pendidikan_id' => 1, 'jumlah' => 6]);
    $this->sample->addPayment(555, '2', 1000);

    $report = app(ImportOldData::class)->handle()->toMarkdown();

    expect(MonthlyReport::query()->pluck('id')->all())->toBe([101])
        ->and($report)->toContain(
            'Demo reports of 2021, not copied: 1',
            'Subject counts without a report, not copied: 1',
            'Education counts without a report, not copied: 1',
            'Payment lines without a report, not copied: 1',
        );
});

test('payment lines that do not add up are left out and listed', function () {
    $this->sample->addPayment(900, '2', 1);

    $report = app(ImportOldData::class)->handle()->toMarkdown();

    expect(MonthlyReport::query()->findOrFail(101)->payments()->exists())->toBeFalse()
        ->and(MonthlyReport::query()->findOrFail(101)->course_revenue)->toBe('1500000.50')
        ->and($report)->toContain('AAA 2024-03');
});

test('unusual months are copied and listed', function () {
    $this->sample->addSummary(102, '2024', '04', ['siswa_keluar' => 50]);

    $report = app(ImportOldData::class)->handle()->toMarkdown();

    expect(MonthlyReport::query()->findOrFail(102)->leaving_students_count)->toBe(50)
        ->and(substr_count($report, 'AAA 2024-04'))->toBe(3);
});

test('a wrong month stops the import and names it', function (Closure $change, string $message) {
    $change($this->sample);

    expect(fn () => app(ImportOldData::class)->handle())->toThrow(OldDataException::class, $message);
    $this->assertDatabaseCount('monthly_reports', 0);
    $this->assertDatabaseCount('users', 0);
})->with([
    'twice' => [fn (OldDataSample $sample) => $sample->addSummary(102, '2024', '3'), 'AAA 2024-03'],
    'negative number' => [fn (OldDataSample $sample) => $sample->addSummary(102, '2024', '04', ['siswa_baru' => -1]), 'AAA 2024-04'],
    'negative revenue' => [fn (OldDataSample $sample) => $sample->addSummary(102, '2024', '04', ['uang_kursus' => -1]), 'AAA 2024-04'],
    'unknown branch' => [fn (OldDataSample $sample) => $sample->addSummary(102, '2024', '04', ['cabang_id' => 99]), 'branch 99 2024-04'],
    'unknown user' => [fn (OldDataSample $sample) => $sample->addSummary(102, '2024', '04', ['user_id' => 99]), 'AAA 2024-04'],
    'no approver' => [fn (OldDataSample $sample) => $sample->addSummary(102, '2024', '04', ['user_approve_id' => null]), 'AAA 2024-04'],
    'impossible month' => [fn (OldDataSample $sample) => $sample->addSummary(102, '2029', '01'), 'AAA 2029-01'],
    'unknown subject' => [fn (OldDataSample $sample) => $sample->add('summary_sa_materi', ['summary_id' => 101, 'materi_id' => 99, 'jumlah' => 1]), 'AAA 2024-03'],
    'unknown payment type' => [fn (OldDataSample $sample) => $sample->addPayment(900, '3', 1), 'AAA 2024-03'],
    'file twice' => [function (OldDataSample $sample) {
        $sample->addFile('siswa_baru', 1, '2025', '02', ['jumlah' => 1]);
        $sample->addFile('siswa_baru', 2, '2025', '2', ['jumlah' => 2]);
    }, 'AAA 2025-02'],
]);

test('files without a report become one draft', function () {
    $this->sample->addFile('pembayaran', 901, '2022', '07');
    $this->sample->addPayment(901, '1', 100000);
    $this->sample->addPayment(901, '2', 250000.25);
    $this->sample->addFile('siswa_aktif', 5, '2022', '7', ['created_at' => '2022-08-01 01:00:00']);
    $this->sample->add('siswa_aktif_detail', ['siswa_aktif_id' => 5, 'materi_id' => 1, 'jumlah' => 8]);
    $this->sample->add('siswa_aktif_detail', ['siswa_aktif_id' => 5, 'materi_id' => 3, 'jumlah' => 1]);
    $this->sample->addFile('siswa_inaktif', 6, '2022', '07', ['jumlah' => 4]);

    app(ImportOldData::class)->handle();

    $draft = MonthlyReport::query()->where('period', '2022-07-01')->sole();

    expect($draft->id)->toBeGreaterThan(101)
        ->and($draft->only([
            'branch_id', 'status', 'registration_revenue', 'course_revenue', 'active_students_count', 'new_students_count',
            'leaving_students_count', 'on_leave_students_count', 'submitted_by',
        ]))->toBe([
            'branch_id' => 11, 'status' => ReportStatus::Draft, 'registration_revenue' => '100000.00', 'course_revenue' => '250000.25',
            'active_students_count' => 9, 'new_students_count' => null, 'leaving_students_count' => 4, 'on_leave_students_count' => null,
            'submitted_by' => null,
        ])
        ->and($draft->parts->map(fn (ReportPart $part) => $part->type->value)->sort()->values()->all())
        ->toBe(['leaving_students', 'payments', 'subjects'])
        ->and($draft->payments()->count())->toBe(2)
        ->and($draft->subjectCounts->pluck('students_count', 'subject_id')->all())->toBe([1 => 8, 3 => 1]);
});

test('files of an impossible month are left out and listed', function (string $year, string $month) {
    $this->sample->addFile('siswa_baru', 1, $year, $month, ['jumlah' => 1]);

    $report = app(ImportOldData::class)->handle()->toMarkdown();

    $this->assertDatabaseCount('monthly_reports', 1);
    expect($report)->toContain("AAA {$year}-{$month}");
})->with([['1970', '01'], ['2015', '12'], ['2027', '01'], ['2024', '13']]);

test('files that are not copied may exist twice', function () {
    foreach (['1970' => '01', '2024' => '03'] as $year => $month) {
        $this->sample->addFile('siswa_baru', (int) $year, (string) $year, $month, ['jumlah' => 1]);
        $this->sample->addFile('siswa_baru', (int) $year + 1, (string) $year, $month, ['jumlah' => 2]);
    }

    app(ImportOldData::class)->handle();

    expect(MonthlyReport::query()->sole()->new_students_count)->toBe(2);
});

test('payment files of one month may not exist twice', function () {
    $this->sample->addFile('pembayaran', 902, '2024', '03');

    expect(fn () => app(ImportOldData::class)->handle())->toThrow(OldDataException::class, 'AAA 2024-03');
});

test('leftover files of a finished month are ignored', function () {
    $this->sample->addFile('siswa_baru', 1, '2024', '03', ['jumlah' => 77]);

    app(ImportOldData::class)->handle();

    expect(MonthlyReport::query()->sole()->new_students_count)->toBe(2);
});

test('a branch can finish an imported draft', function () {
    foreach (['siswa_aktif', 'siswa_aktif_pendidikan'] as $table) {
        $this->sample->addFile($table, 5, '2026', '07');
    }

    $this->sample->add('siswa_aktif_detail', ['siswa_aktif_id' => 5, 'materi_id' => 1, 'jumlah' => 8]);
    $this->sample->add('siswa_aktif_pendidikan_detail', ['siswa_aktif_pendidikan_id' => 5, 'pendidikan_id' => 1, 'jumlah' => 8]);
    $this->sample->addFile('pembayaran', 901, '2026', '07');
    $this->sample->addPayment(901, '2', 250000);
    app(ImportOldData::class)->handle();

    $draft = MonthlyReport::query()->where('period', '2026-07-01')->sole();
    $branchUser = User::query()->findOrFail(4);
    $approver = User::query()->findOrFail(3);
    User::query()->update(['must_change_password' => false]);

    $this->actingAs($branchUser->refresh())->post(route('reports.step', [$draft, 'submit']), [
        'last_event_id' => null, 'confirmed_zero' => ['new_students', 'leaving_students', 'on_leave_students'],
    ])->assertSessionHasNoErrors();
    $this->actingAs($approver->refresh())->post(route('reports.step', [$draft, 'approve']), [
        'last_event_id' => $draft->events()->max('id'),
    ])->assertSessionHasNoErrors();

    expect($draft->refresh()->status)->toBe(ReportStatus::Approved);
});

test('an imported report opens and tells where it comes from', function () {
    $this->sample->addSummary(102, '2024', '04');
    app(ImportOldData::class)->handle();
    User::query()->update(['must_change_password' => false]);

    $this->actingAs(User::query()->findOrFail(1))->get(route('reports.show', 101))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('report.parts.0.source', 'migrated')->where('report.events', [])->where('report.has_payments', true));
    $this->get(route('reports.show', 102))->assertInertia(fn (Assert $page) => $page->where('report.has_payments', false));
});
