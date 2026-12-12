<?php

declare(strict_types=1);

namespace App\Tests\Unit\Service;

use App\Exception\UserFacingException;
use App\I18n\Message;
use App\Service\ImageFileValidator;
use App\Tests\Support\ImageContents;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Reguły dla przesłanego zdjęcia, sprawdzane na prawdziwych plikach tymczasowych. */
final class ImageFileValidatorTest extends TestCase
{
    private const MAX_BYTES = 5 * 1024 * 1024;

    private string $path;

    protected function setUp(): void
    {
        $this->path = (string) tempnam(sys_get_temp_dir(), 'spotscout-image-');
    }

    protected function tearDown(): void
    {
        unlink($this->path);
    }

    #[DataProvider('validImageProvider')]
    public function testValidImageGivesALowercaseExtension(string $contents, string $name, string $expected): void
    {
        file_put_contents($this->path, $contents);

        self::assertSame($expected, (new ImageFileValidator())->validatedExtension($this->path, $name));
    }

    /** @return iterable<string, array{string, string, string}> */
    public static function validImageProvider(): iterable
    {
        $jpeg = ImageContents::jpeg();
        yield 'JPEG .jpg' => [$jpeg, 'foto.jpg', 'jpg'];
        yield 'JPEG .jpeg' => [$jpeg, 'foto.jpeg', 'jpeg'];
        yield 'PNG' => [ImageContents::png(), 'foto.png', 'png'];
        yield 'rozszerzenie wielkimi literami' => [$jpeg, 'FOTO.JPG', 'jpg'];
        yield 'liczy się ostatnie rozszerzenie' => [$jpeg, 'shell.php.jpg', 'jpg'];
        yield 'dokładnie 5 MB' => [str_pad($jpeg, self::MAX_BYTES, "\0"), 'foto.jpg', 'jpg'];
        yield 'zdjęcie z aparatu 50 Mpx' => [ImageContents::pngHeader(8192, 6144), 'foto.png', 'png'];
        yield 'dokładnie limit pikseli' => [ImageContents::pngHeader(8192, 6400), 'foto.png', 'png'];
    }

    #[DataProvider('invalidImageProvider')]
    public function testInvalidFileGivesAMessageForTheUser(string $contents, string $name, Message $expected): void
    {
        file_put_contents($this->path, $contents);

        try {
            (new ImageFileValidator())->validatedExtension($this->path, $name);
            self::fail('Oczekiwano UserFacingException');
        } catch (UserFacingException $exception) {
            self::assertEquals($expected, $exception->userMessage);
        }
    }

    /** @return iterable<string, array{string, string, Message}> */
    public static function invalidImageProvider(): iterable
    {
        $jpeg = ImageContents::jpeg();
        $invalid = new Message('validation.image_invalid');
        $tooLarge = new Message('validation.image_too_large', ['max' => 5]);
        $tooManyPixels = new Message('validation.image_dimensions', ['max' => 50]);
        $svg = '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>';

        yield 'pusty plik' => ['', 'foto.jpg', new Message('validation.image_empty')];
        yield 'o bajt za duży' => [str_pad($jpeg, self::MAX_BYTES + 1, "\0"), 'foto.jpg', $tooLarge];
        yield 'skrypt PHP z rozszerzeniem .jpg' => ['<?php phpinfo();', 'foto.jpg', $invalid];
        yield 'JPEG z rozszerzeniem .php' => [$jpeg, 'shell.php', $invalid];
        yield 'JPEG bez rozszerzenia' => [$jpeg, 'foto', $invalid];
        yield 'PNG z rozszerzeniem .jpg' => [ImageContents::png(), 'foto.jpg', $invalid];
        yield 'GIF' => [ImageContents::gif(), 'foto.gif', $invalid];
        yield 'SVG ze skryptem' => [$svg, 'foto.svg', $invalid];
        yield 'sam podpis JPEG bez obrazu' => ["\xFF\xD8\xFF\xE0", 'foto.jpg', $invalid];
        yield 'obraz o zerowej szerokości' => [ImageContents::pngHeader(0, 100), 'foto.png', $invalid];
        yield 'wiersz pikseli ponad limit' => [ImageContents::pngHeader(8192, 6401), 'foto.png', $tooManyPixels];
        yield 'mały plik, 30000 × 30000 px' => [ImageContents::pngHeader(30000, 30000), 'foto.png', $tooManyPixels];
    }
}
