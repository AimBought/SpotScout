<?php

declare(strict_types=1);

use App\Model\Report;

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
            <h2 id="reports-heading">Zgłoszenia</h2>
            <p class="text-muted">Rozpatruj zgłoszenia użytkowników dotyczące spotów.</p>
        </div>
    </header>
    <?php if ($pendingReports === []): ?>
        <div class="content-card text-muted">Brak zgłoszeń oczekujących na rozpatrzenie.</div>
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
            <div><h2 id="escalated-reports-heading">Eskalowane do administratora</h2></div>
        </header>
        <?php if ($escalatedReports === []): ?>
            <div class="content-card text-muted">Brak eskalowanych zgłoszeń.</div>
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
