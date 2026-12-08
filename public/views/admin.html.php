<?php

declare(strict_types=1);

$withMap = true;
require __DIR__ . '/partials/document-start.html.php';
?>
<main id="main-content" class="page">
    <header class="feed-header"><div><h1>Admin Panel</h1></div></header>
    <?php $panelTabsLabel = 'Zakładki panelu administracyjnego'; require __DIR__ . '/partials/panel-tabs.html.php'; ?>
    <?php if ($activeTab !== 'users'): ?>
        <?php require __DIR__ . '/partials/moderation-queue.html.php'; ?>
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
                                        <option
                                            value="<?= htmlspecialchars($roleCode, ENT_QUOTES, 'UTF-8') ?>"
                                            <?= $user->getRole() === $roleCode ? 'selected' : '' ?>
                                        ><?= htmlspecialchars($roleLabel, ENT_QUOTES, 'UTF-8') ?></option>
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
<?php
$pageScripts = ['/js/admin-moderation.js'];
require __DIR__ . '/partials/document-end.html.php';
