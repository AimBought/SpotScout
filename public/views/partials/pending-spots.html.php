<?php

declare(strict_types=1);

use App\Model\Spot;
use App\View\Json;
use App\View\Lang;

?>
<?php if ($pendingSpots === []): ?>
    <p class="content-card text-muted"><?= Lang::text('moderation.no_pending_spots') ?></p>
<?php else: ?>
    <div class="pending-spot-list">
        <?php foreach ($pendingSpots as $spot): ?>
            <article class="content-card pending-spot-card">
                <div class="pending-spot-details">
                    <div>
                        <h2><?= htmlspecialchars($spot->getTitle(), ENT_QUOTES, 'UTF-8') ?></h2>
                        <p class="text-muted"><?= Lang::text('js.spot.added_by', ['name' => $spot->getAuthorName() ?? Lang::plain('js.spot.unknown_author')]) ?></p>
                        <?php if ($spot->getCategories() !== []): ?>
                            <ul class="tag-list">
                                <?php foreach ($spot->getCategories() as $category): ?>
                                    <li class="badge"><?= Lang::category($category) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                </div>
                <?php $spotImages = $pendingSpotImages[(int) $spot->getId()] ?? []; ?>
                <?php if ($spotImages !== []): ?>
                    <div class="pending-spot-gallery" data-images="<?= htmlspecialchars(Json::encode($spotImages), ENT_QUOTES, 'UTF-8') ?>">
                        <button
                            class="btn btn-outline pending-gallery-previous"
                            type="button"
                            aria-label="<?= Lang::text('spot.details.previous_photo') ?>"
                        >&#8592;</button>
                        <img
                            class="pending-spot-gallery-image"
                            src="<?= htmlspecialchars($spotImages[0]->getPath(), ENT_QUOTES, 'UTF-8') ?>"
                            alt="<?= Lang::text('spot.photo_alt', ['title' => $spot->getTitle()]) ?>"
                            tabindex="0"
                        >
                        <button class="btn btn-outline pending-gallery-next" type="button" aria-label="<?= Lang::text('spot.details.next_photo') ?>">&#8594;</button>
                        <span class="badge pending-gallery-count">1 / <?= count($spotImages) ?></span>
                        <span class="pending-gallery-author"><?= Lang::text(
                            'js.spot.added_by',
                            ['name' => $spotImages[0]->getAuthorName() ?? Lang::plain('js.spot.unknown_author')],
                        ) ?></span>
                    </div>
                <?php endif; ?>
                <?php $miniMapId = 'pending-spot-map-' . $spot->getId(); require __DIR__ . '/spot-mini-map.html.php'; ?>
                <div class="moderation-actions">
                    <form action="/moderate/approve" method="post">
                        <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="spot_id" value="<?= (int) $spot->getId() ?>">
                        <button class="btn btn-primary" type="submit"><?= Lang::text('moderation.approve') ?></button>
                    </form>
                    <form action="/moderate/reject" method="post" class="moderation-reject-form">
                        <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="spot_id" value="<?= (int) $spot->getId() ?>">
                        <label for="reason-<?= (int) $spot->getId() ?>"><?= Lang::text('moderation.rejection_reason') ?></label>
                        <textarea id="reason-<?= (int) $spot->getId() ?>" name="reason" maxlength="<?= (int) $reasonMaxLength ?>" required></textarea>
                        <button class="btn btn-danger" type="submit"><?= Lang::text('moderation.reject_spot') ?></button>
                    </form>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
    <dialog class="pending-image-lightbox" id="pending-image-lightbox" aria-label="<?= Lang::text('spot.details.lightbox_image_alt') ?>">
        <button
            class="btn btn-outline pending-lightbox-close"
            id="pending-lightbox-close"
            type="button"
            aria-label="<?= Lang::text('common.close') ?>"
        ><?= Lang::text('spot.details.lightbox_close') ?></button>
        <button
            class="btn btn-outline pending-lightbox-previous"
            id="pending-lightbox-previous"
            type="button"
            aria-label="<?= Lang::text('spot.details.previous_photo') ?>"
        >&#8592;</button>
        <img
            id="pending-lightbox-image"
            src="<?= htmlspecialchars(Spot::DEFAULT_IMAGE, ENT_QUOTES, 'UTF-8') ?>"
            alt="<?= Lang::text('spot.details.lightbox_image_alt') ?>"
        >
        <button
            class="btn btn-outline pending-lightbox-next"
            id="pending-lightbox-next"
            type="button"
            aria-label="<?= Lang::text('spot.details.next_photo') ?>"
        >&#8594;</button>
        <span class="pending-lightbox-author" id="pending-lightbox-author"></span>
    </dialog>
<?php endif; ?>
