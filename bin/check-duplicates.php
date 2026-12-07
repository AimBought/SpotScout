<?php

declare(strict_types=1);

/**
 * Szuka powtórzonych fragmentów kodu: bloków co najmniej N kolejnych znaczących linii,
 * które występują w repozytorium więcej niż raz (PHP, widoki, JavaScript, CSS).
 *
 * Linie są porównywane po przycięciu i ujednoliceniu odstępów. Pomijane są linie bez treści:
 * puste, same nawiasy i średniki, komentarze, importy (use, import), domknięcia znaczników
 * i bloków szablonu (</div>, <?php endif; ?>). Dzięki temu wynik pokazuje kopie logiki,
 * zapytań i fragmentów HTML, a nie przypadkowo podobne nawiasy.
 *
 * Uruchomienie (z katalogu projektu albo w kontenerze php):
 *   php bin/check-duplicates.php                 # próg 5 linii
 *   php bin/check-duplicates.php --min-lines=4   # ostrzejszy próg
 *
 * Kod wyjścia: 0, gdy nie ma powtórzeń, 1, gdy są.
 */

if (PHP_SAPI !== 'cli') {
    exit(1);
}

const DEFAULT_MIN_LINES = 5;
const DEFAULT_MIN_TOKENS = 50;
const SCANNED_PATHS = ['src', 'public/views', 'public/js', 'public/css', 'public/index.php', 'config.php', 'bin'];
const SCANNED_EXTENSIONS = ['php', 'js', 'css'];

/** Linie bez treści, które nie liczą się do bloku (porównywane po przycięciu i ujednoliceniu odstępów). */
const TRIVIAL_LINE_PATTERN = '~^(?:'
    . '[{}()\[\];,\s]+'                                      // same nawiasy i separatory: }, });, ) {
    . '|(?:(?:public|protected|private) )?(?:readonly )?\??[\w\\\\|]+ \$\w+(?: = [^,]+)?,?' // parametr w sygnaturze
    . '|//.*|/\*.*|\*.*|#(?!\w+\s*\{).*'                     // komentarze (# poza selektorem CSS #id {)
    . '|<\?php|\?>|declare\(strict_types=1\);'
    . '|namespace [\w\\\\]+;|use [\w\\\\, {}]+;|import .+;'
    . '|</[\w-]+>(?:</[\w-]+>)*'                             // domknięcia znaczników HTML
    . '|<\?php (?:endif|endforeach|else|endwhile); \?>|<\?php else: \?>|<\?php \} \?>'
    . '|\}?\s*else\s*\{?|try \{|\} finally \{|\} catch \(.*\) \{'
    . '|return;|break;|continue;'
    . ')$~u';

$minLines = DEFAULT_MIN_LINES;
$minTokens = DEFAULT_MIN_TOKENS;
foreach (array_slice($argv, 1) as $argument) {
    if (preg_match('/^--min-lines=(\d+)$/', $argument, $match) === 1 && (int) $match[1] >= 2) {
        $minLines = (int) $match[1];
        continue;
    }
    if (preg_match('/^--min-tokens=(\d+)$/', $argument, $match) === 1) {
        $minTokens = (int) $match[1];
        continue;
    }
    fwrite(STDERR, "Użycie: php bin/check-duplicates.php [--min-lines=N] [--min-tokens=N] (linii co najmniej 2)\n");
    exit(2);
}

$root = dirname(__DIR__);

/** @return list<string> Ścieżki względne plików do sprawdzenia */
function findFiles(string $root): array
{
    $files = [];
    foreach (SCANNED_PATHS as $path) {
        $absolute = $root . '/' . $path;
        if (is_file($absolute)) {
            $files[] = $path;
            continue;
        }
        if (!is_dir($absolute)) {
            continue;
        }
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($absolute, FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $file) {
            if ($file->isFile() && in_array(strtolower($file->getExtension()), SCANNED_EXTENSIONS, true)) {
                $files[] = $path . '/' . str_replace('\\', '/', substr($file->getPathname(), strlen($absolute) + 1));
            }
        }
    }
    sort($files);

    return $files;
}

/** @return list<array{line: int, text: string}> Znaczące linie pliku z numerami linii */
function meaningfulLines(string $path): array
{
    $lines = [];
    // Tylko znaki końca linii: bez flagi /u \R dzieliłby też na bajcie 0x85 (część znaku „ą” w UTF-8).
    foreach (preg_split('/\r\n|\r|\n/', (string) file_get_contents($path)) ?: [] as $index => $raw) {
        $text = preg_replace('/\s+/u', ' ', trim($raw)) ?? '';
        if ($text !== '' && preg_match(TRIVIAL_LINE_PATTERN, $text) !== 1) {
            $lines[] = ['line' => $index + 1, 'text' => $text];
        }
    }

    return $lines;
}

// Każde okno N kolejnych znaczących linii dostaje skrót. Ten sam skrót w dwóch miejscach oznacza powtórzenie.
$linesByFile = [];
$windows = [];
foreach (findFiles($root) as $file) {
    $lines = meaningfulLines($root . '/' . $file);
    $linesByFile[$file] = $lines;
    for ($start = 0; $start + $minLines <= count($lines); $start++) {
        $chunk = implode("\n", array_column(array_slice($lines, $start, $minLines), 'text'));
        $windows[sha1($chunk)][] = [$file, $start];
    }
}

// Pary miejsc z tym samym oknem. Kolejne okna tej samej pary łączymy w jeden dłuższy blok.
$pairs = [];
foreach ($windows as $occurrences) {
    $count = count($occurrences);
    for ($i = 0; $i < $count; $i++) {
        for ($j = $i + 1; $j < $count; $j++) {
            [$fileA, $startA] = $occurrences[$i];
            [$fileB, $startB] = $occurrences[$j];
            if ($fileA === $fileB && abs($startA - $startB) < $minLines) {
                continue; // nakładające się okna w jednym pliku to nie kopia
            }
            $pairs[$fileA . "\0" . $fileB . "\0" . ($startB - $startA)][] = $startA;
        }
    }
}

$describe = static function (array $location) use ($linesByFile): string {
    [$file, $start, $length] = $location;
    $lines = $linesByFile[$file];

    return sprintf('%s:%d-%d', $file, $lines[$start]['line'], $lines[$start + $length - 1]['line']);
};

// Ten sam blok w kilku miejscach (np. w trzech plikach) daje kilka par: grupujemy je po treści bloku.
$blocks = [];
foreach ($pairs as $key => $starts) {
    [$fileA, $fileB, $offset] = explode("\0", $key);
    sort($starts);
    $runStart = $previous = $starts[0];
    foreach ([...array_slice($starts, 1), null] as $start) {
        if ($start === $previous + 1) {
            $previous = $start;
            continue;
        }
        $length = $previous - $runStart + $minLines;
        $locations = [[$fileA, $runStart, $length], [$fileB, $runStart + (int) $offset, $length]];
        $text = implode("\n", array_column(array_slice($linesByFile[$fileA], $runStart, $length), 'text'));
        $runStart = $previous = $start ?? 0;
        $tokens = (int) preg_match_all('/\w+|[^\s\w]/u', $text);
        if ($tokens < $minTokens) {
            continue; // za krótki fragment, np. kilka typowych deklaracji CSS
        }
        $content = sha1($text);
        $blocks[$content]['length'] = $length;
        $blocks[$content]['tokens'] = $tokens;
        foreach ($locations as $location) {
            $blocks[$content]['locations'][$describe($location)] = $location;
        }
    }
}

$blocks = array_values(array_map(static function (array $block): array {
    ksort($block['locations'], SORT_NATURAL);
    $block['locations'] = array_values($block['locations']);

    return $block;
}, $blocks));
usort($blocks, static fn (array $a, array $b): int => [$b['length'], $describe($a['locations'][0])] <=> [$a['length'], $describe($b['locations'][0])]);

foreach ($blocks as $block) {
    printf("Powtórzony blok (%d znaczących linii, %d tokenów):\n", $block['length'], $block['tokens']);
    foreach ($block['locations'] as $location) {
        echo '  ', $describe($location), "\n";
    }
    [$file, $start] = $block['locations'][0];
    echo '    > ', $linesByFile[$file][$start]['text'], "\n\n";
}

$fileCount = count($linesByFile);
if ($blocks === []) {
    printf("Brak powtórzonych bloków (próg: %d znaczących linii i %d tokenów, sprawdzone pliki: %d).\n", $minLines, $minTokens, $fileCount);
    exit(0);
}

printf("Powtórzone bloki: %d (próg: %d znaczących linii i %d tokenów, sprawdzone pliki: %d).\n", count($blocks), $minLines, $minTokens, $fileCount);
exit(1);
