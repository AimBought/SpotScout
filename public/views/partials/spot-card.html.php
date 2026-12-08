<?php

declare(strict_types=1);

use App\View\Format;
use App\View\Icon;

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
$coordinates = Format::coordinates($spot->getLatitude(), $spot->getLongitude(), 5);
$hasCoordinates = $coordinates !== null;
$showAuthor = in_array($cardVariant, ['explore', 'saved'], true) && $spot->getUserId() !== null;
// Wariant w klasie kafelka: CSS rezerwuje miejsce na przyciski w rogu zdjęcia (dwa w Explore, jeden na listach profilu).
$variantClasses = [
    'explore' => 'spot-card--explore',
    'owner' => 'spot-card--owner',
    'saved' => 'spot-card--saved',
    'public' => 'spot-card--public',
];
$statuses = [
    'pending' => ['status-pending', 'Oczekuje na weryfikację'],
    'rejected' => ['status-rejected', 'Odrzucony'],
    'approved' => ['status-approved', 'Zatwierdzony'],
];
?>
<article
    class="spot-card <?= $variantClasses[$cardVariant] ?>"<?= $cardHidden ? ' hidden' : '' ?>
    data-spot-id="<?= $spotId ?>"
    data-title="<?= $title ?>"
    data-category="<?= htmlspecialchars(implode(',', $spot->getCategories()), ENT_QUOTES, 'UTF-8') ?>"
    data-upvotes="<?= $spot->getUpvoteCount() ?>"
    data-lat="<?= $hasCoordinates ? htmlspecialchars((string) $spot->getLatitude(), ENT_QUOTES, 'UTF-8') : '' ?>"
    data-lng="<?= $hasCoordinates ? htmlspecialchars((string) $spot->getLongitude(), ENT_QUOTES, 'UTF-8') : '' ?>"
>
    <a class="spot-card-link" href="/spot/details/<?= $spotId ?>">
        <div class="spot-card-visual" style="--spot-card-image: url('<?= htmlspecialchars($spot->getPreviewImageUrl(), ENT_QUOTES, 'UTF-8') ?>')">
            <?php if ($spot->getCategory() !== null): ?><ul class="tag-list"><li class="badge"><?= htmlspecialchars($spot->getCategory(), ENT_QUOTES, 'UTF-8') ?></li></ul><?php endif; ?>
        </div>
        <div class="spot-card-body">
            <<?= $cardHeading ?> class="spot-card-title"><?= $title ?></<?= $cardHeading ?>>
            <p class="spot-meta"><?= htmlspecialchars($coordinates ?? 'Brak współrzędnych', ENT_QUOTES, 'UTF-8') ?></p>
            <?php if ($cardVariant === 'owner' && isset($statuses[$spot->getStatus()])): ?>
                <?php [$statusClass, $statusLabel] = $statuses[$spot->getStatus()]; ?>
                <div class="spot-card-status">
                    <p class="spot-status-badge <?= $statusClass ?>"><?= $statusLabel ?></p>
                    <?php if ($spot->getStatus() === 'rejected' && $spot->getRejectionReason() !== null): ?>
                        <p class="spot-card-reason"><strong>Powód:</strong> <?= htmlspecialchars($spot->getRejectionReason(), ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            <footer class="spot-card-footer">
                <span class="spot-card-votes"><?= Icon::svg('thumbs-up') ?><span class="sr-only">Liczba upvote’ów: </span><span data-upvote-count><?= $spot->getUpvoteCount() ?></span></span>
                <span class="details-link">Zobacz spot <span aria-hidden="true">→</span></span>
            </footer>
        </div>
    </a>
    <?php if ($showAuthor): ?>
        <a class="spot-card-author-link" href="/users/<?= (int) $spot->getUserId() ?>"><img
            class="spot-author-avatar"
            src="<?= htmlspecialchars($spot->getAuthorAvatarUrl(), ENT_QUOTES, 'UTF-8') ?>"
            alt=""
            width="24"
            height="24"
        >Dodano przez <?= htmlspecialchars($spot->getAuthorName() ?? 'Użytkownik', ENT_QUOTES, 'UTF-8') ?></a>
    <?php endif; ?>
    <?php if (in_array($cardVariant, ['explore', 'saved'], true)): ?>
        <?php $toggle = ['type' => 'bookmark', 'spot' => $spot, 'active' => $isBookmarked, 'returnTo' => $returnTo]; require __DIR__ . '/spot-toggle-form.html.php'; ?>
    <?php endif; ?>
    <?php if ($cardVariant === 'explore'): ?>
        <div class="spot-card-vote">
            <?php $toggle = ['type' => 'upvote', 'spot' => $spot, 'active' => $hasUpvoted, 'returnTo' => $returnTo]; require __DIR__ . '/spot-toggle-form.html.php'; ?>
        </div>
    <?php endif; ?>
    <?php if ($cardVariant === 'owner'): ?>
        <form class="profile-spot-delete" action="/spot/delete/<?= $spotId ?>" method="post">
            <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <button class="spot-delete-icon" type="submit" aria-label="Usuń spot: <?= $title ?>" title="Usuń spot"><?= Icon::svg('trash', 19) ?></button>
        </form>
    <?php endif; ?>
</article>
