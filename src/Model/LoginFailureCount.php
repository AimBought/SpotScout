<?php

declare(strict_types=1);

namespace App\Model;

/** Liczba nieudanych prób logowania w oknie czasowym i wiek najstarszej z nich. */
final readonly class LoginFailureCount
{
    public function __construct(
        public int $count,
        /** Sekundy od najstarszej próby w oknie; null, gdy prób nie było. */
        public ?int $oldestAgeSeconds,
    ) {
    }
}
