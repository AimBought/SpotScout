<?php

declare(strict_types=1);

use App\Model\Spot;
use App\View\Format;
use App\View\Icon;

$withMap = true;
require __DIR__ . '/partials/document-start.html.php';
$coordinates = Format::coordinates($spot->getLatitude(), $spot->getLongitude());
$canManageSpot = $currentUserId !== null && ($spot->getUserId() === $currentUserId || $currentUserIsStaff);
$canReportSpot = $currentUserId !== null && !$currentUserIsStaff && $spot->isApproved();
$staffEditsOthersSpot = $currentUserIsStaff && $spot->getUserId() !== $currentUserId;
$authorName = $spot->getAuthorName() ?? 'Użytkownik';
$createdAt = $spot->getCreatedAt();
$latitude = rawurlencode((string) $spot->getLatitude());
$longitude = rawurlencode((string) $spot->getLongitude());
$openStreetMapUrl = "https://www.openstreetmap.org/?mlat={$latitude}&mlon={$longitude}#map=16/{$latitude}/{$longitude}";
?>
<main id="main-content" class="page">
    <?php if ($reportSubmitted): ?><p class="form-success" role="status">Dziękujemy. Zgłoszenie zostało przekazane do moderacji.</p><?php endif; ?>
    <?php if ($moderationFlash !== null): ?><p class="form-success" role="status"><?= htmlspecialchars($moderationFlash, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
    <article>
        <header class="spot-hero-banner" style="--spot-hero-image: url('<?= htmlspecialchars($spot->getPreviewImageUrl(), ENT_QUOTES, 'UTF-8') ?>')">
            <?php if ($spot->getCategories() !== []): ?>
                <ul class="tag-list">
                    <?php foreach ($spot->getCategories() as $category): ?>
                        <li class="badge"><a
                            class="badge-link"
                            href="/explore/category/<?= htmlspecialchars(strtolower($category), ENT_QUOTES, 'UTF-8') ?>"
                            title="Wszystkie spoty w kategorii <?= htmlspecialchars($category, ENT_QUOTES, 'UTF-8') ?>"
                        ><?= htmlspecialchars($category, ENT_QUOTES, 'UTF-8') ?></a></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <h1><?= htmlspecialchars($spot->getTitle(), ENT_QUOTES, 'UTF-8') ?></h1>
            <p class="spot-hero-meta">
                <span class="spot-author">
                    <img class="spot-author-avatar" src="<?= htmlspecialchars($spot->getAuthorAvatarUrl(), ENT_QUOTES, 'UTF-8') ?>" alt="" width="32" height="32">
                    <span>Dodano przez <?php if ($spot->getUserId() !== null): ?>
                        <a href="/users/<?= (int) $spot->getUserId() ?>"><?= htmlspecialchars($authorName, ENT_QUOTES, 'UTF-8') ?></a>
                    <?php else: ?>
                        <?= htmlspecialchars($authorName, ENT_QUOTES, 'UTF-8') ?>
                    <?php endif; ?></span>
                </span>
                <?php if ($createdAt !== null): ?>
                    <time
                        class="spot-created-at"
                        datetime="<?= htmlspecialchars($createdAt->format(DATE_ATOM), ENT_QUOTES, 'UTF-8') ?>"
                    >· <?= htmlspecialchars($createdAt->format('d.m.Y'), ENT_QUOTES, 'UTF-8') ?></time>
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
                        <a class="btn btn-outline" href="/spot/edit?id=<?= (int) $spot->getId() ?>">Edytuj Spot</a>
                        <button class="spot-delete-icon" type="button" id="open-delete-spot" aria-label="Usuń spot" title="Usuń spot"><?= Icon::svg('trash', 19) ?></button>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            <p class="spot-hero-upvote-count">
                <span class="spot-hero-upvote-stat"><?= Icon::svg('thumbs-up') ?><strong data-upvote-count><?= $spot->getUpvoteCount() ?></strong><span>upvotes</span></span>
            </p>
            <?php if ($canReportSpot): ?>
                <button class="btn btn-outline spot-report-trigger" type="button" id="open-report-dialog">Zgłoś Spot</button>
            <?php endif; ?>
        </header>
        <?php if ($canManageSpot): ?>
            <dialog class="spot-dialog" id="delete-spot-dialog" aria-labelledby="delete-spot-title">
                <form action="/spot/delete/<?= (int) $spot->getId() ?>" method="post" class="spot-dialog-form">
                    <button class="spot-dialog-close" type="button" id="close-delete-spot" aria-label="Zamknij">×</button>
                    <?php $moderatorEscalation = $currentUserIsStaff && !$currentUserIsAdmin && $spot->getUserId() !== $currentUserId; ?>
                    <?php $adminDeletion = $currentUserIsAdmin && $spot->getUserId() !== $currentUserId; ?>
                    <h2 id="delete-spot-title"><?= $moderatorEscalation ? 'Oznacz spot do usunięcia' : 'Usuń spot' ?></h2>
                    <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <?php if ($moderatorEscalation || $adminDeletion): ?>
                        <label for="delete-spot-reason">Powód</label>
                        <textarea id="delete-spot-reason" name="reason" rows="4" maxlength="<?= (int) $reasonMaxLength ?>" required placeholder="Podaj powód usunięcia lub eskalacji"></textarea>
                    <?php endif; ?>
                    <button class="btn btn-primary" type="submit"><?= $moderatorEscalation ? 'Eskaluj do Admina' : 'Potwierdź usunięcie' ?></button>
                </form>
            </dialog>
        <?php endif; ?>
        <?php if ($canReportSpot): ?>
            <dialog class="spot-dialog" id="report-dialog" aria-labelledby="report-dialog-title">
                <form action="/spot/report" method="post" class="spot-dialog-form">
                    <button class="spot-dialog-close" type="button" id="close-report-dialog" aria-label="Zamknij">×</button>
                    <h2 id="report-dialog-title">Zgłoś Spot</h2>
                    <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="spot_id" value="<?= (int) $spot->getId() ?>">
                    <label for="report-type">Powód zgłoszenia</label>
                    <select id="report-type" name="report_type" required>
                        <option value="">Wybierz powód</option>
                        <?php foreach ($reportTypes as $reportType => $reportTypeLabel): ?>
                            <option value="<?= htmlspecialchars($reportType, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($reportTypeLabel, ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div id="report-location-picker" hidden>
                        <?php
                        $locationPicker = [
                            'mapId' => 'report-location-map', 'mapLabel' => 'Wybierz proponowaną lokalizację',
                            'helpId' => 'report-location-help',
                            'help' => 'Kliknij mapę, aby wskazać proponowaną lokalizację, albo wpisz współrzędne. '
                                . 'Z klawiatury: przesuń mapę strzałkami i naciśnij Enter.',
                            'idPrefix' => 'report-proposed-', 'namePrefix' => 'proposed_', 'latitude' => null, 'longitude' => null,
                            'required' => false, 'errorField' => null,
                        ];
                        require __DIR__ . '/partials/location-picker.html.php';
                        ?>
                    </div>
                    <div id="report-photo-picker" hidden>
                        <p class="text-muted">Zaznacz zdjęcia, które wymagają usunięcia.</p>
                        <?php if ($images === []): ?>
                            <p class="text-muted">Ten spot nie ma zdjęć do zgłoszenia.</p>
                        <?php else: ?>
                            <div class="report-photo-choice-list">
                                <?php foreach ($images as $image): ?>
                                    <label class="report-photo-choice">
                                        <input type="checkbox" name="photo_keys[]" value="<?= htmlspecialchars($image->getPhotoKey(), ENT_QUOTES, 'UTF-8') ?>">
                                        <img src="<?= htmlspecialchars($image->getPath(), ENT_QUOTES, 'UTF-8') ?>" alt="Zdjęcie spotu" loading="lazy">
                                        <span><?= $image->isCover() ? 'Zdjęcie główne' : 'Zdjęcie #' . $image->getImageId() ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <label for="report-description">Opis</label>
                    <textarea id="report-description" name="description" rows="5" maxlength="<?= (int) $reportDescriptionMaxLength ?>" required placeholder="Opisz, co wymaga poprawy"></textarea>
                    <button class="btn btn-primary" type="submit">Wyślij zgłoszenie</button>
                </form>
            </dialog>
        <?php endif; ?>
        <div class="details-layout"><div>
            <?php if ($spot->isPending()): ?>
                <p class="spot-status-badge status-pending">Oczekuje na weryfikację</p>
            <?php elseif ($spot->getStatus() === 'rejected'): ?>
                <p class="spot-status-badge status-rejected">Odrzucony</p>
                <?php if ($spot->getRejectionReason() !== null): ?>
                    <p class="spot-rejection-reason"><strong>Powód:</strong> <?= htmlspecialchars($spot->getRejectionReason(), ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>
            <?php endif; ?>
            <section class="content-card" aria-labelledby="spot-info-heading"><h2 id="spot-info-heading">Informacje o miejscu</h2>
                <p class="spot-description"><?= nl2br(htmlspecialchars($spot->getDescription() ?? 'Autor nie dodał jeszcze opisu tego miejsca.', ENT_QUOTES, 'UTF-8')) ?></p>
                <dl class="info-grid">
                    <div class="info-tile"><dt>Kategorie</dt><dd><?= htmlspecialchars($spot->getCategory() ?? 'Nie podano', ENT_QUOTES, 'UTF-8') ?></dd></div>
                    <div class="info-tile"><dt>Współrzędne GPS</dt><dd><?= htmlspecialchars($coordinates ?? 'Nie podano', ENT_QUOTES, 'UTF-8') ?></dd></div>
                    <div class="info-tile"><dt>Dodane przez</dt><dd><?= htmlspecialchars($spot->getAuthorName() ?? 'Użytkownik', ENT_QUOTES, 'UTF-8') ?></dd></div>
                </dl>
                <?php if ($coordinates !== null): ?>
                    <a class="btn btn-primary" target="_blank" rel="noopener noreferrer" href="<?= htmlspecialchars($openStreetMapUrl, ENT_QUOTES, 'UTF-8') ?>">Otwórz w OpenStreetMap</a>
                <?php endif; ?>
            </section>
            <?php if ($coordinates !== null): ?>
                <section class="content-card" aria-labelledby="spot-map-heading">
                    <h2 id="spot-map-heading">Lokalizacja</h2>
                    <div id="spot-location-map" role="region" aria-label="Mapa lokalizacji spotu"></div>
                </section>
            <?php endif; ?>
            <?php if ($images !== []): ?>
                <section class="content-card" aria-labelledby="gallery-heading">
                    <h2 id="gallery-heading">Zdjęcia miejsca</h2>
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
                                            <h3 id="gallery-delete-heading">Usuń zdjęcie</h3>
                                            <label for="gallery-delete-reason">Powód usunięcia zdjęcia</label>
                                            <textarea
                                                class="gallery-delete-reason"
                                                id="gallery-delete-reason"
                                                name="reason"
                                                maxlength="<?= (int) $reasonMaxLength ?>"
                                                placeholder="Opisz powód usunięcia"
                                                required
                                            ></textarea>
                                            <div class="gallery-delete-dialog-actions">
                                                <button class="btn btn-outline" type="button" id="cancel-gallery-delete">Anuluj</button>
                                                <button class="btn btn-danger" type="submit">Usuń zdjęcie</button>
                                            </div>
                                        </div>
                                    </dialog>
                                <?php endif; ?>
                                <button
                                    class="spot-gallery-delete"
                                    id="open-gallery-delete"
                                    type="<?= $staffEditsOthersSpot ? 'button' : 'submit' ?>"
                                    aria-label="Usuń wybrane zdjęcie"
                                    title="Usuń wybrane zdjęcie"
                                ><?= Icon::svg('trash', 19) ?></button>
                            </form>
                        <?php endif; ?>
                        <div class="spot-gallery">
                            <button type="button" class="btn btn-outline gallery-control" id="gallery-previous" aria-label="Poprzednie zdjęcie">←</button>
                            <button type="button" class="spot-gallery-zoom" id="gallery-zoom"><img
                                id="gallery-image"
                                src="<?= htmlspecialchars($images[0]->getPath(), ENT_QUOTES, 'UTF-8') ?>"
                                alt="Zdjęcie 1 z <?= count($images) ?>: <?= htmlspecialchars($spot->getTitle(), ENT_QUOTES, 'UTF-8') ?>"
                            ><span class="sr-only">(powiększ)</span></button>
                            <button type="button" class="btn btn-outline gallery-control" id="gallery-next" aria-label="Następne zdjęcie">→</button>
                        </div>
                    </div>
                    <div class="form-row-between">
                        <p class="gallery-contributor" id="gallery-contributor"></p>
                        <span class="badge"><span id="gallery-current">1</span> / <?= count($images) ?></span>
                    </div>
                    <p class="text-muted gallery-image-status" id="gallery-image-status"></p>
                    <?php if ($currentUserId !== null): ?><p class="text-muted">Twoje zdjęcia przy tym spocie: <?= (int) $ownImageCount ?> / <?= (int) $ownImageLimit ?></p><?php endif; ?>
                </section>
                <dialog class="spot-lightbox" id="spot-lightbox" aria-label="Powiększone zdjęcie">
                    <button class="btn btn-outline spot-lightbox-close" type="button" id="spot-lightbox-close" aria-label="Zamknij zdjęcie">Zamknij ✕</button>
                    <img id="spot-lightbox-image" src="<?= htmlspecialchars(Spot::DEFAULT_IMAGE, ENT_QUOTES, 'UTF-8') ?>" alt="Powiększone zdjęcie spotu">
                </dialog>
            <?php endif; ?>

            <?php if ($currentUserId !== null && $spot->isApproved()): ?>
                <section class="content-card contribute-card" aria-labelledby="contribute-heading">
                    <h2 id="contribute-heading">Contribute photos</h2>
                    <p class="text-muted">Możesz mieć maksymalnie <?= (int) $ownImageLimit ?> własnych zdjęć przy tym spocie (pozostało: <?= (int) $remainingOwnImageSlots ?>).
                        Zdjęcia zostaną opublikowane po akceptacji moderatora; zdjęcia administratora pojawią się od razu.</p>
                    <?php if ($contributionSuccess !== null): ?><p class="form-success" role="status"><?= htmlspecialchars($contributionSuccess, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
                    <?php if ($contributionError !== null): ?><p class="form-error" role="alert"><?= htmlspecialchars($contributionError, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
                    <?php if ($ownUnpublishedImages !== []): ?>
                        <div class="own-pending-photo-list" role="group" aria-label="Status Twoich zdjęć">
                            <?php foreach ($ownUnpublishedImages as $image): ?>
                                <div class="own-pending-photo-row">
                                    <p><?= $image->isPending() ? 'Twoje zdjęcie oczekuje na akceptację moderatora.' : 'Twoje zdjęcie zostało odrzucone.' ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <?php if ($ownImageCount > 0): ?><p><a class="btn btn-outline" href="/spot/edit?id=<?= (int) $spot->getId() ?>">Zarządzaj moimi zdjęciami</a></p><?php endif; ?>
                    <form action="/spot/contribute/<?= (int) $spot->getId() ?>" method="post" enctype="multipart/form-data" class="contribute-form">
                        <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <label for="contribution-images">Zdjęcia (JPEG lub PNG)</label>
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
                        <button class="btn btn-primary" type="submit">Contribute</button>
                    </form>
                </section>
            <?php endif; ?>
            <a class="btn btn-outline" href="/explore">← Wróć do Explore</a>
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
