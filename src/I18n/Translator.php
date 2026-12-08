<?php

declare(strict_types=1);

namespace App\I18n;

/**
 * Teksty interfejsu w wybranym języku, pobierane po kluczu z katalogu translations/{język}.php.
 *
 * Parametry w tekście ({title}, {max}) są zastępowane podanymi wartościami. Brakujący klucz
 * nie przerywa strony: zostaje wyświetlony sam klucz, a wpis w logu pokazuje, czego brakuje
 * (kompletność katalogów sprawdza bin/check-translations.php).
 */
final class Translator
{
    /** Prefiksy kluczy, których teksty dostają skrypty przeglądarki (walidacja i komunikaty JS). */
    public const SCRIPT_KEY_PREFIXES = ['js.', 'validation.'];

    /** Liczba form w tekstach zależnych od liczby (plural()), dla każdego obsługiwanego języka. */
    public const PLURAL_FORMS = ['pl' => 3, 'en' => 2];

    /** @param array<string, string> $messages */
    public function __construct(
        private readonly string $locale,
        private readonly array $messages,
    ) {
    }

    /**
     * Tłumacz z katalogiem z translations/. Nieobsługiwany język zastępuje domyślny, także w locale(),
     * więc atrybut lang strony zawsze zgadza się z językiem tekstów.
     */
    public static function forLocale(string $locale): self
    {
        $resolved = Locale::isSupported($locale) ? $locale : Locale::DEFAULT;

        return new self($resolved, require self::catalogPath($resolved));
    }

    public static function catalogPath(string $locale): string
    {
        return dirname(__DIR__, 2) . '/translations/' . $locale . '.php';
    }

    public function locale(): string
    {
        return $this->locale;
    }

    /** @param array<string, string|int> $params */
    public function translate(string $key, array $params = []): string
    {
        $text = $this->messages[$key] ?? null;
        if ($text === null) {
            error_log('[SpotScout] Brak tłumaczenia „' . $key . '” dla języka ' . $this->locale);

            return $key;
        }

        $replacements = [];
        foreach ($params as $name => $value) {
            $replacements['{' . $name . '}'] = (string) $value;
        }

        return strtr($text, $replacements);
    }

    /**
     * Tekst zależny od liczby. Wartość klucza zawiera formy oddzielone znakiem „|” w kolejności z PLURAL_FORMS
     * (polski: 1 głos | 2 głosy | 5 głosów, angielski: 1 upvote | 2 upvotes). Parametr {count} jest dodawany sam.
     *
     * @param array<string, string|int> $params
     */
    public function plural(string $key, int $count, array $params = []): string
    {
        $forms = explode('|', $this->translate($key, ['count' => $count] + $params));

        return $forms[min(self::pluralFormIndex($this->locale, $count), count($forms) - 1)];
    }

    /** Numer formy liczby mnogiej dla języka: polski ma trzy formy, angielski dwie. */
    public static function pluralFormIndex(string $locale, int $count): int
    {
        $lastDigit = abs($count) % 10;
        $lastTwoDigits = abs($count) % 100;

        return match ($locale) {
            'pl' => match (true) {
                $count === 1 => 0,
                $lastDigit >= 2 && $lastDigit <= 4 && ($lastTwoDigits < 12 || $lastTwoDigits > 14) => 1,
                default => 2,
            },
            default => $count === 1 ? 0 : 1,
        };
    }

    public function message(Message $message): string
    {
        return $this->translate($message->key, $message->params);
    }

    /**
     * Teksty dla skryptów przeglądarki (klucze z SCRIPT_KEY_PREFIXES), z parametrami do podstawienia w JS.
     *
     * @return array<string, string>
     */
    public function scriptMessages(): array
    {
        return array_filter($this->messages, self::isScriptKey(...), ARRAY_FILTER_USE_KEY);
    }

    public static function isScriptKey(string $key): bool
    {
        foreach (self::SCRIPT_KEY_PREFIXES as $prefix) {
            if (str_starts_with($key, $prefix)) {
                return true;
            }
        }

        return false;
    }
}
