<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Renders a PHP template, optionally wrapped in a layout. Templates live in
 * resources/views and receive their data as extracted variables plus an $e()
 * escaper. The layout receives the rendered inner HTML as $content.
 */
final class View
{
    private string $viewsDir;

    public function __construct(?string $viewsDir = null)
    {
        $this->viewsDir = $viewsDir ?? \dirname(__DIR__, 2) . '/resources/views';
    }

    /**
     * @param array<string,mixed> $data
     */
    public function render(string $template, array $data = [], ?string $layout = null): void
    {
        echo $this->capture($template, $data, $layout);
    }

    /**
     * @param array<string,mixed> $data
     */
    public function capture(string $template, array $data = [], ?string $layout = null): string
    {
        $content = $this->include("{$this->viewsDir}/{$template}.php", $data);

        if ($layout !== null) {
            $content = $this->include(
                "{$this->viewsDir}/{$layout}.php",
                $data + ['content' => $content]
            );
        }

        return $content;
    }

    /**
     * @param array<string,mixed> $data
     */
    private function include(string $file, array $data): string
    {
        if (!is_file($file)) {
            throw new \RuntimeException("View not found: {$file}");
        }

        return (static function (string $__file, array $__data): string {
            $e = static fn (mixed $v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
            extract($__data, EXTR_SKIP);
            ob_start();
            include $__file;

            return (string) ob_get_clean();
        })($file, $data);
    }
}
