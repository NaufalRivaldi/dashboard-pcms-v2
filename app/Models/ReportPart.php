<?php

namespace App\Models;

use App\Enums\ReportPartSource;
use App\Enums\ReportPartType;
use Database\Factories\ReportPartFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Who provided one of the six parts of a report, and how.
 *
 * @property int $id
 * @property int $monthly_report_id
 * @property ReportPartType $type
 * @property ReportPartSource $source
 * @property string|null $original_filename
 * @property int $user_id
 * @property int|null $edited_by
 * @property Carbon|null $edited_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['type', 'source', 'original_filename', 'user_id', 'edited_by', 'edited_at'])]
class ReportPart extends Model
{
    /** @use HasFactory<ReportPartFactory> */
    use HasFactory;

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
     * Who last changed the uploaded data by hand.
     *
     * @return BelongsTo<User, $this>
     */
    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'edited_by');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ReportPartType::class,
            'source' => ReportPartSource::class,
            'edited_at' => 'datetime',
        ];
    }
}
