<?php

/**
 * Repair the {{...}} directives that the automatic translation of Crowdin changed in the email templates.
 *
 * The machine translates a directive like normal text: {{store url="cliente/cuenta/"}}, {{/abhängig}}. A
 * translated template has the same lines as its source, so the script compares them line by line. It puts back
 * the directives of the source. When a line lost a directive, it uses the English line and prints a warning.
 *
 * Usage: php .build/repair-directives.php
 *
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-License-Identifier: OSL-3.0
 */

declare(strict_types=1);

chdir(dirname(__DIR__));

/**
 * @return list<string>
 */
function directives(string $text): array
{
    preg_match_all('/\{\{.*?\}\}/', $text, $matches);
    return $matches[0];
}

/**
 * Return the line with the directives of the source, or null when the line lost or added a directive.
 */
function repairLine(string $source, string $translation): ?string
{
    $missing = directives($source);
    // The translation can also lose or add a brace: {{/depend}, {{{/depend}}
    $parts = preg_split('/(\{+[^{}]*\}+)/', $translation, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [];
    if (intdiv(count($parts), 2) !== count($missing)) {
        return null;
    }

    $changed = [];
    for ($i = 1; $i < count($parts); $i += 2) {
        $key = array_search($parts[$i], $missing, true);
        if ($key === false) {
            $changed[] = $i;
        } else {
            unset($missing[$key]);
        }
    }

    foreach ($changed as $i) {
        $best = null;
        $bestScore = -1.0;
        foreach ($missing as $key => $directive) {
            if (str_starts_with(ltrim($parts[$i], '{ '), '/') !== str_starts_with($directive, '{{/')) {
                continue;
            }
            similar_text($parts[$i], $directive, $score);
            if ($score > $bestScore) {
                $best = $key;
                $bestScore = $score;
            }
        }
        if ($best === null) {
            return null;
        }
        $parts[$i] = $missing[$best];
        unset($missing[$best]);
    }

    return implode('', $parts);
}

$repaired = 0;
$english = 0;
foreach (glob('[a-z][a-z]_[A-Z][A-Z]', GLOB_ONLYDIR) ?: [] as $locale) {
    if ($locale === 'en_US' || !is_dir("{$locale}/template")) {
        continue;
    }
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("{$locale}/template", FilesystemIterator::SKIP_DOTS));
    foreach ($files as $file) {
        $path = $file->getPathname();
        $sourcePath = 'en_US' . substr($path, strlen($locale));
        if ($file->getExtension() !== 'html' || !is_file($sourcePath)) {
            continue;
        }
        $source = explode("\n", rtrim((string) file_get_contents($sourcePath)));
        $lines = explode("\n", rtrim((string) file_get_contents($path)));
        // The check that runs after this script reports a template with other lines
        if (count($source) !== count($lines)) {
            continue;
        }

        $before = $lines;
        foreach ($source as $number => $sourceLine) {
            $expected = directives($sourceLine);
            $actual = directives($lines[$number]);
            sort($expected);
            sort($actual);
            if ($expected === $actual) {
                continue;
            }
            $line = repairLine($sourceLine, $lines[$number]);
            if ($line === null) {
                $line = $sourceLine;
                $english++;
                echo "::warning file={$path},line=" . ($number + 1) . '::Used the English line, because the translation lost a directive: ' . trim($lines[$number]) . "\n";
            } else {
                $repaired++;
            }
            $lines[$number] = $line;
        }
        if ($lines !== $before) {
            file_put_contents($path, implode("\n", $lines) . "\n");
        }
    }
}

echo "Repaired the directives of {$repaired} lines, and used the English text for {$english} lines.\n";
