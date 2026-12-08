<?php

declare(strict_types=1);

use App\View\Icon;

$withMap = $canEditMetadata;
require __DIR__ . '/partials/document-start.html.php';
?>
<main id="main-content" class="page">
    <section class="content-card">
        <h1><?= $canEditMetadata ? 'Edytuj Spot' : 'Zarządzaj swoimi zdjęciami' ?></h1>
        <p class="text-muted"><?= $canEditMetadata ? 'Zmień nazwę, opis, kategorie lub wskaż nowe miejsce na mapie.' : 'Możesz usunąć zdjęcia dodane przez siebie do tego spotu.' ?></p>
        <?php require __DIR__ . '/partials/form-error-summary.html.php'; ?>

        <?php if ($canEditMetadata): ?>
            <form class="form-stack" id="spot-edit-form" action="/spot/edit" method="post">
                <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="spot_id" value="<?= (int) $spot->getId() ?>">
                <?php
                $spotForm = ['title' => $spot->getTitle(), 'description' => $spot->getDescription() ?? '', 'categories' => $spot->getCategories()];
                require __DIR__ . '/partials/spot-form-fields.html.php';
                $locationPicker = [
                    'mapId' => 'spot-map', 'mapLabel' => 'Mapa wyboru lokalizacji',
                    'helpId' => 'spot-location-help',
                    'help' => 'Kliknij mapę, aby ustawić pinezkę w nowej lokalizacji, albo wpisz współrzędne. '
                        . 'Z klawiatury: przesuń mapę strzałkami i naciśnij Enter.',
                    'idPrefix' => '', 'namePrefix' => '', 'latitude' => $spot->getLatitude(), 'longitude' => $spot->getLongitude(),
                    'required' => true, 'errorField' => 'location',
                ];
                require __DIR__ . '/partials/location-picker.html.php';
                ?>
                <?php if ($moderationReasonRequired): ?>
                    <div class="form-group">
                        <label for="moderation-reason" class="form-label-row">Powód edycji (widoczny w powiadomieniu właściciela)</label>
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
                    <button class="btn btn-primary" type="submit">Zapisz zmiany</button>
                    <a class="btn btn-outline" href="/spot/details/<?= (int) $spot->getId() ?>">Anuluj</a>
                </div>
            </form>
        <?php endif; ?>
    </section>

    <section class="content-card" aria-labelledby="edit-photos-heading">
        <h2 class="edit-photos-heading" id="edit-photos-heading">Zdjęcia spotu</h2>
        <p class="text-muted edit-photos-intro">Wybierz zdjęcie, które chcesz usunąć. Autor zdjęcia otrzyma powiadomienie.</p>
        <div class="edit-photos">
            <?php $visiblePhotoCount = 0; ?>
            <?php foreach ($images as $image): ?>
                <?php if ($canEditMetadata || $image->getContributorUserId() === $currentUserId): $visiblePhotoCount++; ?>
                    <?php $photoKey = htmlspecialchars($image->getPhotoKey(), ENT_QUOTES, 'UTF-8'); ?>
                    <div class="edit-photo-card">
                        <img src="<?= htmlspecialchars($image->getPath(), ENT_QUOTES, 'UTF-8') ?>" alt="Zdjęcie spotu: <?= htmlspecialchars($spot->getTitle(), ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
                        <p><?= $image->isCover() ? 'Zdjęcie główne' : 'Dodano przez ' . htmlspecialchars($image->getAuthorName() ?? 'Użytkownik', ENT_QUOTES, 'UTF-8') ?></p>
                        <form class="edit-photo-delete-form" action="/spot/photo/delete" method="post">
                            <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="spot_id" value="<?= (int) $spot->getId() ?>">
                            <input type="hidden" name="photo_key" value="<?= $photoKey ?>">
                            <?php if ($currentUserIsStaff && $spot->getUserId() !== $currentUserId): ?>
                                <label for="photo-reason-<?= $photoKey ?>">Powód usunięcia</label>
                                <textarea id="photo-reason-<?= $photoKey ?>" name="reason" maxlength="<?= (int) $reasonMaxLength ?>" required placeholder="Podaj powód usunięcia zdjęcia"></textarea>
                            <?php endif; ?>
                            <button class="btn btn-outline" type="submit">Usuń zdjęcie</button>
                        </form>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
            <?php if ($visiblePhotoCount === 0): ?><p class="text-muted">Brak zdjęć, którymi możesz zarządzać.</p><?php endif; ?>
        </div>

        <?php if ($ownUnpublishedImages !== []): ?>
            <h3>Twoje zdjęcia oczekujące na moderację</h3>
            <div class="own-pending-photo-list">
                <?php foreach ($ownUnpublishedImages as $image): ?>
                    <div class="own-pending-photo-row">
                        <p><?= $image->isPending() ? 'Oczekuje na weryfikację' : 'Zdjęcie odrzucone' ?></p>
                        <form class="edit-photo-delete-form" action="/spot/image/delete/<?= $image->getId() ?>" method="post">
                            <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <button class="spot-gallery-delete" type="submit" aria-label="Usuń swoje zdjęcie" title="Usuń swoje zdjęcie"><?= Icon::svg('trash', 18) ?></button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <p><a class="btn btn-outline" href="/spot/details/<?= (int) $spot->getId() ?>">Wróć do strony spotu</a></p>
    </section>
</main>
<?php
$pageScripts = ['/js/edit-spot.js'];
require __DIR__ . '/partials/document-end.html.php';
