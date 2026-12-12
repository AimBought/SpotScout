<?php

declare(strict_types=1);

/**
 * Zastępcze funkcje uploadu dla kodu z App\Service. PHP szuka funkcji najpierw w bieżącej przestrzeni nazw,
 * więc LocalImageStorage w teście wywołuje te wersje zamiast wbudowanych. Plik wczytuje UploadedFiles::install().
 */

namespace App\Service;

use App\Tests\Support\UploadedFiles;

function is_uploaded_file(string $filename): bool
{
    return UploadedFiles::contains($filename);
}

function move_uploaded_file(string $from, string $to): bool
{
    return UploadedFiles::move($from, $to);
}
