<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Environment;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class EnvironmentTest extends TestCase
{
    private const SECRET = 'Tajne$haslo#35';

    private string $secretFile;

    protected function setUp(): void
    {
        $this->secretFile = (string) tempnam(sys_get_temp_dir(), 'spotscout-secret-');
    }

    protected function tearDown(): void
    {
        unlink($this->secretFile);
    }

    public function testRequiredReturnsTheVariable(): void
    {
        self::assertSame('db', $this->environment(['POSTGRES_HOST' => 'db'])->required('POSTGRES_HOST'));
    }

    /** @param array<string, string> $variables */
    #[TestWith([[]])]
    #[TestWith([['POSTGRES_HOST' => '']])]
    public function testMissingRequiredVariableIsNamedInTheError(array $variables): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Brak zmiennej środowiskowej POSTGRES_HOST.');

        $this->environment($variables)->required('POSTGRES_HOST');
    }

    public function testOptionalVariableIsEmptyWhenNotSet(): void
    {
        $environment = $this->environment(['MAIL_USERNAME' => 'mailer']);

        self::assertSame('mailer', $environment->optional('MAIL_USERNAME'));
        self::assertSame('', $environment->optional('MAIL_FROM_NAME'));
    }

    public function testNumbersAreConvertedToIntegers(): void
    {
        $environment = $this->environment(['LIMIT' => '70000', 'PORT_MIN' => '1', 'PORT_MAX' => '65535']);

        self::assertSame(70000, $environment->positiveInt('LIMIT'));
        self::assertSame(1, $environment->port('PORT_MIN'));
        self::assertSame(65535, $environment->port('PORT_MAX'));
    }

    #[TestWith(['0'])]
    #[TestWith(['-5'])]
    #[TestWith(['1.5'])]
    #[TestWith(['pięć'])]
    public function testInvalidPositiveIntIsRejected(string $value): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('LIMIT musi być dodatnią liczbą całkowitą.');

        $this->environment(['LIMIT' => $value])->positiveInt('LIMIT');
    }

    #[TestWith(['0'])]
    #[TestWith(['65536'])]
    #[TestWith(['5432a'])]
    public function testInvalidPortIsRejected(string $value): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('MAIL_PORT musi być numerem portu (1-65535).');

        $this->environment(['MAIL_PORT' => $value])->port('MAIL_PORT');
    }

    public function testSecretComesFromTheVariable(): void
    {
        $environment = $this->environment(['POSTGRES_PASSWORD' => self::SECRET]);

        self::assertSame(self::SECRET, $environment->secret('POSTGRES_PASSWORD'));
        self::assertSame(self::SECRET, $environment->optionalSecret('POSTGRES_PASSWORD'));
    }

    #[DataProvider('secretFileProvider')]
    public function testSecretComesFromTheFile(string $contents, string $expected): void
    {
        $environment = $this->environmentWithSecretFile($contents);

        self::assertSame($expected, $environment->secret('POSTGRES_PASSWORD'));
        self::assertSame($expected, $environment->optionalSecret('POSTGRES_PASSWORD'));
    }

    /** @return iterable<string, array{string, string}> */
    public static function secretFileProvider(): iterable
    {
        yield 'bez końca linii' => [self::SECRET, self::SECRET];
        yield 'z końcem linii' => [self::SECRET . "\n", self::SECRET];
        yield 'spacje należą do hasła' => [" ze spacjami \n", ' ze spacjami '];
    }

    public function testEmptyVariableDoesNotConflictWithTheFile(): void
    {
        $environment = $this->environmentWithSecretFile(self::SECRET, ['POSTGRES_PASSWORD' => '']);

        self::assertSame(self::SECRET, $environment->secret('POSTGRES_PASSWORD'));
    }

    public function testOptionalSecretMayBeMissingButRequiredMayNot(): void
    {
        $environment = $this->environment([]);
        self::assertSame('', $environment->optionalSecret('MAIL_PASSWORD'));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Brak hasła: ustaw POSTGRES_PASSWORD albo POSTGRES_PASSWORD_FILE.');
        $environment->secret('POSTGRES_PASSWORD');
    }

    public function testVariableAndFileTogetherAreRejectedWithoutRevealingThePassword(): void
    {
        $environment = $this->environmentWithSecretFile('z-pliku', ['POSTGRES_PASSWORD' => self::SECRET]);

        $message = $this->secretError($environment);
        self::assertSame(
            'Ustawiono jednocześnie POSTGRES_PASSWORD i POSTGRES_PASSWORD_FILE. Zostaw jedną z nich.',
            $message,
        );
    }

    #[TestWith([''])]
    #[TestWith(["\n"])]
    public function testEmptySecretFileIsRejected(string $contents): void
    {
        self::assertSame(
            'Plik z hasłem wskazany przez POSTGRES_PASSWORD_FILE jest pusty.',
            $this->secretError($this->environmentWithSecretFile($contents)),
        );
    }

    public function testMissingFileAndDirectoryAreRejected(): void
    {
        foreach ([$this->secretFile . '-brak', sys_get_temp_dir()] as $path) {
            self::assertSame(
                'Nie można odczytać pliku z hasłem wskazanego przez POSTGRES_PASSWORD_FILE.',
                $this->secretError($this->environment(['POSTGRES_PASSWORD_FILE' => $path])),
            );
        }
    }

    private function secretError(Environment $environment): string
    {
        try {
            $environment->optionalSecret('POSTGRES_PASSWORD');
        } catch (RuntimeException $exception) {
            return $exception->getMessage();
        }

        self::fail('Oczekiwano RuntimeException dla błędnie ustawionego hasła');
    }

    /** @param array<string, string> $variables */
    private function environmentWithSecretFile(string $contents, array $variables = []): Environment
    {
        file_put_contents($this->secretFile, $contents);

        return $this->environment(['POSTGRES_PASSWORD_FILE' => $this->secretFile] + $variables);
    }

    /** @param array<string, string> $variables Zmienne, które widzi aplikacja; inne są nieustawione, jak w getenv() */
    private function environment(array $variables): Environment
    {
        return new Environment(static fn (string $name): string|false => $variables[$name] ?? false);
    }
}
