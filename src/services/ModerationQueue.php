<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\ImageContribution;
use App\Model\ImageContributionGroup;
use App\Model\Report;
use App\Model\Spot;
use App\Model\SpotImage;
use App\Model\User;
use App\Repository\ReportRepositoryInterface;
use App\Repository\SpotRepositoryInterface;

/**
 * Dane kolejki moderacji wspólne dla panelu administratora i moderatora:
 * oczekujące spoty, zdjęcia i zgłoszenia razem ze zdjęciami potrzebnymi do decyzji.
 */
final class ModerationQueue
{
    public function __construct(
        private readonly SpotRepositoryInterface $spots,
        private readonly ReportRepositoryInterface $reports,
    ) {
    }

    /**
     * Moderator nie widzi własnych spotów i zdjęć (nie może ich zatwierdzać).
     * Zgłoszenia eskalowane widzi tylko administrator.
     *
     * @return array{
     *     pendingSpots: array<int, Spot>,
     *     pendingSpotImages: array<int, array<int, SpotImage>>,
     *     pendingImageContributions: array<int, ImageContribution>,
     *     pendingImageContributionGroups: array<int, ImageContributionGroup>,
     *     pendingReports: array<int, Report>,
     *     escalatedReports: array<int, Report>,
     *     reportImages: array<int, array<int, SpotImage>>,
     * }
     */
    public function forViewer(User $viewer): array
    {
        $excludeUserId = $viewer->isAdmin() ? null : $viewer->getId();
        $pendingSpots = $this->spots->findPendingSpots($excludeUserId);
        $pendingReports = $this->reports->findPending();
        $escalatedReports = $viewer->isAdmin() ? $this->reports->findEscalated() : [];

        return [
            'pendingSpots' => $pendingSpots,
            'pendingSpotImages' => $this->galleryImagesBySpot($pendingSpots),
            'pendingImageContributions' => $this->spots->findPendingImageContributions($excludeUserId),
            'pendingImageContributionGroups' => $this->spots->findPendingImageContributionGroups($excludeUserId),
            'pendingReports' => $pendingReports,
            'escalatedReports' => $escalatedReports,
            'reportImages' => $this->imagesByReport([...$pendingReports, ...$escalatedReports]),
        ];
    }

    /**
     * @param array<int, Spot> $spots
     *
     * @return array<int, array<int, SpotImage>> Identyfikator spotu => zdjęcia galerii
     */
    private function galleryImagesBySpot(array $spots): array
    {
        $images = [];
        foreach ($spots as $spot) {
            $images[$spot->getId()] = $this->spots->findGalleryImages($spot);
        }

        return $images;
    }

    /**
     * @param array<int, Report> $reports
     *
     * @return array<int, array<int, SpotImage>> Identyfikator zgłoszenia => zdjęcia spotu
     */
    private function imagesByReport(array $reports): array
    {
        $images = [];
        foreach ($reports as $report) {
            $spot = $this->spots->find($report->getSpotId());
            $images[$report->getId()] = $spot === null ? [] : $this->spots->findGalleryImages($spot);
        }

        return $images;
    }
}
