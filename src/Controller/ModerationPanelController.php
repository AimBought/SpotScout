<?php

declare(strict_types=1);

namespace App\Controller;

use App\I18n\Translator;
use App\Service\ModerationQueue;
use App\Service\UserSession;

/**
 * Część wspólna panelu administratora i panelu moderatora: zakładki kolejki moderacji
 * (oczekujące spoty, zdjęcia i zgłoszenia). Panel sprawdza rolę i renderuje zakładkę własnym widokiem.
 */
abstract class ModerationPanelController extends AppController
{
    public function __construct(
        protected readonly ModerationQueue $moderationQueue,
        UserSession $session,
        Translator $translator,
        array $sharedViewData,
    ) {
        parent::__construct($session, $translator, $sharedViewData);
    }

    public function spotsTab(): void
    {
        $this->renderPanel('spots');
    }

    public function photosTab(): void
    {
        $this->renderPanel('photos');
    }

    public function reportsTab(): void
    {
        $this->renderPanel('reports');
    }

    abstract protected function renderPanel(string $activeTab): void;
}
