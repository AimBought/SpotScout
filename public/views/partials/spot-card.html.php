<?php

declare(strict_types=1);

/**
 * Kafelek spotu, wspólny dla Explore, profilu i publicznego profilu.
 *
 * Zmienne:
 * - $spot (App\Model\Spot);
 * - $cardVariant: 'explore' (głos i zakładka), 'owner' (status i usuwanie na liście „Moje spoty”),
 *   'saved' (zapisane spoty) albo 'public' (publiczny profil, bez akcji);
 * - $cardHeading: poziom nagłówka tytułu ('h2' albo 'h3'), zależny od struktury strony;
 * - opcjonalnie: $cardHidden (karta poza pierwszą stroną paginacji), $isBookmarked, $hasUpvoted,
 *   $returnTo (adres powrotu formularzy bez JavaScriptu) oraz $csrfToken dla formularzy.
 */

$cardHidden ??= false;
$isBookmarked ??= false;
$hasUpvoted ??= false;
$returnTo ??= '/explore';
$spotId = (int) $spot->getId();
$title = htmlspecialchars($spot->getTitle(), ENT_QUOTES, 'UTF-8');
$imagePath = $spot->getPreviewImagePath() ?? '/images/featured-spot.svg';
$hasCoordinates = $spot->getLatitude() !== null && $spot->getLongitude() !== null;
$showAuthor = in_array($cardVariant, ['explore', 'saved'], true) && $spot->getUserId() !== null;
// Wariant w klasie kafelka: CSS rezerwuje miejsce na przyciski w rogu zdjęcia (dwa w Explore, jeden na listach profilu).
$variantClasses = ['explore' => 'spot-card--explore', 'owner' => 'spot-card--owner', 'saved' => 'spot-card--saved', 'public' => 'spot-card--public'];
$statuses = [
    'pending' => ['status-pending', 'Oczekuje na weryfikację'],
    'rejected' => ['status-rejected', 'Odrzucony'],
    'approved' => ['status-approved', 'Zatwierdzony'],
];
$thumbIcon = '<svg aria-hidden="true" viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M7 10v11H4a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2h3Zm0 0 4-8a3 3 0 0 1 2.8 3.8L13 10h5.2a2 2 0 0 1 2 2.4l-1.5 7a2 2 0 0 1-2 1.6H7"/></svg>';
?>
<article class="spot-card <?= $variantClasses[$cardVariant] ?>"<?= $cardHidden ? ' hidden' : '' ?> data-spot-id="<?= $spotId ?>" data-title="<?= $title ?>" data-category="<?= htmlspecialchars(implode(',', $spot->getCategories()), ENT_QUOTES, 'UTF-8') ?>" data-upvotes="<?= $spot->getUpvoteCount() ?>" data-lat="<?= $hasCoordinates ? htmlspecialchars((string) $spot->getLatitude(), ENT_QUOTES, 'UTF-8') : '' ?>" data-lng="<?= $hasCoordinates ? htmlspecialchars((string) $spot->getLongitude(), ENT_QUOTES, 'UTF-8') : '' ?>">
    <a class="spot-card-link" href="/spot/details/<?= $spotId ?>">
        <div class="spot-card-visual" style="--spot-card-image: url('<?= htmlspecialchars($imagePath, ENT_QUOTES, 'UTF-8') ?>')">
            <?php if ($spot->getCategory() !== null): ?><ul class="tag-list"><li class="badge"><?= htmlspecialchars($spot->getCategory(), ENT_QUOTES, 'UTF-8') ?></li></ul><?php endif; ?>
        </div>
        <div class="spot-card-body">
            <<?= $cardHeading ?> class="spot-card-title"><?= $title ?></<?= $cardHeading ?>>
            <p class="spot-meta"><?= $hasCoordinates ? htmlspecialchars(number_format($spot->getLatitude(), 5, '.', '') . ', ' . number_format($spot->getLongitude(), 5, '.', ''), ENT_QUOTES, 'UTF-8') : 'Brak współrzędnych' ?></p>
            <?php if ($cardVariant === 'owner' && isset($statuses[$spot->getStatus()])): ?>
                <?php [$statusClass, $statusLabel] = $statuses[$spot->getStatus()]; ?>
                <div class="spot-card-status">
                    <p class="spot-status-badge <?= $statusClass ?>"><?= $statusLabel ?></p>
                    <?php if ($spot->getStatus() === 'rejected' && $spot->getRejectionReason() !== null): ?><p class="spot-card-reason"><strong>Powód:</strong> <?= htmlspecialchars($spot->getRejectionReason(), ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
                </div>
            <?php endif; ?>
            <footer class="spot-card-footer">
                <span class="spot-card-votes"><?= $thumbIcon ?><span class="sr-only">Liczba upvote’ów: </span><span data-upvote-count><?= $spot->getUpvoteCount() ?></span></span>
                <span class="details-link">Zobacz spot <span aria-hidden="true">→</span></span>
            </footer>
        </div>
    </a>
    <?php if ($showAuthor): ?><a class="spot-card-author-link" href="/users/<?= (int) $spot->getUserId() ?>"><img class="spot-author-avatar" src="<?= htmlspecialchars($spot->getAuthorAvatarPath() ?? '/images/default-avatar.svg', ENT_QUOTES, 'UTF-8') ?>" alt="" width="24" height="24">Dodano przez <?= htmlspecialchars($spot->getAuthorName() ?? 'Użytkownik', ENT_QUOTES, 'UTF-8') ?></a><?php endif; ?>
    <?php if (in_array($cardVariant, ['explore', 'saved'], true)): ?>
        <form class="spot-bookmark-form" action="/spot/bookmark/<?= $spotId ?>" method="post">
            <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="return_to" value="<?= htmlspecialchars($returnTo, ENT_QUOTES, 'UTF-8') ?>">
            <button class="spot-bookmark-button<?= $isBookmarked ? ' is-bookmarked' : '' ?>" type="submit" data-spot-title="<?= $title ?>" aria-label="<?= $isBookmarked ? 'Usuń z zapisanych' : 'Zapisz spot' ?>: <?= $title ?>" aria-pressed="<?= $isBookmarked ? 'true' : 'false' ?>" title="<?= $isBookmarked ? 'Usuń z zapisanych' : 'Zapisz spot' ?>">
                <svg aria-hidden="true" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3.75h12v16.5l-6-4-6 4z"/></svg>
            </button>
        </form>
    <?php endif; ?>
    <?php if ($cardVariant === 'explore'): ?>
        <div class="spot-card-vote">
            <form class="spot-upvote-form" action="/spot/upvote/<?= $spotId ?>" method="post">
                <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="return_to" value="<?= htmlspecialchars($returnTo, ENT_QUOTES, 'UTF-8') ?>">
                <button class="spot-upvote-button<?= $hasUpvoted ? ' is-upvoted' : '' ?>" type="submit" data-spot-title="<?= $title ?>" aria-label="<?= $hasUpvoted ? 'Usuń swój upvote' : 'Upvote spot' ?>: <?= $title ?>" aria-pressed="<?= $hasUpvoted ? 'true' : 'false' ?>" title="<?= $hasUpvoted ? 'Usuń swój upvote' : 'Upvote' ?>"><?= $thumbIcon ?></button>
            </form>
        </div>
    <?php endif; ?>
    <?php if ($cardVariant === 'owner'): ?>
        <form class="profile-spot-delete" action="/spot/delete/<?= $spotId ?>" method="post">
            <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <button class="spot-delete-icon" type="submit" aria-label="Usuń spot: <?= $title ?>" title="Usuń spot"><svg aria-hidden="true" viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18M8 6V4h8v2m3 0-.9 14H5.9L5 6m4 4v6m6-6v6"/></svg></button>
        </form>
    <?php endif; ?>
</article>
