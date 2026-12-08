<?php

declare(strict_types=1);

namespace App\Tests\Unit\Service;

use App\Exception\UserFacingException;
use App\I18n\Message;
use App\Service\LocalImageStorage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Walidacja przesłanych zdjęć i usuwanie plików. Test pracuje na własnym katalogu tymczasowym,
 * który tworzy przed każdym testem i usuwa po nim, więc nie dotyka public/uploads.
 */
final class LocalImageStorageTest extends TestCase
{
    private string $publicDirectory;
    private LocalImageStorage $storage;

    protected function setUp(): void
    {
        $this->publicDirectory = sys_get_temp_dir() . '/spotscout-test-' . bin2hex(random_bytes(6));
        mkdir($this->publicDirectory . '/uploads/spots', 0777, true);
        $this->storage = new LocalImageStorage($this->publicDirectory);
    }

    protected function tearDown(): void
    {
        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->publicDirectory, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($files as $file) {
            $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }
        rmdir($this->publicDirectory);
    }

    #[DataProvider('invalidUploadProvider')]
    public function testInvalidUploadGivesAMessageForTheUser(mixed $files, Message $expected): void
    {
        try {
            $this->storage->storeSpotImages($files);
            self::fail('Oczekiwano UserFacingException');
        } catch (UserFacingException $exception) {
            self::assertEquals($expected, $exception->userMessage);
        }
    }

    /** @return iterable<string, array{mixed, Message}> */
    public static function invalidUploadProvider(): iterable
    {
        $file = static fn (int $count, int $error = UPLOAD_ERR_OK): array => [
            'name' => array_fill(0, $count, 'zdjecie.jpg'),
            'tmp_name' => array_fill(0, $count, '/tmp/brak'),
            'error' => array_fill(0, $count, $error),
            'size' => array_fill(0, $count, 1000),
        ];
        $required = new Message('validation.image_required');
        $uploadFailed = new Message('validation.image_upload_failed');
        $singleFile = ['name' => 'a.jpg', 'tmp_name' => '/tmp/a', 'error' => 0, 'size' => 1];
        yield 'brak pola z plikami' => [null, $required];
        yield 'pojedynczy plik zamiast tablicy' => [$singleFile, $required];
        yield 'sześć zdjęć (limit 5)' => [$file(6), new Message('validation.image_count', ['max' => 5])];
        yield 'za duży plik według PHP' => [$file(1, UPLOAD_ERR_INI_SIZE), $uploadFailed];
        yield 'plik spoza formularza (nie z uploadu)' => [$file(1), $uploadFailed];
    }

    public function testDeleteRemovesAFileFromTheUploadsDirectory(): void
    {
        $path = $this->publicDirectory . '/uploads/spots/spot_abc.jpg';
        file_put_contents($path, 'obraz');

        $this->storage->delete('/uploads/spots/spot_abc.jpg');

        self::assertFileDoesNotExist($path);
    }

    #[DataProvider('ignoredPathProvider')]
    public function testDeleteIgnoresPathsOutsideTheUploadsDirectory(?string $publicPath): void
    {
        $outside = $this->publicDirectory . '/config.php';
        file_put_contents($outside, '<?php');

        $this->storage->delete($publicPath);

        self::assertFileExists($outside);
    }

    /** @return iterable<string, array{?string}> */
    public static function ignoredPathProvider(): iterable
    {
        yield 'wyjście z katalogu (..)' => ['/uploads/spots/../../config.php'];
        yield 'inny katalog' => ['/config.php'];
        yield 'brak ścieżki' => [null];
        yield 'plik, którego nie ma' => ['/uploads/spots/nie-ma.jpg'];
    }
}
