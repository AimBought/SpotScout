<?php

declare(strict_types=1);

use App\View\Icon;
use App\View\Lang;

require __DIR__ . '/partials/document-start.html.php';
?>
<main id="main-content" class="page">
    <section class="public-profile-header" aria-labelledby="public-profile-name">
        <img
            class="public-profile-avatar"
            src="<?= htmlspecialchars($user->getAvatarUrl(), ENT_QUOTES, 'UTF-8') ?>"
            alt="<?= Lang::text('profile.avatar_alt', ['name' => $user->getName()]) ?>"
            width="128"
            height="128"
        >
        <div class="public-profile-header-content">
            <h1 id="public-profile-name"><?= htmlspecialchars($user->getName(), ENT_QUOTES, 'UTF-8') ?></h1>
            <div class="public-profile-stats" role="group" aria-label="<?= Lang::text('profile.public_stats_label') ?>">
                <span class="public-profile-stat">
                    <?= Icon::svg('map-pin') ?><strong><?= count($spots) ?></strong> <?= Lang::plural('profile.spots_published_word', count($spots)) ?>
                </span>
                <span class="public-profile-stat">
                    <?= Icon::svg('thumbs-up') ?><strong><?= (int) $totalUpvotes ?></strong> <?= Lang::plural('js.spot.upvote_word', (int) $totalUpvotes) ?>
                </span>
            </div>
            <?php if ($user->hasBio()): ?>
                <p class="public-profile-bio"><?= htmlspecialchars($user->getBio(), ENT_QUOTES, 'UTF-8') ?></p>
            <?php else: ?>
                <p class="public-profile-bio text-muted"><?= Lang::text('profile.public_no_bio') ?></p>
            <?php endif; ?>
        </div>
    </section>
    <section class="public-profile-spots" aria-labelledby="public-profile-spots-heading">
        <h2 id="public-profile-spots-heading"><?= Lang::text('profile.published_heading') ?></h2>
        <?php if ($spots === []): ?><p class="public-profile-empty"><?= Lang::text('profile.public_no_spots') ?></p><?php endif; ?>
        <div class="spots-grid profile-spots">
            <?php foreach ($spots as $spot): ?>
                <?php $cardVariant = 'public'; $cardHeading = 'h3'; $cardHidden = false; require __DIR__ . '/partials/spot-card.html.php'; ?>
            <?php endforeach; ?>
        </div>
    </section>
</main>
<?php
require __DIR__ . '/partials/document-end.html.php';
