<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Reads the tail of the CerberusWeb JSONL audit log for display. Read-only —
 * the gateway writes the log; the app just shows it.
 */
final class AuditLog
{
    private string $file;

    public function __construct(?string $file = null)
    {
        $this->file = $file ?? \dirname(__DIR__, 2) . '/storage/logs/cerberus-audit.log';
    }

    /**
     * @return array<int, array<string,mixed>>
     */
    public function recent(int $limit = 8): array
    {
        if (!is_file($this->file)) {
            return [];
        }

        $lines = array_values(array_filter(
            explode("\n", (string) file_get_contents($this->file)),
            static fn ($l) => trim($l) !== ''
        ));
        $lines = array_slice($lines, -$limit);

        $out = [];
        foreach (array_reverse($lines) as $line) {
            $row = json_decode($line, true);
            if (is_array($row)) {
                $out[] = $row;
            }
        }

        return $out;
    }
}
