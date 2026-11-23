<?php

declare(strict_types=1);

namespace App\Support;

/** Одноразовые сообщения, переносимые через сессию. */
final class Flash
{
    public static function success(string $message): void
    {
        $_SESSION['_flash']['success'][] = $message;
    }

    /** Возвращает сообщения и удаляет их: показ ровно один раз. */
    public static function consume(): array
    {
        $messages = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);

        return $messages;
    }
}
