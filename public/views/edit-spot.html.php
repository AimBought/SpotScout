<?php

declare(strict_types=1);
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($pageLang, ENT_QUOTES, 'UTF-8') ?>">
<head>
<?php $withMap = $canEditMetadata; require __DIR__ . '/partials/head.html.php'; ?>
</head>
<body>
<?php require __DIR__ . '/partials/header.html.php'; ?>
<main class="page">
    <section class="content-card">
        <h1><?= $canEditMetadata ? 'Edytuj Spot' : 'Zarządzaj swoimi zdjęciami' ?></h1>
        <p class="text-muted"><?= $canEditMetadata ? 'Zmień nazwę, opis, kategorie lub wskaż nowe miejsce na mapie.' : 'Możesz usunąć zdjęcia dodane przez siebie do tego spotu.' ?></p>
        <?php if ($errors !== []): ?><div class="edit-spot-errors" id="form-errors" role="alert"><ul><?php foreach ($errors as $error): ?><li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li><?php endforeach; ?></ul></div><?php endif; ?>

        <?php if ($canEditMetadata): ?>
            <form class="edit-spot-form" action="/spot/edit" method="post">
                <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="spot_id" value="<?= (int) $spot->getId() ?>">
                <label for="spot-title">Nazwa spotu</label>
                <input id="spot-title" name="title" type="text" maxlength="150" required value="<?= htmlspecialchars($spot->getTitle(), ENT_QUOTES, 'UTF-8') ?>"<?= $formErrors->attributes('title') ?>>
                <?= $formErrors->message('title') ?>
                <label for="spot-description">Opis <span class="form-hint">Opcjonalnie: dojazd, najlepsza pora dnia, wymagane pozwolenia</span></label>
                <textarea id="spot-description" name="description" rows="5" maxlength="<?= (int) $descriptionMaxLength ?>" data-char-counter="spot-description-counter"<?= $formErrors->attributes('description', 'spot-description-counter') ?>><?= htmlspecialchars($spot->getDescription() ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                <small class="form-hint char-counter" id="spot-description-counter">Maksymalnie <?= (int) $descriptionMaxLength ?> znaków</small>
                <?= $formErrors->message('description') ?>
                <fieldset<?= $formErrors->describedBy('categories') ?>>
                    <legend>Kategorie</legend>
                    <?= $formErrors->message('categories') ?>
                    <?php foreach ($categories as $category): ?>
                        <label class="edit-spot-category"><input type="checkbox" name="categories[]" value="<?= htmlspecialchars($category, ENT_QUOTES, 'UTF-8') ?>" <?= in_array($category, $spot->getCategories(), true) ? 'checked' : '' ?>><span><?= htmlspecialchars($category, ENT_QUOTES, 'UTF-8') ?></span></label>
                    <?php endforeach; ?>
                </fieldset>
                <p class="text-muted">Kliknij mapę, aby ustawić pinezkę w nowej lokalizacji.</p>
                <div id="edit-spot-map" role="region" aria-label="Wybierz lokalizację spotu na mapie"></div>
                <div class="form-row">
                    <label for="spot-latitude">Szerokość geograficzna</label>
                    <input id="spot-latitude" name="latitude" type="number" step="any" min="-90" max="90" required value="<?= htmlspecialchars((string) ($spot->getLatitude() ?? ''), ENT_QUOTES, 'UTF-8') ?>"<?= $formErrors->attributes('location') ?>>
                    <label for="spot-longitude">Długość geograficzna</label>
                    <input id="spot-longitude" name="longitude" type="number" step="any" min="-180" max="180" required value="<?= htmlspecialchars((string) ($spot->getLongitude() ?? ''), ENT_QUOTES, 'UTF-8') ?>"<?= $formErrors->attributes('location') ?>>
                </div>
                <?= $formErrors->message('location') ?>
                <?php if ($moderationReasonRequired): ?>
                    <label for="moderation-reason">Powód edycji (widoczny w powiadomieniu właściciela)</label>
                    <textarea id="moderation-reason" name="moderation_reason" rows="4" maxlength="1000" required<?= $formErrors->attributes('moderation_reason') ?>><?= htmlspecialchars($moderationReason, ENT_QUOTES, 'UTF-8') ?></textarea>
                    <?= $formErrors->message('moderation_reason') ?>
                <?php endif; ?>
                <div class="form-actions"><button class="btn btn-primary" type="submit">Zapisz zmiany</button><a class="btn btn-outline" href="/spot/details/<?= (int) $spot->getId() ?>">Anuluj</a></div>
            </form>
        <?php endif; ?>
    </section>

    <section class="content-card" aria-labelledby="edit-photos-heading">
        <h2 class="edit-photos-heading" id="edit-photos-heading">Zdjęcia spotu</h2>
        <p class="text-muted edit-photos-intro">Wybierz zdjęcie, które chcesz usunąć. Autor zdjęcia otrzyma powiadomienie.</p>
        <div class="edit-photos">
            <?php $visiblePhotoCount = 0; ?>
            <?php foreach ($images as $image): ?>
                <?php if ($canEditMetadata || $image['contributor_user_id'] === $currentUserId): $visiblePhotoCount++; ?>
                    <div class="edit-photo-card">
                        <img src="<?= htmlspecialchars($image['path'], ENT_QUOTES, 'UTF-8') ?>" alt="Zdjęcie spotu: <?= htmlspecialchars($spot->getTitle(), ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
                        <p><?= $image['is_cover'] ? 'Zdjęcie główne' : 'Dodano przez ' . htmlspecialchars($image['author_name'] ?? 'Użytkownik', ENT_QUOTES, 'UTF-8') ?></p>
                        <form class="edit-photo-delete-form" action="/spot/photo/delete" method="post">
                            <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="spot_id" value="<?= (int) $spot->getId() ?>">
                            <input type="hidden" name="photo_key" value="<?= $image['is_cover'] ? 'cover' : (int) $image['image_id'] ?>">
                            <?php if (in_array($currentUserRole, ['admin', 'moderator'], true) && $spot->getUserId() !== $currentUserId): ?>
                                <label for="photo-reason-<?= $image['is_cover'] ? 'cover' : (int) $image['image_id'] ?>">Powód usunięcia</label>
                                <textarea id="photo-reason-<?= $image['is_cover'] ? 'cover' : (int) $image['image_id'] ?>" name="reason" maxlength="1000" required placeholder="Podaj powód usunięcia zdjęcia"></textarea>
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
                        <p><?= $image['status'] === 'pending' ? 'Oczekuje na weryfikację' : 'Zdjęcie odrzucone' ?></p>
                        <form class="edit-photo-delete-form" action="/spot/image/delete/<?= (int) $image['id'] ?>" method="post">
                            <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <button class="spot-gallery-delete" type="submit" aria-label="Usuń swoje zdjęcie" title="Usuń swoje zdjęcie"><svg aria-hidden="true" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18M8 6V4h8v2m3 0-.9 14H5.9L5 6m4 4v6m6-6v6"/></svg></button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <p><a class="btn btn-outline" href="/spot/details/<?= (int) $spot->getId() ?>">Wróć do strony spotu</a></p>
    </section>
</main>
<?php require __DIR__ . '/partials/mobile-nav.html.php'; ?>
<?php require __DIR__ . '/partials/site-footer.html.php'; ?>
<script src="/js/edit-spot.js" defer></script>
<script src="/js/char-counter.js" defer></script>
</body>
</html>
