<?php

declare(strict_types=1);

use App\Model\Spot;
use App\View\Icon;

$withMap = true;
require __DIR__ . '/partials/document-start.html.php';
?>
<main id="main-content" class="page explore-layout">
    <section class="feed-column" aria-labelledby="explore-heading">
        <header class="feed-header">
            <div><h1 id="explore-heading">Explore locations</h1><p class="text-muted">Odkrywaj miejsca polecane przez społeczność.</p></div>
        </header>
        <section class="radar-card" aria-labelledby="map-heading">
            <div class="radar-top"><div><span class="radar-status">● MAPA SPOTÓW</span><h2 class="radar-title" id="map-heading">Znajdź lokalizację</h2></div></div>
            <div id="explore-map" role="region" aria-label="Mapa spotów"></div>
        </section>
        <section class="spots-grid" aria-label="Lista spotów">
            <?php if ($spots === []): ?><p class="empty-spots">Nie dodano jeszcze żadnych spotów. Dodaj pierwszy i podziel się lokalizacją.</p><?php endif; ?>
            <p class="empty-spots" id="spot-search-empty" role="status" hidden>Nie znaleziono spotów spełniających wybrane kryteria.</p>
            <?php foreach (array_values($spots) as $spotIndex => $spot): ?>
                <?php
                $cardVariant = 'explore';
                $cardHeading = 'h2';
                $cardHidden = $spotIndex >= 10;
                $isBookmarked = in_array((int) $spot->getId(), $bookmarkedSpotIds, true);
                $hasUpvoted = in_array((int) $spot->getId(), $upvotedSpotIds, true);
                $returnTo = '/explore';
                require __DIR__ . '/partials/spot-card.html.php';
                ?>
            <?php endforeach; ?>
        </section>
        <nav class="explore-pagination" id="explore-pagination" aria-label="Stronicowanie spotów" hidden>
            <label class="explore-page-size" for="spots-page-size">Spotów na stronie
                <select id="spots-page-size"><option value="10">10</option><option value="25">25</option><option value="100">100</option></select>
            </label>
            <p class="explore-pagination-status" id="explore-pagination-status" role="status"></p>
            <div class="explore-page-controls" id="explore-page-controls"></div>
        </nav>
    </section>
</main>
<a class="explore-add-spot" href="/spot/add" aria-label="Dodaj spot" title="Dodaj spot"><?= Icon::svg('plus', 26) ?></a>
<?php
$activeNav = 'explore';
$pageData = ['explore-map-data' => array_map(static fn (Spot $spot): array => [
    'id' => $spot->getId(),
    'title' => $spot->getTitle(),
    'categories' => $spot->getCategories(),
    'latitude' => $spot->getLatitude(),
    'longitude' => $spot->getLongitude(),
], $spots)];
$pageScripts = ['/js/upvotes.js', '/js/bookmarks.js', '/js/explore.js'];
require __DIR__ . '/partials/document-end.html.php';
