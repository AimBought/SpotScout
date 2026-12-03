<?php

declare(strict_types=1);

namespace App\Service;

use RuntimeException;

/**
 * Przechowywanie zdjęć przesyłanych przez użytkowników.
 *
 * W bazie zapisywana jest wyłącznie ścieżka publiczna zwrócona przez implementację,
 * np. /uploads/spots/spot_<hex>.jpg.
 */
interface ImageStorageInterface
{
    /**
     * Zapisuje od 1 do 5 zdjęć spotu z pola formularza typu `name="field[]"`.
     *
     * @return array<int, string> Ścieżki publiczne zapisanych zdjęć
     *
     * @throws RuntimeException Gdy któryś plik jest nieprawidłowy (komunikat nadaje się do pokazania użytkownikowi)
     */
    public function storeSpotImages(mixed $files): array;

    /** @throws RuntimeException Gdy plik jest nieprawidłowy (komunikat nadaje się do pokazania użytkownikowi) */
    public function storeAvatar(mixed $file): string;

    /** Usuwa plik wskazany ścieżką publiczną. Ścieżki spoza katalogów uploadów są ignorowane. */
    public function delete(?string $publicPath): void;

    /** @param iterable<string|null> $publicPaths */
    public function deleteAll(iterable $publicPaths): void;
}
