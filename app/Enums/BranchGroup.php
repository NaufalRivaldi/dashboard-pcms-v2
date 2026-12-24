<?php

namespace App\Enums;

enum BranchGroup: string
{
    case Branch = 'branch';
    case Region = 'region';
    case SubRegion = 'sub_region';

    /**
     * The column of a branch that says which group it belongs to.
     *
     * @return literal-string
     */
    public function column(): string
    {
        return match ($this) {
            self::Branch => 'id',
            self::Region => 'region_id',
            self::SubRegion => 'sub_region_id',
        };
    }
}
