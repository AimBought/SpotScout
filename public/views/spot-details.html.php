<?php

declare(strict_types=1);

use App\Model\Spot;
use App\View\Format;
use App\View\Icon;
use App\View\Lang;

$withMap = true;
require __DIR__ . '/partials/document-start.html.php';
$coordinates = Format::coordinates($spot->getLatitude(), $spot->getLongitude());
$canManageSpot = $currentUserId !== null && ($spot->getUserId() === $currentUserId || $currentUserIsStaff);
$canReportSpot = $currentUserId !== null && !$currentUserIsStaff && $spot->isApproved();
$staffEditsOthersSpot = $currentUserIsStaff && $spot->getUserId() !== $currentUserId;
$authorName = $spot->getAuthorName() ?? Lang::plain('js.spot.unknown_author');
$createdAt = $spot->getCreatedAt();
$latitude = rawurlencode((string) $spot->getLatitude());
$longitude = rawurlencode((string) $spot->getLongitude());
$openStreetMapUrl = "https://www.openstreetmap.org/?mlat={$latitude}&mlon={$longitude}#map=16/{$latitude}/{$longitude}";
?>
<main id="main-content" class="page">
    <?php if ($reportSubmitted): ?><p class="form-success" role="status"><?= Lang::text('spot.details.report_submitted') ?></p><?php endif; ?>
    <?php if ($moderationFlash !== null): ?><p class="form-success" role="status"><?= htmlspecialchars($moderationFlash, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
    <article>
        <header class="spot-hero-banner" style="--spot-hero-image: url('<?= htmlspecialchars($spot->getPreviewImageUrl(), ENT_QUOTES, 'UTF-8') ?>')">
            <?php if ($spot->getCategories() !== []): ?>
                <ul class="tag-list">
                    <?php foreach ($spot->getCategories() as $category): ?>
                        <li class="badge"><a
                            class="badge-link"
                            href="/explore/category/<?= htmlspecialchars(strtolower($category), ENT_QUOTES, 'UTF-8') ?>"
                            title="<?= Lang::text('spot.details.category_link_title', ['category' => Lang::plain('category.' . strtolower($category))]) ?>"
                        ><?= Lang::category($category) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <h1><?= htmlspecialchars($spot->getTitle(), ENT_QUOTES, 'UTF-8') ?></h1>
            <p class="spot-hero-meta">
                <span class="spot-author">
                    <img class="spot-author-avatar" src="<?= htmlspecialchars($spot->getAuthorAvatarUrl(), ENT_QUOTES, 'UTF-8') ?>" alt="" width="32" height="32">
                    <span><?= Lang::text('js.spot.added_by_prefix') ?> <?php if ($spot->getUserId() !== null): ?>
                        <a href="/users/<?= (int) $spot->getUserId() ?>"><?= htmlspecialchars($authorName, ENT_QUOTES, 'UTF-8') ?></a>
                    <?php else: ?>
                        <?= htmlspecialchars($authorName, ENT_QUOTES, 'UTF-8') ?>
                    <?php endif; ?></span>
                </span>
                <?php if ($createdAt !== null): ?>
                    <time
                        class="spot-created-at"
                        datetime="<?= htmlspecialchars($createdAt->format(DATE_ATOM), ENT_QUOTES, 'UTF-8') ?>"
                    >· <?= Lang::date($createdAt) ?></time>
                <?php endif; ?>
            </p>
            <?php if ($currentUserId !== null): ?>
                <div class="spot-hero-actions">
                    <?php if ($spot->isApproved()): ?>
                        <?php
                        $toggle = ['type' => 'upvote', 'spot' => $spot, 'active' => $hasUpvoted, 'returnTo' => '/spot/details/' . $spot->getId()];
                        require __DIR__ . '/partials/spot-toggle-form.html.php';
                        $toggle = ['type' => 'bookmark', 'spot' => $spot, 'active' => $isBookmarked, 'returnTo' => '/spot/details/' . $spot->getId()];
                        require __DIR__ . '/partials/spot-toggle-form.html.php';
                        ?>
                    <?php endif; ?>
                    <?php if ($canManageSpot): ?>
                        <a class="btn btn-outline" href="/spot/edit?id=<?= (int) $spot->getId() ?>"><?= Lang::text('spot.edit.heading') ?></a>
                        <button
                            class="spot-delete-icon"
                            type="button"
                            id="open-delete-spot"
                            aria-label="<?= Lang::text('spot.delete') ?>"
                            title="<?= Lang::text('spot.delete') ?>"
                        ><?= Icon::svg('trash', 19) ?></button>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            <p class="spot-hero-upvote-count">
                <span class="spot-hero-upvote-stat">
                    <?= Icon::svg('thumbs-up') ?><strong data-upvote-count><?= $spot->getUpvoteCount() ?></strong>
                    <span data-upvote-word><?= Lang::plural('js.spot.upvote_word', $spot->getUpvoteCount()) ?></span>
                </span>
            </p>
            <?php if ($canReportSpot): ?>
                <button class="btn btn-outline spot-report-trigger" type="button" id="open-report-dialog"><?= Lang::text('spot.details.report_button') ?></button>
            <?php endif; ?>
        </header>
        <?php if ($canManageSpot): ?>
            <dialog class="spot-dialog" id="delete-spot-dialog" aria-labelledby="delete-spot-title">
                <form action="/spot/delete/<?= (int) $spot->getId() ?>" method="post" class="spot-dialog-form">
                    <button class="spot-dialog-close" type="button" id="close-delete-spot" aria-label="<?= Lang::text('common.close') ?>">×</button>
                    <?php $moderatorEscalation = $currentUserIsStaff && !$currentUserIsAdmin && $spot->getUserId() !== $currentUserId; ?>
                    <?php $adminDeletion = $currentUserIsAdmin && $spot->getUserId() !== $currentUserId; ?>
                    <h2 id="delete-spot-title"><?= Lang::text($moderatorEscalation ? 'spot.details.flag_for_deletion' : 'spot.delete') ?></h2>
                    <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <?php if ($moderatorEscalation || $adminDeletion): ?>
                        <label for="delete-spot-reason"><?= Lang::text('common.reason') ?></label>
                        <textarea
                            id="delete-spot-reason"
                            name="reason"
                            rows="4"
                            maxlength="<?= (int) $reasonMaxLength ?>"
                            required
                            placeholder="<?= Lang::text('spot.details.delete_reason_placeholder') ?>"
                        ></textarea>
                    <?php endif; ?>
                    <button class="btn btn-primary" type="submit"><?= Lang::text($moderatorEscalation ? 'spot.details.escalate' : 'spot.details.confirm_delete') ?></button>
                </form>
            </dialog>
        <?php endif; ?>
        <?php if ($canReportSpot): ?>
            <dialog class="spot-dialog" id="report-dialog" aria-labelledby="report-dialog-title">
                <form action="/spot/report" method="post" class="spot-dialog-form">
                    <button class="spot-dialog-close" type="button" id="close-report-dialog" aria-label="<?= Lang::text('common.close') ?>">×</button>
                    <h2 id="report-dialog-title"><?= Lang::text('spot.details.report_button') ?></h2>
                    <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="spot_id" value="<?= (int) $spot->getId() ?>">
                    <label for="report-type"><?= Lang::text('spot.details.report_type_label') ?></label>
                    <select id="report-type" name="report_type" required>
                        <option value=""><?= Lang::text('spot.details.report_type_placeholder') ?></option>
                        <?php foreach ($reportTypes as $reportType => $reportTypeLabelKey): ?>
                            <option value="<?= htmlspecialchars($reportType, ENT_QUOTES, 'UTF-8') ?>"><?= Lang::text($reportTypeLabelKey) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div id="report-location-picker" hidden>
                        <?php
                        $locationPicker = [
                            'mapId' => 'report-location-map', 'mapLabel' => Lang::plain('spot.details.report_map_label'),
                            'helpId' => 'report-location-help', 'help' => Lang::plain('spot.details.report_map_help'),
                            'idPrefix' => 'report-proposed-', 'namePrefix' => 'proposed_', 'latitude' => null, 'longitude' => null,
                            'required' => false, 'errorField' => null,
                        ];
                        require __DIR__ . '/partials/location-picker.html.php';
                        ?>
                    </div>
                    <div id="report-photo-picker" hidden>
                        <p class="text-muted"><?= Lang::text('spot.details.report_photos_intro') ?></p>
                        <?php if ($images === []): ?>
                            <p class="text-muted"><?= Lang::text('spot.details.report_no_photos') ?></p>
                        <?php else: ?>
                            <div class="report-photo-choice-list">
                                <?php foreach ($images as $image): ?>
                                    <label class="report-photo-choice">
                                        <input type="checkbox" name="photo_keys[]" value="<?= htmlspecialchars($image->getPhotoKey(), ENT_QUOTES, 'UTF-8') ?>">
                                        <img src="<?= htmlspecialchars($image->getPath(), ENT_QUOTES, 'UTF-8') ?>" alt="<?= Lang::text('spot.photo_alt_plain') ?>" loading="lazy">
                                        <span><?= $image->isCover() ? Lang::text('spot.cover_photo') : Lang::text('spot.photo_number', ['id' => (int) $image->getImageId()]) ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <label for="report-description"><?= Lang::text('spot.form.description_label') ?></label>
                    <textarea
                        id="report-description"
                        name="description"
                        rows="5"
                        maxlength="<?= (int) $reportDescriptionMaxLength ?>"
                        required
                        placeholder="<?= Lang::text('spot.details.report_description_placeholder') ?>"
                    ></textarea>
                    <button class="btn btn-primary" type="submit"><?= Lang::text('spot.details.report_submit') ?></button>
                </form>
            </dialog>
        <?php endif; ?>
        <div class="details-layout"><div>
            <?php if ($spot->isPending()): ?>
                <p class="spot-status-badge status-pending"><?= Lang::text('spot.status.pending') ?></p>
            <?php elseif ($spot->getStatus() === 'rejected'): ?>
                <p class="spot-status-badge status-rejected"><?= Lang::text('spot.status.rejected') ?></p>
                <?php if ($spot->getRejectionReason() !== null): ?>
                    <p class="spot-rejection-reason">
                        <strong><?= Lang::text('spot.reason_label') ?></strong> <?= htmlspecialchars($spot->getRejectionReason(), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                <?php endif; ?>
            <?php endif; ?>
            <section class="content-card" aria-labelledby="spot-info-heading"><h2 id="spot-info-heading"><?= Lang::text('spot.form.info_heading') ?></h2>
                <p class="spot-description"><?= $spot->getDescription() !== null
                    ? nl2br(htmlspecialchars($spot->getDescription(), ENT_QUOTES, 'UTF-8'))
                    : Lang::text('spot.details.no_description') ?></p>
                <dl class="info-grid">
                    <div class="info-tile">
                        <dt><?= Lang::text('spot.form.categories_label') ?></dt>
                        <dd><?= $spot->getCategories() !== [] ? Lang::categories($spot->getCategories()) : Lang::text('spot.details.not_provided') ?></dd>
                    </div>
                    <div class="info-tile">
                        <dt><?= Lang::text('spot.details.coordinates_label') ?></dt>
                        <dd><?= $coordinates !== null ? htmlspecialchars($coordinates, ENT_QUOTES, 'UTF-8') : Lang::text('spot.details.not_provided') ?></dd>
                    </div>
                    <div class="info-tile"><dt><?= Lang::text('spot.details.added_by_label') ?></dt><dd><?= htmlspecialchars($authorName, ENT_QUOTES, 'UTF-8') ?></dd></div>
                </dl>
                <?php if ($coordinates !== null): ?>
                    <a
                        class="btn btn-primary"
                        target="_blank"
                        rel="noopener noreferrer"
                        href="<?= htmlspecialchars($openStreetMapUrl, ENT_QUOTES, 'UTF-8') ?>"
                    ><?= Lang::text('spot.details.open_in_osm') ?></a>
                <?php endif; ?>
            </section>
            <?php if ($coordinates !== null): ?>
                <section class="content-card" aria-labelledby="spot-map-heading">
                    <h2 id="spot-map-heading"><?= Lang::text('spot.details.location_heading') ?></h2>
                    <div id="spot-location-map" role="region" aria-label="<?= Lang::text('spot.details.location_map_label') ?>"></div>
                </section>
            <?php endif; ?>
            <?php if ($images !== []): ?>
                <section class="content-card" aria-labelledby="gallery-heading">
                    <h2 id="gallery-heading"><?= Lang::text('spot.form.images_label') ?></h2>
                    <div class="spot-gallery-frame">
                        <?php if ($currentUserId !== null): ?>
                            <form class="spot-gallery-delete-form" id="delete-gallery-photo-form" action="/spot/photo/delete" method="post" hidden>
                                <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="spot_id" value="<?= (int) $spot->getId() ?>">
                                <input type="hidden" name="photo_key" id="gallery-photo-key" value="">
                                <input type="hidden" name="return_to" value="/spot/details/<?= (int) $spot->getId() ?>">
                                <?php if ($staffEditsOthersSpot): ?>
                                    <dialog class="gallery-delete-dialog" id="gallery-delete-dialog" aria-labelledby="gallery-delete-heading">
                                        <div class="gallery-delete-dialog-content">
                                            <h3 id="gallery-delete-heading"><?= Lang::text('spot.delete_photo') ?></h3>
                                            <label for="gallery-delete-reason"><?= Lang::text('spot.details.photo_reason_label') ?></label>
                                            <textarea
                                                class="gallery-delete-reason"
                                                id="gallery-delete-reason"
                                                name="reason"
                                                maxlength="<?= (int) $reasonMaxLength ?>"
                                                placeholder="<?= Lang::text('spot.details.photo_reason_placeholder') ?>"
                                                required
                                            ></textarea>
                                            <div class="gallery-delete-dialog-actions">
                                                <button class="btn btn-outline" type="button" id="cancel-gallery-delete"><?= Lang::text('common.cancel') ?></button>
                                                <button class="btn btn-danger" type="submit"><?= Lang::text('spot.delete_photo') ?></button>
                                            </div>
                                        </div>
                                    </dialog>
                                <?php endif; ?>
                                <button
                                    class="spot-gallery-delete"
                                    id="open-gallery-delete"
                                    type="<?= $staffEditsOthersSpot ? 'button' : 'submit' ?>"
                                    aria-label="<?= Lang::text('spot.details.delete_selected_photo') ?>"
                                    title="<?= Lang::text('spot.details.delete_selected_photo') ?>"
                                ><?= Icon::svg('trash', 19) ?></button>
                            </form>
                        <?php endif; ?>
                        <div class="spot-gallery">
                            <button
                                type="button"
                                class="btn btn-outline gallery-control"
                                id="gallery-previous"
                                aria-label="<?= Lang::text('spot.details.previous_photo') ?>"
                            >←</button>
                            <button type="button" class="spot-gallery-zoom" id="gallery-zoom"><img
                                id="gallery-image"
                                src="<?= htmlspecialchars($images[0]->getPath(), ENT_QUOTES, 'UTF-8') ?>"
                                alt="<?= Lang::text('js.gallery.image_alt', ['index' => 1, 'count' => count($images), 'title' => $spot->getTitle()]) ?>"
                            ><span class="sr-only"><?= Lang::text('spot.details.enlarge') ?></span></button>
                            <button
                                type="button"
                                class="btn btn-outline gallery-control"
                                id="gallery-next"
                                aria-label="<?= Lang::text('spot.details.next_photo') ?>"
                            >→</button>
                        </div>
                    </div>
                    <div class="form-row-between">
                        <p class="gallery-contributor" id="gallery-contributor"></p>
                        <span class="badge"><span id="gallery-current">1</span> / <?= count($images) ?></span>
                    </div>
                    <p class="text-muted gallery-image-status" id="gallery-image-status"></p>
                    <?php if ($currentUserId !== null): ?>
                        <p class="text-muted"><?= Lang::text('spot.details.own_photo_count', ['count' => (int) $ownImageCount, 'max' => (int) $ownImageLimit]) ?></p>
                    <?php endif; ?>
                </section>
                <dialog class="spot-lightbox" id="spot-lightbox" aria-label="<?= Lang::text('spot.details.lightbox_label') ?>">
                    <button
                        class="btn btn-outline spot-lightbox-close"
                        type="button"
                        id="spot-lightbox-close"
                        aria-label="<?= Lang::text('spot.details.lightbox_close_label') ?>"
                    ><?= Lang::text('spot.details.lightbox_close') ?></button>
                    <img id="spot-lightbox-image" src="<?= htmlspecialchars(Spot::DEFAULT_IMAGE, ENT_QUOTES, 'UTF-8') ?>" alt="<?= Lang::text('spot.details.lightbox_image_alt') ?>">
                </dialog>
            <?php endif; ?>

            <?php if ($currentUserId !== null && $spot->isApproved()): ?>
                <section class="content-card contribute-card" aria-labelledby="contribute-heading">
                    <h2 id="contribute-heading"><?= Lang::text('spot.details.contribute_heading') ?></h2>
                    <p class="text-muted"><?= Lang::text('spot.details.contribute_intro', ['max' => (int) $ownImageLimit, 'remaining' => (int) $remainingOwnImageSlots]) ?></p>
                    <?php if ($contributionSuccess !== null): ?><p class="form-success" role="status"><?= htmlspecialchars($contributionSuccess, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
                    <?php if ($contributionError !== null): ?><p class="form-error" role="alert"><?= htmlspecialchars($contributionError, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
                    <?php if ($ownUnpublishedImages !== []): ?>
                        <div class="own-pending-photo-list" role="group" aria-label="<?= Lang::text('spot.details.own_photos_status_label') ?>">
                            <?php foreach ($ownUnpublishedImages as $image): ?>
                                <div class="own-pending-photo-row">
                                    <p><?= Lang::text($image->isPending() ? 'spot.details.own_photo_pending' : 'spot.details.own_photo_rejected') ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <?php if ($ownImageCount > 0): ?>
                        <p><a class="btn btn-outline" href="/spot/edit?id=<?= (int) $spot->getId() ?>"><?= Lang::text('spot.details.manage_own_photos') ?></a></p>
                    <?php endif; ?>
                    <form action="/spot/contribute/<?= (int) $spot->getId() ?>" method="post" enctype="multipart/form-data" class="contribute-form">
                        <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <label for="contribution-images"><?= Lang::text('spot.details.contribute_label') ?></label>
                        <input
                            type="file"
                            id="contribution-images"
                            name="images[]"
                            accept="image/jpeg,image/png"
                            multiple
                            required
                            data-remaining-slots="<?= (int) $remainingOwnImageSlots ?>"
                            data-own-image-limit="<?= (int) $ownImageLimit ?>"
                            <?= $remainingOwnImageSlots === 0 ? 'disabled' : '' ?>
                        >
                        <button class="btn btn-primary" type="submit"><?= Lang::text('spot.details.contribute_submit') ?></button>
                    </form>
                </section>
            <?php endif; ?>
            <a class="btn btn-outline" href="/explore"><?= Lang::text('spot.details.back_to_explore') ?></a>
        </div></div>
    </article>
</main>
<?php
$pageData = ['spot-details-config' => [
    'latitude' => $spot->getLatitude(),
    'longitude' => $spot->getLongitude(),
    'title' => $spot->getTitle(),
    'images' => $images,
    'spotOwner' => $currentUserId !== null && $spot->getUserId() === $currentUserId,
    'moderator' => $currentUserIsStaff,
    'userId' => $currentUserId,
]];
$pageScripts = ['/js/upvotes.js', '/js/bookmarks.js', '/js/spot-details.js'];
require __DIR__ . '/partials/document-end.html.php';
