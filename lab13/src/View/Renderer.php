<?php

declare(strict_types=1);

namespace App\View;

final readonly class Renderer
{
    public function __construct(private string $basePath) {}

    /**
     * Имя шаблона задаёт только Controller (фиксированная строка),
     * но формат проверяется дополнительно: никаких "..", абсолютных путей и т. п.
     */
    public function render(string $template, array $data = []): string
    {
        if (preg_match('#^[a-z0-9_]+(/[a-z0-9_]+)*$#', $template) !== 1) {
            throw new \InvalidArgumentException('Invalid template name');
        }

        $file = $this->basePath . '/' . $template . '.php';

        if (!is_file($file)) {
            throw new \RuntimeException('Template not found');
        }

        $content = $this->capture($file, $data);

        return $this->capture($this->basePath . '/layout.php', $data + ['content' => $content]);
    }

    private function capture(string $file, array $data): string
    {
        extract($data, EXTR_SKIP);

        ob_start();
        try {
            require $file;
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }

        return (string) ob_get_clean();
    }
}
