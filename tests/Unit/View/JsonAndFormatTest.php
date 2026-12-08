<?php

declare(strict_types=1);

namespace App\Tests\Unit\View;

use App\View\Format;
use App\View\Json;
use PHPUnit\Framework\TestCase;

final class JsonAndFormatTest extends TestCase
{
    public function testJsonCannotCloseAScriptTagOrAttribute(): void
    {
        $title = '</script><img src=x onerror="alert(1)"> & \'x\'';

        $json = Json::encode(['title' => $title]);

        foreach (['<', '>', '&', "'"] as $character) {
            self::assertStringNotContainsString($character, $json);
        }
        self::assertSame(['title' => $title], json_decode($json, true, flags: JSON_THROW_ON_ERROR));
    }

    public function testInvalidUtf8IsReportedInsteadOfSilentlyDropped(): void
    {
        $this->expectException(\JsonException::class);

        Json::encode(['title' => "abc\xFF"]);
    }

    public function testCoordinatesUseADotAndAFixedNumberOfDecimals(): void
    {
        self::assertSame('50.061430, 19.936580', Format::coordinates(50.06143, 19.93658));
        self::assertSame('49.20100, 20.07120', Format::coordinates(49.201, 20.0712, 5));
    }

    public function testMissingCoordinateGivesNull(): void
    {
        self::assertNull(Format::coordinates(null, 19.9));
        self::assertNull(Format::coordinates(50.0, null));
    }
}
