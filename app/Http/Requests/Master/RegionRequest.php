<?php

namespace App\Http\Requests\Master;

use App\Models\Region;

/**
 * @extends CodedRecordRequest<Region>
 */
class RegionRequest extends CodedRecordRequest
{
    protected function modelClass(): string
    {
        return Region::class;
    }
}
