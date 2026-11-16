<?php

declare(strict_types=1);

namespace App\Http;

final class View
{
    public static function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }

    /**
     * @param array<string, mixed> $vars
     */
    public static function render(string $template, array $vars = []): string
    {
        $base = dirname(__DIR__, 2) . '/templates';
        extract($vars, EXTR_SKIP);

        ob_start();
        require $base . '/invoices/' . $template . '.php';
        $content = (string) ob_get_clean();

        ob_start();
        require $base . '/layout.php';

        return (string) ob_get_clean();
    }
}
