<?php

declare(strict_types=1);

/**
 * Zakładki panelu administratora i panelu moderatora.
 *
 * Zmienne: $panelTabs (zakładka => adres, z App\Service\ModerationPanel), $activeTab,
 * $panelTabsLabel (nazwa dostępna nawigacji) i $queueCounts (liczby z App\Service\ModerationQueue).
 */
$tabLabels = ['users' => 'Użytkownicy', 'spots' => 'Oczekujące spoty', 'photos' => 'Oczekujące zdjęcia', 'reports' => 'Zgłoszenia'];
?>
<nav class="admin-tabs" aria-label="<?= htmlspecialchars($panelTabsLabel, ENT_QUOTES, 'UTF-8') ?>">
    <?php foreach ($panelTabs as $tab => $href): ?>
        <a class="admin-tab" href="<?= htmlspecialchars($href, ENT_QUOTES, 'UTF-8') ?>" <?= $activeTab === $tab ? 'aria-current="page"' : '' ?>><?= htmlspecialchars($tabLabels[$tab], ENT_QUOTES, 'UTF-8') ?><?php if (isset($queueCounts[$tab])): ?> (<?= (int) $queueCounts[$tab] ?>)<?php endif; ?></a>
    <?php endforeach; ?>
</nav>
