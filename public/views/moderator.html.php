<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <script src="/js/theme-init.js"></script>
    <link rel="stylesheet" href="/css/style.css?v=design-system-2">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

</head>
<body>
<?php require __DIR__ . '/partials/header.html.php'; ?>
<main class="page">
    <header class="feed-header">
        <div><h1>Moderator Panel</h1><p class="text-muted">Twoje konto ma uprawnienia moderatora.</p></div>
        <span class="role-badge" aria-label="Rola konta: moderator">Moderator</span>
    </header>
    <nav class="admin-tabs" aria-label="Zakładki panelu moderatora">
        <a class="admin-tab" href="/moderator" <?= $activeTab === 'spots' ? 'aria-current="page"' : '' ?>>Oczekujące spoty (<?= count($pendingSpots) ?>)</a>
        <a class="admin-tab" href="/moderator/photos" <?= $activeTab === 'photos' ? 'aria-current="page"' : '' ?>>Oczekujące zdjęcia (<?= count($pendingImageContributions) ?>)</a>
        <a class="admin-tab" href="/moderator/reports" <?= $activeTab === 'reports' ? 'aria-current="page"' : '' ?>>Zgłoszenia (<?= isset($pendingReports) ? count($pendingReports) : 0 ?>)</a>
    </nav>
    <?php if ($activeTab === 'spots'): ?>
        <section aria-labelledby="pending-spots-heading"><header class="feed-header"><div><h2 id="pending-spots-heading">Oczekujące spoty</h2><p class="text-muted">Sprawdź nowe zgłoszenia społeczności.</p></div></header><?php require __DIR__ . '/partials/pending-spots.html.php'; ?></section>
    <?php elseif ($activeTab === 'photos'): ?>
        <?php require __DIR__ . '/partials/pending-image-contributions.html.php'; ?>
    <?php else: ?>
        <?php require __DIR__ . '/partials/reports.html.php'; ?>
    <?php endif; ?>
</main>
<script src="/js/theme.js" defer></script>
<script src="/js/admin-moderation.js" defer></script>
</body>
</html>
