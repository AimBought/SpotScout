<?php

declare(strict_types=1);

namespace App\View;

/**
 * Błędy walidacji formularza przypisane do pól, w postaci gotowej dla widoku.
 *
 * Kontroler zwraca błędy jako tablicę „nazwa pola => komunikat” (błędy ogólne mają klucz „_form”).
 * Widok pokazuje komunikat pod polem i dodaje do pola aria-invalid oraz aria-describedby,
 * dzięki czemu czytnik ekranu odczyta błąd przy wejściu w pole.
 */
final class FormErrors
{
    /** @param array<string|int, string> $errors */
    public function __construct(private readonly array $errors)
    {
    }

    public function has(string $field): bool
    {
        return isset($this->errors[$field]);
    }

    public function get(string $field): ?string
    {
        return $this->errors[$field] ?? null;
    }

    /** Identyfikator elementu z komunikatem błędu pola. */
    public function messageId(string $field): string
    {
        return $field . '-error';
    }

    /**
     * Atrybuty pola formularza: aria-invalid przy błędzie oraz aria-describedby łączący komunikat
     * błędu z pozostałymi opisami pola (np. licznikiem znaków).
     */
    public function attributes(string $field, string ...$descriptionIds): string
    {
        $attributes = $this->has($field) ? ' aria-invalid="true"' : '';

        return $attributes . $this->describedBy($field, ...$descriptionIds);
    }

    /**
     * Sam atrybut aria-describedby, np. dla grupy pól (fieldset), na której aria-invalid nie jest dozwolony.
     */
    public function describedBy(string $field, string ...$descriptionIds): string
    {
        if ($this->has($field)) {
            array_unshift($descriptionIds, $this->messageId($field));
        }

        return $descriptionIds === [] ? '' : ' aria-describedby="' . $this->escape(implode(' ', $descriptionIds)) . '"';
    }

    /** Komunikat wyświetlany pod polem albo pusty napis, gdy pole jest poprawne. */
    public function message(string $field): string
    {
        $message = $this->get($field);
        if ($message === null) {
            return '';
        }

        $id = $this->escape($this->messageId($field));

        return '<p class="field-error" id="' . $id . '">' . $this->escape($message) . '</p>';
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }
}
