<?php

declare(strict_types=1);

use App\Model\Report;
use App\View\Lang;

/**
 * Zgłoszenia w panelu moderacji: oczekujące i (dla administratora) eskalowane. Kartę zgłoszenia
 * renderuje partials/report-card.html.php. Dane map zgłoszeń lokalizacji trafiają do $pageData,
 * a blok JSON wstawia partials/document-end.html.php.
 */
$viewerIsAdmin = $currentUser?->isAdmin() ?? false;
$viewerIsModerator = $currentUser?->isModerator() ?? false;
?>
<section aria-labelledby="reports-heading">
    <header class="feed-header">
        <div>
            <h2 id="reports-heading"><?= Lang::text('panel.tab.reports') ?></h2>
            <p class="text-muted"><?= Lang::text('reports.intro') ?></p>
        </div>
    </header>
    <?php if ($pendingReports === []): ?>
        <div class="content-card text-muted"><?= Lang::text('reports.none_pending') ?></div>
    <?php else: ?>
        <div class="reports-grid">
            <?php foreach ($pendingReports as $report): ?>
                <?php $escalated = false; require __DIR__ . '/report-card.html.php'; ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php if ($viewerIsAdmin): ?>
    <section aria-labelledby="escalated-reports-heading">
        <header class="feed-header">
            <div><h2 id="escalated-reports-heading"><?= Lang::text('reports.escalated_heading') ?></h2></div>
        </header>
        <?php if ($escalatedReports === []): ?>
            <div class="content-card text-muted"><?= Lang::text('reports.none_escalated') ?></div>
        <?php else: ?>
            <div class="reports-grid">
                <?php foreach ($escalatedReports as $report): ?>
                    <?php $escalated = true; require __DIR__ . '/report-card.html.php'; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>
<?php
$locationReports = array_filter(
    [...$pendingReports, ...$escalatedReports],
    static fn (Report $report): bool => $report->getReportType() === 'location'
        && $report->getProposedLatitude() !== null
        && $report->getProposedLongitude() !== null,
);
$pageData['report-location-map-data'] = array_values(array_map(
    static fn (Report $report): array => [
        'id' => $report->getId(),
        'current' => [$report->getLatitude(), $report->getLongitude()],
        'proposed' => [$report->getProposedLatitude(), $report->getProposedLongitude()],
    ],
    $locationReports,
));
