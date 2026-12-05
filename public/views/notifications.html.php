<?php

declare(strict_types=1);
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($pageLang, ENT_QUOTES, 'UTF-8') ?>">
<head>
<?php require __DIR__ . '/partials/head.html.php'; ?>
</head>
<body>
<?php require __DIR__ . '/partials/header.html.php'; ?>
<main id="main-content" class="page notifications-page">
    <header class="feed-header">
        <div><h1>Powiadomienia</h1><p class="text-muted">Pełna historia wiadomości dotyczących Twojego konta i spotów.</p></div>
        <div class="notifications-actions">
            <a class="btn btn-outline" href="/explore">Wróć do Explore</a>
            <?php $unreadOnPage = array_values(array_filter($notifications, static fn (\App\Model\Notification $notification): bool => !$notification->isRead())); ?>
            <?php if ($unreadOnPage !== []): ?>
                <form action="/notifications/read" method="post">
                    <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="return_to" value="/notifications">
                    <?php foreach ($unreadOnPage as $notification): ?><input type="hidden" name="notification_ids[]" value="<?= $notification->getId() ?>"><?php endforeach; ?>
                    <button class="btn btn-primary" type="submit">Oznacz wszystkie jako przeczytane</button>
                </form>
            <?php endif; ?>
        </div>
    </header>
    <section class="notifications-list" aria-label="Lista powiadomień">
        <?php if ($notifications === []): ?>
            <p class="notifications-empty">Nie masz jeszcze żadnych powiadomień.</p>
        <?php else: ?>
            <?php foreach ($notifications as $notification): ?>
                <div class="notification-full-item<?= $notification->isRead() ? '' : ' is-unread' ?>">
                    <p class="notification-full-message"><?= htmlspecialchars($notification->getMessage(), ENT_QUOTES, 'UTF-8') ?></p>
                    <div class="notification-full-meta">
                        <time datetime="<?= htmlspecialchars($notification->getCreatedAt()->format(DATE_ATOM), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($notification->getCreatedAt()->format('d.m.Y H:i'), ENT_QUOTES, 'UTF-8') ?></time>
                        <span class="notification-read-state"><?= $notification->isRead() ? 'Przeczytane' : 'Nowe' ?></span>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>
</main>
<?php require __DIR__ . '/partials/mobile-nav.html.php'; ?>
<?php require __DIR__ . '/partials/site-footer.html.php'; ?>
</body>
</html>
