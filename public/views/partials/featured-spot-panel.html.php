<?php

declare(strict_types=1);

use App\Model\Spot;
use App\View\Format;
use App\View\Icon;

$featuredImage = $featuredSpot?->getPreviewImageUrl() ?? Spot::DEFAULT_IMAGE;
$featuredCoordinates = $featuredSpot === null ? null : Format::coordinates($featuredSpot->getLatitude(), $featuredSpot->getLongitude(), 5);
?>
<aside class="split-image" style="--featured-image: url('<?= htmlspecialchars($featuredImage, ENT_QUOTES, 'UTF-8') ?>')" aria-label="Wyróżniona lokalizacja SpotScout">
    <div class="spot-overlay-card">
        <?php if ($featuredSpot !== null): ?>
            <span class="spot-overlay-eyebrow">SPOT OF THE DAY</span>
            <h2><?= htmlspecialchars($featuredSpot->getTitle(), ENT_QUOTES, 'UTF-8') ?></h2>
            <p>
                <?php if ($featuredSpot->getCategory() !== null): ?><?= htmlspecialchars($featuredSpot->getCategory(), ENT_QUOTES, 'UTF-8') ?><?php endif; ?>
                <?php if ($featuredSpot->getCategory() !== null && $featuredCoordinates !== null): ?> · <?php endif; ?>
                <?php if ($featuredCoordinates !== null): ?><?= htmlspecialchars($featuredCoordinates, ENT_QUOTES, 'UTF-8') ?><?php endif; ?>
            </p>
            <p class="featured-upvote-count"><?= Icon::svg('thumbs-up', 16) ?><?= $featuredSpot->getUpvoteCount() ?> upvote<?= $featuredSpot->getUpvoteCount() === 1 ? '' : 's' ?></p>
            <a class="btn btn-primary" href="/spot/details/<?= (int) $featuredSpot->getId() ?>">Explore spot <span aria-hidden="true">→</span></a>
        <?php else: ?>
            <span class="spot-overlay-eyebrow">FIND YOUR NEXT FRAME</span>
            <h2>Your next cinematic location is waiting.</h2>
            <p>Discover inspiring places shared by photographers and filmmakers.</p>
            <a class="btn btn-primary" href="/explore">Explore locations <span aria-hidden="true">→</span></a>
        <?php endif; ?>
    </div>
</aside>
