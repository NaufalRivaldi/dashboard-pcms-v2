<?php

namespace App\Models;

use App\Enums\ReportStep;
use Database\Factories\ReportEventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One line in the history of a report.
 *
 * @property int $id
 * @property int $monthly_report_id
 * @property ReportStep $step
 * @property int $user_id
 * @property string|null $note
 * @property Carbon|null $created_at
 */
#[Fillable(['step', 'user_id', 'note'])]
class ReportEvent extends Model
{
    /** @use HasFactory<ReportEventFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    /**
     * @return BelongsTo<MonthlyReport, $this>
     */
    public function report(): BelongsTo
    {
        return $this->belongsTo(MonthlyReport::class, 'monthly_report_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'step' => ReportStep::class,
        ];
    }
}
