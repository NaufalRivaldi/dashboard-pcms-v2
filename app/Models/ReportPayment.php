<?php

namespace App\Models;

use App\Enums\PaymentType;
use Database\Factories\ReportPaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $monthly_report_id
 * @property PaymentType $type
 * @property string|null $order_code
 * @property string|null $payer_name
 * @property string $amount
 */
#[Fillable(['type', 'order_code', 'payer_name', 'amount'])]
class ReportPayment extends Model
{
    /** @use HasFactory<ReportPaymentFactory> */
    use HasFactory;

    public $timestamps = false;

    /**
     * @return BelongsTo<MonthlyReport, $this>
     */
    public function report(): BelongsTo
    {
        return $this->belongsTo(MonthlyReport::class, 'monthly_report_id');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => PaymentType::class,
            'amount' => 'decimal:2',
        ];
    }
}
