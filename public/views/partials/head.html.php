<?php

declare(strict_types=1);

/**
 * Wspólna zawartość <head> wszystkich widoków.
 *
 * Zmienne: $pageTitle (tytuł strony), $cspNonce (nonce z nagłówka Content-Security-Policy)
 * oraz opcjonalnie $withMap (true na stronach z mapą Leaflet).
 *
 * Krótki skrypt poniżej to jedyny skrypt synchroniczny. Stoi przed arkuszami stylów i ustawia
 * data-theme na <html>, zanim przeglądarka cokolwiek wyświetli, więc strona od pierwszej klatki ma
 * właściwy motyw (bez mignięcia jasnego tła, FOUC). Jest wpisany w <head>, a nie ładowany z pliku,
 * bo plik oznaczałby dodatkowe żądanie przed pierwszym wyświetleniem. Przełącznik obsługuje theme.js.
 * Content-Security-Policy dopuszcza go tylko dzięki atrybutowi nonce, nowemu przy każdym żądaniu.
 *
 * Pozostałe skrypty to moduły ES (type="module"), które przeglądarka uruchamia po wczytaniu dokumentu,
 * w kolejności z kodu strony. Leaflet ma defer, więc nie blokuje wyświetlania, a i tak wykonuje się
 * przed modułami, które korzystają z obiektu L.
 */
?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <script<?php if (isset($cspNonce)): ?> nonce="<?= htmlspecialchars($cspNonce, ENT_QUOTES, 'UTF-8') ?>"<?php endif; ?>>
        (() => {
            let theme = null;
            try {
                theme = localStorage.getItem('theme');
            } catch {
                // localStorage bywa niedostępny (np. zablokowane dane witryn): decyduje system.
            }
            if (theme !== 'dark' && theme !== 'light') {
                theme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            }
            document.documentElement.setAttribute('data-theme', theme);
        })();
    </script>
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
