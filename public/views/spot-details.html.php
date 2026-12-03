<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <script src="/js/theme-init.js"></script>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <link rel="stylesheet" href="/css/style.css?v=design-system-3">



</head>
<body>
<?php require __DIR__ . '/partials/header.html.php'; ?>
<main class="page">
    <?php if ($reportSubmitted): ?><p class="report-submitted" role="status">Dziękujemy. Zgłoszenie zostało przekazane do moderacji.</p><?php endif; ?>
    <?php if ($moderationFlash !== null): ?><p class="report-submitted" role="status"><?= htmlspecialchars($moderationFlash, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
    <article>
        <header class="spot-hero-banner has-image" style="--spot-hero-image: url('<?= htmlspecialchars($spot->getPreviewImagePath() ?? '/images/featured-spot.svg', ENT_QUOTES, 'UTF-8') ?>')">
            <?php if ($spot->getCategories() !== []): ?><ul class="tag-list"><?php foreach ($spot->getCategories() as $category): ?><li class="badge"><a class="badge-link" href="/explore/category/<?= htmlspecialchars(strtolower($category), ENT_QUOTES, 'UTF-8') ?>" title="Wszystkie spoty w kategorii <?= htmlspecialchars($category, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($category, ENT_QUOTES, 'UTF-8') ?></a></li><?php endforeach; ?></ul><?php endif; ?>
            <h1><?= htmlspecialchars($spot->getTitle(), ENT_QUOTES, 'UTF-8') ?></h1>
            <p class="spot-hero-meta"><span class="spot-author"><img class="spot-author-avatar" src="<?= htmlspecialchars($spot->getAuthorAvatarPath() ?? '/images/default-avatar.svg', ENT_QUOTES, 'UTF-8') ?>" alt="" width="32" height="32"><span>Dodano przez <?php if ($spot->getUserId() !== null): ?><a href="/users/<?= (int) $spot->getUserId() ?>"><?= htmlspecialchars($spot->getAuthorName() ?? 'Użytkownik', ENT_QUOTES, 'UTF-8') ?></a><?php else: ?><?= htmlspecialchars($spot->getAuthorName() ?? 'Użytkownik', ENT_QUOTES, 'UTF-8') ?><?php endif; ?></span></span><?php if ($spot->getCreatedAt() !== null): ?><time class="spot-created-at" datetime="<?= htmlspecialchars($spot->getCreatedAt()->format(DATE_ATOM), ENT_QUOTES, 'UTF-8') ?>">· <?= htmlspecialchars($spot->getCreatedAt()->format('d.m.Y'), ENT_QUOTES, 'UTF-8') ?></time><?php endif; ?></p>
            <?php if ($currentUserId !== null): ?>
                <div class="spot-hero-actions">
                    <?php if ($currentUserId !== null && $spot->getStatus() === 'approved'): ?>
                        <form class="spot-upvote-form" action="/spot/upvote/<?= (int) $spot->getId() ?>" method="post">
                            <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="return_to" value="/spot/details/<?= (int) $spot->getId() ?>">
                            <button class="spot-upvote-button<?= $hasUpvoted ? ' is-upvoted' : '' ?>" type="submit" data-spot-title="<?= htmlspecialchars($spot->getTitle(), ENT_QUOTES, 'UTF-8') ?>" aria-label="<?= $hasUpvoted ? 'Usuń swój upvote' : 'Upvote spot' ?>: <?= htmlspecialchars($spot->getTitle(), ENT_QUOTES, 'UTF-8') ?>" aria-pressed="<?= $hasUpvoted ? 'true' : 'false' ?>" title="<?= $hasUpvoted ? 'Usuń swój upvote' : 'Upvote' ?>">
                                <svg aria-hidden="true" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M7 10v11H4a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2h3Zm0 0 4-8a3 3 0 0 1 2.8 3.8L13 10h5.2a2 2 0 0 1 2 2.4l-1.5 7a2 2 0 0 1-2 1.6H7"/></svg>
                            </button>
                        </form>
                        <form class="spot-bookmark-form" action="/spot/bookmark/<?= (int) $spot->getId() ?>" method="post">
                            <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="return_to" value="/spot/details/<?= (int) $spot->getId() ?>">
                            <button class="spot-bookmark-button<?= $isBookmarked ? ' is-bookmarked' : '' ?>" type="submit" aria-label="<?= $isBookmarked ? 'Remove bookmark' : 'Save spot' ?>: <?= htmlspecialchars($spot->getTitle(), ENT_QUOTES, 'UTF-8') ?>" aria-pressed="<?= $isBookmarked ? 'true' : 'false' ?>" title="<?= $isBookmarked ? 'Saved spot' : 'Save spot' ?>">
                                <svg aria-hidden="true" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3.75h12v16.5l-6-4-6 4z"/></svg>
                            </button>
                        </form>
                    <?php endif; ?>
                    <?php if ($currentUserId !== null && ($spot->getUserId() === $currentUserId || in_array($currentUserRole, ['admin', 'moderator'], true))): ?>
                        <a class="btn btn-outline" href="/spot/edit?id=<?= (int) $spot->getId() ?>">Edytuj Spot</a>
                        <button class="spot-delete-icon" type="button" id="open-delete-spot" aria-label="Usuń spot" title="Usuń spot"><svg aria-hidden="true" viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18M8 6V4h8v2m3 0-.9 14H5.9L5 6m4 4v6m6-6v6"/></svg></button>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            <p class="spot-hero-upvote-count" aria-label="Liczba upvote’ów"><span class="spot-hero-upvote-stat"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 10v10H4V10h3Zm3 10h7.2a2 2 0 0 0 1.96-1.61l1.2-6A2 2 0 0 0 18.4 10H14l.65-3.24A2.3 2.3 0 0 0 12.4 4L10 10v10Z"/></svg><strong data-upvote-count><?= $spot->getUpvoteCount() ?></strong><span>upvotes</span></span></p>
            <?php if ($currentUserRole === 'user' && $spot->getStatus() === 'approved'): ?>
                <button class="btn btn-outline spot-report-trigger" type="button" id="open-report-dialog">Zgłoś Spot</button>
            <?php endif; ?>
        </header>
        <?php if ($currentUserId !== null && ($spot->getUserId() === $currentUserId || in_array($currentUserRole, ['admin', 'moderator'], true))): ?>
            <dialog class="spot-report-dialog" id="delete-spot-dialog" aria-labelledby="delete-spot-title">
                <form action="/spot/delete/<?= (int) $spot->getId() ?>" method="post" class="spot-report-form">
                    <button class="spot-report-close" type="button" id="close-delete-spot" aria-label="Zamknij">×</button>
                    <?php $moderatorEscalation = $currentUserRole === 'moderator' && $spot->getUserId() !== $currentUserId; ?>
                    <?php $adminDeletion = $currentUserRole === 'admin' && $spot->getUserId() !== $currentUserId; ?>
                    <h2 id="delete-spot-title"><?= $moderatorEscalation ? 'Oznacz spot do usunięcia' : 'Usuń spot' ?></h2>
                    <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <?php if ($moderatorEscalation || $adminDeletion): ?>
                        <label for="delete-spot-reason">Powód</label>
                        <textarea id="delete-spot-reason" name="reason" rows="4" maxlength="1000" required placeholder="Podaj powód usunięcia lub eskalacji"></textarea>
                    <?php endif; ?>
                    <button class="btn btn-primary" type="submit"><?= $moderatorEscalation ? 'Eskaluj do Admina' : 'Potwierdź usunięcie' ?></button>
                </form>
            </dialog>
        <?php endif; ?>
        <?php if ($currentUserRole === 'user' && $spot->getStatus() === 'approved'): ?>
            <dialog class="spot-report-dialog" id="report-dialog" aria-labelledby="report-dialog-title">
                <form action="/spot/report" method="post" class="spot-report-form">
                    <button class="spot-report-close" type="button" id="close-report-dialog" aria-label="Zamknij">×</button>
                    <h2 id="report-dialog-title">Zgłoś Spot</h2>
                    <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="spot_id" value="<?= (int) $spot->getId() ?>">
                    <label for="report-type">Powód zgłoszenia</label>
                    <select id="report-type" name="report_type" required><option value="">Wybierz powód</option><option value="category">Kategoria</option><option value="location">Lokalizacja</option><option value="photo">Zdjęcie</option><option value="delete">Usunięcie spotu</option></select>
                    <div id="report-location-picker" hidden>
                        <p class="text-muted">Kliknij mapę, aby wskazać proponowaną lokalizację.</p>
                        <div id="report-location-map" aria-label="Wybierz proponowaną lokalizację"></div>
                        <input type="hidden" id="report-proposed-latitude" name="proposed_latitude">
                        <input type="hidden" id="report-proposed-longitude" name="proposed_longitude">
                    </div>
                    <div id="report-photo-picker" hidden>
                        <p class="text-muted">Zaznacz zdjęcia, które wymagają usunięcia.</p>
                        <?php if ($images === []): ?><p class="text-muted">Ten spot nie ma zdjęć do zgłoszenia.</p><?php else: ?><div class="report-photo-choice-list"><?php foreach ($images as $image): ?>
                            <label class="report-photo-choice"><input type="checkbox" name="photo_keys[]" value="<?= $image['is_cover'] ? 'cover' : (int) $image['image_id'] ?>"><img src="<?= htmlspecialchars($image['path'], ENT_QUOTES, 'UTF-8') ?>" alt="Zdjęcie spotu" loading="lazy"><span><?= $image['is_cover'] ? 'Zdjęcie główne' : 'Zdjęcie #' . (int) $image['image_id'] ?></span></label>
                        <?php endforeach; ?></div><?php endif; ?>
                    </div>
                    <label for="report-description">Opis</label>
                    <textarea id="report-description" name="description" rows="5" maxlength="2000" required placeholder="Opisz, co wymaga poprawy"></textarea>
                    <button class="btn btn-primary" type="submit">Wyślij zgłoszenie</button>
                </form>
            </dialog>
        <?php endif; ?>
        <div class="details-layout"><div>
            <?php if ($spot->getStatus() === 'pending'): ?><p class="spot-status-badge status-pending">Oczekuje na weryfikację</p><?php elseif ($spot->getStatus() === 'rejected'): ?><p class="spot-status-badge status-rejected">Odrzucony</p><?php if ($spot->getRejectionReason() !== null): ?><p class="spot-rejection-reason"><strong>Powód:</strong> <?= htmlspecialchars($spot->getRejectionReason(), ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?><?php endif; ?>
            <section class="content-card" aria-labelledby="spot-info-heading"><h2 id="spot-info-heading">Informacje o miejscu</h2>
                <p class="spot-description"><?= nl2br(htmlspecialchars($spot->getDescription() ?? 'Autor nie dodał jeszcze opisu tego miejsca.', ENT_QUOTES, 'UTF-8')) ?></p>
                <dl class="info-grid">
                    <div class="info-tile"><dt>Kategorie</dt><dd><?= htmlspecialchars($spot->getCategory() ?? 'Nie podano', ENT_QUOTES, 'UTF-8') ?></dd></div>
                    <div class="info-tile"><dt>Współrzędne GPS</dt><dd><?php if ($spot->getLatitude() !== null && $spot->getLongitude() !== null): ?><?= htmlspecialchars(number_format($spot->getLatitude(), 6, '.', '') . ', ' . number_format($spot->getLongitude(), 6, '.', ''), ENT_QUOTES, 'UTF-8') ?><?php else: ?>Nie podano<?php endif; ?></dd></div>
                    <div class="info-tile"><dt>Dodane przez</dt><dd><?= htmlspecialchars($spot->getAuthorName() ?? 'Użytkownik', ENT_QUOTES, 'UTF-8') ?></dd></div>
                </dl>
                <?php if ($spot->getLatitude() !== null && $spot->getLongitude() !== null): ?><a class="btn btn-primary" target="_blank" rel="noopener noreferrer" href="https://www.openstreetmap.org/?mlat=<?= rawurlencode((string) $spot->getLatitude()) ?>&amp;mlon=<?= rawurlencode((string) $spot->getLongitude()) ?>#map=16/<?= rawurlencode((string) $spot->getLatitude()) ?>/<?= rawurlencode((string) $spot->getLongitude()) ?>">Otwórz w OpenStreetMap</a><?php endif; ?>
            </section>
            <?php if ($spot->getLatitude() !== null && $spot->getLongitude() !== null): ?>
                <section class="content-card" aria-labelledby="spot-map-heading"><h2 id="spot-map-heading">Lokalizacja</h2><div id="spot-location-map" aria-label="Mapa lokalizacji spotu"></div></section>
            <?php endif; ?>
            <?php if ($images !== []): ?>
                <?php $displayImages = $images; ?>
                <section class="content-card" aria-labelledby="gallery-heading">
                    <h2 id="gallery-heading">Zdjęcia miejsca</h2>
                    <div class="spot-gallery-frame">
                        <?php if ($currentUserId !== null): ?>
                            <form class="spot-gallery-delete-form" id="delete-gallery-photo-form" action="/spot/photo/delete" method="post" hidden>
                                <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="spot_id" value="<?= (int) $spot->getId() ?>">
                                <input type="hidden" name="photo_key" id="gallery-photo-key" value="">
                                <input type="hidden" name="return_to" value="/spot/details/<?= (int) $spot->getId() ?>">
                                <?php if (in_array($currentUserRole, ['admin', 'moderator'], true) && $spot->getUserId() !== $currentUserId): ?>
                                    <dialog class="gallery-delete-dialog" id="gallery-delete-dialog" aria-labelledby="gallery-delete-heading">
                                        <div class="gallery-delete-dialog-content">
                                            <h3 id="gallery-delete-heading">Usuń zdjęcie</h3>
                                            <label for="gallery-delete-reason">Powód usunięcia zdjęcia</label>
                                            <textarea class="gallery-delete-reason" id="gallery-delete-reason" name="reason" maxlength="1000" placeholder="Opisz powód usunięcia" required></textarea>
                                            <div class="gallery-delete-dialog-actions">
                                                <button class="btn btn-outline" type="button" id="cancel-gallery-delete">Anuluj</button>
                                                <button class="btn btn-danger" type="submit">Usuń zdjęcie</button>
                                            </div>
                                        </div>
                                    </dialog>
                                <?php endif; ?>
                                <button class="spot-gallery-delete" id="open-gallery-delete" type="<?= in_array($currentUserRole, ['admin', 'moderator'], true) && $spot->getUserId() !== $currentUserId ? 'button' : 'submit' ?>" aria-label="Usuń wybrane zdjęcie" title="Usuń wybrane zdjęcie"><svg aria-hidden="true" viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18M8 6V4h8v2m3 2-.9 12H5.9L5 8m4 3v5m6-5v5"/></svg></button>
                            </form>
                        <?php endif; ?>
                        <div class="spot-gallery">
                            <button type="button" class="btn btn-outline gallery-control" id="gallery-previous" aria-label="Poprzednie zdjęcie">←</button>
                            <img id="gallery-image" src="<?= htmlspecialchars($displayImages[0]['path'], ENT_QUOTES, 'UTF-8') ?>" alt="Zdjęcie miejsca: <?= htmlspecialchars($spot->getTitle(), ENT_QUOTES, 'UTF-8') ?>">
                            <button type="button" class="btn btn-outline gallery-control" id="gallery-next" aria-label="Następne zdjęcie">→</button>
                        </div>
                    </div>
                    <div class="form-row-between"><p class="gallery-contributor" id="gallery-contributor"></p><span class="badge"><span id="gallery-current">1</span> / <?= count($displayImages) ?></span></div>
                    <p class="text-muted gallery-image-status" id="gallery-image-status"><?= ($displayImages[0]['status'] ?? 'approved') === 'pending' ? 'Oczekuje na weryfikację' : ((($displayImages[0]['status'] ?? 'approved') === 'rejected') ? 'Zdjęcie odrzucone' : '') ?></p>
                    <?php if ($currentUserId !== null): ?><p class="text-muted">Twoje zdjęcia przy tym spocie: <?= (int) $ownImageCount ?> / 5</p><?php endif; ?>
                </section>
                <dialog class="spot-lightbox" id="spot-lightbox" aria-label="Powiększone zdjęcie"><button class="btn btn-outline spot-lightbox-close" type="button" id="spot-lightbox-close" aria-label="Zamknij zdjęcie">Zamknij ✕</button><img id="spot-lightbox-image" alt="Powiększone zdjęcie spotu"></dialog>
            <?php endif; ?>

            <?php if ($currentUserId !== null && $spot->getStatus() === 'approved'): ?>
                <section class="content-card contribute-card" aria-labelledby="contribute-heading">
                    <h2 id="contribute-heading">Contribute photos</h2>
                    <p class="text-muted">Możesz mieć maksymalnie 5 własnych zdjęć przy tym spocie (pozostało: <?= max(0, 5 - $ownImageCount) ?>). Zdjęcia zostaną opublikowane po akceptacji moderatora; zdjęcia administratora pojawią się od razu.</p>
                    <?php if ($contributionSuccess !== null): ?><p class="form-success" role="status"><?= htmlspecialchars($contributionSuccess, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
                    <?php if ($contributionError !== null): ?><p class="form-error" role="alert"><?= htmlspecialchars($contributionError, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
                    <?php if ($ownUnpublishedImages !== []): ?>
                        <div class="own-pending-photo-list" aria-label="Status Twoich zdjęć">
                            <?php foreach ($ownUnpublishedImages as $image): ?>
                                <div class="own-pending-photo-row">
                                    <p><?= $image['status'] === 'pending' ? 'Twoje zdjęcie oczekuje na akceptację moderatora.' : 'Twoje zdjęcie zostało odrzucone.' ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <?php if ($ownImageCount > 0): ?><p><a class="btn btn-outline" href="/spot/edit?id=<?= (int) $spot->getId() ?>">Zarządzaj moimi zdjęciami</a></p><?php endif; ?>
                    <form action="/spot/contribute/<?= (int) $spot->getId() ?>" method="post" enctype="multipart/form-data" class="contribute-form">
                        <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <label for="contribution-images">Zdjęcia (JPEG lub PNG)</label>
                        <input type="file" id="contribution-images" name="images[]" accept="image/jpeg,image/png" multiple required <?= $ownImageCount >= 5 ? 'disabled' : '' ?>>
                        <button class="btn btn-primary" type="submit">Contribute</button>
                    </form>
                </section>
            <?php endif; ?>
            <a class="btn btn-outline" href="/explore">← Wróć do Explore</a>
        </div></div>
    </article>
</main>
<?php if ($currentUserId !== null): ?>
    <nav class="mobile-bottom-nav" aria-label="Nawigacja mobilna">
        <a href="/explore" class="mobile-nav-item"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="M3 10.5 12 3l9 7.5M5.5 9v11h13V9M9 20v-6h6v6"/></svg><span>Explore</span></a>
        <a href="/spot/add" class="mobile-nav-item mobile-nav-add" aria-label="Dodaj spot"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg><span class="mobile-nav-label">Dodaj</span></a>
        <a href="/profile" class="mobile-nav-item"><svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg><span>Profil</span></a>
    </nav>
<?php else: ?>
    <nav class="mobile-bottom-nav mobile-bottom-nav-guest" aria-label="Logowanie lub rejestracja">
        <a href="/login" class="mobile-nav-item mobile-nav-auth"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="M10 17l5-5-5-5M15 12H3"/><path d="M12 3h5a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-5"/></svg><span>Logowanie</span></a>
        <a href="/register" class="mobile-nav-item mobile-nav-auth mobile-nav-auth-primary"><svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 14 0M19 8v6M16 11h6"/></svg><span>Rejestracja</span></a>
    </nav>
<?php endif; ?>
<?php require __DIR__ . '/partials/site-footer.html.php'; ?>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="/js/theme.js" defer></script>
<script src="/js/upvotes.js?v=ajax-feedback-1" defer></script>
<script type="application/json" id="spot-details-config"><?= json_encode([
    'latitude' => $spot->getLatitude(),
    'longitude' => $spot->getLongitude(),
    'title' => $spot->getTitle(),
    'images' => $images,
    'spotOwner' => $currentUserId !== null && $spot->getUserId() === $currentUserId,
    'moderator' => in_array($currentUserRole, ['admin', 'moderator'], true),
    'userId' => $currentUserId,
], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?></script>
<script src="/js/spot-details.js" defer></script>
</body>
</html>
