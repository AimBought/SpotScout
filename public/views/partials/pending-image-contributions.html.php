<?php

declare(strict_types=1);

use App\Model\Spot;
use App\View\Format;
use App\View\Lang;

?>
<section class="pending-contribution-section" aria-labelledby="pending-contributions-heading">
    <header class="feed-header">
        <div>
            <h2 id="pending-contributions-heading"><?= Lang::text('panel.tab.photos') ?></h2>
            <p class="text-muted"><?= Lang::text('moderation.pending_photos_intro') ?></p>
        </div>
    </header>
    <?php if ($pendingImageContributionGroups === []): ?>
        <p class="content-card text-muted"><?= Lang::text('moderation.no_pending_photos') ?></p>
    <?php else: ?>
        <div class="pending-spot-list">
            <?php foreach ($pendingImageContributionGroups as $group): ?>
                <?php $spot = $group->getSpot(); ?>
                <article class="content-card pending-spot-card pending-photo-spot-card">
                    <div class="pending-spot-details">
                        <div>
                            <h3><?= htmlspecialchars($spot->getTitle(), ENT_QUOTES, 'UTF-8') ?></h3>
                            <p class="text-muted"><?= Lang::text(
                                'moderation.spot_added_by',
                                ['name' => $spot->getAuthorName() ?? Lang::plain('js.spot.unknown_author')],
                            ) ?></p>
                            <?php if ($spot->getCategories() !== []): ?>
                                <ul class="tag-list">
                                    <?php foreach ($spot->getCategories() as $category): ?>
                                        <li class="badge"><?= Lang::category($category) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                            <?php $coordinates = Format::coordinates($spot->getLatitude(), $spot->getLongitude()); ?>
                            <?php if ($coordinates !== null): ?>
                                <p class="text-muted"><?= Lang::text('moderation.location', ['coordinates' => $coordinates]) ?></p>
                            <?php endif; ?>
                            <a class="btn btn-outline" href="/spot/details/<?= (int) $spot->getId() ?>"><?= Lang::text('moderation.open_spot') ?></a>
                        </div>
                        <?php $miniMapId = 'pending-photo-map-' . $spot->getId(); require __DIR__ . '/spot-mini-map.html.php'; ?>
                    </div>
                    <div class="pending-contribution-images">
                        <?php foreach ($group->getContributions() as $contribution): ?>
                            <div class="pending-contribution-item">
                                <button
                                    class="pending-contribution-image-button"
                                    type="button"
                                    data-image-src="<?= htmlspecialchars($contribution->getImagePath(), ENT_QUOTES, 'UTF-8') ?>"
                                    aria-label="<?= Lang::text('moderation.enlarge_photo') ?>"
                                >
                                    <img
                                        class="pending-contribution-image"
                                        src="<?= htmlspecialchars($contribution->getImagePath(), ENT_QUOTES, 'UTF-8') ?>"
                                        alt="<?= Lang::text('moderation.submitted_photo_alt', ['title' => $spot->getTitle()]) ?>"
                                    >
                                </button>
                                <p class="text-muted"><?= Lang::text(
                                    'moderation.photo_added_by',
                                    ['name' => $contribution->getContributorName() ?? Lang::plain('js.spot.unknown_author')],
                                ) ?></p>
                                <div class="moderation-actions">
                                    <form action="/moderate/image/approve" method="post">
                                        <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="image_id" value="<?= $contribution->getId() ?>">
                                        <button class="btn btn-primary" type="submit"><?= Lang::text('moderation.approve_photo') ?></button>
                                    </form>
                                    <form action="/moderate/image/reject" method="post">
                                        <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="image_id" value="<?= $contribution->getId() ?>">
                                        <button class="btn btn-danger" type="submit"><?= Lang::text('moderation.reject_photo') ?></button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        <dialog class="pending-contribution-lightbox" id="pending-contribution-lightbox" aria-label="<?= Lang::text('spot.details.lightbox_label') ?>">
            <button class="btn btn-outline" type="button" id="pending-contribution-lightbox-close"><?= Lang::text('spot.details.lightbox_close') ?></button>
            <img
                id="pending-contribution-lightbox-image"
                src="<?= htmlspecialchars(Spot::DEFAULT_IMAGE, ENT_QUOTES, 'UTF-8') ?>"
                alt="<?= Lang::text('spot.details.lightbox_label') ?>"
            >
        </dialog>
    <?php endif; ?>
</section>
