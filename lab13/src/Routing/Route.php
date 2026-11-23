<?php

declare(strict_types=1);

namespace App\Routing;

use Closure;

/** Маршрут = HTTP-метод + шаблон URI + обработчик. */
final readonly class Route
{
    public function __construct(
        public string $method,
        public string $pattern,
        public Closure $handler,
    ) {}

    /** Параметры URI, если путь совпал (независимо от метода), иначе null. */
    public function matchPath(string $path): ?array
    {
        // Динамический сегмент {id}: только положительное целое число.
        $regex = preg_replace('/\{id\}/', '(?P<id>[1-9][0-9]*)', $this->pattern);

        if (preg_match('#^' . $regex . '$#', $path, $matches) !== 1) {
            return null;
        }

        return array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
    }

    /** Параметры, если совпали и метод, и путь. */
    public function parameters(string $method, string $path): ?array
    {
        if ($this->method !== strtoupper($method)) {
            return null;
        }

        return $this->matchPath($path);
    }
}
