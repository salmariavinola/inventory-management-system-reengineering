<?php

/**
 * Pengukur metrik kode sederhana tanpa dependensi (cukup PHP CLI).
 *
 * Pemakaian:
 *   php tools/metrics.php [folder=app] [--detail]
 *
 * Metrik:
 *   - LOC: baris kode tidak kosong dan bukan komentar
 *   - Cyclomatic complexity (McCabe) per method; closure di dalam method ikut dihitung ke method tersebut
 *   - Panjang method (baris)
 *   - Import (use) yang tidak dipakai
 *   - Baris duplikat: baris yang termasuk blok >= 6 baris identik yang muncul lebih dari sekali
 *   - Akses model langsung di lapisan UI (app/Filament): pemanggilan ::find( dan ->save()
 */

$folder = $argv[1] ?? 'app';
$detail = in_array('--detail', $argv, true);
$window = 6;

$files = [];
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folder, FilesystemIterator::SKIP_DOTS));
foreach ($iterator as $file) {
    if ($file->getExtension() === 'php') {
        $files[] = $file->getPathname();
    }
}
sort($files);

$decisionTokens = [T_IF, T_ELSEIF, T_FOR, T_FOREACH, T_WHILE, T_CASE, T_CATCH, T_BOOLEAN_AND, T_BOOLEAN_OR, T_LOGICAL_AND, T_LOGICAL_OR, T_COALESCE];

$totalLoc = 0;
$methods = [];
$unusedImports = [];
$normalizedLinesPerFile = [];
$uiModelAccess = 0;

foreach ($files as $path) {
    $code = file_get_contents($path);
    $tokens = token_get_all($code);

    // --- LOC tanpa komentar ---
    $withoutComments = '';
    foreach ($tokens as $token) {
        if (is_array($token) && in_array($token[0], [T_COMMENT, T_DOC_COMMENT], true)) {
            $withoutComments .= str_repeat("\n", substr_count($token[1], "\n"));
            continue;
        }
        $withoutComments .= is_array($token) ? $token[1] : $token;
    }
    $lines = array_values(array_filter(array_map('trim', explode("\n", $withoutComments)), fn ($l) => $l !== ''));
    $totalLoc += count($lines);
    $normalizedLinesPerFile[$path] = $lines;

    // --- akses model langsung di lapisan UI ---
    if (str_contains($path, 'Filament')) {
        $uiModelAccess += preg_match_all('/::find\(|->save\(\)/', $withoutComments);
    }

    // --- import tidak terpakai ---
    if (preg_match_all('/^use\s+([A-Za-z0-9_\\\\]+)(?:\s+as\s+(\w+))?;/m', $code, $matches, PREG_SET_ORDER)) {
        $body = preg_replace('/^use\s+[^;]+;/m', '', $withoutComments);
        foreach ($matches as $m) {
            $alias = $m[2] ?? '';
            $short = $alias !== '' ? $alias : substr(strrchr('\\' . $m[1], '\\'), 1);
            if (! preg_match('/(?<![\w\\\\])' . preg_quote($short, '/') . '(?![\w])/', $body)) {
                $unusedImports[] = basename($path) . ': ' . $m[1];
            }
        }
    }

    // --- method: kompleksitas dan panjang ---
    $class = null;
    $count = count($tokens);
    for ($i = 0; $i < $count; $i++) {
        $t = $tokens[$i];
        $previous = $i;
        do {
            $previous--;
        } while ($previous >= 0 && is_array($tokens[$previous]) && $tokens[$previous][0] === T_WHITESPACE);
        $isClassConstant = $previous >= 0 && is_array($tokens[$previous]) && $tokens[$previous][0] === T_DOUBLE_COLON;
        if (is_array($t) && in_array($t[0], [T_CLASS, T_TRAIT], true) && ! $isClassConstant) {
            for ($j = $i + 1; $j < $count; $j++) {
                if (is_array($tokens[$j]) && $tokens[$j][0] === T_STRING) {
                    $class = $tokens[$j][1];
                    break;
                }
            }
        }
        if (! (is_array($t) && $t[0] === T_FUNCTION)) {
            continue;
        }
        // nama function (lewati closure, closure dihitung ke method induknya)
        $name = null;
        for ($j = $i + 1; $j < $count; $j++) {
            if (is_array($tokens[$j]) && $tokens[$j][0] === T_WHITESPACE) {
                continue;
            }
            if (is_array($tokens[$j]) && $tokens[$j][0] === T_STRING) {
                $name = $tokens[$j][1];
            }
            break;
        }
        if ($name === null) {
            continue;
        }
        // cari badan method
        $j = $i;
        while ($j < $count && $tokens[$j] !== '{' && $tokens[$j] !== ';') {
            $j++;
        }
        if ($j >= $count || $tokens[$j] === ';') {
            continue; // method abstract
        }
        $startLine = $t[2];
        $depth = 0;
        $complexity = 1;
        $endLine = $startLine;
        for ($k = $j; $k < $count; $k++) {
            $tk = $tokens[$k];
            if ($tk === '{' || (is_array($tk) && in_array($tk[0], [T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES], true))) {
                $depth++;
            } elseif ($tk === '}') {
                $depth--;
                if ($depth === 0) {
                    break;
                }
            } elseif ($tk === '?') {
                // '?' setelah ( , : atau modifier adalah tipe nullable (?Model), bukan operator ternary
                $p = $k - 1;
                while ($p > 0 && is_array($tokens[$p]) && $tokens[$p][0] === T_WHITESPACE) {
                    $p--;
                }
                $nullableContext = in_array($tokens[$p], ['(', ',', ':'], true)
                    || (is_array($tokens[$p]) && in_array($tokens[$p][0], [T_PUBLIC, T_PROTECTED, T_PRIVATE, T_STATIC, T_VAR], true));
                if (! $nullableContext) {
                    $complexity++;
                }
            } elseif (is_array($tk)) {
                if (in_array($tk[0], $decisionTokens, true)) {
                    $complexity++;
                }
                $endLine = $tk[2] + substr_count($tk[1], "\n");
            }
        }
        $methods[] = [
            'name' => ($class ?? basename($path, '.php')) . '::' . $name,
            'complexity' => $complexity,
            'length' => $endLine - $startLine + 1,
        ];
        $i = $k;
    }
}

// --- duplikasi ---
$isTrivial = fn (string $line) => preg_match('/^[\]\)\}\[\(\{;,\s]*$/', $line) === 1;
$occurrences = [];
foreach ($normalizedLinesPerFile as $lines) {
    for ($i = 0; $i + $window <= count($lines); $i++) {
        $occurrences[implode("\n", array_slice($lines, $i, $window))] = ($occurrences[implode("\n", array_slice($lines, $i, $window))] ?? 0) + 1;
    }
}
$duplicateLines = 0;
$countedLines = 0;
foreach ($normalizedLinesPerFile as $lines) {
    $marked = array_fill(0, count($lines), false);
    for ($i = 0; $i + $window <= count($lines); $i++) {
        if ($occurrences[implode("\n", array_slice($lines, $i, $window))] > 1) {
            for ($k = $i; $k < $i + $window; $k++) {
                $marked[$k] = true;
            }
        }
    }
    foreach ($lines as $n => $line) {
        if ($isTrivial($line)) {
            continue;
        }
        $countedLines++;
        $duplicateLines += $marked[$n] ? 1 : 0;
    }
}

$complexities = array_column($methods, 'complexity');
$lengths = array_column($methods, 'length');

$summary = [
    'File PHP' => count($files),
    'LOC (tanpa kosong/komentar)' => $totalLoc,
    'Jumlah method' => count($methods),
    'Cyclomatic complexity maks' => max($complexities),
    'Cyclomatic complexity rata-rata' => round(array_sum($complexities) / count($complexities), 2),
    'Method dengan complexity > 5' => count(array_filter($complexities, fn ($c) => $c > 5)),
    'Panjang method maks (baris)' => max($lengths),
    'Import tidak terpakai' => count($unusedImports),
    'Baris duplikat (%)' => round(100 * $duplicateLines / max(1, $countedLines), 1),
    'Akses model langsung di UI (::find/->save)' => $uiModelAccess,
];

if (in_array('--json', $argv, true)) {
    echo json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";
    exit;
}

foreach ($summary as $label => $value) {
    printf("%-45s %s\n", $label, $value);
}

if ($detail) {
    usort($methods, fn ($a, $b) => [$b['complexity'], $b['length']] <=> [$a['complexity'], $a['length']]);
    echo "\nMethod paling kompleks:\n";
    foreach (array_slice($methods, 0, 12) as $m) {
        printf("  %-60s CC=%-3d panjang=%d\n", $m['name'], $m['complexity'], $m['length']);
    }
    echo "\nImport tidak terpakai:\n";
    foreach ($unusedImports as $u) {
        echo "  {$u}\n";
    }
}
