<?php

declare(strict_types=1);

namespace App\Tests\Unit\I18n;

use App\I18n\Locale;
use App\I18n\Message;
use App\I18n\Translator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class TranslatorTest extends TestCase
{
    private const POLISH = [
        'greeting' => 'Cześć {name}, masz {count} powiadomienia',
        'upvotes' => '{count} głos|{count} głosy|{count} głosów',
        'js.save' => 'Zapisz',
        'validation.required' => 'Pole jest wymagane.',
        'error.not_found' => 'Nie znaleziono.',
    ];

    public function testTranslateReplacesParameters(): void
    {
        $translator = new Translator('pl', self::POLISH);

        self::assertSame(
            'Cześć Ola, masz 3 powiadomienia',
            $translator->translate('greeting', ['name' => 'Ola', 'count' => 3]),
        );
    }

    public function testParameterValueIsNotTreatedAsAnotherPlaceholder(): void
    {
        $translator = new Translator('pl', self::POLISH);

        self::assertSame(
            'Cześć {count}, masz 1 powiadomienia',
            $translator->translate('greeting', ['name' => '{count}', 'count' => 1]),
        );
    }

    public function testMissingKeyReturnsTheKeyAndLogsIt(): void
    {
        $translator = new Translator('pl', self::POLISH);
        $this->expectErrorLog();

        self::assertSame('missing.key', $translator->translate('missing.key'));
    }

    public function testMessageIsTranslatedWithItsParameters(): void
    {
        $translator = new Translator('pl', self::POLISH);

        self::assertSame(
            'Cześć Marek, masz 2 powiadomienia',
            $translator->message(new Message('greeting', ['name' => 'Marek', 'count' => 2])),
        );
    }

    #[DataProvider('polishPluralProvider')]
    public function testPolishPluralHasThreeForms(int $count, string $expected): void
    {
        self::assertSame($expected, (new Translator('pl', self::POLISH))->plural('upvotes', $count));
    }

    /** @return iterable<string, array{int, string}> */
    public static function polishPluralProvider(): iterable
    {
        yield 'jeden' => [1, '1 głos'];
        yield 'dwa' => [2, '2 głosy'];
        yield 'cztery' => [4, '4 głosy'];
        yield 'pięć' => [5, '5 głosów'];
        yield 'zero' => [0, '0 głosów'];
        yield 'dwanaście (wyjątek 12–14)' => [12, '12 głosów'];
        yield 'czternaście' => [14, '14 głosów'];
        yield 'dwadzieścia jeden' => [21, '21 głosów'];
        yield 'dwadzieścia dwa' => [22, '22 głosy'];
        yield 'sto dwanaście' => [112, '112 głosów'];
    }

    #[DataProvider('englishPluralProvider')]
    public function testEnglishPluralHasTwoForms(int $count, string $expected): void
    {
        $translator = new Translator('en', ['upvotes' => '{count} upvote|{count} upvotes']);

        self::assertSame($expected, $translator->plural('upvotes', $count));
    }

    /** @return iterable<string, array{int, string}> */
    public static function englishPluralProvider(): iterable
    {
        yield 'one' => [1, '1 upvote'];
        yield 'zero' => [0, '0 upvotes'];
        yield 'two' => [2, '2 upvotes'];
        yield 'twenty-one' => [21, '21 upvotes'];
    }

    public function testScriptMessagesContainOnlyKeysForTheBrowser(): void
    {
        $messages = (new Translator('pl', self::POLISH))->scriptMessages();

        self::assertSame(['js.save', 'validation.required'], array_keys($messages));
    }

    public function testForLocaleLoadsTheCatalogOfTheLanguage(): void
    {
        $translator = Translator::forLocale('en');

        self::assertSame('en', $translator->locale());
        self::assertSame('Log in', $translator->translate('nav.log_in'));
    }

    public function testUnsupportedLanguageFallsBackToTheDefaultCatalogAndLocale(): void
    {
        $translator = Translator::forLocale('de');

        self::assertSame(Locale::DEFAULT, $translator->locale());
        self::assertSame('Zaloguj się', $translator->translate('nav.log_in'));
    }
}
