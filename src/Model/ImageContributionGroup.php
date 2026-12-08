<?php

declare(strict_types=1);

namespace App\Model;

/** Spot razem ze zdjęciami czekającymi na moderację (kolejka zdjęć w panelu moderacji). */
final readonly class ImageContributionGroup
{
    /** @param array<int, ImageContribution> $contributions */
    public function __construct(
        private Spot $spot,
        private array $contributions,
    ) {
    }

    public function getSpot(): Spot
    {
        return $this->spot;
    }

    /** @return array<int, ImageContribution> */
    public function getContributions(): array
    {
        return $this->contributions;
    }
}
