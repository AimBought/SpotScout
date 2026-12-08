<?php

declare(strict_types=1);

use App\View\Lang;

$withMap = true;
require __DIR__ . '/partials/document-start.html.php';
?>
<main id="main-content" class="page">
    <header class="feed-header">
        <div><h1><?= Lang::text('profile.moderator_panel') ?></h1><p class="text-muted"><?= Lang::text('moderator.intro') ?></p></div>
        <span class="role-badge"><span class="sr-only"><?= Lang::text('moderator.role_label') ?> </span><?= Lang::text('role.badge_moderator') ?></span>
    </header>
    <?php $panelTabsLabel = Lang::plain('panel.moderator_tabs_label'); require __DIR__ . '/partials/panel-tabs.html.php'; ?>
    <?php require __DIR__ . '/partials/moderation-queue.html.php'; ?>
</main>
<?php
$pageScripts = ['/js/admin-moderation.js'];
require __DIR__ . '/partials/document-end.html.php';
