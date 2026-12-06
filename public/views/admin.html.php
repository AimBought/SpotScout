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
    <header class="feed-header"><div><h1>Admin Panel</h1></div></header>
    <nav class="admin-tabs" aria-label="Zakładki panelu administracyjnego">
        <a class="admin-tab" href="/admin" <?= $activeTab === 'users' ? 'aria-current="page"' : '' ?>>Użytkownicy</a>
        <a class="admin-tab" href="/admin/moderator" <?= $activeTab === 'spots' ? 'aria-current="page"' : '' ?>>Oczekujące spoty (<?= count($pendingSpots) ?>)</a>
        <a class="admin-tab" href="/admin/photos" <?= $activeTab === 'photos' ? 'aria-current="page"' : '' ?>>Oczekujące zdjęcia (<?= count($pendingImageContributions) ?>)</a>
        <a class="admin-tab" href="/admin/reports" <?= $activeTab === 'reports' ? 'aria-current="page"' : '' ?>>Zgłoszenia (<?= (int) ($reportCount ?? 0) ?>)</a>
    </nav>
    <?php if ($activeTab === 'spots'): ?>
        <section aria-labelledby="pending-spots-heading"><header class="feed-header"><div><h2 id="pending-spots-heading">Oczekujące spoty</h2><p class="text-muted">Sprawdź nowe zgłoszenia społeczności.</p></div></header><?php require __DIR__ . '/partials/pending-spots.html.php'; ?></section>
    <?php elseif ($activeTab === 'photos'): ?>
        <?php require __DIR__ . '/partials/pending-image-contributions.html.php'; ?>
    <?php elseif ($activeTab === 'reports'): ?>
        <?php require __DIR__ . '/partials/reports.html.php'; ?>
    <?php else: ?>
        <p class="text-muted">Zarządzaj rolami użytkowników. Nowa rola działa od następnego wczytania strony przez tego użytkownika.</p>
        <?php if ($roleChangeMessage !== null): ?><p class="form-success" role="status"><?= htmlspecialchars($roleChangeMessage, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
        <section class="content-card admin-table-wrap" aria-label="Użytkownicy">
            <table class="admin-table">
                <thead><tr><th>Użytkownik</th><th>E-mail</th><th>Rola</th><th>Akcja</th></tr></thead>
                <tbody>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <?php // data-label: podpis pola, gdy na telefonie wiersz tabeli wyświetla się jako karta. ?>
                        <td data-label="Użytkownik"><?= htmlspecialchars($user->getName(), ENT_QUOTES, 'UTF-8') ?></td>
                        <td data-label="E-mail"><?= htmlspecialchars($user->getEmail(), ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="admin-table-role" data-label="Rola"><?= htmlspecialchars($user->getRoleLabel(), ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="admin-table-action" data-label="Akcja">
                            <?php // Własnej roli administrator nie zmienia; serwer i tak odrzuca taką próbę kodem 403. ?>
                            <?php if ($user->getId() === $currentUser->getId()): ?>
                                <span class="text-muted">Twoje konto. Rolę może zmienić inny administrator.</span>
                            <?php else: ?>
                            <form class="admin-role-form" action="/admin/role" method="post">
                                <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="user_id" value="<?= $user->getId() ?>">
                                <label class="sr-only" for="role-<?= $user->getId() ?>">Rola użytkownika <?= htmlspecialchars($user->getName(), ENT_QUOTES, 'UTF-8') ?></label>
                                <select id="role-<?= $user->getId() ?>" name="role">
                                    <?php foreach ($roles as $roleCode => $roleLabel): ?>
                                        <option value="<?= htmlspecialchars($roleCode, ENT_QUOTES, 'UTF-8') ?>" <?= $user->getRole() === $roleCode ? 'selected' : '' ?>><?= htmlspecialchars($roleLabel, ENT_QUOTES, 'UTF-8') ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="btn btn-outline" type="submit">Zapisz</button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </section>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/partials/mobile-nav.html.php'; ?>
<?php require __DIR__ . '/partials/site-footer.html.php'; ?>
<script type="module" src="/js/admin-moderation.js"></script>
</body>
</html>
