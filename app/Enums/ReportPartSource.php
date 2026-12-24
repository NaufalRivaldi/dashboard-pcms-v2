<?php

namespace App\Enums;

enum ReportPartSource: string
{
    case Uploaded = 'uploaded';
    case Manual = 'manual';
    case ConfirmedZero = 'confirmed_zero';
}
