<?php

declare(strict_types=1);

namespace App;

use RuntimeException;

/**
 * Renderer template PHP sederhana dengan layout.
 */
final class View
{
    private string $basePath;

    public function __construct(?string $basePath = null)
    {
        $this->basePath = rtrim($basePath ?? dirname(__DIR__) . '/views', '/');
    }

    /**
     * @param array<string, mixed> $data
     */
    public function render(string $template, array $data = [], string $layout = 'public'): void
    {
        $content = $this->capture($template, $data);

        if ($layout === 'none') {
            echo $content;
            return;
        }

        echo $this->capture('layouts/' . $layout, array_merge($data, [
            'content' => $content,
            'view' => $this,
        ]));
    }

    /**
     * @param array<string, mixed> $data
     */
    public function partial(string $template, array $data = []): void
    {
        echo $this->capture($template, $data);
    }

    /**
     * @param array<string, mixed> $data
     */
    public function capture(string $template, array $data = []): string
    {
        $path = $this->basePath . '/' . ltrim($template, '/') . '.php';

        if (!is_file($path)) {
            throw new RuntimeException('Template tidak ditemukan: ' . $template);
        }

        extract($data, EXTR_SKIP);
        ob_start();

        try {
            require $path;
        } catch (\Throwable $exception) {
            ob_end_clean();
            throw $exception;
        }

        return (string) ob_get_clean();
    }
}
