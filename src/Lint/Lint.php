<?php

namespace ElgiborSolution\Vira\Lint;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * CI checks shared by every package. Each returns a list of problems.
 *
 * @internal the public interface is the bin/esol-lint CLI
 */
final class Lint
{
    /** README H2 headings every package has, in this order (other H2 headings may sit between). */
    public const README_HEADINGS = ['Installation', 'Configuration', 'Permissions', 'Events', 'Testing', 'Upgrading'];

    /**
     * Float casts/functions/types forbidden in money paths. Unions such as int|float|string are
     * allowed (inputs normalised to decimal strings). Silence a line with `money-lint: ignore <reason>`.
     */
    public const MONEY_PATTERN = '/\((?:float|double)\)'
        .'|(?<![\w:>$])(?<!function )(?:floatval|doubleval|round|floor|ceil|fmod|number_format)\s*\('
        .'|->float\('
        .'|=>\s*[\'"](?:float|double|real)[\'"]'
        .'|(?<![\w|?])\??float\s+(?:&\s*)?(?:\.\.\.)?\$'
        .'|\)\s*:\s*\??float\b/';

    /** @return list<string> */
    public static function readme(string $file): array
    {
        if (! is_file($file)) {
            return ["{$file}: not found"];
        }

        $headings = [];
        $fenced = false;
        foreach (preg_split('/\R/', (string) file_get_contents($file)) ?: [] as $line) {
            if (preg_match('/^\s*(```|~~~)/', $line)) {
                $fenced = ! $fenced; // headings inside code examples do not count

                continue;
            }
            if (! $fenced && preg_match('/^## (.+?)\s*$/', $line, $m)) {
                $headings[] = $m[1];
            }
        }

        $problems = [];
        foreach (array_count_values($headings) as $heading => $count) {
            if ($count > 1 && in_array($heading, self::README_HEADINGS, true)) {
                $problems[] = "{$file}: '## {$heading}' appears {$count} times";
            }
        }
        $last = -1;
        foreach (self::README_HEADINGS as $required) {
            $at = array_search($required, $headings, true);
            if ($at === false) {
                $problems[] = "{$file}: missing heading '## {$required}'";
            } elseif ($at < $last) {
                $problems[] = "{$file}: '## {$required}' must come after '## ".self::README_HEADINGS[array_search($required, self::README_HEADINGS, true) - 1]."'";
            } else {
                $last = $at;
            }
        }

        return $problems;
    }

    /**
     * @param  list<string>  $paths  files or directories (PHP files are scanned)
     * @return list<string>
     */
    public static function money(array $paths): array
    {
        $problems = [];
        foreach ($paths as $path) {
            if (! file_exists($path)) {
                $problems[] = "{$path}: not found";

                continue;
            }

            foreach (self::phpFiles($path) as $file) {
                foreach (file($file) ?: [] as $i => $line) {
                    $code = ltrim($line);
                    if ($code === '' || str_starts_with($code, '*') || str_starts_with($code, '//') || str_starts_with($code, '#') || str_starts_with($code, '/*')) {
                        continue;
                    }
                    if (str_contains($line, 'money-lint: ignore')) {
                        continue;
                    }
                    if (preg_match(self::MONEY_PATTERN, $line)) {
                        $problems[] = $file.':'.($i + 1).': float in a money path: '.trim($line);
                    }
                }
            }
        }

        return $problems;
    }

    /** @return list<string> */
    private static function phpFiles(string $path): array
    {
        if (is_file($path)) {
            return [$path];
        }

        $files = [];
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, RecursiveDirectoryIterator::SKIP_DOTS)) as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                $files[] = $file->getPathname();
            }
        }
        sort($files);

        return $files;
    }
}
