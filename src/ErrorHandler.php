<?php

declare(strict_types=1);

namespace App;

use ErrorException;
use Throwable;

/**
 * Obsługa błędów PHP wspólna dla aplikacji WWW (public/index.php) i skryptów CLI (bin/).
 *
 * - Ostrzeżenia, notatki i komunikaty o przestarzałych funkcjach są zamieniane na ErrorException,
 *   więc nie mogą przejść niezauważone: przerywają żądanie i trafiają do logu.
 * - Nieprzechwycony wyjątek jest zapisywany w logu i kończy się stroną błędu 500.
 * - Błąd krytyczny (np. brak pamięci) też kończy się stroną 500; PHP sam zapisuje go w logu.
 */
final class ErrorHandler
{
    /** Błędy, po których skrypt kończy działanie bez wyjątku, więc obsługuje je dopiero funkcja zamykająca. */
    private const FATAL_ERRORS = E_ERROR | E_PARSE | E_CORE_ERROR | E_COMPILE_ERROR;

    /** @param callable(): void $renderServerError Wysyła odpowiedź z błędem 500 */
    public static function register(callable $renderServerError): void
    {
        self::convertErrorsToExceptions();

        set_exception_handler(static function (Throwable $exception) use ($renderServerError): void {
            error_log(self::describe($exception));
            $renderServerError();
        });

        register_shutdown_function(static function () use ($renderServerError): void {
            $error = error_get_last();
            if ($error !== null && ($error['type'] & self::FATAL_ERRORS) !== 0) {
                $renderServerError();
            }
        });
    }

    /** Ostrzeżenia i notatki PHP rzucają ErrorException. Operator @ nadal je wycisza. */
    public static function convertErrorsToExceptions(): void
    {
        set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
            // Poziom wyłączony operatorem @ albo ustawieniem error_reporting: zostaje domyślne zachowanie PHP.
            if ((error_reporting() & $severity) === 0) {
                return false;
            }

            throw new ErrorException($message, 0, $severity, $file, $line);
        });
    }

    /** Jednolity opis wyjątku do logu: klasa, komunikat i miejsce wystąpienia. */
    public static function describe(Throwable $exception): string
    {
        return sprintf(
            '[SpotScout] Uncaught %s: %s in %s:%d',
            $exception::class,
            $exception->getMessage(),
            $exception->getFile(),
            $exception->getLine(),
        );
    }
}
