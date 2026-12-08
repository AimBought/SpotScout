<?php

declare(strict_types=1);

/**
 * Mała mapa z pinezką spotu w kolejce moderacji (oczekujące spoty i zdjęcia).
 * Mapę tworzy admin-moderation.js z atrybutów data-*.
 *
 * Zmienne: $spot (App\Model\Spot) i $miniMapId (identyfikator kontenera mapy, unikalny na stronie).
 */

use App\View\Lang;

?>
<?php if ($spot->getLatitude() !== null && $spot->getLongitude() !== null): ?>
    <div
        role="region"
        id="<?= htmlspecialchars($miniMapId, ENT_QUOTES, 'UTF-8') ?>"
        class="pending-spot-map"
        data-latitude="<?= htmlspecialchars((string) $spot->getLatitude(), ENT_QUOTES, 'UTF-8') ?>"
        data-longitude="<?= htmlspecialchars((string) $spot->getLongitude(), ENT_QUOTES, 'UTF-8') ?>"
        data-title="<?= htmlspecialchars($spot->getTitle(), ENT_QUOTES, 'UTF-8') ?>"
        aria-label="<?= Lang::text('spot.details.location_map_label') ?>"
    ></div>
<?php else: ?>
    <p class="text-muted"><?= Lang::text('moderation.no_location') ?></p>
<?php endif; ?>
