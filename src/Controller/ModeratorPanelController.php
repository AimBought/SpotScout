<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\User;
use App\Service\ModerationPanel;

/** Panel moderatora: oczekujące spoty, zdjęcia i zgłoszenia (bez własnych treści moderatora). */
final class ModeratorPanelController extends ModerationPanelController
{
    protected function renderPanel(string $activeTab): void
    {
        $moderator = $this->requireRole(User::ROLE_MODERATOR);

        $this->render('moderator', [
            'pageTitle' => $this->text($activeTab === 'photos' ? 'panel.title.photos' : 'panel.title.moderator'),
            'activeTab' => $activeTab,
            'panelTabs' => ModerationPanel::pathsFor($moderator),
            ...$this->moderationQueue->forViewer($moderator),
        ]);
    }
}
