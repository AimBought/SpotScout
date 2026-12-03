<?php

declare(strict_types=1);

namespace App\Exception;

/** Konto o tej nazwie (bez względu na wielkość liter) już istnieje. */
final class UsernameTakenException extends \DomainException
{
}
