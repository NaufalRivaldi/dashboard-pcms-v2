<?php

namespace App\Http\Requests\Master;

use App\Models\SubRegion;

/**
 * @extends CodedRecordRequest<SubRegion>
 */
class SubRegionRequest extends CodedRecordRequest
{
    protected function modelClass(): string
    {
        return SubRegion::class;
    }
}
