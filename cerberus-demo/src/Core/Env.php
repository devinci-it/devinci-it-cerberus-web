<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Minimal .env loader: no dependency, good enough for a template. It only sets
 * variables that are not already present in the real environment, so a value
 * exported by your host (systemd, Apache SetEnv, container) always wins over the
 * file. For anything beyond this, drop in vlucas/phpdotenv and delete this class.
 */
final class Env
{
    public static function load(string $path): void
    {
        if (!is_file($path)) {
            return;
        }

        foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
                continue;
            }

            [$key, $value] = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value, " \t\"'");

            if ($key === '' || getenv($key) !== false) {
                continue; // real environment wins
            }

            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
        }
    }
}
