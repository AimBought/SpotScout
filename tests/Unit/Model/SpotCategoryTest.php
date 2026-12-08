<?php

declare(strict_types=1);

namespace App\Tests\Unit\Model;

use App\Model\SpotCategory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SpotCategoryTest extends TestCase
{
    public function testCategoryListHasFifteenEnglishCodes(): void
    {
        self::assertCount(15, SpotCategory::values());
        self::assertContains('Nature', SpotCategory::values());
    }

    /** @param array<int, string> $selection */
    #[DataProvider('selectionProvider')]
    public function testSelectionNeedsAtLeastOneKnownCategory(array $selection, bool $valid): void
    {
        self::assertSame($valid, SpotCategory::isValidSelection($selection));
    }

    /** @return iterable<string, array{array<int, string>, bool}> */
    public static function selectionProvider(): iterable
    {
        yield 'jedna kategoria' => [['Nature'], true];
        yield 'kilka kategorii' => [['Ruins', 'Mountains', 'Water'], true];
        yield 'brak kategorii' => [[], false];
        yield 'nieznana kategoria obok znanej' => [['Nature', 'Castles'], false];
        yield 'kod małymi literami' => [['nature'], false];
        yield 'polska nazwa zamiast kodu' => [['Natura'], false];
    }

    #[DataProvider('slugProvider')]
    public function testCategoryIsFoundByUrlSlug(string $slug, ?SpotCategory $expected): void
    {
        self::assertSame($expected, SpotCategory::fromSlug($slug));
    }

    /** @return iterable<string, array{string, ?SpotCategory}> */
    public static function slugProvider(): iterable
    {
        yield 'nature' => ['nature', SpotCategory::Nature];
        yield 'underground' => ['underground', SpotCategory::Underground];
        yield 'nieznana' => ['castles', null];
        yield 'wielka litera' => ['Nature', null];
        yield 'pusty' => ['', null];
    }

    public function testSlugIsTheLowercaseCode(): void
    {
        self::assertSame('mountains', SpotCategory::Mountains->slug());
    }
}
