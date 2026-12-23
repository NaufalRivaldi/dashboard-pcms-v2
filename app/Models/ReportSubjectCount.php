<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $monthly_report_id
 * @property int $subject_id
 * @property int $students_count
 */
#[Fillable(['subject_id', 'students_count'])]
class ReportSubjectCount extends Model
{
    public $timestamps = false;

    /**
     * @return BelongsTo<Subject, $this>
     */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }
}
