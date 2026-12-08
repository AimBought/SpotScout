<?php

declare(strict_types=1);

namespace App\Tests\Unit\Model;

use App\Model\Spot;
use App\Tests\Support\ModelFactory;
use PHPUnit\Framework\TestCase;

final class SpotTest extends TestCase
{
    public function testOwnershipIsCheckedByUserId(): void
    {
        $spot = ModelFactory::spot(['userId' => 5]);

        self::assertTrue($spot->isOwnedBy(5));
        self::assertFalse($spot->isOwnedBy(6));
        self::assertFalse(ModelFactory::spot(['userId' => null])->isOwnedBy(5));
    }

    public function testStatusHelpers(): void
    {
        self::assertTrue(ModelFactory::spot(['status' => Spot::STATUS_APPROVED])->isApproved());
        self::assertTrue(ModelFactory::spot(['status' => Spot::STATUS_PENDING])->isPending());
        self::assertFalse(ModelFactory::spot(['status' => Spot::STATUS_REJECTED])->isApproved());
    }

    public function testUpvoteCountIsNeverNegative(): void
    {
        self::assertSame(0, ModelFactory::spot(['upvotes' => -3])->getUpvoteCount());
        self::assertSame(4, ModelFactory::spot(['upvotes' => 4])->getUpvoteCount());
    }

    public function testSpotWithoutImageShowsTheDefaultIllustration(): void
    {
        self::assertSame(Spot::DEFAULT_IMAGE, ModelFactory::spot(['imagePath' => null])->getPreviewImageUrl());
    }

    public function testWithMetadataReturnsAChangedCopyAndKeepsTheOriginal(): void
    {
        $original = ModelFactory::spot(['title' => 'Stara hala', 'categories' => ['Industrial']]);

        $edited = $original->withMetadata('Nowa nazwa', 'Nowy opis', [3 => 'Ruins', 7 => 'Nature'], 49.2, 20.07);

        self::assertSame('Stara hala', $original->getTitle());
        self::assertSame(['Industrial'], $original->getCategories());
        self::assertSame('Nowa nazwa', $edited->getTitle());
        self::assertSame(['Ruins', 'Nature'], $edited->getCategories());
        self::assertSame([49.2, 20.07], [$edited->getLatitude(), $edited->getLongitude()]);
        self::assertSame($original->getId(), $edited->getId());
    }
}
