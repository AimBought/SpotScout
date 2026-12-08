<?php

declare(strict_types=1);

use App\View\Icon;
use App\View\Lang;

$withMap = $canEditMetadata;
require __DIR__ . '/partials/document-start.html.php';
?>
<main id="main-content" class="page">
    <section class="content-card">
        <h1><?= Lang::text($canEditMetadata ? 'spot.edit.heading' : 'spot.edit.photos_only_heading') ?></h1>
        <p class="text-muted"><?= Lang::text($canEditMetadata ? 'spot.edit.intro' : 'spot.edit.photos_only_intro') ?></p>
        <?php require __DIR__ . '/partials/form-error-summary.html.php'; ?>

        <?php if ($canEditMetadata): ?>
            <form class="form-stack" id="spot-edit-form" action="/spot/edit" method="post">
                <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="spot_id" value="<?= (int) $spot->getId() ?>">
                <?php
                $spotForm = ['title' => $spot->getTitle(), 'description' => $spot->getDescription() ?? '', 'categories' => $spot->getCategories()];
                require __DIR__ . '/partials/spot-form-fields.html.php';
                $locationPicker = [
                    'mapId' => 'spot-map', 'mapLabel' => Lang::plain('spot.form.map_label'),
                    'helpId' => 'spot-location-help', 'help' => Lang::plain('spot.edit.map_help'),
                    'idPrefix' => '', 'namePrefix' => '', 'latitude' => $spot->getLatitude(), 'longitude' => $spot->getLongitude(),
                    'required' => true, 'errorField' => 'location',
                ];
                require __DIR__ . '/partials/location-picker.html.php';
                ?>
                <?php if ($moderationReasonRequired): ?>
                    <div class="form-group">
                        <label for="moderation-reason" class="form-label-row"><?= Lang::text('spot.edit.moderation_reason_label') ?></label>
                        <textarea
                            class="form-textarea"
                            id="moderation-reason"
                            name="moderation_reason"
                            rows="4"
                            maxlength="<?= (int) $reasonMaxLength ?>"
                            required<?= $formErrors->attributes('moderation_reason') ?>
                        ><?= htmlspecialchars($moderationReason, ENT_QUOTES, 'UTF-8') ?></textarea>
                        <?= $formErrors->message('moderation_reason') ?>
                    </div>
                <?php endif; ?>
                <div class="form-actions">
                    <button class="btn btn-primary" type="submit"><?= Lang::text('common.save_changes') ?></button>
                    <a class="btn btn-outline" href="/spot/details/<?= (int) $spot->getId() ?>"><?= Lang::text('common.cancel') ?></a>
                </div>
            </form>
        <?php endif; ?>
    </section>

    <section class="content-card" aria-labelledby="edit-photos-heading">
        <h2 class="edit-photos-heading" id="edit-photos-heading"><?= Lang::text('spot.edit.photos_heading') ?></h2>
        <p class="text-muted edit-photos-intro"><?= Lang::text('spot.edit.photos_intro') ?></p>
        <div class="edit-photos">
            <?php $visiblePhotoCount = 0; ?>
            <?php foreach ($images as $image): ?>
                <?php if ($canEditMetadata || $image->getContributorUserId() === $currentUserId): $visiblePhotoCount++; ?>
                    <?php $photoKey = htmlspecialchars($image->getPhotoKey(), ENT_QUOTES, 'UTF-8'); ?>
                    <div class="edit-photo-card">
                        <img
                            src="<?= htmlspecialchars($image->getPath(), ENT_QUOTES, 'UTF-8') ?>"
                            alt="<?= Lang::text('spot.photo_alt', ['title' => $spot->getTitle()]) ?>"
                            loading="lazy"
                        >
                        <p><?= $image->isCover()
                            ? Lang::text('spot.cover_photo')
                            : Lang::text('js.spot.added_by', ['name' => $image->getAuthorName() ?? Lang::plain('js.spot.unknown_author')]) ?></p>
                        <form class="edit-photo-delete-form" action="/spot/photo/delete" method="post">
                            <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="spot_id" value="<?= (int) $spot->getId() ?>">
                            <input type="hidden" name="photo_key" value="<?= $photoKey ?>">
                            <?php if ($currentUserIsStaff && $spot->getUserId() !== $currentUserId): ?>
                                <label for="photo-reason-<?= $photoKey ?>"><?= Lang::text('spot.edit.photo_reason_label') ?></label>
                                <textarea
                                    id="photo-reason-<?= $photoKey ?>"
                                    name="reason"
                                    maxlength="<?= (int) $reasonMaxLength ?>"
                                    required
                                    placeholder="<?= Lang::text('spot.edit.photo_reason_placeholder') ?>"
                                ></textarea>
                            <?php endif; ?>
                            <button class="btn btn-outline" type="submit"><?= Lang::text('spot.delete_photo') ?></button>
                        </form>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
            <?php if ($visiblePhotoCount === 0): ?><p class="text-muted"><?= Lang::text('spot.edit.no_photos') ?></p><?php endif; ?>
        </div>

        <?php if ($ownUnpublishedImages !== []): ?>
            <h3><?= Lang::text('spot.edit.own_pending_heading') ?></h3>
            <div class="own-pending-photo-list">
                <?php foreach ($ownUnpublishedImages as $image): ?>
                    <div class="own-pending-photo-row">
                        <p><?= Lang::text($image->isPending() ? 'spot.status.pending' : 'spot.photo_rejected') ?></p>
                        <form class="edit-photo-delete-form" action="/spot/image/delete/<?= $image->getId() ?>" method="post">
                            <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <button
                                class="spot-gallery-delete"
                                type="submit"
                                aria-label="<?= Lang::text('spot.delete_own_photo') ?>"
                                title="<?= Lang::text('spot.delete_own_photo') ?>"
                            ><?= Icon::svg('trash', 18) ?></button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <p><a class="btn btn-outline" href="/spot/details/<?= (int) $spot->getId() ?>"><?= Lang::text('spot.back_to_details') ?></a></p>
    </section>
</main>
<?php
$pageScripts = ['/js/edit-spot.js'];
require __DIR__ . '/partials/document-end.html.php';
