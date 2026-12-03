<?php

declare(strict_types=1);

/**
 * Konfiguracja aplikacji. Plik zwraca tablicę, którą punkty wejścia (public/index.php,
 * bin/*.php) przekazują do konstruktorów klas. Klasy nie czytają konfiguracji same.
 *
 * Dane bazy pochodzą ze zmiennych środowiskowych ustawianych przez Docker Compose.
 *
 * @return array{
 *     database: array{host: string, port: int, name: string, user: string, password: string},
 *     mail: array{host: string, port: int, from: string, fromName: string},
 * }
 */
return [
    'database' => [
        'host' => getenv('POSTGRES_HOST') ?: 'db',
        'port' => (int) (getenv('POSTGRES_INTERNAL_PORT') ?: 5432),
        'name' => getenv('POSTGRES_DB') ?: 'wdpai_db',
        'user' => getenv('POSTGRES_USER') ?: 'wdpai_user',
        'password' => getenv('POSTGRES_PASSWORD') ?: 'wdpai_password',
    ],
    'mail' => [
        'host' => 'mailpit',
        'port' => 1025,
        'from' => 'noreply@spotscout.local',
        'fromName' => 'SpotScout',
    ],
];
