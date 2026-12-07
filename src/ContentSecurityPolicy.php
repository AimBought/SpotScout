<?php

declare(strict_types=1);

namespace App;

/**
 * Nagłówek Content-Security-Policy: lista źródeł, z których przeglądarka może wczytać skrypty,
 * style, obrazy i połączenia. Gdyby mimo kodowania wyjścia na stronę trafił wstrzyknięty skrypt
 * (XSS), przeglądarka go nie uruchomi.
 *
 * Jedyny skrypt wpisany w stronę (motyw w partials/head.html.php) ma atrybut nonce: losową wartość
 * nową przy każdym żądaniu. Atakujący jej nie zna, więc nie dopisze skryptu, który przejdzie kontrolę.
 * Nonce nie zależy od treści skryptu (w przeciwieństwie do skrótu SHA-256), więc działa niezależnie
 * od końców linii w pliku.
 */
final class ContentSecurityPolicy
{
    private function __construct(private readonly string $nonce)
    {
    }

    public static function withRandomNonce(): self
    {
        return new self(base64_encode(random_bytes(16)));
    }

    public function nonce(): string
    {
        return $this->nonce;
    }

    public function headerValue(): string
    {
        return implode('; ', [
            "default-src 'self'",
            // Skrypty: własne pliki, Leaflet z unpkg i skrypt motywu z nonce. Bez 'unsafe-inline' i eval.
            "script-src 'self' https://unpkg.com 'nonce-{$this->nonce}'",
            // 'unsafe-inline' dotyczy tu atrybutów style z adresem zdjęcia w zmiennej CSS (np. kafelki spotów).
            "style-src 'self' https://unpkg.com 'unsafe-inline'",
            // Kafelki mapy OpenStreetMap, ikony Leaflet z unpkg i podgląd wybranego awatara (blob:).
            "img-src 'self' data: blob: https://unpkg.com https://*.tile.openstreetmap.org",
            "font-src 'self'",
            // Fetch API tylko do tej samej witryny.
            "connect-src 'self'",
            "object-src 'none'",
            "base-uri 'self'",
            // Formularze wysyłają dane wyłącznie do tej aplikacji.
            "form-action 'self'",
            // Strony nie da się osadzić w ramce na innej witrynie (clickjacking).
            "frame-ancestors 'none'",
        ]);
    }
}
