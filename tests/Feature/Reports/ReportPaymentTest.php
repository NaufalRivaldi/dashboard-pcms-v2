<?php

use App\Actions\Reports\EditPayment;
use App\Enums\ReportPartType;
use App\Enums\ReportStatus;
use App\Models\Branch;
use App\Models\MonthlyReport;
use App\Models\ReportPayment;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->report = MonthlyReport::factory()->for(Branch::factory()->state(['code' => 'KMG']))
        ->withPart(ReportPartType::Payments)
        ->create(['registration_revenue' => '100', 'course_revenue' => '500']);
    $this->registration = ReportPayment::factory()->for($this->report, 'report')
        ->create(['type' => 'registration', 'order_code' => 'KMG-OR/26/11/001', 'payer_name' => 'Ayu Contoh', 'amount' => '100']);
    $this->course = ReportPayment::factory()->for($this->report, 'report')
        ->create(['type' => 'course', 'order_code' => 'KMG-OR/26/11/002', 'payer_name' => 'Budi Contoh', 'amount' => '500']);
    $this->user = User::factory()->branchUser($this->report->branch)->create();
    $this->actingAs($this->user);
});

test('the payments of a report are listed', function (array $query, array $payers) {
    ReportPayment::factory()->create();

    $response = $this->get(route('reports.payments.index', [$this->report, ...$query]))
        ->assertInertia(fn (Assert $page) => $page
            ->component('reports/payments')
            ->where('report.branch.code', 'KMG')
            ->where('can.update', true));

    expect(array_column($response->inertiaProps('payments.data'), 'payer_name'))->toBe($payers);
})->with([
    'all' => [[], ['Ayu Contoh', 'Budi Contoh']],
    'by payer' => [['search' => 'budi'], ['Budi Contoh']],
    'by order code' => [['search' => '11/001'], ['Ayu Contoh']],
    'by type' => [['filter' => ['type' => 'course']], ['Budi Contoh']],
]);

test('changing a payment updates the totals and marks the part', function () {
    $this->freezeSecond();

    $this->put(route('reports.payments.update', [$this->report, $this->course]), [
        'type' => 'registration', 'payer_name' => 'Citra Contoh', 'amount' => '250.50', 'order_code' => 'X',
    ])->assertSessionHasNoErrors()->assertInertiaFlash('toast.type', 'success');

    expect($this->course->refresh())
        ->payer_name->toBe('Citra Contoh')
        ->order_code->toBe('KMG-OR/26/11/002')
        ->and($this->report->refresh())
        ->registration_revenue->toBe('350.50')
        ->course_revenue->toBe('0.00')
        ->and($this->report->parts()->sole())
        ->edited_by->toBe($this->user->id)
        ->edited_at->equalTo(now())->toBeTrue()
        ->source->value->toBe('uploaded');
});

test('saving a payment without changes does not mark the part', function () {
    $this->put(route('reports.payments.update', [$this->report, $this->course]), [
        'type' => 'course', 'payer_name' => 'Budi Contoh', 'amount' => '500',
    ])->assertSessionHasNoErrors();

    expect($this->report->parts()->sole()->edited_by)->toBeNull();
});

test('deleting payments updates the totals, down to zero', function () {
    $this->delete(route('reports.payments.destroy', [$this->report, $this->course]))->assertRedirect();
    $this->delete(route('reports.payments.destroy', [$this->report, $this->registration]))->assertRedirect();

    expect($this->report->refresh())
        ->registration_revenue->toBe('0.00')
        ->course_revenue->toBe('0.00')
        ->and($this->report->payments()->count())->toBe(0)
        ->and($this->report->parts()->sole()->edited_by)->toBe($this->user->id);
});

test('uploading the file again clears the mark', function () {
    $this->delete(route('reports.payments.destroy', [$this->report, $this->course]));
    $file = file_get_contents(base_path('tests/Fixtures/reports/KMG-LA03-202611.CSV'));

    $this->post(route('reports.parts.upload', [$this->report, ReportPartType::Payments]), [
        'file' => UploadedFile::fake()->createWithContent('KMG-LA03-202611.CSV', $file),
    ])->assertInertiaFlashMissing('fileErrors');

    expect($this->report->refresh()->course_revenue)->toBe('1500000.00')
        ->and($this->report->payments()->count())->toBe(5)
        ->and($this->report->parts()->sole())->edited_by->toBeNull()->edited_at->toBeNull();
});

test('wrong values are refused', function (array $changes, string $field) {
    $this->put(route('reports.payments.update', [$this->report, $this->course]), [
        'type' => 'course', 'payer_name' => 'Budi', 'amount' => '1', ...$changes,
    ])->assertSessionHasErrors($field);
})->with([
    [['type' => 'other'], 'type'], [['payer_name' => ''], 'payer_name'], [['payer_name' => str_repeat('a', 256)], 'payer_name'],
    [['amount' => '-1'], 'amount'], [['amount' => 'x'], 'amount'], [['amount' => '10000000000'], 'amount'],
]);

test('a payment is only reachable through its own report', function () {
    $other = ReportPayment::factory()->create();
    $data = ['type' => 'course', 'payer_name' => 'X', 'amount' => '1'];

    $this->put(route('reports.payments.update', [$this->report, $other]), $data)->assertNotFound();
    $this->delete(route('reports.payments.destroy', [$this->report, $other]))->assertNotFound();
    $this->put(route('reports.payments.update', [$other->report, $other]), $data)->assertForbidden();
    $this->delete(route('reports.payments.destroy', [$other->report, $other]))->assertForbidden();
    $this->get(route('reports.payments.index', $other->report))->assertForbidden();
});

test('approvers read payments without changing them', function () {
    $this->actingAs(User::factory()->approver()->create());

    $this->get(route('reports.payments.index', $this->report))
        ->assertInertia(fn (Assert $page) => $page->where('can.update', false));
    $this->delete(route('reports.payments.destroy', [$this->report, $this->course]))->assertForbidden();
});

test('payments of a submitted report cannot be changed', function () {
    $this->report->forceFill(['status' => ReportStatus::Submitted])->save();

    $this->delete(route('reports.payments.destroy', [$this->report, $this->course]))->assertForbidden();
});

test('a report submitted while someone edits it is not changed', function () {
    $payment = $this->course->load('report');
    MonthlyReport::query()->whereKey($this->report->id)->update(['status' => ReportStatus::Submitted]);

    expect(fn () => app(EditPayment::class)->delete($payment, $this->user))->toThrow(AuthorizationException::class)
        ->and($payment->fresh())->not->toBeNull();
});
