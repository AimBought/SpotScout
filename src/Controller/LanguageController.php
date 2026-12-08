<?php

declare(strict_types=1);

namespace App\Controller;

use App\I18n\Locale;
use App\I18n\Translator;
use App\Service\LocalPath;
use App\Service\UserSession;

/**
 * Przełącznik języka w nagłówku: zapamiętuje wybrany język i wraca na stronę, z której go zmieniono.
 */
final class LanguageController extends AppController
{
    /** @param array<string, mixed> $sharedViewData */
    public function __construct(
        private readonly bool $isHttps,
        UserSession $session,
        Translator $translator,
        array $sharedViewData,
    ) {
        parent::__construct($session, $translator, $sharedViewData);
    }

    /** POST /language: pole locale (pl albo en) i return_to, czyli ścieżka bieżącej strony. */
    public function change(): void
    {
        $this->requireCsrfToken();
        $locale = $this->postString('locale');
        if (!Locale::isSupported($locale)) {
            $this->abort(400, 'error.unsupported_language');
        }

        Locale::remember($locale, $this->isHttps);
        // Tylko ścieżka tej aplikacji, żeby formularz nie mógł przekierować na obcą stronę. Powrót na sam
        // adres przełącznika (np. ze strony błędu 405 pod /language) skończyłby się kolejnym błędem.
        $returnTo = $this->postString('return_to');
        $isSafe = LocalPath::isSafe($returnTo) && LocalPath::pathOf($returnTo) !== '/language';
        $this->redirect($isSafe ? $returnTo : '/');
    }
}
