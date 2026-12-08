<?php

declare(strict_types=1);

/**
 * Zakładki panelu administratora i panelu moderatora.
 *
 * Zmienne: $panelTabs (zakładka => adres, z App\Service\ModerationPanel), $activeTab,
 * $panelTabsLabel (nazwa dostępna nawigacji) i $queueCounts (liczby z App\Service\ModerationQueue).
 */
$tabLabels = [
    'users' => 'Użytkownicy',
    'spots' => 'Oczekujące spoty',
    'photos' => 'Oczekujące zdjęcia',
    'reports' => 'Zgłoszenia',
];
?>
<nav class="panel-tabs" aria-label="<?= htmlspecialchars($panelTabsLabel, ENT_QUOTES, 'UTF-8') ?>">
    <?php foreach ($panelTabs as $tab => $href): ?>
        <?php $tabLabel = $tabLabels[$tab] . (isset($queueCounts[$tab]) ? ' (' . (int) $queueCounts[$tab] . ')' : ''); ?>
        <a
            class="panel-tab"
            href="<?= htmlspecialchars($href, ENT_QUOTES, 'UTF-8') ?>"
            <?= $activeTab === $tab ? 'aria-current="page"' : '' ?>
        ><?= htmlspecialchars($tabLabel, ENT_QUOTES, 'UTF-8') ?></a>
    <?php endforeach; ?>
</nav>
