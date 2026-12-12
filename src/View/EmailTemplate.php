<?php

declare(strict_types=1);

namespace App\View;

/**
 * Treść HTML e-maila z szablonu public/views/emails/{nazwa}.html.php. W odróżnieniu od widoków stron
 * wynik wraca jako tekst, a szablon dostaje wszystkie wartości (też przetłumaczone teksty) w zmiennych.
 */
final class EmailTemplate
{
    /** @param array<string, mixed> $variables */
    public static function render(string $template, array $variables): string
    {
        $templatePath = dirname(__DIR__, 2) . '/public/views/emails/' . $template . '.html.php';

        ob_start();
        try {
            (static function (string $templatePath, array $variables): void {
                extract($variables, EXTR_SKIP);
                require $templatePath;
            })($templatePath, $variables);

            return (string) ob_get_contents();
        } finally {
            ob_end_clean();
        }
    }
}
