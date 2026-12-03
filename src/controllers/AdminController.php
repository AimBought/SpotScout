<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\User;
use App\Repository\UserRepositoryInterface;
use App\Service\ModerationQueue;
use App\Service\UserSession;

/** Panel administratora: użytkownicy i role oraz pełna kolejka moderacji. */
final class AdminController extends AppController
{
    private const TAB_TITLES = [
        'users' => 'Admin Panel',
        'spots' => 'Pending Spots',
        'photos' => 'Pending Photos',
        'reports' => 'Zgłoszenia',
    ];

    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly ModerationQueue $moderationQueue,
        UserSession $session,
        array $sharedViewData,
    ) {
        parent::__construct($session, $sharedViewData);
    }

    public function index(): void
    {
        $this->renderPanel('users');
    }

    public function moderatorTab(): void
    {
        $this->renderPanel('spots');
    }

    public function photoTab(): void
    {
        $this->renderPanel('photos');
    }

    public function reportsTab(): void
    {
        $this->renderPanel('reports');
    }

    public function changeRole(): void
    {
        $this->requireRole(User::ROLE_ADMIN);
        $this->requireCsrfToken();

        $userId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
        $role = is_string($_POST['role'] ?? null) ? $_POST['role'] : '';
        if ($userId === false || $userId < 1 || !in_array($role, [User::ROLE_USER, User::ROLE_MODERATOR, User::ROLE_ADMIN], true)) {
            $this->abort(400, 'Nieprawidłowy użytkownik lub rola. Dozwolone role: user, moderator, admin.');
        }
        if ($this->users->findById($userId) === null) {
            $this->abort(404, 'Użytkownik o tym identyfikatorze nie istnieje.');
        }

        // Nowa rola obowiązuje od następnego żądania, bo UserSession wczytuje ją z bazy.
        $this->users->updateRole($userId, $role);
        $this->redirect('/admin');
    }

    private function renderPanel(string $activeTab): void
    {
        $admin = $this->requireRole(User::ROLE_ADMIN);
        $queue = $this->moderationQueue->forViewer($admin);

        $this->render('admin', [
            'pageTitle' => self::TAB_TITLES[$activeTab] . ' | SpotScout',
            'activeTab' => $activeTab,
            'users' => $activeTab === 'users' ? $this->users->findAll() : [],
            'reportCount' => count($queue['pendingReports']) + count($queue['escalatedReports']),
            ...$queue,
        ]);
    }
}
