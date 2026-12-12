<?php

declare(strict_types=1);

namespace App\Tests\Support;

/**
 * Pliki udające przesłane przez formularz. PHP uznaje za takie tylko pliki z żądania HTTP, więc w teście
 * is_uploaded_file() i move_uploaded_file() zastępują funkcje z upload-functions.php, które pytają tę klasę.
 */
final class UploadedFiles
{
    /** @var list<string> */
    private static array $paths = [];
    private static bool $moveSucceeds = true;

    /** Wczytuje zastępcze funkcje. Trzeba to zrobić przed pierwszym użyciem testowanej klasy. */
    public static function install(): void
    {
        require_once __DIR__ . '/upload-functions.php';
    }

    /** Tworzy plik tymczasowy z podaną treścią i oznacza go jako przesłany. */
    public static function create(string $contents): string
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'spotscout-upload-');
        file_put_contents($path, $contents);
        self::$paths[] = $path;

        return $path;
    }

    /** Od tej chwili PHP nie potrafi przenieść pliku, np. z braku miejsca na dysku. */
    public static function failOnMove(): void
    {
        self::$moveSucceeds = false;
    }

    public static function contains(string $path): bool
    {
        return in_array($path, self::$paths, true);
    }

    public static function move(string $from, string $to): bool
    {
        return self::$moveSucceeds && self::contains($from) && rename($from, $to);
    }

    /** Usuwa pliki, których test nie przeniósł, i przywraca stan początkowy. */
    public static function reset(): void
    {
        array_map('unlink', array_filter(self::$paths, 'is_file'));
        self::$paths = [];
        self::$moveSucceeds = true;
    }
}
