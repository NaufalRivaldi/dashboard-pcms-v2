<?php

namespace App\Enums;

enum PaymentType: string
{
    case Registration = 'registration';
    case Course = 'course';

    /**
     * The payment type behind the number used in LA03 files.
     */
    public static function fromFileCode(string $code): ?self
    {
        return match ($code) {
            '1' => self::Registration,
            '2' => self::Course,
            default => null,
        };
    }
}
