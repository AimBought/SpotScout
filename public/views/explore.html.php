<?php

declare(strict_types=1);

use App\Model\Spot;
use App\View\Icon;
use App\View\Lang;

$withMap = true;
require __DIR__ . '/partials/document-start.html.php';
?>
<main id="main-content" class="page explore-layout">
    <section class="feed-column" aria-labelledby="explore-heading">
        <header class="feed-header">
            <div>
                <h1 id="explore-heading"><?= Lang::text('featured.explore_locations') ?></h1>
                <p class="text-muted"><?= Lang::text('explore.intro') ?></p>
            </div>
        </header>
        <section class="radar-card" aria-labelledby="map-heading">
            <div class="radar-top">
                <div>
                    <span class="radar-status"><?= Lang::text('explore.map_status') ?></span>
                    <h2 class="radar-title" id="map-heading"><?= Lang::text('explore.map_heading') ?></h2>
                </div>
            </div>
            <div id="explore-map" role="region" aria-label="<?= Lang::text('explore.map_label') ?>"></div>
        </section>
        <section class="spots-grid" aria-label="<?= Lang::text('explore.list_label') ?>">
            <?php if ($spots === []): ?><p class="empty-spots"><?= Lang::text('explore.empty') ?></p><?php endif; ?>
            <p class="empty-spots" id="spot-search-empty" role="status" hidden><?= Lang::text('explore.no_results') ?></p>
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
        <nav class="explore-pagination" id="explore-pagination" aria-label="<?= Lang::text('explore.pagination_label') ?>" hidden>
            <label class="explore-page-size" for="spots-page-size"><?= Lang::text('explore.page_size') ?>
                <select id="spots-page-size"><option value="10">10</option><option value="25">25</option><option value="100">100</option></select>
            </label>
            <p class="explore-pagination-status" id="explore-pagination-status" role="status"></p>
            <div class="explore-page-controls" id="explore-page-controls"></div>
        </nav>
    </section>
</main>
<a
    class="explore-add-spot"
    href="/spot/add"
    aria-label="<?= Lang::text('nav.add_spot') ?>"
    title="<?= Lang::text('nav.add_spot') ?>"
><?= Icon::svg('plus', 26) ?></a>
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
