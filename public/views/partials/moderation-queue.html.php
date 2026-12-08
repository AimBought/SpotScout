<?php

declare(strict_types=1);

/**
 * Zawartość zakładki kolejki moderacji, wspólna dla panelu administratora i moderatora:
 * $activeTab 'spots' (oczekujące spoty), 'photos' (oczekujące zdjęcia) albo 'reports' (zgłoszenia).
 * Dane kolejki pochodzą z App\Service\ModerationQueue.
 */

use App\View\Lang;

?>
<?php if ($activeTab === 'spots'): ?>
    <section aria-labelledby="pending-spots-heading">
        <header class="feed-header">
            <div>
                <h2 id="pending-spots-heading"><?= Lang::text('panel.tab.spots') ?></h2>
                <p class="text-muted"><?= Lang::text('moderation.pending_spots_intro') ?></p>
            </div>
        </header>
        <?php require __DIR__ . '/pending-spots.html.php'; ?>
    </section>
<?php elseif ($activeTab === 'photos'): ?>
    <?php require __DIR__ . '/pending-image-contributions.html.php'; ?>
<?php else: ?>
    <?php require __DIR__ . '/reports.html.php'; ?>
<?php endif; ?>
