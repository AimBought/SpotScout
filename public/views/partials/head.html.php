<?php

declare(strict_types=1);

/**
 * Wspólna zawartość <head> wszystkich widoków.
 *
 * Zmienne: $pageTitle (tytuł strony) oraz opcjonalnie $withMap (true na stronach z mapą Leaflet).
 * theme-init.js to jedyny skrypt synchroniczny: ustawia motyw przed pierwszym renderem, żeby nie było
 * mignięcia jasnego tła. Pozostałe skrypty to moduły ES (type="module"), które przeglądarka uruchamia
 * po wczytaniu dokumentu, w kolejności z kodu strony. Leaflet ma defer, więc nie blokuje wyświetlania,
 * a i tak wykonuje się przed modułami, które korzystają z obiektu L.
 */
?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <script src="/js/theme-init.js"></script>
    <link rel="preload" href="/fonts/inter/inter-latin.woff2" as="font" type="font/woff2" crossorigin>
    <?php // Kolejność arkuszy: tokeny, podstawy, układ, komponenty, style widoków (każdy kolejny może korzystać z poprzednich). ?>
    <link rel="stylesheet" href="/css/tokens.css">
    <link rel="stylesheet" href="/css/base.css">
    <link rel="stylesheet" href="/css/layout.css">
    <link rel="stylesheet" href="/css/components.css">
    <link rel="stylesheet" href="/css/pages.css">
<?php if (!empty($withMap)): ?>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" defer></script>
<?php endif; ?>
    <script type="module" src="/js/theme.js"></script>
