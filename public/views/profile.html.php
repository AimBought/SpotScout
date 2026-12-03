<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <script src="/js/theme-init.js"></script>
    <link rel="stylesheet" href="/css/style.css?v=design-system-3">

</head>
<body>
<?php require __DIR__ . '/partials/header.html.php'; ?>
<main class="page">
    <section class="profile-header-card" aria-labelledby="profile-name">
        <?php if ($errors !== []): ?><div class="profile-alert" role="alert"><?php foreach ($errors as $error): ?><p><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endforeach; ?></div><?php endif; ?>
        <?php if ($avatarUpdated): ?><p class="profile-alert" role="status">Awatar został zaktualizowany.</p><?php endif; ?>
        <?php if ($bioUpdated): ?><p class="profile-alert" role="status">Opis profilu został zapisany.</p><?php endif; ?>
        <?php if ($spotPending): ?><p class="profile-alert" role="status">Spot został wysłany do moderacji. Pojawi się w Explore po zatwierdzeniu.</p><?php endif; ?>
        <div class="profile-top">
            <div class="profile-identity">
                <button class="profile-avatar-trigger" id="open-avatar-editor" type="button" aria-label="Zmień awatar użytkownika">
                    <img class="profile-avatar" src="<?= htmlspecialchars($user->getAvatarPath() ?? '/images/default-avatar.svg', ENT_QUOTES, 'UTF-8') ?>" alt="Awatar użytkownika <?= htmlspecialchars($user->getName(), ENT_QUOTES, 'UTF-8') ?>" width="128" height="128">
                </button>
                <div><h1 class="profile-name" id="profile-name"><?= htmlspecialchars($user->getName(), ENT_QUOTES, 'UTF-8') ?></h1><p class="text-muted profile-email"><?= htmlspecialchars($user->getEmail(), ENT_QUOTES, 'UTF-8') ?></p></div>
            </div>
            <div class="profile-panel-links">
                <?php if ($user->getRole() === 'admin'): ?><a class="btn btn-outline" href="/admin">Admin Panel</a><?php endif; ?>
                <?php if ($user->getRole() === 'moderator'): ?><a class="btn btn-outline" href="/moderator">Moderator Panel</a><?php endif; ?>
                <form action="/logout" method="post" class="profile-logout-mobile"><input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"><button type="submit" class="btn btn-outline profile-logout-button" aria-label="Wyloguj się"><svg aria-hidden="true" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M10 17l5-5-5-5M15 12H3"/><path d="M12 3h5a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-5"/></svg><span>Wyloguj się</span></button></form>
            </div>
        </div>
        <p class="text-muted">Kliknij zdjęcie profilowe, aby wybrać i wykadrować nowy awatar.</p>
        <div class="profile-stats" aria-label="Statystyki profilu">
            <span class="profile-stat"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg><strong><?= count($spots) ?></strong> dodane spoty</span>
            <span class="profile-stat"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 10v10H4V10h3Zm3 10h7.2a2 2 0 0 0 1.96-1.61l1.2-6A2 2 0 0 0 18.4 10H14l.65-3.24A2.3 2.3 0 0 0 12.4 4L10 10v10Z"/></svg><strong><?= array_sum(array_map(static fn ($spot): int => $spot->getUpvoteCount(), $spots)) ?></strong> upvotów</span>
        </div>
        <div class="profile-bio-row">
            <?php if ($user->getBio() !== null && trim($user->getBio()) !== ''): ?><p><?= htmlspecialchars($user->getBio(), ENT_QUOTES, 'UTF-8') ?></p><?php else: ?><p class="text-muted">Nie dodałeś jeszcze opisu.</p><?php endif; ?>
            <button class="btn btn-outline" id="open-bio-editor" type="button">Edytuj opis</button>
        </div>
    </section>
    <section class="profile-section" aria-labelledby="my-spots-heading">
        <header class="feed-header"><div><h2 class="profile-section-heading" id="my-spots-heading">Moje spoty (<?= count($spots) ?>)</h2><p class="text-muted">Miejsca dodane przez Ciebie.</p></div><a class="btn btn-outline" href="/spot/add">+ Dodaj spot</a></header>
        <?php if ($spots === []): ?><p class="content-card text-muted">Nie dodałeś jeszcze żadnego spotu.</p><?php endif; ?>
        <div class="spots-grid profile-spots">
            <?php foreach ($spots as $spot): ?>
                <?php $imagePath = $spot->getPreviewImagePath() ?? '/images/featured-spot.svg'; ?>
                <article class="spot-card"><a href="/spot/details/<?= (int) $spot->getId() ?>" class="spot-card-link">
                    <div class="spot-card-visual<?= $imagePath !== null ? ' has-image' : '' ?>"<?php if ($imagePath !== null): ?> style="--spot-card-image: url('<?= htmlspecialchars($imagePath, ENT_QUOTES, 'UTF-8') ?>')"<?php endif; ?>><?php if ($spot->getCategory() !== null): ?><ul class="tag-list"><li class="badge"><?= htmlspecialchars($spot->getCategory(), ENT_QUOTES, 'UTF-8') ?></li></ul><?php endif; ?></div>
                    <div class="spot-card-body"><div class="spot-card-title-row"><h3 class="spot-title-link"><?= htmlspecialchars($spot->getTitle(), ENT_QUOTES, 'UTF-8') ?></h3></div><p class="spot-meta"><?php if ($spot->getLatitude() !== null && $spot->getLongitude() !== null): ?><?= htmlspecialchars(number_format($spot->getLatitude(), 5, '.', '') . ', ' . number_format($spot->getLongitude(), 5, '.', ''), ENT_QUOTES, 'UTF-8') ?><?php else: ?>Brak współrzędnych<?php endif; ?></p><footer class="spot-card-footer"><span class="light-tag">Zobacz szczegóły</span><span class="details-link">👍 <?= $spot->getUpvoteCount() ?> · Otwórz →</span></footer></div>
                </a>
                <?php if ($spot->getStatus() === 'pending'): ?><p class="spot-status-badge status-pending">Oczekuje na weryfikację</p><?php elseif ($spot->getStatus() === 'rejected'): ?><p class="spot-status-badge status-rejected">Odrzucony</p><?php elseif ($spot->getStatus() === 'approved'): ?><p class="spot-status-badge status-approved">Zatwierdzony</p><?php endif; ?>
                <?php if ($spot->getStatus() === 'rejected' && $spot->getRejectionReason() !== null): ?><p class="spot-rejection-reason profile-spot-reason"><strong>Powód:</strong> <?= htmlspecialchars($spot->getRejectionReason(), ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
                <form class="profile-spot-delete" action="/spot/delete/<?= (int) $spot->getId() ?>" method="post">
                    <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <button class="spot-delete-icon" type="submit" aria-label="Delete spot: <?= htmlspecialchars($spot->getTitle(), ENT_QUOTES, 'UTF-8') ?>" title="Delete spot"><svg aria-hidden="true" viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18M8 6V4h8v2m3 0-.9 14H5.9L5 6m4 4v6m6-6v6"/></svg></button>
                </form>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
    <section class="profile-saved-spots profile-section" aria-labelledby="saved-spots-heading">
        <header class="feed-header"><div><h2 class="profile-section-heading" id="saved-spots-heading">Saved spots (<?= count($bookmarkedSpots) ?>)</h2><p class="text-muted">Lokacje, które zapisałeś na później.</p></div></header>
        <?php if ($bookmarkedSpots === []): ?><p class="content-card text-muted">Nie masz jeszcze zapisanych spotów. Użyj ikony zakładki na kafelku lub stronie spotu.</p><?php endif; ?>
        <div class="spots-grid profile-spots">
            <?php foreach ($bookmarkedSpots as $spot): ?>
                <?php $imagePath = $spot->getPreviewImagePath() ?? '/images/featured-spot.svg'; ?>
                <article class="spot-card"><a href="/spot/details/<?= (int) $spot->getId() ?>" class="spot-card-link">
                    <div class="spot-card-visual<?= $imagePath !== null ? ' has-image' : '' ?>"<?php if ($imagePath !== null): ?> style="--spot-card-image: url('<?= htmlspecialchars($imagePath, ENT_QUOTES, 'UTF-8') ?>')"<?php endif; ?>><?php if ($spot->getCategory() !== null): ?><ul class="tag-list"><li class="badge"><?= htmlspecialchars($spot->getCategory(), ENT_QUOTES, 'UTF-8') ?></li></ul><?php endif; ?></div>
                    <div class="spot-card-body"><div class="spot-card-title-row"><h3 class="spot-title-link"><?= htmlspecialchars($spot->getTitle(), ENT_QUOTES, 'UTF-8') ?></h3></div><p class="spot-meta"><?= htmlspecialchars($spot->getAuthorName() ?? 'Użytkownik', ENT_QUOTES, 'UTF-8') ?></p><footer class="spot-card-footer"><span class="light-tag">Szczegóły</span><span class="details-link">Otwórz →</span></footer></div>
                </a>
                <form class="spot-bookmark-form" action="/spot/bookmark/<?= (int) $spot->getId() ?>" method="post">
                    <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="return_to" value="/profile">
                    <button class="spot-bookmark-button is-bookmarked" type="submit" aria-label="Usuń zakładkę: <?= htmlspecialchars($spot->getTitle(), ENT_QUOTES, 'UTF-8') ?>" aria-pressed="true" title="Usuń z zapisanych"><svg aria-hidden="true" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3.75h12v16.5l-6-4-6 4z"/></svg></button>
                </form>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
</main>
<dialog class="avatar-dialog" id="avatar-dialog" aria-labelledby="avatar-dialog-title">
    <form action="/profile/avatar" method="post" enctype="multipart/form-data" id="avatar-form">
        <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
        <h2 id="avatar-dialog-title">Dostosuj awatar</h2>
        <p class="text-muted">Przeciągnij zdjęcie, aby ustawić kadr, i dostosuj powiększenie.</p>
        <input type="file" id="avatar-file" name="avatar" accept="image/jpeg,image/png" required hidden>
        <button type="button" id="choose-avatar-file" class="btn btn-outline">Wybierz zdjęcie</button>
        <canvas class="avatar-crop-canvas" id="avatar-crop-canvas" width="320" height="320" aria-label="Podgląd przyciętego awatara"></canvas>
        <label class="avatar-zoom" for="avatar-zoom">Powiększenie <input type="range" id="avatar-zoom" min="1" max="3" step="0.01" value="1" disabled></label>
        <div class="avatar-dialog-actions"><button type="button" class="btn btn-outline" id="cancel-avatar-edit">Anuluj</button><button type="submit" class="btn btn-primary" id="save-avatar" disabled>Zatwierdź zdjęcie</button></div>
    </form>
</dialog>
<dialog class="avatar-dialog profile-bio-dialog" id="bio-dialog" aria-labelledby="bio-dialog-title">
    <form class="profile-bio-form" action="/profile/bio" method="post">
        <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
        <h2 id="bio-dialog-title">Edytuj opis</h2>
        <label for="profile-bio">O mnie <span class="text-muted">(maksymalnie 500 znaków)</span></label>
        <textarea id="profile-bio" name="bio" maxlength="500" placeholder="Napisz kilka słów o sobie, fotografii lub ulubionych lokacjach."><?= htmlspecialchars($user->getBio() ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
        <div class="avatar-dialog-actions"><button class="btn btn-outline" type="button" id="cancel-bio-edit">Anuluj</button><button class="btn btn-primary" type="submit">Zapisz opis</button></div>
    </form>
</dialog>
<nav class="mobile-bottom-nav" aria-label="Nawigacja mobilna">
    <a href="/explore" class="mobile-nav-item"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="M3 10.5 12 3l9 7.5M5.5 9v11h13V9M9 20v-6h6v6"/></svg><span>Explore</span></a>
    <a href="/spot/add" class="mobile-nav-item mobile-nav-add" aria-label="Dodaj spot"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg><span class="mobile-nav-label">Dodaj</span></a>
    <a href="/profile" class="mobile-nav-item is-active" aria-current="page"><svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg><span>Profil</span></a>
</nav>
<?php require __DIR__ . '/partials/site-footer.html.php'; ?>
<script src="/js/theme.js" defer></script>
<script type="application/json" id="profile-page-config"><?= json_encode(['hasErrors' => $errors !== []], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?></script>
<script src="/js/profile.js" defer></script>
</body>
</html>
