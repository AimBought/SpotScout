<?php

declare(strict_types=1);

namespace App\Exception;

/** Konto z podanym adresem e-mail już istnieje. */
final class EmailAlreadyRegisteredException extends \DomainException
{
}
