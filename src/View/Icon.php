<?php

declare(strict_types=1);

namespace App\View;

/**
 * Ikony SVG używane w widokach. Każdy kształt jest zapisany tylko tutaj, a widoki wstawiają
 * ikonę przez Icon::svg('nazwa', rozmiar).
 *
 * Ikony są ozdobne (aria-hidden="true"): nazwę dostępną ma element, w którym stoją
 * (przycisk z aria-label albo link z tekstem). Bez rozmiaru wymiary ustala CSS.
 */
final class Icon
{
    /** Kształty w siatce 24 × 24 rysowane linią w kolorze tekstu. */
    private const SHAPES = [
        'bell' => '<path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/>',
        'bookmark' => '<path d="M6 3.75h12v16.5l-6-4-6 4z"/>',
        'door' => '<path d="M10 17l5-5-5-5M15 12H3"/><path d="M12 3h5a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-5"/>',
        'filter' => '<path d="M4 5h16l-6.5 7.5V19l-3 1v-7.5L4 5z"/>',
        'home' => '<path d="M3 10.5 12 3l9 7.5M5.5 9v11h13V9M9 20v-6h6v6"/>',
        'map-pin' => '<path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'thumbs-up' => '<path d="M7 10v11H4a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2h3Zm0 0 4-8a3 3 0 0 1 2.8 3.8L13 10h5.2'
            . 'a2 2 0 0 1 2 2.4l-1.5 7a2 2 0 0 1-2 1.6H7"/>',
        'trash' => '<path d="M3 6h18M8 6V4h8v2m3 0-.9 14H5.9L5 6m4 4v6m6-6v6"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'user-plus' => '<circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 14 0M19 8v6M16 11h6"/>',
    ];

    /** @throws \InvalidArgumentException Dla nieznanej nazwy ikony */
    public static function svg(string $name, ?int $size = null): string
    {
        $shape = self::SHAPES[$name] ?? throw new \InvalidArgumentException('Unknown icon: ' . $name);
        $dimensions = $size === null ? '' : sprintf(' width="%1$d" height="%1$d"', $size);

        return '<svg aria-hidden="true" viewBox="0 0 24 24"' . $dimensions
            . ' fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">'
            . $shape . '</svg>';
    }
}
