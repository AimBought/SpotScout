<?php

declare(strict_types=1);

namespace App\Model;

/** Plik zapisany przez aplikację w katalogu uploadów. */
final readonly class StoredFile
{
    public function __construct(
        /** Ścieżka publiczna, taka jak w bazie, np. /uploads/spots/spot_<hex>.jpg. */
        public string $publicPath,
        /** Czas ostatniej modyfikacji pliku (znacznik czasu Unix). */
        public int $modifiedAt,
    ) {
    }
}
