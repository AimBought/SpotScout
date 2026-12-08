<?php

declare(strict_types=1);

namespace App\Tests\Unit\Model;

use App\Model\SpotImage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SpotImageTest extends TestCase
{
    #[DataProvider('validKeyProvider')]
    public function testValidPhotoKeys(string $key, ?int $imageId): void
    {
        self::assertTrue(SpotImage::isValidPhotoKey($key));
        self::assertSame($imageId, SpotImage::imageIdFromKey($key));
    }

    /** @return iterable<string, array{string, ?int}> */
    public static function validKeyProvider(): iterable
    {
        yield 'zdjęcie główne' => ['cover', null];
        yield 'jedna cyfra' => ['1', 1];
        yield 'kilka cyfr' => ['4021', 4021];
    }

    #[DataProvider('invalidKeyProvider')]
    public function testInvalidPhotoKeys(string $key): void
    {
        self::assertFalse(SpotImage::isValidPhotoKey($key));
        self::assertNull(SpotImage::imageIdFromKey($key));
    }

    /** @return iterable<string, array{string}> */
    public static function invalidKeyProvider(): iterable
    {
        yield 'zero' => ['0'];
        yield 'zero na początku' => ['012'];
        yield 'liczba ujemna' => ['-3'];
        yield 'ułamek' => ['1.5'];
        yield 'tekst' => ['abc'];
        yield 'spacja' => [' 1'];
        yield 'pusty' => [''];
        yield 'poza zakresem int' => ['99999999999999999999'];
        yield 'wielkie litery' => ['COVER'];
    }

    public function testCoverAndGalleryImagesHaveDifferentKeys(): void
    {
        $cover = new SpotImage('/uploads/spots/a.jpg', 'ola', 5);
        $gallery = new SpotImage('/uploads/spots/b.jpg', 'marek', 6, 12);

        self::assertTrue($cover->isCover());
        self::assertSame('cover', $cover->getPhotoKey());
        self::assertFalse($gallery->isCover());
        self::assertSame('12', $gallery->getPhotoKey());
    }

    public function testJsonForTheGalleryContainsOnlySelectedFields(): void
    {
        $image = new SpotImage('/uploads/spots/b.jpg', 'marek', 6, 12);

        self::assertSame([
            'path' => '/uploads/spots/b.jpg',
            'author_name' => 'marek',
            'image_id' => 12,
            'contributor_user_id' => 6,
            'is_cover' => false,
        ], $image->jsonSerialize());
    }
}
