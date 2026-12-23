<?php

namespace App\Support;

/**
 * A random password that an admin can read out: it has no characters that look alike.
 */
final class TemporaryPassword
{
    private const string ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';

    private const int LENGTH = 12;

    public static function generate(): string
    {
        $password = '';

        for ($position = 0; $position < self::LENGTH; $position++) {
            $password .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }

        return $password;
    }
}
