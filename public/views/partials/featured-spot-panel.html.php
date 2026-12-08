<?php

declare(strict_types=1);

use App\Model\Spot;
use App\View\Format;
use App\View\Icon;
use App\View\Lang;

$featuredImage = $featuredSpot?->getPreviewImageUrl() ?? Spot::DEFAULT_IMAGE;
$featuredCoordinates = $featuredSpot === null ? null : Format::coordinates($featuredSpot->getLatitude(), $featuredSpot->getLongitude(), 5);
?>
<aside class="split-image" style="--featured-image: url('<?= htmlspecialchars($featuredImage, ENT_QUOTES, 'UTF-8') ?>')" aria-label="<?= Lang::text('featured.label') ?>">
    <div class="spot-overlay-card">
        <?php if ($featuredSpot !== null): ?>
            <span class="spot-overlay-eyebrow"><?= Lang::text('featured.eyebrow') ?></span>
            <h2><?= htmlspecialchars($featuredSpot->getTitle(), ENT_QUOTES, 'UTF-8') ?></h2>
            <p>
                <?php if ($featuredSpot->getCategories() !== []): ?><?= Lang::categories($featuredSpot->getCategories()) ?><?php endif; ?>
                <?php if ($featuredSpot->getCategories() !== [] && $featuredCoordinates !== null): ?> · <?php endif; ?>
                <?php if ($featuredCoordinates !== null): ?><?= htmlspecialchars($featuredCoordinates, ENT_QUOTES, 'UTF-8') ?><?php endif; ?>
            </p>
            <p class="featured-upvote-count"><?= Icon::svg('thumbs-up', 16) ?><?= Lang::plural('featured.upvotes', $featuredSpot->getUpvoteCount()) ?></p>
            <a class="btn btn-primary" href="/spot/details/<?= (int) $featuredSpot->getId() ?>"><?= Lang::text('featured.explore_spot') ?> <span aria-hidden="true">→</span></a>
        <?php else: ?>
            <span class="spot-overlay-eyebrow"><?= Lang::text('featured.empty_eyebrow') ?></span>
            <h2><?= Lang::text('featured.empty_heading') ?></h2>
            <p><?= Lang::text('featured.empty_description') ?></p>
            <a class="btn btn-primary" href="/explore"><?= Lang::text('featured.explore_locations') ?> <span aria-hidden="true">→</span></a>
        <?php endif; ?>
    </div>
</aside>
