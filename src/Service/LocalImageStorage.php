<?php

declare(strict_types=1);

namespace App\Service;

use App\Exception\UserFacingException;
use App\I18n\Message;
use App\Model\StoredFile;
use ErrorException;

/**
 * Przechowywanie zdjęć na lokalnym dysku: weryfikacja, zapis i usuwanie.
 *
 * Pliki trafiają do katalogów public/uploads/spots i public/uploads/avatars,
 * a do bazy zapisywana jest wyłącznie ścieżka publiczna, np. /uploads/spots/spot_<hex>.jpg.
 * Błędy zgłasza jako UserFacingException z kluczem komunikatu, który kontroler pokazuje w formularzu.
 */
final class LocalImageStorage implements ImageStorageInterface
{
    private const MAX_FILE_SIZE = 5 * 1024 * 1024;
    private const MAX_SPOT_IMAGES = 5;
    private const ALLOWED_TYPES = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];
    private const SPOT_DIRECTORY = 'spots';
    private const AVATAR_DIRECTORY = 'avatars';
    /** Prefiks nazwy pliku w każdym katalogu uploadów; po nim store() dopisuje 32 znaki szesnastkowe. */
    private const FILENAME_PREFIXES = [self::SPOT_DIRECTORY => 'spot_', self::AVATAR_DIRECTORY => 'avatar_'];
    /**
     * Identyfikator w nazwie pliku zapisanego przez aplikację: 32 znaki szesnastkowe z random_bytes() albo
     * format uniqid($prefix, true), np. 6af1b5fb4ee4e5.14720217, którego aplikacja używała do 3 grudnia 2026.
     */
    private const STORED_ID_PATTERN = '([0-9a-f]{32}|[0-9a-f]{13}[0-9]\.[0-9]{8})';
    /** Pola wpisu z $_FILES, bez których przesłanego pliku nie da się sprawdzić. */
    private const UPLOAD_FIELDS = ['name', 'tmp_name', 'error', 'size'];

    /** @param string $publicDirectory Bezwzględna ścieżka do katalogu public/ */
    public function __construct(private string $publicDirectory)
    {
    }

    /**
     * Zapisuje od 1 do 5 zdjęć spotu z pola formularza typu `name="field[]"`.
     *
     * @return array<int, string> Ścieżki publiczne zapisanych zdjęć
     *
     * @throws UserFacingException Gdy którykolwiek plik jest nieprawidłowy. Pliki zapisane
     *                             wcześniej w tym samym żądaniu są wtedy usuwane.
     */
    public function storeSpotImages(mixed $files): array
    {
        if (!self::hasUploadFields($files) || !is_array($files['name'])) {
            throw new UserFacingException(new Message('validation.image_required'));
        }
        $count = count($files['name']);
        if ($count < 1 || $count > self::MAX_SPOT_IMAGES) {
            throw new UserFacingException(new Message('validation.image_count', ['max' => self::MAX_SPOT_IMAGES]));
        }

        $paths = [];
        try {
            for ($index = 0; $index < $count; $index++) {
                $paths[] = $this->store([
                    'name' => $files['name'][$index] ?? '',
                    'tmp_name' => $files['tmp_name'][$index] ?? '',
                    'error' => $files['error'][$index] ?? UPLOAD_ERR_NO_FILE,
                    'size' => $files['size'][$index] ?? 0,
                ], self::SPOT_DIRECTORY, self::FILENAME_PREFIXES[self::SPOT_DIRECTORY]);
            }
        } catch (UserFacingException $exception) {
            $this->deleteAll($paths);
            throw $exception;
        }

        return $paths;
    }

    /** @throws UserFacingException Gdy plik jest nieprawidłowy lub nie udało się go zapisać */
    public function storeAvatar(mixed $file): string
    {
        return $this->store($file, self::AVATAR_DIRECTORY, self::FILENAME_PREFIXES[self::AVATAR_DIRECTORY]);
    }

    /**
     * Usuwa plik wskazany ścieżką publiczną. Ścieżki spoza katalogów uploadów są ignorowane.
     *
     * @return bool True, gdy pliku już nie ma (usunięty teraz albo wcześniej); false dla ścieżki
     *              spoza katalogów uploadów i dla pliku, którego nie udało się usunąć
     */
    public function delete(?string $publicPath): bool
    {
        foreach (array_keys(self::FILENAME_PREFIXES) as $directory) {
            $prefix = '/uploads/' . $directory . '/';
            if ($publicPath === null || !str_starts_with($publicPath, $prefix)) {
                continue;
            }

            $filename = substr($publicPath, strlen($prefix));
            // Dopuszczamy wyłącznie samą nazwę pliku, co blokuje ścieżki wychodzące poza katalog uploadów.
            if ($filename === '' || basename($filename) !== $filename) {
                return false;
            }

            return $this->deleteFile($publicPath);
        }

        return false;
    }

    /** @param iterable<string|null> $publicPaths */
    public function deleteAll(iterable $publicPaths): void
    {
        foreach ($publicPaths as $publicPath) {
            $this->delete($publicPath);
        }
    }

    /**
     * Pliki zapisane przez aplikację w katalogach uploadów, rozpoznawane po nazwie nadawanej przy zapisie
     * (STORED_ID_PATTERN). Inne pliki (np. dodane ręcznie), podkatalogi i dowiązania symboliczne są pomijane.
     *
     * @return list<StoredFile> Posortowane według ścieżki
     */
    public function storedFiles(): array
    {
        $files = [];
        $extensions = implode('|', array_keys(self::ALLOWED_TYPES));
        foreach (self::FILENAME_PREFIXES as $directory => $filenamePrefix) {
            $absoluteDirectory = $this->publicDirectory . '/uploads/' . $directory;
            if (!is_dir($absoluteDirectory)) {
                continue;
            }
            $pattern = '/^' . $filenamePrefix . self::STORED_ID_PATTERN . '\.(' . $extensions . ')$/';
            foreach (new \DirectoryIterator($absoluteDirectory) as $entry) {
                $filename = $entry->getFilename();
                if ($entry->isFile() && !$entry->isLink() && preg_match($pattern, $filename) === 1) {
                    $files[] = new StoredFile('/uploads/' . $directory . '/' . $filename, $entry->getMTime());
                }
            }
        }
        usort($files, static fn (StoredFile $a, StoredFile $b): int => strcmp($a->publicPath, $b->publicPath));

        return $files;
    }

    /** Usuwa plik o sprawdzonej ścieżce publicznej z katalogu uploadów. */
    private function deleteFile(string $publicPath): bool
    {
        $absolutePath = $this->publicDirectory . $publicPath;
        if (!is_file($absolutePath)) {
            // Brak pliku to oczekiwany wynik, np. przy ponownym czyszczeniu. Katalog o tej nazwie nim nie jest.
            return !file_exists($absolutePath);
        }

        try {
            return unlink($absolutePath);
        } catch (ErrorException $exception) {
            // Plik, którego nie da się skasować (np. brak uprawnień), nie przerywa żądania ani czyszczenia.
            // Wpis w logu pozwala go później usunąć ręcznie.
            error_log('[SpotScout] Nie udało się usunąć pliku ' . $publicPath . ': ' . $exception->getMessage());

            return false;
        }
    }

    /** Sprawdza przesłany plik i zapisuje go pod losową nazwą. Zwraca publiczną ścieżkę pliku. */
    private function store(mixed $file, string $directory, string $filenamePrefix): string
    {
        $extension = $this->validatedImageExtension($file);
        $filename = $filenamePrefix . bin2hex(random_bytes(16)) . '.' . $extension;
        $this->moveUploadedFile((string) $file['tmp_name'], $directory, $filename);

        return '/uploads/' . $directory . '/' . $filename;
    }

    /**
     * Sprawdza rozmiar, rozszerzenie, rzeczywisty typ MIME i treść obrazu.
     *
     * @return string Rozszerzenie pliku: jpg, jpeg albo png
     * @throws UserFacingException Gdy plik nie jest prawidłowym zdjęciem
     */
    private function validatedImageExtension(mixed $file): string
    {
        if (!self::hasUploadFields($file) || !is_int($file['error'])) {
            throw new UserFacingException(new Message('validation.image_format'));
        }
        if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file((string) $file['tmp_name'])) {
            throw new UserFacingException(new Message('validation.image_upload_failed'));
        }
        if ((int) $file['size'] < 1 || (int) $file['size'] > self::MAX_FILE_SIZE) {
            throw new UserFacingException(
                new Message('validation.image_too_large', ['max' => intdiv(self::MAX_FILE_SIZE, 1024 * 1024)]),
            );
        }

        $extension = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file((string) $file['tmp_name']);
        // getimagesize() zgłasza ostrzeżenie dla uszkodzonego obrazu. Wynik false obsługujemy niżej,
        // więc ostrzeżenie jest wyciszone, żeby celowo zepsute pliki nie zaśmiecały logów.
        $isImage = @getimagesize((string) $file['tmp_name']) !== false;
        if (!isset(self::ALLOWED_TYPES[$extension]) || $mime !== self::ALLOWED_TYPES[$extension] || !$isImage) {
            throw new UserFacingException(new Message('validation.image_invalid'));
        }

        return $extension;
    }

    /** @throws UserFacingException Gdy katalogu nie da się utworzyć albo pliku przenieść */
    private function moveUploadedFile(string $temporaryPath, string $directory, string $filename): void
    {
        $absoluteDirectory = $this->publicDirectory . '/uploads/' . $directory;
        try {
            if (!is_dir($absoluteDirectory) && !mkdir($absoluteDirectory, 0755, true) && !is_dir($absoluteDirectory)) {
                throw new UserFacingException(new Message('error.image_directory'));
            }
            if (!move_uploaded_file($temporaryPath, $absoluteDirectory . '/' . $filename)) {
                throw new UserFacingException(new Message('error.image_save_failed'));
            }
        } catch (ErrorException $exception) {
            // mkdir() i move_uploaded_file() zgłaszają ostrzeżenie np. przy braku uprawnień do katalogu.
            // Szczegóły trafiają do logu, a użytkownik dostaje komunikat w formularzu zamiast strony 500.
            error_log('[SpotScout] Zapis zdjęcia nie powiódł się: ' . $exception->getMessage());
            throw new UserFacingException(new Message('error.image_save_retry'), $exception);
        }
    }

    private static function hasUploadFields(mixed $upload): bool
    {
        if (!is_array($upload)) {
            return false;
        }
        foreach (self::UPLOAD_FIELDS as $field) {
            if (!isset($upload[$field])) {
                return false;
            }
        }

        return true;
    }
}
