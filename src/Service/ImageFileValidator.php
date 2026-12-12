<?php

declare(strict_types=1);

namespace App\Service;

use App\Exception\UserFacingException;
use App\I18n\Message;

/**
 * Sprawdza, czy przesłany plik jest dozwolonym zdjęciem: rozmiar, rozszerzenie, typ MIME i wymiary.
 *
 * Z żądania pochodzi tylko oryginalna nazwa, a z niej liczy się wyłącznie rozszerzenie z listy ALLOWED_TYPES.
 * Rozmiar, typ i wymiary są odczytywane z pliku, więc nagłówek Content-Type wysłany przez klienta nie ma znaczenia.
 */
final class ImageFileValidator
{
    /** Dozwolone rozszerzenia i typ MIME, który musi mieć treść pliku z danym rozszerzeniem. */
    public const ALLOWED_TYPES = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];
    public const MAX_FILE_SIZE_MB = 5;
    /** Jednolity obraz 30000 × 30000 px ma na dysku około 100 KB, a po rozpakowaniu ponad 3 GB (4 bajty na piksel). */
    public const MAX_MEGAPIXELS = 50;

    /**
     * @param string $path         Plik na dysku (przy uploadzie plik tymczasowy PHP)
     * @param string $originalName Nazwa podana przez klienta
     *
     * @return string Rozszerzenie z listy ALLOWED_TYPES, małymi literami
     *
     * @throws UserFacingException Gdy plik nie jest dozwolonym zdjęciem
     */
    public function validatedExtension(string $path, string $originalName): string
    {
        $this->requireValidSize((int) filesize($path));

        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        if (!isset(self::ALLOWED_TYPES[$extension]) || $mime !== self::ALLOWED_TYPES[$extension]) {
            throw new UserFacingException(new Message('validation.image_invalid'));
        }
        $this->requireValidDimensions($path);

        return $extension;
    }

    private function requireValidSize(int $size): void
    {
        if ($size === 0) {
            throw new UserFacingException(new Message('validation.image_empty'));
        }
        if ($size > self::MAX_FILE_SIZE_MB * 1024 * 1024) {
            throw new UserFacingException(
                new Message('validation.image_too_large', ['max' => self::MAX_FILE_SIZE_MB]),
            );
        }
    }

    private function requireValidDimensions(string $path): void
    {
        // getimagesize() zgłasza ostrzeżenie dla uszkodzonego obrazu. Wynik false obsługujemy niżej,
        // więc ostrzeżenie jest wyciszone, żeby celowo zepsute pliki nie zaśmiecały logów.
        [$width, $height] = @getimagesize($path) ?: [0, 0];
        if ($width < 1 || $height < 1) {
            throw new UserFacingException(new Message('validation.image_invalid'));
        }
        // Megapiksel liczony jak megabajt (1024 × 1024), bo aparaty 50 Mpx zapisują zdjęcia do 8192 × 6144 px.
        if ($width * $height > self::MAX_MEGAPIXELS * 1024 * 1024) {
            throw new UserFacingException(
                new Message('validation.image_dimensions', ['max' => self::MAX_MEGAPIXELS]),
            );
        }
    }
}
