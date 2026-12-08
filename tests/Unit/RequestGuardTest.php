<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Exception\HttpException;
use App\RequestGuard;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RequestGuardTest extends TestCase
{
    public function testValidUtf8InNestedFieldsIsAccepted(): void
    {
        $this->expectNotToPerformAssertions();

        RequestGuard::assertValidUtf8(
            ['q' => 'Żółta łódź', 'categories' => ['Nature', 'Ruins'], 'page' => 2],
            ['opis' => ['zagnieżdżone' => ['ąę']]],
        );
    }

    /** @param array<array-key, mixed> $input */
    #[DataProvider('invalidInputProvider')]
    public function testInvalidUtf8Gives400(array $input): void
    {
        try {
            RequestGuard::assertValidUtf8([], $input);
            self::fail('Oczekiwano HttpException dla niepoprawnego UTF-8');
        } catch (HttpException $exception) {
            self::assertSame(400, $exception->getStatusCode());
            self::assertSame('error.invalid_encoding', $exception->getUserMessage()?->key);
        }
    }

    /** @return iterable<string, array{array<array-key, mixed>}> */
    public static function invalidInputProvider(): iterable
    {
        yield 'bajt 0xFF w wartości' => [['q' => "abc\xFF"]];
        yield 'urwany znak dwubajtowy' => [['q' => "\xC5"]];
        yield 'niepoprawna nazwa pola' => [["pole\xFF" => 'x']];
        yield 'zagnieżdżona tablica' => [['categories' => ['Nature', "\xFE"]]];
    }
}
