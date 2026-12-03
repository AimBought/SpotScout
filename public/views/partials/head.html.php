<?php

declare(strict_types=1);

/**
 * Wspólna zawartość <head> wszystkich widoków.
 *
 * Zmienne: $pageTitle (tytuł strony) oraz opcjonalnie $withMap (true na stronach z mapą Leaflet).
 * theme-init.js ustawia motyw przed pierwszym renderem, żeby nie było mignięcia jasnego tła.
 * Leaflet ładuje się synchronicznie, bo skrypty map uruchamiane w trakcie parsowania strony
 * (np. explore-map.js) potrzebują obiektu L od razu.
 */
?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <script src="/js/theme-init.js"></script>
    <link rel="stylesheet" href="/css/style.css?v=design-system-3">
<?php if (!empty($withMap)): ?>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<?php endif; ?>
    <script src="/js/theme.js" defer></script>
