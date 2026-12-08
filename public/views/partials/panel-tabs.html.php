<?php

declare(strict_types=1);

/**
 * Zakładki panelu administratora i panelu moderatora.
 *
 * Zmienne: $panelTabs (zakładka => adres, z App\Service\ModerationPanel), $activeTab,
 * $panelTabsLabel (nazwa dostępna nawigacji) i $queueCounts (liczby z App\Service\ModerationQueue).
 */

use App\View\Lang;

$tabLabels = [
    'users' => 'panel.tab.users',
    'spots' => 'panel.tab.spots',
    'photos' => 'panel.tab.photos',
    'reports' => 'panel.tab.reports',
];
?>
<nav class="panel-tabs" aria-label="<?= htmlspecialchars($panelTabsLabel, ENT_QUOTES, 'UTF-8') ?>">
    <?php foreach ($panelTabs as $tab => $href): ?>
        <?php
        $tabLabel = isset($queueCounts[$tab])
            ? Lang::plain('panel.tab_with_count', ['tab' => Lang::plain($tabLabels[$tab]), 'count' => (int) $queueCounts[$tab]])
            : Lang::plain($tabLabels[$tab]);
        ?>
        <a
            class="panel-tab"
            href="<?= htmlspecialchars($href, ENT_QUOTES, 'UTF-8') ?>"
            <?= $activeTab === $tab ? 'aria-current="page"' : '' ?>
        ><?= htmlspecialchars($tabLabel, ENT_QUOTES, 'UTF-8') ?></a>
    <?php endforeach; ?>
</nav>
