<?php

declare(strict_types=1);

namespace App\View;

use App\I18n\Locale;
use App\I18n\Message;
use App\I18n\Translator;

/**
 * Teksty interfejsu w szablonach widoków. Front Controller ustawia tłumacza bieżącego żądania
 * (useTranslator), a szablon pobiera tekst po kluczu zamiast wpisywać go w HTML.
 *
 * text() zwraca tekst zabezpieczony przez htmlspecialchars(..., ENT_QUOTES, 'UTF-8'), gotowy do
 * wstawienia w treść albo atrybut. plain() zwraca surowy tekst dla kodu, który sam go zabezpiecza
 * (np. FormErrors, Json::encode).
 */
final class Lang
{
    private static ?Translator $translator = null;

    public static function useTranslator(Translator $translator): void
    {
        self::$translator = $translator;
    }

    /** Kod języka strony dla atrybutu lang, np. 'pl'. */
    public static function locale(): string
    {
        return self::translator()->locale();
    }

    /** @param array<string, string|int> $params */
    public static function text(string $key, array $params = []): string
    {
        return htmlspecialchars(self::plain($key, $params), ENT_QUOTES, 'UTF-8');
    }

    /** @param array<string, string|int> $params */
    public static function plain(string $key, array $params = []): string
    {
        return self::translator()->translate($key, $params);
    }

    /**
     * Tekst zależny od liczby (formy oddzielone „|”), np. Lang::plural('spot.upvote_count', 3) → „3 głosy”.
     *
     * @param array<string, string|int> $params
     */
    public static function plural(string $key, int $count, array $params = []): string
    {
        return htmlspecialchars(self::translator()->plural($key, $count, $params), ENT_QUOTES, 'UTF-8');
    }

    public static function message(Message $message): string
    {
        return htmlspecialchars(self::translator()->message($message), ENT_QUOTES, 'UTF-8');
    }

    /** Nazwa kategorii spotu w języku strony (wartość w bazie i adresie URL pozostaje angielskim kodem). */
    public static function category(string $category): string
    {
        return self::text('category.' . strtolower($category));
    }

    /**
     * Nazwy kilku kategorii w języku strony, rozdzielone kropką środkową, np. „Natura · Ruiny”.
     *
     * @param array<int, string> $categories
     */
    public static function categories(array $categories): string
    {
        return implode(' · ', array_map(self::category(...), $categories));
    }

    /** Data i godzina w formacie języka strony (format z klucza 'format.datetime'). */
    public static function dateTime(\DateTimeInterface $value): string
    {
        return htmlspecialchars($value->format(self::plain('format.datetime')), ENT_QUOTES, 'UTF-8');
    }

    /** Sama data w formacie języka strony (format z klucza 'format.date'). */
    public static function date(\DateTimeInterface $value): string
    {
        return htmlspecialchars($value->format(self::plain('format.date')), ENT_QUOTES, 'UTF-8');
    }

    /**
     * Teksty dla skryptów przeglądarki, przekazywane w bloku danych strony.
     *
     * @return array<string, string>
     */
    public static function scriptMessages(): array
    {
        return self::translator()->scriptMessages();
    }

    /** Tłumacz ustawiony przez Front Controller, a gdy go brak (np. strona błędu 500 przed konfiguracją), domyślny. */
    private static function translator(): Translator
    {
        return self::$translator ??= Translator::forLocale(Locale::DEFAULT);
    }
}
