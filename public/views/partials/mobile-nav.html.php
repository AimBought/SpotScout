<?php

declare(strict_types=1);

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
    <a href="/explore" class="mobile-nav-item<?= $activeClass('explore') ?>"<?= $currentPage('explore') ?>><svg aria-hidden="true" viewBox="0 0 24 24"><path d="M3 10.5 12 3l9 7.5M5.5 9v11h13V9M9 20v-6h6v6"/></svg><span>Explore</span></a>
    <a href="/spot/add" class="mobile-nav-item mobile-nav-add<?= $activeClass('add') ?>"<?= $currentPage('add') ?> aria-label="Dodaj spot"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg><span class="mobile-nav-label">Dodaj</span></a>
    <a href="/profile" class="mobile-nav-item<?= $activeClass('profile') ?>"<?= $currentPage('profile') ?>><svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg><span>Profil</span></a>
</nav>
<?php else: ?>
<nav class="mobile-bottom-nav mobile-bottom-nav-guest" aria-label="Logowanie lub rejestracja">
    <a href="<?= htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8') ?>" class="mobile-nav-item mobile-nav-auth"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="M10 17l5-5-5-5M15 12H3"/><path d="M12 3h5a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-5"/></svg><span>Logowanie</span></a>
    <a href="/register" class="mobile-nav-item mobile-nav-auth mobile-nav-auth-primary"><svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 14 0M19 8v6M16 11h6"/></svg><span>Rejestracja</span></a>
</nav>
<?php endif; ?>
