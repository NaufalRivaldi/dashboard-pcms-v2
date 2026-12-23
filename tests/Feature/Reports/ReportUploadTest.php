<?php

use App\Enums\ReportPartType;
use App\Models\Branch;
use App\Models\MonthlyReport;
use App\Models\User;
use Database\Seeders\LocalDevelopmentSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    $this->seed(LocalDevelopmentSeeder::class);
    MonthlyReport::query()->delete();
    $this->user = User::query()->where('username', 'branch')->sole();
    $this->report = MonthlyReport::factory()->for($this->user->branch)->create(['period' => '2026-11-01']);
    $this->actingAs($this->user);
});

function exampleFile(string $label): string
{
    return file_get_contents(base_path("tests/Fixtures/reports/KMG-{$label}-202611.CSV"));
}

function upload(ReportPartType $part, string $contents, ?string $name = null, ?MonthlyReport $report = null): TestResponse
{
    return test()->post(
        route('reports.parts.upload', [$report ?? test()->report, $part]),
        ['file' => UploadedFile::fake()->createWithContent($name ?? "KMG-{$part->fileLabel()}-202611.CSV", $contents)],
    );
}

test('every kind of file fills its part', function (ReportPartType $part, array $totals, string $table, int $rows) {
    upload($part, exampleFile($part->fileLabel()))
        ->assertRedirect()
        ->assertSessionHasNoErrors()
        ->assertInertiaFlashMissing('fileErrors')
        ->assertInertiaFlash('toast.type', 'success');

    expect($this->report->refresh()->only(array_keys($totals)))->toBe($totals);
    $this->assertDatabaseCount($table, $rows);
    $this->assertDatabaseHas('report_parts', [
        'monthly_report_id' => $this->report->id,
        'type' => $part->value,
        'source' => 'uploaded',
        'original_filename' => "KMG-{$part->fileLabel()}-202611.CSV",
        'user_id' => $this->user->id,
        'edited_by' => null,
    ]);
})->with([
    [ReportPartType::Payments, ['registration_revenue' => '500000.00', 'course_revenue' => '1500000.00'], 'report_payments', 5],
    [ReportPartType::Subjects, ['active_students_count' => 46], 'report_subject_counts', 4],
    [ReportPartType::EducationLevels, [], 'report_education_counts', 5],
    [ReportPartType::NewStudents, ['new_students_count' => 3], 'report_parts', 1],
    [ReportPartType::LeavingStudents, ['leaving_students_count' => 2], 'report_parts', 1],
    [ReportPartType::OnLeaveStudents, ['on_leave_students_count' => 1], 'report_parts', 1],
]);

test('a file for something else is refused', function (string $name, string $message) {
    app()->setLocale('en');
    $this->user->forceFill(['locale' => 'en'])->save();

    upload(ReportPartType::Payments, exampleFile('LA03'), $name)
        ->assertInertiaFlash('fileErrors.errors', [$message])
        ->assertInertiaFlash('fileErrors.part', 'payments')
        ->assertInertiaFlash('fileErrors.filename', $name);

    $this->assertDatabaseEmpty('report_parts');
    $this->assertDatabaseEmpty('report_payments');
})->with([
    'other part' => ['KMG-LA06-202611.CSV', 'This is an LA06 file, but this part needs LA03.'],
    'other branch' => ['TBT-LA03-202611.CSV', 'This file is for branch TBT, but this report is for KMG.'],
    'other month' => ['KMG-LA03-202610.CSV', 'This file is for 10-2026, but this report is for 11-2026.'],
    'other format' => ['KMG-LA03-202611.xlsx', 'The file name must be KMG-LA03-202611.CSV.'],
]);

test('the lines must belong to the report as well as the file name', function () {
    upload(ReportPartType::Payments, str_replace('/26/11/', '/26/10/', exampleFile('LA03')))
        ->assertInertiaFlash('fileErrors.total', 5);

    $this->assertDatabaseEmpty('report_payments');
});

test('a broken line leaves the existing part as it was', function () {
    upload(ReportPartType::Payments, exampleFile('LA03'));

    upload(ReportPartType::Payments, exampleFile('LA03')."broken\n")->assertInertiaFlash('fileErrors.total', 1);

    expect($this->report->refresh()->course_revenue)->toBe('1500000.00')
        ->and($this->report->payments()->count())->toBe(5)
        ->and($this->report->parts()->count())->toBe(1);
});

test('uploading again replaces the part', function () {
    upload(ReportPartType::Payments, exampleFile('LA03'));
    upload(ReportPartType::Payments, strtok(exampleFile('LA03'), "\n"));

    expect($this->report->refresh())
        ->registration_revenue->toBe('250000.00')
        ->course_revenue->toBe('0.00')
        ->and($this->report->payments()->count())->toBe(1)
        ->and($this->report->parts()->count())->toBe(1);
});

test('at most a hundred errors are shown', function () {
    $response = upload(ReportPartType::NewStudents, str_repeat("broken\n", 150))->assertInertiaFlash('fileErrors.total', 150);

    expect(session('inertia.flash_data.fileErrors.errors'))->toHaveCount(100);
});

test('an empty file is refused', function () {
    upload(ReportPartType::NewStudents, "\r\n\r\n")->assertInertiaFlash('fileErrors.total', 1);

    expect($this->report->refresh()->new_students_count)->toBeNull();
});

test('a file is needed and must not be too large', function () {
    $route = route('reports.parts.upload', [$this->report, ReportPartType::Payments]);

    $this->post($route)->assertSessionHasErrors('file');
    $this->post($route, ['file' => 'text'])->assertSessionHasErrors('file');
    $this->post($route, ['file' => UploadedFile::fake()->create('KMG-LA03-202611.CSV', 5121)])->assertSessionHasErrors('file');
});

test('an unknown part does not exist', function () {
    $this->post("/reports/{$this->report->id}/parts/la99/upload")->assertNotFound();
});

test('only those who may change the report can upload', function (Closure $prepare) {
    [$user, $report] = $prepare($this->report);

    $this->actingAs($user);
    upload(ReportPartType::Payments, exampleFile('LA03'), report: $report)->assertForbidden();

    $this->assertDatabaseEmpty('report_payments');
})->with([
    'owner' => [fn (MonthlyReport $report) => [$report->branch->owner, $report]],
    'approver' => [fn (MonthlyReport $report) => [User::factory()->approver()->create(), $report]],
    'other branch' => [fn (MonthlyReport $report) => [User::factory()->branchUser()->create(), $report]],
    'submitted' => [function (MonthlyReport $report) {
        $submitted = MonthlyReport::factory()->submitted()->for($report->branch)->create(['period' => '2026-10-01']);

        return [test()->user, $submitted];
    }],
    'inactive branch' => [function (MonthlyReport $report) {
        $report->branch->update(['is_active' => false]);

        return [test()->user->fresh(), $report->fresh()];
    }],
]);

test('uploads for one branch do not touch another', function () {
    $other = MonthlyReport::factory()->for(Branch::factory())->withPart(ReportPartType::Payments)->create(['course_revenue' => '5']);
    $other->payments()->create(['type' => 'course', 'amount' => '5']);

    upload(ReportPartType::Payments, exampleFile('LA03'));

    expect($other->payments()->count())->toBe(1)->and($other->refresh()->course_revenue)->toBe('5.00');
});
