<?php

declare(strict_types=1);

use App\View\Icon;

/**
 * Dolna nawigacja na telefonach. Zalogowany widzi Explore, Dodaj i Profil, a gość widzi
 * logowanie i rejestrację.
 *
 * Zmienna opcjonalna: $activeNav ('explore', 'add' albo 'profile') zaznacza bieżącą pozycję.
 */
$activeNav ??= null;
$activeClass = static fn (string $item): string => $activeNav === $item ? ' is-active' : '';
$currentPage = static fn (string $item): string => $activeNav === $item ? ' aria-current="page"' : '';
?>
<?php if ($currentUser !== null): ?>
<nav class="mobile-bottom-nav" aria-label="Nawigacja mobilna">
    <a href="/explore" class="mobile-nav-item<?= $activeClass('explore') ?>"<?= $currentPage('explore') ?>><?= Icon::svg('home') ?><span>Explore</span></a>
    <a href="/spot/add" class="mobile-nav-item mobile-nav-add<?= $activeClass('add') ?>"<?= $currentPage('add') ?> aria-label="Dodaj spot">
        <?= Icon::svg('plus') ?><span class="mobile-nav-label">Dodaj</span>
    </a>
    <a href="/profile" class="mobile-nav-item<?= $activeClass('profile') ?>"<?= $currentPage('profile') ?>><?= Icon::svg('user') ?><span>Profil</span></a>
</nav>
<?php else: ?>
<nav class="mobile-bottom-nav mobile-bottom-nav-guest" aria-label="Logowanie lub rejestracja">
    <a href="<?= htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8') ?>" class="mobile-nav-item mobile-nav-auth"><?= Icon::svg('door') ?><span>Logowanie</span></a>
    <a href="/register" class="mobile-nav-item mobile-nav-auth mobile-nav-auth-primary"><?= Icon::svg('user-plus') ?><span>Rejestracja</span></a>
</nav>
<?php endif; ?>
