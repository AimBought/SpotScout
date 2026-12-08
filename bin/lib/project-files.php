<?php

declare(strict_types=1);

/**
 * Lista plików projektu dla skryptów kontroli jakości w bin/ (check-duplicates, check-code-style).
 *
 * @param list<string> $paths      Katalogi i pojedyncze pliki względem katalogu projektu
 * @param list<string> $extensions Rozszerzenia plików szukanych w katalogach, małymi literami
 *
 * @return list<string> Posortowane ścieżki względne z separatorem /, także na Windows
 */
function projectFiles(string $root, array $paths, array $extensions): array
{
    $files = [];
    foreach ($paths as $path) {
        $absolute = $root . '/' . $path;
        if (is_file($absolute)) {
            $files[] = $path;
            continue;
        }
        if (!is_dir($absolute)) {
            continue;
        }
        $directory = new RecursiveDirectoryIterator($absolute, FilesystemIterator::SKIP_DOTS);
        foreach (new RecursiveIteratorIterator($directory) as $file) {
            if ($file->isFile() && in_array(strtolower($file->getExtension()), $extensions, true)) {
                $files[] = $path . '/' . str_replace('\\', '/', substr($file->getPathname(), strlen($absolute) + 1));
            }
        }
    }
    sort($files);

    return $files;
}
