<?php

declare(strict_types=1);

namespace App\Service;

use ErrorException;
use RuntimeException;

/**
 * Przechowywanie zdjęć na lokalnym dysku: weryfikacja, zapis i usuwanie.
 *
 * Pliki trafiają do katalogów public/uploads/spots i public/uploads/avatars,
 * a do bazy zapisywana jest wyłącznie ścieżka publiczna, np. /uploads/spots/spot_<hex>.jpg.
 */
final class ImageUploadService implements ImageStorageInterface
{
    private const MAX_FILE_SIZE = 5 * 1024 * 1024;
    private const MAX_SPOT_IMAGES = 5;
    private const ALLOWED_TYPES = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];
    private const SPOT_DIRECTORY = 'spots';
    private const AVATAR_DIRECTORY = 'avatars';

    /** @param string $publicDirectory Bezwzględna ścieżka do katalogu public/ */
    public function __construct(private string $publicDirectory)
    {
    }

    /**
     * Zapisuje od 1 do 5 zdjęć spotu z pola formularza typu `name="field[]"`.
     *
     * @return array<int, string> Ścieżki publiczne zapisanych zdjęć
     *
     * @throws RuntimeException Gdy którykolwiek plik jest nieprawidłowy. Pliki zapisane
     *                          wcześniej w tym samym żądaniu są wtedy usuwane.
     */
    public function storeSpotImages(mixed $files): array
    {
        if (!is_array($files) || !isset($files['name'], $files['tmp_name'], $files['error'], $files['size']) || !is_array($files['name'])) {
            throw new RuntimeException('Dodaj co najmniej jedno zdjęcie.');
        }
        $count = count($files['name']);
        if ($count < 1 || $count > self::MAX_SPOT_IMAGES) {
            throw new RuntimeException('Możesz dodać od 1 do 5 zdjęć.');
        }

        $paths = [];
        try {
            for ($index = 0; $index < $count; $index++) {
                $paths[] = $this->store([
                    'name' => $files['name'][$index] ?? '',
                    'tmp_name' => $files['tmp_name'][$index] ?? '',
                    'error' => $files['error'][$index] ?? UPLOAD_ERR_NO_FILE,
                    'size' => $files['size'][$index] ?? 0,
                ], self::SPOT_DIRECTORY, 'spot_');
            }
        } catch (RuntimeException $exception) {
            $this->deleteAll($paths);
            throw $exception;
        }

        return $paths;
    }

    /** @throws RuntimeException Gdy plik jest nieprawidłowy lub nie udało się go zapisać */
    public function storeAvatar(mixed $file): string
    {
        return $this->store($file, self::AVATAR_DIRECTORY, 'avatar_');
    }

    /** Usuwa plik wskazany ścieżką publiczną. Ścieżki spoza katalogów uploadów są ignorowane. */
    public function delete(?string $publicPath): void
    {
        if ($publicPath === null) {
            return;
        }

        foreach ([self::SPOT_DIRECTORY, self::AVATAR_DIRECTORY] as $directory) {
            $prefix = '/uploads/' . $directory . '/';
            if (!str_starts_with($publicPath, $prefix)) {
                continue;
            }

            $filename = substr($publicPath, strlen($prefix));
            // Dopuszczamy wyłącznie samą nazwę pliku, co blokuje ścieżki wychodzące poza katalog uploadów.
            if ($filename !== '' && basename($filename) === $filename && is_file($this->publicDirectory . $publicPath)) {
                try {
                    unlink($this->publicDirectory . $publicPath);
                } catch (ErrorException $exception) {
                    // Rekord w bazie jest już usunięty, więc plik, którego nie da się skasować (np. brak
                    // uprawnień), nie przerywa żądania. Wpis w logu pozwala go później usunąć ręcznie.
                    error_log('[SpotScout] Nie udało się usunąć pliku ' . $publicPath . ': ' . $exception->getMessage());
                }
            }

            return;
        }
    }

    /** @param iterable<string|null> $publicPaths */
    public function deleteAll(iterable $publicPaths): void
    {
        foreach ($publicPaths as $publicPath) {
            $this->delete($publicPath);
        }
    }

    /** Sprawdza rozmiar, rozszerzenie, rzeczywisty typ MIME i treść obrazu, a potem zapisuje plik pod losową nazwą. */
    private function store(mixed $file, string $directory, string $filenamePrefix): string
    {
        if (!is_array($file) || !isset($file['error'], $file['tmp_name'], $file['size'], $file['name']) || !is_int($file['error'])) {
            throw new RuntimeException('Dodaj zdjęcie w formacie JPEG lub PNG.');
        }
        if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file((string) $file['tmp_name'])) {
            throw new RuntimeException('Przesyłanie zdjęcia nie powiodło się.');
        }
        if ((int) $file['size'] < 1 || (int) $file['size'] > self::MAX_FILE_SIZE) {
            throw new RuntimeException('Zdjęcie musi mieć maksymalnie 5 MB.');
        }

        $extension = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file((string) $file['tmp_name']);
        // getimagesize() zgłasza ostrzeżenie dla uszkodzonego obrazu. Wynik false obsługujemy niżej,
        // więc ostrzeżenie jest wyciszone, żeby celowo zepsute pliki nie zaśmiecały logów.
        if (!isset(self::ALLOWED_TYPES[$extension]) || $mime !== self::ALLOWED_TYPES[$extension] || @getimagesize((string) $file['tmp_name']) === false) {
            throw new RuntimeException('Dozwolone są wyłącznie prawidłowe pliki JPEG i PNG.');
        }

        $absoluteDirectory = $this->publicDirectory . '/uploads/' . $directory;
        $filename = $filenamePrefix . bin2hex(random_bytes(16)) . '.' . $extension;
        try {
            if (!is_dir($absoluteDirectory) && !mkdir($absoluteDirectory, 0755, true) && !is_dir($absoluteDirectory)) {
                throw new RuntimeException('Nie można przygotować katalogu na zdjęcia.');
            }
            if (!move_uploaded_file((string) $file['tmp_name'], $absoluteDirectory . '/' . $filename)) {
                throw new RuntimeException('Nie udało się zapisać zdjęcia.');
            }
        } catch (ErrorException $exception) {
            // mkdir() i move_uploaded_file() zgłaszają ostrzeżenie np. przy braku uprawnień do katalogu.
            // Szczegóły trafiają do logu, a użytkownik dostaje komunikat w formularzu zamiast strony 500.
            error_log('[SpotScout] Zapis zdjęcia nie powiódł się: ' . $exception->getMessage());
            throw new RuntimeException('Nie udało się zapisać zdjęcia. Spróbuj ponownie.', 0, $exception);
        }

        return '/uploads/' . $directory . '/' . $filename;
    }
}
