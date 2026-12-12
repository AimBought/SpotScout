<?php

declare(strict_types=1);

namespace App\Service;

use App\Exception\UserFacingException;
use App\Model\StoredFile;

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
     * @throws UserFacingException Gdy któryś plik jest nieprawidłowy (komunikat dla użytkownika jako klucz tłumaczenia)
     */
    public function storeSpotImages(mixed $files): array;

    /** @throws UserFacingException Gdy plik jest nieprawidłowy (komunikat dla użytkownika jako klucz tłumaczenia) */
    public function storeAvatar(mixed $file): string;

    /**
     * Usuwa plik wskazany ścieżką publiczną. Ścieżki spoza katalogów uploadów są ignorowane.
     *
     * @return bool True, gdy pliku już nie ma (usunięty teraz albo wcześniej); false dla ścieżki
     *              spoza katalogów uploadów i dla pliku, którego nie udało się usunąć
     */
    public function delete(?string $publicPath): bool;

    /** @param iterable<string|null> $publicPaths */
    public function deleteAll(iterable $publicPaths): void;

    /**
     * Pliki zapisane przez aplikację w katalogach uploadów, rozpoznawane po nazwie nadawanej przy zapisie
     * (także w formacie używanym przez starsze wersje). Inne pliki (np. dodane ręcznie), podkatalogi
     * i dowiązania symboliczne są pomijane.
     *
     * @return list<StoredFile> Posortowane według ścieżki
     */
    public function storedFiles(): array;
}
