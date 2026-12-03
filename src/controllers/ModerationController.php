<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Report;
use App\Model\Spot;
use App\Model\SpotCategory;
use App\Repository\NotificationRepository;
use App\Repository\SpotRepository;
use App\Repository\ReportRepository;
use App\Service\ImageUploadService;

final class ModerationController extends AppController
{
    private const MESSAGE_REQUIRED = 'Podaj wiadomość dla użytkownika (od 1 do 1000 znaków).';

    public function __construct(
        private SpotRepository $spots,
        private NotificationRepository $notifications,
        private ReportRepository $reports,
        private ImageUploadService $images,
        array $sharedViewData,
    ) {
        parent::__construct($sharedViewData);
    }

    public function approve(): void
    {
        $spot = $this->validatedPendingSpot();
        if (!$this->spots->approve((int) $spot->getId())) {
            $this->abort(409);
        }
        if ($spot->getUserId() !== null) {
            $this->notifications->create($spot->getUserId(), 'Twój spot „' . $spot->getTitle() . '” został zaakceptowany!');
        }

        $this->redirect($this->queuePath());
    }

    public function reject(): void
    {
        $spot = $this->validatedPendingSpot();
        $reason = trim(is_string($_POST['reason'] ?? null) ? $_POST['reason'] : '');
        if ($reason === '' || mb_strlen($reason) > 1000) {
            $this->abort(400, 'Podaj powód odrzucenia (od 1 do 1000 znaków).');
        }
        if (!$this->spots->reject((int) $spot->getId(), $reason)) {
            $this->abort(409);
        }
        if ($spot->getUserId() !== null) {
            $this->notifications->create($spot->getUserId(), 'Twój spot „' . $spot->getTitle() . '” został odrzucony. Powód: ' . $reason);
        }

        $this->redirect($this->queuePath());
    }

    public function approveImage(): void
    {
        $contribution = $this->validatedPendingImageContribution();
        $result = $this->spots->moderateImageContribution($contribution['id'], true);
        if ($result === null) {
            $this->abort(409);
        }
        if ($result['contributor_user_id'] !== null) {
            $this->notifications->create(
                $result['contributor_user_id'],
                'Your photo contribution to "' . $contribution['spot_title'] . '" was approved.'
            );
        }
        $this->redirect($this->photoQueuePath());
    }

    public function rejectImage(): void
    {
        $contribution = $this->validatedPendingImageContribution();
        $result = $this->spots->moderateImageContribution($contribution['id'], false);
        if ($result === null) {
            $this->abort(409);
        }
        if ($result['contributor_user_id'] !== null) {
            $this->notifications->create(
                $result['contributor_user_id'],
                'Your photo contribution to "' . $contribution['spot_title'] . '" was rejected.'
            );
        }
        $this->redirect($this->photoQueuePath());
    }

    public function resolveReport(): void
    {
        $report = $this->validatedReport(['pending'], ['admin', 'moderator']);
        $type = $report->getReportType();
        if (!in_array($type, ['category', 'location', 'photo'], true)) { $this->abort(400, 'Tego typu zgłoszenia nie można rozwiązać zmianą spotu.'); }
        $message = trim(is_string($_POST['owner_message'] ?? null) ? $_POST['owner_message'] : '');
        if ($message === '' || mb_strlen($message) > 1000) { $this->abort(400, self::MESSAGE_REQUIRED); }
        $spotId = $report->getSpotId();
        if ($type === 'category') {
            $submittedCategories = $_POST['categories'] ?? [];
            $categories = is_array($submittedCategories) ? array_values(array_unique(array_filter($submittedCategories, 'is_string'))) : [];
            if ($categories === [] || array_diff($categories, SpotCategory::values()) !== []) { $this->abort(400, 'Wybierz co najmniej jedną prawidłową kategorię.'); }
            $updated = $this->spots->updateCategory($spotId, $categories);
        } elseif ($type === 'location') {
            $latitude = $report->getProposedLatitude();
            $longitude = $report->getProposedLongitude();
            if ($latitude === null || $longitude === null) { $this->abort(400, 'Zgłoszenie nie zawiera proponowanej lokalizacji.'); }
            $updated = $this->spots->updateLocation($spotId, $latitude, $longitude);
        } else {
            $photoKeys = $report->getProposedPhotoKeys();
            if ($photoKeys === []) { $this->abort(400, 'Zgłoszenie nie wskazuje żadnych zdjęć.'); }
            foreach ($photoKeys as $photoKey) {
                $path = $this->spots->deleteReportedPhoto($spotId, $photoKey);
                if ($path === null) { $this->abort(409); }
                $this->images->delete($path);
            }
            $updated = true;
        }
        if (!$updated || !$this->reports->updateStatus($report->getId(), 'resolved')) { $this->abort(409); }
        if ($report->getOwnerId() !== null) {
            $this->notifications->create($report->getOwnerId(), 'Twój spot "' . $report->getSpotTitle() . '" został zmodyfikowany przez moderację. Powód: ' . $message);
        }
        $this->redirect($this->reportsQueuePath());
    }

    public function escalateReport(): void
    {
        $report = $this->validatedReport(['pending'], ['moderator']);
        if ($report->getReportType() !== 'delete') { $this->abort(400, 'Do administratora można eskalować tylko zgłoszenia usunięcia spotu.'); }
        if (!$this->reports->updateStatus($report->getId(), 'escalated')) { $this->abort(409); }
        $this->notifications->notifyAdmins('Spot "' . $report->getSpotTitle() . '" został oznaczony do usunięcia. (#' . $report->getSpotId() . ')');
        $this->redirect($this->reportsQueuePath());
    }

    public function deleteReportedSpot(): void
    {
        $report = $this->validatedReport(['pending', 'escalated'], ['admin']);
        if ($report->getReportType() !== 'delete') { $this->abort(400, 'To zgłoszenie nie dotyczy usunięcia spotu.'); }
        $reason = trim(is_string($_POST['owner_message'] ?? null) ? $_POST['owner_message'] : '');
        if ($reason === '' || mb_strlen($reason) > 1000) { $this->abort(400, self::MESSAGE_REQUIRED); }
        $spot = $this->spots->find($report->getSpotId());
        if ($spot === null) { $this->abort(404, 'Spot o tym identyfikatorze nie istnieje.'); }
        if ($report->getOwnerId() !== null) {
            $this->notifications->create($report->getOwnerId(), 'Twój spot "' . $report->getSpotTitle() . '" został usunięty przez administratora. Powód: ' . $reason);
        }
        // reports.spot_id ma ON DELETE CASCADE, więc zgłoszenie zamykamy przed usunięciem spotu.
        $this->reports->updateStatus($report->getId(), 'resolved');
        $paths = $this->spots->findImagePaths($spot->getId() ?? 0, $spot->getImagePath());
        $this->spots->delete($report->getSpotId());
        $this->images->deleteAll($paths);
        $this->redirect('/admin/reports');
    }

    public function rejectReport(): void
    {
        $report = $this->validatedReport(['pending', 'escalated'], ['admin', 'moderator']);
        if ($this->hasRole('moderator') && $report->getStatus() === 'escalated') { $this->abort(403, 'Eskalowane zgłoszenia rozpatruje administrator.'); }
        $message = trim(is_string($_POST['owner_message'] ?? null) ? $_POST['owner_message'] : '');
        if ($message === '' || mb_strlen($message) > 1000) { $this->abort(400, self::MESSAGE_REQUIRED); }
        if (!$this->reports->updateStatus($report->getId(), 'rejected')) { $this->abort(409); }
        $this->notifications->create($report->getReporterId(), 'Twoje zgłoszenie dotyczące spotu "' . $report->getSpotTitle() . '" zostało odrzucone. Powód: ' . $message);
        $this->redirect($this->reportsQueuePath());
    }

    /** Sprawdza uprawnienia, token CSRF i stan spotu przed decyzją moderatora. */
    private function validatedPendingSpot(): Spot
    {
        $this->requireRole(['admin', 'moderator']);
        $this->requireCsrfToken();

        $spotId = filter_var($_POST['spot_id'] ?? null, FILTER_VALIDATE_INT);
        if ($spotId === false || $spotId < 1) {
            $this->abort(400, 'Nieprawidłowy identyfikator spotu.');
        }
        $spot = $this->spots->find((int) $spotId);
        if ($spot === null || $spot->getStatus() !== 'pending') {
            $this->abort(404, 'Nie ma oczekującego spotu o tym identyfikatorze.');
        }
        if ($this->hasRole('moderator') && $spot->getUserId() === (int) $_SESSION['user_id']) {
            $this->abort(403, 'Moderator nie może zatwierdzać własnych spotów.');
        }

        return $spot;
    }

    /** @return array{id:int, spot_id:int, image_path:string, spot_title:string, contributor_user_id:?int, contributor_name:?string} */
    private function validatedPendingImageContribution(): array
    {
        $this->requireRole(['admin', 'moderator']);
        $this->requireCsrfToken();
        $imageId = filter_var($_POST['image_id'] ?? null, FILTER_VALIDATE_INT);
        if ($imageId === false || $imageId < 1) {
            $this->abort(400, 'Nieprawidłowy identyfikator zdjęcia.');
        }
        $contribution = $this->spots->findPendingImageContribution((int) $imageId);
        if ($contribution === null) {
            $this->abort(404, 'Nie ma oczekującego zdjęcia o tym identyfikatorze.');
        }
        if ($this->hasRole('moderator') && $contribution['contributor_user_id'] === (int) $_SESSION['user_id']) {
            $this->abort(403, 'Moderator nie może zatwierdzać własnych zdjęć.');
        }

        return $contribution;
    }

    /**
     * @param array<int, string> $statuses Stany zgłoszenia, w których akcja jest dozwolona
     * @param array<int, string> $roles    Role, które mogą wykonać akcję
     */
    private function validatedReport(array $statuses, array $roles): Report
    {
        $this->requireRole($roles);
        $this->requireCsrfToken();
        $id = filter_var($_POST['report_id'] ?? null, FILTER_VALIDATE_INT);
        if ($id === false || $id < 1) { $this->abort(400, 'Nieprawidłowy identyfikator zgłoszenia.'); }
        $report = $this->reports->find((int) $id);
        if ($report === null || !in_array($report->getStatus(), $statuses, true)) { $this->abort(404, 'Nie ma otwartego zgłoszenia o tym identyfikatorze.'); }

        return $report;
    }

    private function queuePath(): string
    {
        return $this->hasRole('admin') ? '/admin/moderator' : '/moderator';
    }

    private function photoQueuePath(): string
    {
        return $this->hasRole('admin') ? '/admin/photos' : '/moderator/photos';
    }

    private function reportsQueuePath(): string
    {
        return $this->hasRole('admin') ? '/admin/reports' : '/moderator/reports';
    }
}
