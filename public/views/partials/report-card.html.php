<?php

declare(strict_types=1);

use App\Model\SpotImage;
use App\View\Format;
use App\View\Lang;

/**
 * Karta zgłoszenia w panelu moderacji (partials/reports.html.php): treść zgłoszenia i formularze decyzji.
 * Zmienne $report i $escalated (karta z sekcji eskalowanych do administratora) ustawia pętla w reports.html.php.
 */
$reportType = $report->getReportType();
$reporterName = $report->getReporterName() ?? Lang::plain('js.spot.unknown_author');
$currentLocation = Format::coordinates($report->getLatitude(), $report->getLongitude());
$proposedLocation = Format::coordinates($report->getProposedLatitude(), $report->getProposedLongitude());
$currentCategories = $report->getSpotCategories();
$photos = $reportImages[$report->getId()] ?? [];
// Zgłoszenie zdjęć pokazuje tylko wskazane zdjęcia. Usunięte zdjęcie znika z report_photos (CASCADE),
// więc pusta lista oznacza, że do weryfikacji nie zostało nic, a nie „wszystkie zdjęcia spotu”.
if ($reportType === 'photo') {
    $selectedPhotoKeys = $report->getProposedPhotoKeys();
    $photos = array_values(array_filter(
        $photos,
        static fn (SpotImage $photo): bool => in_array($photo->getPhotoKey(), $selectedPhotoKeys, true),
    ));
}
$isPhotoReport = $reportType === 'photo';
$resolveLabelKey = $isPhotoReport ? 'reports.resolve_photos' : 'reports.resolve';
$rejectReasonLabelKey = $isPhotoReport ? 'reports.keep_photos_reason' : 'moderation.rejection_reason';
$rejectLabelKey = $isPhotoReport ? 'reports.keep_photos' : 'reports.reject';
?>
<article class="report-card">
    <p class="eyebrow-label"><?= Lang::text('reports.card_label', ['id' => $report->getId(), 'type' => Lang::plain($report->getTypeLabelKey())]) ?></p>
    <h3><a href="/spot/details/<?= $report->getSpotId() ?>"><?= htmlspecialchars($report->getSpotTitle(), ENT_QUOTES, 'UTF-8') ?></a></h3>
    <p class="text-muted"><?= Lang::text('reports.reported_by', ['name' => $reporterName]) ?> · <?= Lang::dateTime($report->getCreatedAt()) ?></p>
    <p><?= nl2br(htmlspecialchars($report->getDescription(), ENT_QUOTES, 'UTF-8')) ?></p>
    <?php if ($currentLocation !== null): ?>
        <p class="text-muted"><?= Lang::text('moderation.location', ['coordinates' => $currentLocation]) ?></p>
    <?php endif; ?>
    <?php if ($reportType === 'location' && $proposedLocation !== null): ?>
        <p class="text-muted"><?= Lang::text('reports.proposed_location', ['coordinates' => $proposedLocation]) ?></p>
        <div
            class="report-location-map"
            role="region"
            id="report-location-map-<?= $report->getId() ?>"
            aria-label="<?= Lang::text('reports.location_map_label') ?>"
        ></div>
    <?php endif; ?>
    <?php if ($reportType === 'delete' && !$escalated && $viewerIsModerator): ?>
        <form action="/reports/escalate" method="post">
            <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="report_id" value="<?= $report->getId() ?>">
            <button class="btn btn-primary" type="submit"><?= Lang::text('spot.details.escalate') ?></button>
        </form>
    <?php elseif ($reportType === 'delete' && $viewerIsAdmin): ?>
        <form class="report-actions" action="/reports/delete-spot" method="post">
            <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="report_id" value="<?= $report->getId() ?>">
            <label><?= Lang::text('reports.owner_message') ?><textarea name="owner_message" maxlength="<?= (int) $reasonMaxLength ?>" required></textarea></label>
            <button class="btn btn-danger" type="submit"><?= Lang::text('spot.delete') ?></button>
        </form>
    <?php elseif ($report->isResolvable()): ?>
        <form class="report-actions" action="/reports/resolve" method="post">
            <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="report_id" value="<?= $report->getId() ?>">
            <?php if ($reportType === 'category'): ?>
                <fieldset class="report-category-fieldset">
                    <legend><?= Lang::text('reports.new_categories') ?></legend>
                    <div class="report-category-options">
                        <?php foreach ($spotCategories as $category): ?>
                            <label>
                                <input
                                    type="checkbox"
                                    name="categories[]"
                                    value="<?= htmlspecialchars($category, ENT_QUOTES, 'UTF-8') ?>"
                                    <?= in_array($category, $currentCategories, true) ? 'checked' : '' ?>
                                >
                                <span><?= Lang::category($category) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>
            <?php elseif ($reportType === 'location'): ?>
                <p class="text-muted"><?= Lang::text('reports.location_resolve_hint') ?></p>
            <?php elseif ($photos === []): ?>
                <p class="text-muted"><?= Lang::text('reports.no_photos_left') ?></p>
            <?php else: ?>
                <p><?= Lang::text('reports.photos_to_delete') ?></p>
                <div class="report-selected-photos">
                    <?php foreach ($photos as $photo): ?>
                        <figure>
                            <img src="<?= htmlspecialchars($photo->getPath(), ENT_QUOTES, 'UTF-8') ?>" alt="<?= Lang::text('reports.photo_to_delete_alt') ?>" loading="lazy">
                            <figcaption><?= $photo->isCover() ? Lang::text('spot.cover_photo') : Lang::text('spot.photo_number', ['id' => (int) $photo->getImageId()]) ?></figcaption>
                        </figure>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <label><?= Lang::text('reports.owner_message') ?><textarea name="owner_message" maxlength="<?= (int) $reasonMaxLength ?>" required></textarea></label>
            <button class="btn btn-primary" type="submit" <?= $isPhotoReport && $photos === [] ? 'disabled' : '' ?>><?= Lang::text($resolveLabelKey) ?></button>
        </form>
    <?php endif; ?>
    <?php if (!$escalated || $viewerIsAdmin): ?>
        <form class="report-actions" action="/reports/reject" method="post">
            <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="report_id" value="<?= $report->getId() ?>">
            <label><?= Lang::text($rejectReasonLabelKey) ?><textarea name="owner_message" maxlength="<?= (int) $reasonMaxLength ?>" required></textarea></label>
            <button class="btn btn-outline" type="submit"><?= Lang::text($rejectLabelKey) ?></button>
        </form>
    <?php endif; ?>
</article>
