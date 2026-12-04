<?php

declare(strict_types=1);

$featuredImage = $featuredSpot?->getPreviewImagePath() ?? '/images/featured-spot.svg';
?>
<aside class="split-image" style="--featured-image: url('<?= htmlspecialchars($featuredImage, ENT_QUOTES, 'UTF-8') ?>')" aria-label="Wyróżniona lokalizacja SpotScout">
    <div class="spot-overlay-card">
        <?php if ($featuredSpot !== null): ?>
            <span class="spot-overlay-eyebrow">SPOT OF THE DAY</span>
            <h2><?= htmlspecialchars($featuredSpot->getTitle(), ENT_QUOTES, 'UTF-8') ?></h2>
            <p>
                <?php if ($featuredSpot->getCategory() !== null): ?><?= htmlspecialchars($featuredSpot->getCategory(), ENT_QUOTES, 'UTF-8') ?><?php endif; ?>
                <?php if ($featuredSpot->getCategory() !== null && $featuredSpot->getLatitude() !== null): ?> · <?php endif; ?>
                <?php if ($featuredSpot->getLatitude() !== null && $featuredSpot->getLongitude() !== null): ?><?= htmlspecialchars(number_format($featuredSpot->getLatitude(), 5, '.', '') . ', ' . number_format($featuredSpot->getLongitude(), 5, '.', ''), ENT_QUOTES, 'UTF-8') ?><?php endif; ?>
            </p>
            <p class="featured-upvote-count"><svg aria-hidden="true" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M7 10v11H4a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2h3Zm0 0 4-8a3 3 0 0 1 2.8 3.8L13 10h5.2a2 2 0 0 1 2 2.4l-1.5 7a2 2 0 0 1-2 1.6H7"/></svg><?= $featuredSpot->getUpvoteCount() ?> upvote<?= $featuredSpot->getUpvoteCount() === 1 ? '' : 's' ?></p>
            <a class="btn btn-primary" href="/spot/details/<?= (int) $featuredSpot->getId() ?>">Explore spot <span aria-hidden="true">→</span></a>
        <?php else: ?>
            <span class="spot-overlay-eyebrow">FIND YOUR NEXT FRAME</span>
            <h2>Your next cinematic location is waiting.</h2>
            <p>Discover inspiring places shared by photographers and filmmakers.</p>
            <a class="btn btn-primary" href="/explore">Explore locations <span aria-hidden="true">→</span></a>
        <?php endif; ?>
    </div>
</aside>
