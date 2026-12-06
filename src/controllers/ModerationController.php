<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\ImageContribution;
use App\Model\Report;
use App\Model\Spot;
use App\Model\SpotCategory;
use App\Model\User;
use App\Repository\NotificationRepositoryInterface;
use App\Repository\ReportRepositoryInterface;
use App\Repository\SpotRepositoryInterface;
use App\Service\ImageStorageInterface;
use App\Service\SpotService;
use App\Service\UserSession;

/** Decyzje moderacji: zatwierdzanie spotów i zdjęć oraz rozpatrywanie zgłoszeń. */
final class ModerationController extends AppController
{
    private const MESSAGE_REQUIRED = 'Podaj wiadomość dla użytkownika (od 1 do 1000 znaków).';
    private const STAFF = [User::ROLE_ADMIN, User::ROLE_MODERATOR];

    public function __construct(
        private readonly SpotRepositoryInterface $spots,
        private readonly NotificationRepositoryInterface $notifications,
        private readonly ReportRepositoryInterface $reports,
        private readonly ImageStorageInterface $images,
        private readonly SpotService $spotService,
        UserSession $session,
        array $sharedViewData,
    ) {
        parent::__construct($session, $sharedViewData);
    }

    public function approve(): void
    {
        $spot = $this->validatedPendingSpot();
        if (!$this->spots->approve($spot->getId())) {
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
        if (!$this->spots->reject($spot->getId(), $reason)) {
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
        $moderated = $this->spots->moderateImageContribution($contribution->getId(), true) ?? $this->abort(409);
        if ($moderated->getContributorUserId() !== null) {
            $this->notifications->create(
                $moderated->getContributorUserId(),
                'Your photo contribution to "' . $moderated->getSpotTitle() . '" was approved.'
            );
        }
        $this->redirect($this->photoQueuePath());
    }

    public function rejectImage(): void
    {
        $contribution = $this->validatedPendingImageContribution();
        $moderated = $this->spots->moderateImageContribution($contribution->getId(), false) ?? $this->abort(409);
        if ($moderated->getContributorUserId() !== null) {
            $this->notifications->create(
                $moderated->getContributorUserId(),
                'Your photo contribution to "' . $moderated->getSpotTitle() . '" was rejected.'
            );
        }
        $this->redirect($this->photoQueuePath());
    }

    public function resolveReport(): void
    {
        $report = $this->validatedReport(['pending'], self::STAFF);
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
        $report = $this->validatedReport(['pending'], [User::ROLE_MODERATOR]);
        if ($report->getReportType() !== 'delete') { $this->abort(400, 'Do administratora można eskalować tylko zgłoszenia usunięcia spotu.'); }
        if (!$this->reports->updateStatus($report->getId(), 'escalated')) { $this->abort(409); }
        $this->notifications->notifyAdmins('Spot "' . $report->getSpotTitle() . '" został oznaczony do usunięcia. (#' . $report->getSpotId() . ')');
        $this->redirect($this->reportsQueuePath());
    }

    public function deleteReportedSpot(): void
    {
        $report = $this->validatedReport(['pending', 'escalated'], [User::ROLE_ADMIN]);
        if ($report->getReportType() !== 'delete') { $this->abort(400, 'To zgłoszenie nie dotyczy usunięcia spotu.'); }
        $reason = trim(is_string($_POST['owner_message'] ?? null) ? $_POST['owner_message'] : '');
        if ($reason === '' || mb_strlen($reason) > 1000) { $this->abort(400, self::MESSAGE_REQUIRED); }
        $spot = $this->spots->find($report->getSpotId()) ?? $this->abort(404, 'Spot o tym identyfikatorze nie istnieje.');

        // Zgłoszenie znika razem ze spotem: reports.spot_id ma ON DELETE CASCADE. Wcześniejsze
        // oznaczenie zgłoszenia jako rozwiązanego niczego by nie zmieniło, a przy nieudanym
        // usunięciu zostawiłoby „rozwiązane” zgłoszenie przy istniejącym spocie.
        if (!$this->spotService->delete($spot, $this->requireLogin(), $reason)) { $this->abort(409); }
        $this->redirect('/admin/reports');
    }

    public function rejectReport(): void
    {
        $report = $this->validatedReport(['pending', 'escalated'], self::STAFF);
        if ($this->hasRole(User::ROLE_MODERATOR) && $report->getStatus() === 'escalated') { $this->abort(403, 'Eskalowane zgłoszenia rozpatruje administrator.'); }
        $message = trim(is_string($_POST['owner_message'] ?? null) ? $_POST['owner_message'] : '');
        if ($message === '' || mb_strlen($message) > 1000) { $this->abort(400, self::MESSAGE_REQUIRED); }
        if (!$this->reports->updateStatus($report->getId(), 'rejected')) { $this->abort(409); }
        // Po usunięciu konta zgłaszającego (ON DELETE SET NULL) nie ma komu wysłać powiadomienia.
        if ($report->getReporterId() !== null) {
            $this->notifications->create($report->getReporterId(), 'Twoje zgłoszenie dotyczące spotu "' . $report->getSpotTitle() . '" zostało odrzucone. Powód: ' . $message);
        }
        $this->redirect($this->reportsQueuePath());
    }

    /** Sprawdza uprawnienia, token CSRF i stan spotu przed decyzją moderatora. */
    private function validatedPendingSpot(): Spot
    {
        $moderator = $this->requireRole(self::STAFF);
        $this->requireCsrfToken();

        $spotId = filter_var($_POST['spot_id'] ?? null, FILTER_VALIDATE_INT);
        if ($spotId === false || $spotId < 1) {
            $this->abort(400, 'Nieprawidłowy identyfikator spotu.');
        }
        $spot = $this->spots->find((int) $spotId);
        if ($spot === null || $spot->getStatus() !== 'pending') {
            $this->abort(404, 'Nie ma oczekującego spotu o tym identyfikatorze.');
        }
        if (!$moderator->isAdmin() && $spot->isOwnedBy($moderator->getId())) {
            $this->abort(403, 'Moderator nie może zatwierdzać własnych spotów.');
        }

        return $spot;
    }

    private function validatedPendingImageContribution(): ImageContribution
    {
        $moderator = $this->requireRole(self::STAFF);
        $this->requireCsrfToken();
        $imageId = filter_var($_POST['image_id'] ?? null, FILTER_VALIDATE_INT);
        if ($imageId === false || $imageId < 1) {
            $this->abort(400, 'Nieprawidłowy identyfikator zdjęcia.');
        }
        $contribution = $this->spots->findPendingImageContribution((int) $imageId)
            ?? $this->abort(404, 'Nie ma oczekującego zdjęcia o tym identyfikatorze.');
        if (!$moderator->isAdmin() && $contribution->getContributorUserId() === $moderator->getId()) {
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
        return $this->hasRole(User::ROLE_ADMIN) ? '/admin/moderator' : '/moderator';
    }

    private function photoQueuePath(): string
    {
        return $this->hasRole(User::ROLE_ADMIN) ? '/admin/photos' : '/moderator/photos';
    }

    private function reportsQueuePath(): string
    {
        return $this->hasRole(User::ROLE_ADMIN) ? '/admin/reports' : '/moderator/reports';
    }
}
