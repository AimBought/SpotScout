<?php

declare(strict_types=1);

namespace App\Tests\Unit\Model;

use App\Model\Report;
use App\Tests\Support\ModelFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ReportTest extends TestCase
{
    #[DataProvider('typeProvider')]
    public function testKnownTypesHaveLabelKeyAndResolution(string $type, bool $resolvable): void
    {
        $report = ModelFactory::report($type);

        self::assertTrue(Report::isValidType($type));
        self::assertSame('report.type.' . $type, $report->getTypeLabelKey());
        self::assertSame($resolvable, $report->isResolvable());
    }

    /** @return iterable<string, array{string, bool}> */
    public static function typeProvider(): iterable
    {
        yield 'kategoria' => ['category', true];
        yield 'lokalizacja' => ['location', true];
        yield 'zdjęcie' => ['photo', true];
        yield 'usunięcie spotu (decyduje administrator)' => ['delete', false];
    }

    #[DataProvider('unknownTypeProvider')]
    public function testUnknownTypeIsRejected(string $type): void
    {
        self::assertFalse(Report::isValidType($type));
    }

    /** @return iterable<string, array{string}> */
    public static function unknownTypeProvider(): iterable
    {
        yield 'spam' => ['spam'];
        yield 'pusty' => [''];
        yield 'wielkie litery' => ['Photo'];
    }

    public function testUnknownTypeFromDatabaseGetsAGenericLabel(): void
    {
        self::assertSame('report.type.unknown', ModelFactory::report('legacy')->getTypeLabelKey());
    }
}
