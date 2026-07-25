<?php

declare(strict_types=1);

namespace DevinciIT\CerberusWeb\Support;

/**
 * Matches a request path against a list of patterns. Three pattern styles:
 *
 *   "/health"        exact match
 *   "/assets/*"      glob: '*' matches within a segment, '**' matches across segments
 *   "#^/api/v\d+/#"  regex: any pattern wrapped in '#...#' is used verbatim
 *
 * Matching is done on the path only (no query string) and is case-sensitive.
 */
final class PathMatcher
{
    /**
     * @param string[] $patterns
     */
    public function matchesAny(string $path, array $patterns): bool
    {
        $path = $this->normalize($path);

        foreach ($patterns as $pattern) {
            if ($this->matches($path, $pattern)) {
                return true;
            }
        }

        return false;
    }

    public function matches(string $path, string $pattern): bool
    {
        $path = $this->normalize($path);

        // Raw regex form: #...#
        if (strlen($pattern) >= 2 && $pattern[0] === '#' && str_ends_with($pattern, '#')) {
            return (bool) preg_match($pattern, $path);
        }

        $pattern = $this->normalize($pattern);

        if (!str_contains($pattern, '*')) {
            return $path === $pattern;
        }

        return (bool) preg_match($this->globToRegex($pattern), $path);
    }

    private function normalize(string $path): string
    {
        // Strip query/fragment, collapse to a leading-slash form without a trailing slash.
        $path = (string) parse_url($path, PHP_URL_PATH);
        if ($path === '') {
            $path = '/';
        }
        if ($path[0] !== '/') {
            $path = '/' . $path;
        }
        if (strlen($path) > 1) {
            $path = rtrim($path, '/');
        }

        return $path;
    }

    private function globToRegex(string $pattern): string
    {
        $out = '';
        $len = strlen($pattern);

        for ($i = 0; $i < $len; $i++) {
            $c = $pattern[$i];

            if ($c === '*') {
                if (($i + 1) < $len && $pattern[$i + 1] === '*') {
                    // '**' spans path separators
                    $out .= '.*';
                    $i++;
                } else {
                    // '*' stays within a single segment
                    $out .= '[^/]*';
                }
                continue;
            }

            $out .= preg_quote($c, '#');
        }

        return '#^' . $out . '$#';
    }
}
