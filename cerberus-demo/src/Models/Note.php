<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Flat-file JSON "notes" store. Demonstrates real data behind the gate without a
 * database dependency. Reads/writes storage/notes.json; falls back to the seed
 * example if no working file exists yet.
 */
final class Note
{
    private string $file;

    public function __construct(?string $file = null)
    {
        $this->file = $file ?? \dirname(__DIR__, 2) . '/storage/notes.json';
    }

    /**
     * @return array<int, array{id:string, title:string, body:string, created_at:string}>
     */
    public function all(): array
    {
        $path = is_file($this->file)
            ? $this->file
            : \dirname($this->file) . '/notes.example.json';

        if (!is_file($path)) {
            return [];
        }

        $data = json_decode((string) file_get_contents($path), true);

        if (!is_array($data)) {
            return [];
        }

        usort($data, static fn ($a, $b) => strcmp((string) ($b['created_at'] ?? ''), (string) ($a['created_at'] ?? '')));

        return $data;
    }

    public function add(string $title, string $body): void
    {
        $notes = $this->all();
        array_unshift($notes, [
            'id' => bin2hex(random_bytes(6)),
            'title' => $title,
            'body' => $body,
            'created_at' => date('c'),
        ]);

        $dir = \dirname($this->file);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        file_put_contents(
            $this->file,
            json_encode($notes, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
            LOCK_EX
        );
    }
}
