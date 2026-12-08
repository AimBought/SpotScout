<?php

declare(strict_types=1);

namespace App\Tests\Unit\View;

use App\I18n\Message;
use App\I18n\Translator;
use App\View\Lang;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class LangTest extends TestCase
{
    private const ENGLISH = [
        'title' => 'Spot “{title}”',
        'category.nature' => 'Nature',
        'category.ruins' => 'Ruins',
        'upvotes' => '{count} upvote|{count} upvotes',
        'format.date' => 'M j, Y',
        'format.datetime' => 'M j, Y, g:i A',
    ];

    protected function setUp(): void
    {
        Lang::useTranslator(new Translator('en', self::ENGLISH));
    }

    protected function tearDown(): void
    {
        // Lang trzyma tłumacza w polu statycznym: przywrócenie stanu początkowego izoluje kolejne testy.
        (new \ReflectionProperty(Lang::class, 'translator'))->setValue(null, null);
    }

    public function testTextIsEscapedForHtml(): void
    {
        self::assertSame(
            'Spot “&lt;b&gt;Hala&lt;/b&gt; &amp; &quot;most&quot;”',
            Lang::text('title', ['title' => '<b>Hala</b> & "most"']),
        );
        self::assertSame('Spot “<b>Hala</b>”', Lang::plain('title', ['title' => '<b>Hala</b>']));
    }

    public function testMessageAndPluralUseTheCurrentLanguage(): void
    {
        self::assertSame('en', Lang::locale());
        self::assertSame('Spot “Most”', Lang::message(new Message('title', ['title' => 'Most'])));
        self::assertSame('1 upvote', Lang::plural('upvotes', 1));
        self::assertSame('3 upvotes', Lang::plural('upvotes', 3));
    }

    public function testCategoryCodesAreShownAsTranslatedNames(): void
    {
        self::assertSame('Nature', Lang::category('Nature'));
        self::assertSame('Nature · Ruins', Lang::categories(['Nature', 'Ruins']));
    }

    public function testDatesUseTheFormatOfTheLanguage(): void
    {
        $date = new DateTimeImmutable('2026-12-08 15:05:00');

        self::assertSame('Dec 8, 2026', Lang::date($date));
        self::assertSame('Dec 8, 2026, 3:05 PM', Lang::dateTime($date));
    }

    public function testWithoutConfiguredTranslatorTheDefaultLanguageIsUsed(): void
    {
        (new \ReflectionProperty(Lang::class, 'translator'))->setValue(null, null);

        self::assertSame('pl', Lang::locale());
        self::assertSame('Zaloguj się', Lang::plain('nav.log_in'));
    }
}
