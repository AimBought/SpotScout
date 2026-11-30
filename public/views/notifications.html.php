<?php

declare(strict_types=1);
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <script src="/js/theme-init.js"></script>
    <link rel="stylesheet" href="/css/style.css?v=design-system-2">

</head>
<body>
<?php require __DIR__ . '/partials/header.html.php'; ?>
<main class="page notifications-page">
    <header class="notifications-heading">
        <div><h1>Powiadomienia</h1><p class="text-muted">Pełna historia wiadomości dotyczących Twojego konta i spotów.</p></div>
        <div class="notifications-actions">
            <a class="btn btn-outline" href="/explore">Wróć do Explore</a>
            <?php $unreadOnPage = array_values(array_filter($notifications, static fn ($notification): bool => !$notification->isRead())); ?>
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
                <article class="notification-full-item<?= $notification->isRead() ? '' : ' is-unread' ?>">
                    <p class="notification-full-message"><?= htmlspecialchars($notification->getMessage(), ENT_QUOTES, 'UTF-8') ?></p>
                    <div class="notification-full-meta">
                        <time datetime="<?= htmlspecialchars($notification->getCreatedAt()->format(DATE_ATOM), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($notification->getCreatedAt()->format('d.m.Y H:i'), ENT_QUOTES, 'UTF-8') ?></time>
                        <span class="notification-read-state"><?= $notification->isRead() ? 'Przeczytane' : 'Nowe' ?></span>
                    </div>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>
</main>
<script src="/js/theme.js" defer></script>
</body>
</html>
