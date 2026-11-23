<?php

declare(strict_types=1);

namespace App\Support;

final class Csrf
{
    public static function token(): string
    {
        return $_SESSION['_csrf'] ??= bin2hex(random_bytes(32));
    }

    public static function isValid(mixed $token): bool
    {
        return is_string($token)
            && $token !== ''
            && hash_equals((string) ($_SESSION['_csrf'] ?? ''), $token);
    }
}
