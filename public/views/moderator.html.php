<?php

declare(strict_types=1);

$withMap = true;
require __DIR__ . '/partials/document-start.html.php';
?>
<main id="main-content" class="page">
    <header class="feed-header">
        <div><h1>Moderator Panel</h1><p class="text-muted">Twoje konto ma uprawnienia moderatora.</p></div>
        <span class="role-badge"><span class="sr-only">Rola konta: </span>Moderator</span>
    </header>
    <?php $panelTabsLabel = 'Zakładki panelu moderatora'; require __DIR__ . '/partials/panel-tabs.html.php'; ?>
    <?php require __DIR__ . '/partials/moderation-queue.html.php'; ?>
</main>
<?php
$pageScripts = ['/js/admin-moderation.js'];
require __DIR__ . '/partials/document-end.html.php';
