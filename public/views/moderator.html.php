<?php

declare(strict_types=1);
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($pageLang, ENT_QUOTES, 'UTF-8') ?>">
<head>
<?php $withMap = true; require __DIR__ . '/partials/head.html.php'; ?>
</head>
<body>
<?php require __DIR__ . '/partials/header.html.php'; ?>
<main id="main-content" class="page">
    <header class="feed-header">
        <div><h1>Moderator Panel</h1><p class="text-muted">Twoje konto ma uprawnienia moderatora.</p></div>
        <span class="role-badge"><span class="sr-only">Rola konta: </span>Moderator</span>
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
<?php require __DIR__ . '/partials/mobile-nav.html.php'; ?>
<?php require __DIR__ . '/partials/site-footer.html.php'; ?>
<script type="module" src="/js/admin-moderation.js"></script>
</body>
</html>
