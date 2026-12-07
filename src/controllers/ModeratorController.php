<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\User;
use App\Service\ModerationPanel;
use App\Service\ModerationQueue;
use App\Service\UserSession;

/** Panel moderatora: oczekujące spoty, zdjęcia i zgłoszenia (bez własnych treści moderatora). */
final class ModeratorController extends AppController
{
    public function __construct(
        private readonly ModerationQueue $moderationQueue,
        UserSession $session,
        array $sharedViewData,
    ) {
        parent::__construct($session, $sharedViewData);
    }

    public function index(): void
    {
        $this->renderPanel('spots');
    }

    public function photoTab(): void
    {
        $this->renderPanel('photos');
    }

    public function reportTab(): void
    {
        $this->renderPanel('reports');
    }

    private function renderPanel(string $activeTab): void
    {
        $moderator = $this->requireRole(User::ROLE_MODERATOR);

        $this->render('moderator', [
            'pageTitle' => ($activeTab === 'photos' ? 'Pending Photos' : 'Moderator Panel') . ' | SpotScout',
            'activeTab' => $activeTab,
            'panelTabs' => ModerationPanel::pathsFor($moderator),
            ...$this->moderationQueue->forViewer($moderator),
        ]);
    }
}
