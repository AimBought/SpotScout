<?php

declare(strict_types=1);

namespace App\Tests\Unit\Service;

use App\Exception\UserFacingException;
use App\I18n\Message;
use App\Model\StoredFile;
use App\Service\LocalImageStorage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Walidacja przesłanych zdjęć, usuwanie i lista zapisanych plików. Test pracuje na własnym katalogu tymczasowym,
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

        self::assertTrue($this->storage->delete('/uploads/spots/spot_abc.jpg'));
        self::assertFileDoesNotExist($path);
    }

    public function testDeletingAFileThatIsAlreadyGoneIsNotAnError(): void
    {
        self::assertTrue($this->storage->delete('/uploads/spots/nie-ma.jpg'));
    }

    #[DataProvider('ignoredPathProvider')]
    public function testDeleteIgnoresPathsOutsideTheUploadsDirectory(?string $publicPath): void
    {
        $outside = $this->publicDirectory . '/config.php';
        file_put_contents($outside, '<?php');
        mkdir($this->publicDirectory . '/uploads/spots/katalog');

        self::assertFalse($this->storage->delete($publicPath));
        self::assertFileExists($outside);
        self::assertDirectoryExists($this->publicDirectory . '/uploads/spots/katalog');
    }

    /** @return iterable<string, array{?string}> */
    public static function ignoredPathProvider(): iterable
    {
        yield 'wyjście z katalogu (..)' => ['/uploads/spots/../../config.php'];
        yield 'inny katalog' => ['/config.php'];
        yield 'brak ścieżki' => [null];
        yield 'katalog zamiast pliku' => ['/uploads/spots/katalog'];
        yield 'sam katalog uploadów' => ['/uploads/spots/'];
    }

    public function testStoredFilesListsOnlyFilesSavedByTheApplication(): void
    {
        mkdir($this->publicDirectory . '/uploads/avatars');
        $spot = 'spot_' . str_repeat('a1', 16) . '.jpg';
        $avatar = 'avatar_' . str_repeat('0f', 16) . '.png';
        $legacySpot = 'spot_6af1b5fb4ee4e5.14720217.jpeg';
        $this->createUpload('spots/' . $spot, 1_700_000_000);
        $this->createUpload('avatars/' . $avatar, 1_700_000_100);
        $this->createUpload('spots/' . $legacySpot, 1_600_000_000);
        foreach (self::foreignUploads() as $path) {
            $this->createUpload($path, 1_600_000_000);
        }
        mkdir($this->publicDirectory . '/uploads/spots/spot_' . str_repeat('b2', 16) . '.jpg');
        symlink($this->publicDirectory . '/uploads/spots/notatki.txt', $this->publicDirectory
            . '/uploads/spots/spot_' . str_repeat('c3', 16) . '.png');

        $files = $this->storage->storedFiles();

        self::assertEquals([
            new StoredFile('/uploads/avatars/' . $avatar, 1_700_000_100),
            new StoredFile('/uploads/spots/' . $legacySpot, 1_600_000_000),
            new StoredFile('/uploads/spots/' . $spot, 1_700_000_000),
        ], $files);
    }

    public function testStoredFilesSkipsMissingDirectories(): void
    {
        rmdir($this->publicDirectory . '/uploads/spots');

        self::assertSame([], $this->storage->storedFiles());
    }

    /**
     * Pliki w katalogach uploadów, których nazwy nie nadała aplikacja (lista ma je pominąć).
     *
     * @return list<string> Ścieżki względem katalogu uploads/
     */
    private static function foreignUploads(): array
    {
        return [
            'spots/.gitkeep',
            'spots/notatki.txt',
            'spots/spot_abc.jpg',
            'spots/spot_' . str_repeat('a1', 16) . '.gif',
            'spots/spot_' . str_repeat('A1', 16) . '.jpg',
            'spots/spot_6af1b5fb4ee4e5.1472.jpg',
            'spots/spot_6af1b5fb4ee4ea.14720217.jpg',
            'spots/avatar_' . str_repeat('0f', 16) . '.png',
            'avatars/spot_' . str_repeat('a1', 16) . '.jpg',
        ];
    }

    /** Tworzy plik w katalogu uploadów z podanym czasem modyfikacji. */
    private function createUpload(string $relativePath, int $modifiedAt): void
    {
        $path = $this->publicDirectory . '/uploads/' . $relativePath;
        file_put_contents($path, 'obraz');
        touch($path, $modifiedAt);
    }
}
