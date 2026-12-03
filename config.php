<?php

declare(strict_types=1);

/**
 * Konfiguracja aplikacji. Plik zwraca tablicę, którą punkty wejścia (public/index.php,
 * bin/*.php) przekazują do konstruktorów klas. Klasy nie czytają konfiguracji same.
 *
 * Dane połączenia z bazą pochodzą wyłącznie ze zmiennych środowiskowych. Docker Compose
 * ustawia je na podstawie pliku .env (wzór: .env.example). W kodzie nie ma wartości
 * domyślnych, więc brak zmiennej kończy się czytelnym błędem, a nie cichym użyciem
 * hasła zapisanego w repozytorium.
 *
 * @return array{
 *     database: array{host: string, port: int, name: string, user: string, password: string},
 *     mail: array{host: string, port: int, from: string, fromName: string},
 * }
 */

$requireEnv = static function (string $name): string {
    $value = getenv($name);
    if (!is_string($value) || $value === '') {
        throw new RuntimeException(sprintf(
            'Brak zmiennej środowiskowej %s. Uruchom aplikację przez docker compose albo uzupełnij plik .env.',
            $name,
        ));
    }

    return $value;
};

$port = $requireEnv('POSTGRES_INTERNAL_PORT');
if (!ctype_digit($port) || (int) $port < 1 || (int) $port > 65535) {
    throw new RuntimeException('Zmienna środowiskowa POSTGRES_INTERNAL_PORT musi być numerem portu (1-65535).');
}

return [
    'database' => [
        'host' => $requireEnv('POSTGRES_HOST'),
        'port' => (int) $port,
        'name' => $requireEnv('POSTGRES_DB'),
        'user' => $requireEnv('POSTGRES_USER'),
        'password' => $requireEnv('POSTGRES_PASSWORD'),
    ],
    'mail' => [
        'host' => 'mailpit',
        'port' => 1025,
        'from' => 'noreply@spotscout.local',
        'fromName' => 'SpotScout',
    ],
];
