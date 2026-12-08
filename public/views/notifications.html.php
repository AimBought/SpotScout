<?php

declare(strict_types=1);

use App\View\Lang;

require __DIR__ . '/partials/document-start.html.php';
?>
<main id="main-content" class="page notifications-page">
    <header class="feed-header">
        <div><h1><?= Lang::text('header.notifications') ?></h1><p class="text-muted"><?= Lang::text('notifications.intro') ?></p></div>
        <div class="notifications-actions">
            <a class="btn btn-outline" href="/explore"><?= Lang::text('error.link.explore') ?></a>
            <?php $unreadOnPage = array_values(array_filter($notifications, static fn (\App\Model\Notification $notification): bool => !$notification->isRead())); ?>
            <?php if ($unreadOnPage !== []): ?>
                <form action="/notifications/read" method="post">
                    <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="return_to" value="/notifications">
                    <?php foreach ($unreadOnPage as $notification): ?><input type="hidden" name="notification_ids[]" value="<?= $notification->getId() ?>"><?php endforeach; ?>
                    <button class="btn btn-primary" type="submit"><?= Lang::text('notifications.mark_all_read') ?></button>
                </form>
            <?php endif; ?>
        </div>
    </header>
    <section class="notifications-list" aria-label="<?= Lang::text('notifications.list_label') ?>">
        <?php if ($notifications === []): ?>
            <p class="notifications-empty"><?= Lang::text('notifications.empty') ?></p>
        <?php else: ?>
            <?php foreach ($notifications as $notification): ?>
                <div class="notification-full-item<?= $notification->isRead() ? '' : ' is-unread' ?>">
                    <p class="notification-full-message"><?= Lang::message($notification->getMessage()) ?></p>
                    <div class="notification-full-meta">
                        <time
                            datetime="<?= htmlspecialchars($notification->getCreatedAt()->format(DATE_ATOM), ENT_QUOTES, 'UTF-8') ?>"
                        ><?= Lang::dateTime($notification->getCreatedAt()) ?></time>
                        <span class="notification-read-state"><?= Lang::text($notification->isRead() ? 'notifications.read' : 'notifications.new') ?></span>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>
</main>
<?php
require __DIR__ . '/partials/document-end.html.php';
