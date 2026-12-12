<?php

declare(strict_types=1);

use App\Environment;

/**
 * Konfiguracja aplikacji. Plik zwraca tablicę, którą punkty wejścia (public/index.php,
 * bin/*.php) przekazują do konstruktorów klas. Klasy nie czytają konfiguracji same.
 *
 * Wartości pochodzą wyłącznie ze zmiennych środowiskowych (App\Environment). Lokalnie ustawia je Docker Compose
 * na podstawie pliku .env (wzór: .env.example), a na serwerze docker-compose.prod.yaml, gdzie hasła są plikami
 * /run/secrets/*. W kodzie nie ma wartości domyślnych, więc brak zmiennej kończy się czytelnym błędem,
 * a nie cichym użyciem hasła zapisanego w repozytorium.
 *
 * @return array{
 *     database: array{host: string, port: int, name: string, user: string, password: string},
 *     appUrl: string,
 *     mail: array{
 *         host: string,
 *         port: int,
 *         encryption: string,
 *         username: string,
 *         password: string,
 *         fromAddress: string,
 *         fromName: string,
 *     },
 *     loginThrottle: array{maxFailuresPerAccount: int, maxFailuresPerIp: int, windowSeconds: int},
 * }
 */

$env = new Environment(getenv(...));

return [
    'database' => [
        'host' => $env->required('POSTGRES_HOST'),
        'port' => $env->port('POSTGRES_INTERNAL_PORT'),
        'name' => $env->required('POSTGRES_DB'),
        'user' => $env->required('POSTGRES_USER'),
        'password' => $env->secret('POSTGRES_PASSWORD'),
    ],
    // Publiczny adres aplikacji: początek linków w e-mailach.
    'appUrl' => $env->required('APP_URL'),
    // Serwer pocztowy (lokalnie domyślnie Mailpit). Poprawność sprawdza SmtpSettings.
    'mail' => [
        'host' => $env->required('MAIL_HOST'),
        'port' => $env->port('MAIL_PORT'),
        'encryption' => $env->required('MAIL_ENCRYPTION'),
        'username' => $env->optional('MAIL_USERNAME'),
        'password' => $env->optionalSecret('MAIL_PASSWORD'),
        'fromAddress' => $env->required('MAIL_FROM_ADDRESS'),
        'fromName' => $env->required('MAIL_FROM_NAME'),
    ],
    // Limit nieudanych logowań (domyślne wartości w docker-compose.yaml: 5, 20 i 15 minut).
    'loginThrottle' => [
        'maxFailuresPerAccount' => $env->positiveInt('LOGIN_MAX_FAILURES_PER_ACCOUNT'),
        'maxFailuresPerIp' => $env->positiveInt('LOGIN_MAX_FAILURES_PER_IP'),
        'windowSeconds' => $env->positiveInt('LOGIN_FAILURE_WINDOW_MINUTES') * 60,
    ],
];
