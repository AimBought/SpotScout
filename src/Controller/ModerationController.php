<?php

declare(strict_types=1);

namespace App\Controller;

use App\I18n\Message;
use App\I18n\Translator;
use App\Model\ImageContribution;
use App\Model\Report;
use App\Model\Spot;
use App\Model\SpotCategory;
use App\Model\User;
use App\Repository\NotificationRepositoryInterface;
use App\Repository\ReportRepositoryInterface;
use App\Repository\SpotRepositoryInterface;
use App\Service\ImageStorageInterface;
use App\Service\ModerationPanel;
use App\Service\SpotService;
use App\Service\UserSession;

/** Decyzje moderacji: zatwierdzanie spotów i zdjęć oraz rozpatrywanie zgłoszeń. */
final class ModerationController extends AppController
{
    private const REJECTION_REASON_REQUIRED = 'validation.rejection_reason_required';
    private const MESSAGE_REQUIRED = 'validation.owner_message_required';
    private const STAFF = [User::ROLE_ADMIN, User::ROLE_MODERATOR];

    public function __construct(
        private readonly SpotRepositoryInterface $spots,
        private readonly NotificationRepositoryInterface $notifications,
        private readonly ReportRepositoryInterface $reports,
        private readonly ImageStorageInterface $images,
        private readonly SpotService $spotService,
        UserSession $session,
        Translator $translator,
        array $sharedViewData,
    ) {
        parent::__construct($session, $translator, $sharedViewData);
    }

    public function approve(): void
    {
        [$moderator, $spot] = $this->validatedPendingSpot();
        if (!$this->spots->approve($spot->getId())) {
            $this->abort(409);
        }
        if ($spot->getUserId() !== null) {
            $this->notifications->create(
                $spot->getUserId(),
                new Message('notification.spot_approved', ['title' => $spot->getTitle()]),
            );
        }

        $this->redirect(ModerationPanel::pathFor($moderator, 'spots'));
    }

    public function reject(): void
    {
        [$moderator, $spot] = $this->validatedPendingSpot();
        $reason = $this->requireReason('reason', self::REJECTION_REASON_REQUIRED);
        if (!$this->spots->reject($spot->getId(), $reason)) {
            $this->abort(409);
        }
        if ($spot->getUserId() !== null) {
            $this->notifications->create(
                $spot->getUserId(),
                new Message('notification.spot_rejected', ['title' => $spot->getTitle(), 'reason' => $reason]),
            );
        }

        $this->redirect(ModerationPanel::pathFor($moderator, 'spots'));
    }

    public function approveImage(): void
    {
        $this->moderateImage(true);
    }

    public function rejectImage(): void
    {
        $this->moderateImage(false);
    }

    public function resolveReport(): void
    {
        [$moderator, $report] = $this->validatedReport(['pending'], self::STAFF);
        if (!$report->isResolvable()) {
            $this->abort(400, 'error.report_not_resolvable');
        }
        $message = $this->requireReason('owner_message', self::MESSAGE_REQUIRED);
        $updated = match ($report->getReportType()) {
            'category' => $this->applyProposedCategories($report),
            'location' => $this->applyProposedLocation($report),
            default => $this->deleteProposedPhotos($report),
        };
        if (!$updated || !$this->reports->updateStatus($report->getId(), 'resolved')) {
            $this->abort(409);
        }
        if ($report->getOwnerId() !== null) {
            $this->notifications->create(
                $report->getOwnerId(),
                new Message(
                    'notification.spot_modified_by_report',
                    ['title' => $report->getSpotTitle(), 'reason' => $message],
                ),
            );
        }
        $this->redirect(ModerationPanel::pathFor($moderator, 'reports'));
    }

    public function escalateReport(): void
    {
        [$moderator, $report] = $this->validatedReport(['pending'], [User::ROLE_MODERATOR]);
        if ($report->getReportType() !== 'delete') {
            $this->abort(400, 'error.report_escalate_delete_only');
        }
        if (!$this->reports->updateStatus($report->getId(), 'escalated')) {
            $this->abort(409);
        }
        $this->notifications->notifyAdmins(
            new Message(
                'notification.spot_escalated',
                ['title' => $report->getSpotTitle(), 'id' => $report->getSpotId()],
            ),
        );
        $this->redirect(ModerationPanel::pathFor($moderator, 'reports'));
    }

    public function deleteReportedSpot(): void
    {
        [$admin, $report] = $this->validatedReport(['pending', 'escalated'], [User::ROLE_ADMIN]);
        if ($report->getReportType() !== 'delete') {
            $this->abort(400, 'error.report_not_delete');
        }
        $reason = $this->requireReason('owner_message', self::MESSAGE_REQUIRED);
        $spot = $this->spots->find($report->getSpotId()) ?? $this->abort(404, self::SPOT_NOT_FOUND);

        // Zgłoszenie znika razem ze spotem: reports.spot_id ma ON DELETE CASCADE. Wcześniejsze
        // oznaczenie zgłoszenia jako rozwiązanego niczego by nie zmieniło, a przy nieudanym
        // usunięciu zostawiłoby „rozwiązane” zgłoszenie przy istniejącym spocie.
        if (!$this->spotService->delete($spot, $admin, $reason)) {
            $this->abort(409);
        }
        $this->redirect(ModerationPanel::pathFor($admin, 'reports'));
    }

    public function rejectReport(): void
    {
        [$moderator, $report] = $this->validatedReport(['pending', 'escalated'], self::STAFF);
        if ($moderator->isModerator() && $report->getStatus() === 'escalated') {
            $this->abort(403, 'error.report_escalated_admin_only');
        }
        $message = $this->requireReason('owner_message', self::MESSAGE_REQUIRED);
        if (!$this->reports->updateStatus($report->getId(), 'rejected')) {
            $this->abort(409);
        }
        // Po usunięciu konta zgłaszającego (ON DELETE SET NULL) nie ma komu wysłać powiadomienia.
        if ($report->getReporterId() !== null) {
            $this->notifications->create(
                $report->getReporterId(),
                new Message('notification.report_rejected', ['title' => $report->getSpotTitle(), 'reason' => $message]),
            );
        }
        $this->redirect(ModerationPanel::pathFor($moderator, 'reports'));
    }

    /** Zatwierdza albo odrzuca oczekujące zdjęcie i powiadamia jego autora. */
    private function moderateImage(bool $approve): void
    {
        [$moderator, $contribution] = $this->validatedPendingImageContribution();
        $moderated = $this->spots->moderateImageContribution($contribution->getId(), $approve) ?? $this->abort(409);
        if ($moderated->getContributorUserId() !== null) {
            $this->notifications->create(
                $moderated->getContributorUserId(),
                new Message(
                    $approve ? 'notification.photo_approved' : 'notification.photo_rejected',
                    ['title' => $moderated->getSpotTitle()],
                ),
            );
        }
        $this->redirect(ModerationPanel::pathFor($moderator, 'photos'));
    }

    /** Zgłoszenie kategorii: moderator zatwierdza kategorie zaznaczone w formularzu (mogą różnić się od propozycji). */
    private function applyProposedCategories(Report $report): bool
    {
        $categories = $this->postStringList('categories');
        if (!SpotCategory::isValidSelection($categories)) {
            $this->abort(400, SpotCategory::SELECTION_ERROR);
        }

        return $this->spots->updateCategories($report->getSpotId(), $categories);
    }

    /** Zgłoszenie lokalizacji: spot dostaje współrzędne wskazane pinezką przez zgłaszającego. */
    private function applyProposedLocation(Report $report): bool
    {
        $latitude = $report->getProposedLatitude();
        $longitude = $report->getProposedLongitude();
        if ($latitude === null || $longitude === null) {
            $this->abort(400, 'error.report_no_location');
        }

        return $this->spots->updateLocation($report->getSpotId(), $latitude, $longitude);
    }

    /** Zgłoszenie zdjęć: usuwa wskazane zdjęcia razem z plikami. Zdjęcie usunięte w międzyczasie daje 409. */
    private function deleteProposedPhotos(Report $report): bool
    {
        $photoKeys = $report->getProposedPhotoKeys();
        if ($photoKeys === []) {
            $this->abort(400, 'error.report_no_photos');
        }
        foreach ($photoKeys as $photoKey) {
            $removed = $this->spots->deletePublishedPhoto($report->getSpotId(), $photoKey) ?? $this->abort(409);
            $this->images->delete($removed->getImagePath());
        }

        return true;
    }

    /**
     * Sprawdza uprawnienia, token CSRF i stan spotu przed decyzją moderatora.
     *
     * @return array{0: User, 1: Spot} Moderator i oczekujący spot
     */
    private function validatedPendingSpot(): array
    {
        $moderator = $this->requireRole(self::STAFF);
        $this->requireCsrfToken();

        $spotId = $this->requirePostId('spot_id', 'error.invalid_spot_id');
        $spot = $this->spots->find($spotId);
        if ($spot === null || !$spot->isPending()) {
            $this->abort(404, 'error.pending_spot_not_found');
        }
        if (!$moderator->isAdmin() && $spot->isOwnedBy($moderator->getId())) {
            $this->abort(403, 'error.moderator_own_spot');
        }

        return [$moderator, $spot];
    }

    /** @return array{0: User, 1: ImageContribution} Moderator i oczekujące zdjęcie */
    private function validatedPendingImageContribution(): array
    {
        $moderator = $this->requireRole(self::STAFF);
        $this->requireCsrfToken();
        $imageId = $this->requirePostId('image_id', 'error.invalid_image_id');
        $contribution = $this->spots->findPendingImageContribution($imageId)
            ?? $this->abort(404, 'error.pending_image_not_found');
        if (!$moderator->isAdmin() && $contribution->getContributorUserId() === $moderator->getId()) {
            $this->abort(403, 'error.moderator_own_image');
        }

        return [$moderator, $contribution];
    }

    /**
     * @param array<int, string> $statuses Stany zgłoszenia, w których akcja jest dozwolona
     * @param array<int, string> $roles    Role, które mogą wykonać akcję
     *
     * @return array{0: User, 1: Report} Wykonujący akcję i otwarte zgłoszenie
     */
    private function validatedReport(array $statuses, array $roles): array
    {
        $user = $this->requireRole($roles);
        $this->requireCsrfToken();
        $id = $this->requirePostId('report_id', 'error.invalid_report_id');
        $report = $this->reports->find($id);
        if ($report === null || !in_array($report->getStatus(), $statuses, true)) {
            $this->abort(404, 'error.open_report_not_found');
        }

        return [$user, $report];
    }
}
