<?php

declare(strict_types=1);

namespace App;

use RuntimeException;

/**
 * Odczyt konfiguracji ze zmiennych środowiskowych. Nie ma tu wartości domyślnych: brak wymaganej zmiennej
 * zatrzymuje aplikację z jej nazwą w logu, zamiast po cichu użyć wartości zapisanej w kodzie.
 *
 * Hasło może pochodzić wprost ze zmiennej (POSTGRES_PASSWORD) albo z pliku wskazanego przez zmienną z końcówką
 * _FILE (POSTGRES_PASSWORD_FILE). W ten sposób sekrety przekazują Docker Secrets i menedżery sekretów,
 * a tę samą zasadę stosuje obraz PostgreSQL. Komunikaty błędów zawierają nazwę zmiennej, nigdy jej wartość.
 */
final readonly class Environment
{
    private const FILE_SUFFIX = '_FILE';

    /** @param \Closure(string): (string|false) $read Odczyt jednej zmiennej, w aplikacji getenv(...) */
    public function __construct(private \Closure $read)
    {
    }

    /** @throws RuntimeException Gdy zmiennej nie ma albo jest pusta */
    public function required(string $name): string
    {
        $value = $this->optional($name);
        if ($value === '') {
            throw new RuntimeException(sprintf(
                'Brak zmiennej środowiskowej %s. Ustaw ją w pliku .env (wzór: .env.example) albo w środowisku serwera.',
                $name,
            ));
        }

        return $value;
    }

    /** Zmienna, która może być pusta albo nieustawiona; wtedy wynikiem jest pusty tekst. */
    public function optional(string $name): string
    {
        return (string) ($this->read)($name);
    }

    /** @throws RuntimeException Gdy wartość nie jest dodatnią liczbą całkowitą */
    public function positiveInt(string $name): int
    {
        return $this->intUpTo(PHP_INT_MAX, $name)
            ?? throw new RuntimeException(sprintf('Zmienna %s musi być dodatnią liczbą całkowitą.', $name));
    }

    /** @throws RuntimeException Gdy wartość nie jest numerem portu */
    public function port(string $name): int
    {
        return $this->intUpTo(65535, $name)
            ?? throw new RuntimeException(sprintf('Zmienna %s musi być numerem portu (1-65535).', $name));
    }

    /** @throws RuntimeException Gdy hasła nie ma ani w zmiennej, ani w pliku */
    public function secret(string $name): string
    {
        $value = $this->optionalSecret($name);
        if ($value === '') {
            throw new RuntimeException(sprintf('Brak hasła: ustaw %1$s albo %1$s%2$s.', $name, self::FILE_SUFFIX));
        }

        return $value;
    }

    /**
     * Hasło ze zmiennej $name albo z pliku wskazanego przez {$name}_FILE; pusty tekst, gdy nie ustawiono żadnej.
     *
     * @throws RuntimeException Gdy ustawiono obie zmienne albo pliku nie da się odczytać lub jest pusty
     */
    public function optionalSecret(string $name): string
    {
        $value = $this->optional($name);
        $path = $this->optional($name . self::FILE_SUFFIX);
        if ($path === '') {
            return $value;
        }
        if ($value !== '') {
            throw new RuntimeException(sprintf(
                'Ustawiono jednocześnie %1$s i %1$s%2$s. Zostaw jedną z nich.',
                $name,
                self::FILE_SUFFIX,
            ));
        }

        return $this->readSecretFile($name . self::FILE_SUFFIX, $path);
    }

    private function readSecretFile(string $name, string $path): string
    {
        $contents = is_file($path) && is_readable($path) ? file_get_contents($path) : false;
        if ($contents === false) {
            throw new RuntimeException(sprintf('Nie można odczytać pliku z hasłem wskazanego przez %s.', $name));
        }
        // Edytory i `echo` dopisują koniec linii. Obraz PostgreSQL też go pomija, więc hasła są zgodne.
        $secret = rtrim($contents, "\n");
        if ($secret === '') {
            throw new RuntimeException(sprintf('Plik z hasłem wskazany przez %s jest pusty.', $name));
        }

        return $secret;
    }

    /** Liczba całkowita od 1 do $max albo null, gdy wartość zmiennej nią nie jest. */
    private function intUpTo(int $max, string $name): ?int
    {
        return filter_var($this->required($name), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => $max],
            'flags' => FILTER_NULL_ON_FAILURE,
        ]);
    }
}
