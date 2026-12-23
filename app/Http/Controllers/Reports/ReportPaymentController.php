<?php

namespace App\Http\Controllers\Reports;

use App\Actions\Reports\EditPayment;
use App\Enums\PaymentType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Reports\ReportPaymentRequest;
use App\Models\MonthlyReport;
use App\Models\ReportPayment;
use App\Support\TableQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ReportPaymentController extends Controller
{
    /**
     * Show the payments of a report.
     */
    public function index(Request $request, MonthlyReport $report): Response
    {
        Gate::authorize('view', $report);

        $payments = $report->payments()->getQuery()->select(['id', 'type', 'order_code', 'payer_name', 'amount']);

        $table = TableQuery::for($payments, $request)
            ->searchable('order_code', 'payer_name')
            ->sortable(['order_code', 'payer_name', 'type', 'amount'], default: 'order_code')
            ->filterable(['type' => array_column(PaymentType::cases(), 'value')]);

        return Inertia::render('reports/payments', [
            'report' => [
                'id' => $report->id,
                'period' => $report->period->toDateString(),
                'branch' => $report->branch->only(['code', 'name']),
            ],
            'payments' => $table->paginate(),
            'table' => $table->state(),
            'can' => ['update' => $request->user()->can('update', $report)],
        ]);
    }

    /**
     * Correct a payment of a draft.
     */
    public function update(ReportPaymentRequest $request, MonthlyReport $report, ReportPayment $payment, EditPayment $editPayment): RedirectResponse
    {
        $editPayment->update($payment, $request->validated(), $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Payment updated.')]);

        return back();
    }

    /**
     * Remove a payment from a draft.
     */
    public function destroy(Request $request, MonthlyReport $report, ReportPayment $payment, EditPayment $editPayment): RedirectResponse
    {
        Gate::authorize('update', $report);

        $editPayment->delete($payment, $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Payment deleted.')]);

        return back();
    }
}
