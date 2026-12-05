<?php

declare(strict_types=1);
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($pageLang, ENT_QUOTES, 'UTF-8') ?>">
<head>
<?php $withMap = true; require __DIR__ . '/partials/head.html.php'; ?>
</head>
<body>
<?php require __DIR__ . '/partials/header.html.php'; ?>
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
<a class="explore-add-spot" href="/spot/add" aria-label="Dodaj spot" title="Dodaj spot"><svg aria-hidden="true" viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg></a>
<?php $activeNav = 'explore'; require __DIR__ . '/partials/mobile-nav.html.php'; ?>
<?php require __DIR__ . '/partials/site-footer.html.php'; ?>
<script type="module" src="/js/upvotes.js"></script>
<script type="module" src="/js/bookmarks.js"></script>
<script type="application/json" id="explore-map-data"><?= json_encode(array_map(static fn (\App\Model\Spot $spot): array => ['id' => $spot->getId(), 'title' => $spot->getTitle(), 'categories' => $spot->getCategories(), 'latitude' => $spot->getLatitude(), 'longitude' => $spot->getLongitude()], $spots), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?></script>
<script type="module" src="/js/explore.js"></script>
</body>
</html>
