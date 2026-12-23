<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $monthly_report_id
 * @property int $education_level_id
 * @property int $students_count
 */
#[Fillable(['education_level_id', 'students_count'])]
class ReportEducationCount extends Model
{
    public $timestamps = false;

    /**
     * @return BelongsTo<EducationLevel, $this>
     */
    public function educationLevel(): BelongsTo
    {
        return $this->belongsTo(EducationLevel::class);
    }
}
