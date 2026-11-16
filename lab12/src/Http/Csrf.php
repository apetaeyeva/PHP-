<?php

declare(strict_types=1);

namespace App\Http;

final class Csrf
{
    private const KEY = '_csrf';

    public static function token(): string
    {
        if (empty($_SESSION[self::KEY])) {
            $_SESSION[self::KEY] = bin2hex(random_bytes(32));
        }

        return $_SESSION[self::KEY];
    }

    public static function verify(?string $token): bool
    {
        $expected = $_SESSION[self::KEY] ?? '';

        return is_string($token)
            && $expected !== ''
            && hash_equals($expected, $token);
    }
}
