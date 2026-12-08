<?php

declare(strict_types=1);

use App\Model\SpotImage;
use App\View\Format;

/**
 * Karta zgłoszenia w panelu moderacji (partials/reports.html.php): treść zgłoszenia i formularze decyzji.
 * Zmienne $report i $escalated (karta z sekcji eskalowanych do administratora) ustawia pętla w reports.html.php.
 */
$reportType = $report->getReportType();
$reporterName = $report->getReporterName() ?? 'Użytkownik';
$createdAt = $report->getCreatedAt()->format('d.m.Y H:i');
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
$resolveLabel = $isPhotoReport ? 'Usuń wskazane zdjęcia i zamknij' : 'Zastosuj i zamknij zgłoszenie';
$rejectReasonLabel = $isPhotoReport ? 'Powód pozostawienia zdjęć' : 'Powód odrzucenia';
$rejectLabel = $isPhotoReport ? 'Pozostaw zdjęcia i odrzuć zgłoszenie' : 'Odrzuć zgłoszenie';
?>
<article class="report-card">
    <p class="eyebrow-label">Zgłoszenie #<?= $report->getId() ?> · <?= htmlspecialchars($report->getTypeLabel(), ENT_QUOTES, 'UTF-8') ?></p>
    <h3><a href="/spot/details/<?= $report->getSpotId() ?>"><?= htmlspecialchars($report->getSpotTitle(), ENT_QUOTES, 'UTF-8') ?></a></h3>
    <p class="text-muted">Zgłosił: <?= htmlspecialchars($reporterName, ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($createdAt, ENT_QUOTES, 'UTF-8') ?></p>
    <p><?= nl2br(htmlspecialchars($report->getDescription(), ENT_QUOTES, 'UTF-8')) ?></p>
    <?php if ($currentLocation !== null): ?>
        <p class="text-muted">Lokalizacja: <?= htmlspecialchars($currentLocation, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>
    <?php if ($reportType === 'location' && $proposedLocation !== null): ?>
        <p class="text-muted">Proponowana lokalizacja: <?= htmlspecialchars($proposedLocation, ENT_QUOTES, 'UTF-8') ?></p>
        <div class="report-location-map" role="region" id="report-location-map-<?= $report->getId() ?>" aria-label="Mapa obecnej i proponowanej lokalizacji"></div>
    <?php endif; ?>
    <?php if ($reportType === 'delete' && !$escalated && $viewerIsModerator): ?>
        <form action="/reports/escalate" method="post">
            <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="report_id" value="<?= $report->getId() ?>">
            <button class="btn btn-primary" type="submit">Eskaluj do Admina</button>
        </form>
    <?php elseif ($reportType === 'delete' && $viewerIsAdmin): ?>
        <form class="report-actions" action="/reports/delete-spot" method="post">
            <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="report_id" value="<?= $report->getId() ?>">
            <label>Wiadomość dla właściciela<textarea name="owner_message" maxlength="<?= (int) $reasonMaxLength ?>" required></textarea></label>
            <button class="btn btn-danger" type="submit">Usuń spot</button>
        </form>
    <?php elseif ($report->isResolvable()): ?>
        <form class="report-actions" action="/reports/resolve" method="post">
            <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="report_id" value="<?= $report->getId() ?>">
            <?php if ($reportType === 'category'): ?>
                <fieldset class="report-category-fieldset">
                    <legend>Nowe kategorie</legend>
                    <div class="report-category-options">
                        <?php foreach ($spotCategories as $category): ?>
                            <label>
                                <input
                                    type="checkbox"
                                    name="categories[]"
                                    value="<?= htmlspecialchars($category, ENT_QUOTES, 'UTF-8') ?>"
                                    <?= in_array($category, $currentCategories, true) ? 'checked' : '' ?>
                                >
                                <span><?= htmlspecialchars($category, ENT_QUOTES, 'UTF-8') ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>
            <?php elseif ($reportType === 'location'): ?>
                <p class="text-muted">Zatwierdzenie zastosuje lokalizację wskazaną pinezką przez zgłaszającego.</p>
            <?php elseif ($photos === []): ?>
                <p class="text-muted">To zgłoszenie nie zawiera już dostępnych zdjęć do weryfikacji.</p>
            <?php else: ?>
                <p>Zdjęcia zgłoszone do usunięcia:</p>
                <div class="report-selected-photos">
                    <?php foreach ($photos as $photo): ?>
                        <figure>
                            <img src="<?= htmlspecialchars($photo->getPath(), ENT_QUOTES, 'UTF-8') ?>" alt="Zdjęcie wskazane do usunięcia" loading="lazy">
                            <figcaption><?= $photo->isCover() ? 'Zdjęcie główne' : 'Zdjęcie #' . $photo->getImageId() ?></figcaption>
                        </figure>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <label>Wiadomość dla właściciela<textarea name="owner_message" maxlength="<?= (int) $reasonMaxLength ?>" required></textarea></label>
            <button class="btn btn-primary" type="submit" <?= $isPhotoReport && $photos === [] ? 'disabled' : '' ?>><?= htmlspecialchars($resolveLabel, ENT_QUOTES, 'UTF-8') ?></button>
        </form>
    <?php endif; ?>
    <?php if (!$escalated || $viewerIsAdmin): ?>
        <form class="report-actions" action="/reports/reject" method="post">
            <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="report_id" value="<?= $report->getId() ?>">
            <label><?= htmlspecialchars($rejectReasonLabel, ENT_QUOTES, 'UTF-8') ?><textarea name="owner_message" maxlength="<?= (int) $reasonMaxLength ?>" required></textarea></label>
            <button class="btn btn-outline" type="submit"><?= htmlspecialchars($rejectLabel, ENT_QUOTES, 'UTF-8') ?></button>
        </form>
    <?php endif; ?>
</article>
