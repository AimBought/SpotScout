<?php

declare(strict_types=1);

use App\View\Lang;

$withMap = true;
require __DIR__ . '/partials/document-start.html.php';
?>
<main id="main-content" class="page">
    <header class="feed-header"><div><h1><?= Lang::text('profile.admin_panel') ?></h1></div></header>
    <?php $panelTabsLabel = Lang::plain('panel.admin_tabs_label'); require __DIR__ . '/partials/panel-tabs.html.php'; ?>
    <?php if ($activeTab !== 'users'): ?>
        <?php require __DIR__ . '/partials/moderation-queue.html.php'; ?>
    <?php else: ?>
        <p class="text-muted"><?= Lang::text('admin.users_intro') ?></p>
        <?php if ($roleChangeMessage !== null): ?><p class="form-success" role="status"><?= htmlspecialchars($roleChangeMessage, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
        <section class="content-card admin-table-wrap" aria-label="<?= Lang::text('panel.tab.users') ?>">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th><?= Lang::text('admin.column.user') ?></th>
                        <th><?= Lang::text('auth.email_label') ?></th>
                        <th><?= Lang::text('admin.column.role') ?></th>
                        <th><?= Lang::text('admin.column.action') ?></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <?php // data-label: podpis pola, gdy na telefonie wiersz tabeli wyświetla się jako karta. ?>
                        <td data-label="<?= Lang::text('admin.column.user') ?>"><?= htmlspecialchars($user->getName(), ENT_QUOTES, 'UTF-8') ?></td>
                        <td data-label="<?= Lang::text('auth.email_label') ?>"><?= htmlspecialchars($user->getEmail(), ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="admin-table-role" data-label="<?= Lang::text('admin.column.role') ?>"><?= Lang::text($user->getRoleLabelKey()) ?></td>
                        <td class="admin-table-action" data-label="<?= Lang::text('admin.column.action') ?>">
                            <?php // Własnej roli administrator nie zmienia; serwer i tak odrzuca taką próbę kodem 403. ?>
                            <?php if ($user->getId() === $currentUser->getId()): ?>
                                <span class="text-muted"><?= Lang::text('admin.own_account') ?></span>
                            <?php else: ?>
                            <form class="admin-role-form" action="/admin/role" method="post">
                                <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="user_id" value="<?= $user->getId() ?>">
                                <label class="sr-only" for="role-<?= $user->getId() ?>"><?= Lang::text('admin.role_select_label', ['name' => $user->getName()]) ?></label>
                                <select id="role-<?= $user->getId() ?>" name="role">
                                    <?php foreach ($roles as $roleCode => $roleLabelKey): ?>
                                        <option
                                            value="<?= htmlspecialchars($roleCode, ENT_QUOTES, 'UTF-8') ?>"
                                            <?= $user->getRole() === $roleCode ? 'selected' : '' ?>
                                        ><?= Lang::text($roleLabelKey) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="btn btn-outline" type="submit"><?= Lang::text('common.save') ?></button>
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
