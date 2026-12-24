<?php

use App\Enums\ReportPartSource;
use App\Enums\ReportPartType;
use App\Models\Branch;
use App\Models\EducationLevel;
use App\Models\MonthlyReport;
use App\Models\ReportPart;
use App\Models\ReportPayment;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\View as ViewFactory;

/**
 * The text of the page that is turned into a PDF.
 */
function pdfPage(MonthlyReport $report, string $locale = 'en'): string
{
    $page = null;
    ViewFactory::creator('pdf.report', function (View $view) use (&$page): void {
        $page = $view;
    });

    test()->actingAs(User::factory()->approver()->create(['locale' => $locale]))
        ->get(route('reports.pdf', $report))
        ->assertOk();

    return str_replace("\u{A0}", ' ', $page->render());
}

function approvedReport(array $branch = []): MonthlyReport
{
    $report = MonthlyReport::factory()
        ->for(Branch::factory()->state(['code' => 'KMG', 'name' => 'Kemang', ...$branch]))
        ->approved()
        ->create([
            'registration_revenue' => '1000000', 'course_revenue' => '500000',
            'active_students_count' => 48, 'new_students_count' => 5, 'leaving_students_count' => 2, 'on_leave_students_count' => 0,
            'submitted_by' => User::factory()->create(['name' => 'Rina Contoh']),
            'approved_by' => User::factory()->approver()->create(['name' => 'Budi Contoh']),
            'submitted_at' => '2026-12-03 18:30:00',
            'approved_at' => '2026-12-05 02:00:00',
        ]);
    $report->subjectCounts()->create(['subject_id' => Subject::factory()->create(['name' => 'DRUM'])->id, 'students_count' => 48]);
    $report->educationCounts()->create(['education_level_id' => EducationLevel::factory()->create(['name' => 'SD'])->id, 'students_count' => 48]);

    return $report;
}

test('a report is downloaded as a pdf', function () {
    $response = $this->actingAs(User::factory()->approver()->create())->get(route('reports.pdf', approvedReport()));

    $response->assertOk()->assertHeader('content-type', 'application/pdf')->assertDownload('KMG-202611.pdf');
    expect($response->getContent())->toStartWith('%PDF');
});

test('drafts and reports of other branches are not exported', function () {
    $draft = MonthlyReport::factory()->create();

    $this->actingAs(User::factory()->branchUser($draft->branch)->create())->get(route('reports.pdf', $draft))->assertForbidden();
    $this->actingAs(User::factory()->branchUser()->create())->get(route('reports.pdf', approvedReport()))->assertForbidden();
});

test('the pdf shows the numbers and who approved them, in jakarta time', function () {
    $report = approvedReport();
    ReportPayment::factory()->for($report, 'report')->create(['payer_name' => 'Rahasia Contoh']);

    expect(pdfPage($report))->toContain(
        'Kemang', 'KMG', 'November 2026', 'IDR 1,000,000', 'IDR 500,000', 'IDR 1,500,000', 'IDR 150,000', '10%',
        'DRUM', 'SD', '48', 'Rina Contoh', '4 December 2026', 'Budi Contoh', '5 December 2026',
    )->not->toContain('Rahasia', 'http', 'Not approved yet');
});

test('the pdf is in the language of the person exporting', function () {
    expect(pdfPage(approvedReport(), 'id'))->toContain('Pembayaran', 'Rp 1.500.000', '4 Desember 2026')->not->toContain('Payments');
});

test('a report that waits for approval says so', function () {
    expect(pdfPage(MonthlyReport::factory()->submitted()->create(['registration_revenue' => '1', 'course_revenue' => '2'])))
        ->toContain('Not approved yet');
});

test('special characters and empty parts are shown correctly', function () {
    $report = approvedReport(['name' => 'Kopi & <Teh> Café']);
    $report->subjectCounts()->delete();
    $report->educationCounts()->delete();
    $report->update(['active_students_count' => 0]);
    ReportPart::factory()->for($report, 'report')->create(['type' => ReportPartType::OnLeaveStudents, 'source' => ReportPartSource::ConfirmedZero]);

    expect(pdfPage($report))->toContain('Kopi &amp; &lt;Teh&gt; Café', 'No students');
});
