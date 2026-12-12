<?php

declare(strict_types=1);

namespace App\Tests\Support;

/** Treść małych plików graficznych do testów uploadu. */
final class ImageContents
{
    public static function jpeg(): string
    {
        return self::encode(static fn (\GdImage $image): bool => imagejpeg($image));
    }

    public static function png(): string
    {
        return self::encode(static fn (\GdImage $image): bool => imagepng($image));
    }

    public static function gif(): string
    {
        return self::encode(static fn (\GdImage $image): bool => imagegif($image));
    }

    /** Początek pliku PNG z podanymi wymiarami: wystarcza do ich odczytu, a nie zajmuje pamięci na piksele. */
    public static function pngHeader(int $width, int $height): string
    {
        $header = 'IHDR' . pack('NNCCCCC', $width, $height, 8, 2, 0, 0, 0);

        return "\x89PNG\r\n\x1a\n" . pack('N', 13) . $header . pack('N', crc32($header));
    }

    /** @param callable(\GdImage): bool $write */
    private static function encode(callable $write): string
    {
        ob_start();
        $write(imagecreatetruecolor(4, 3));

        return (string) ob_get_clean();
    }
}
