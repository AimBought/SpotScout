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

    private const FLASH_ROLE_CHANGED = 'admin_role_changed';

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
        $admin = $this->requireRole(User::ROLE_ADMIN);
        $this->requireCsrfToken();

        $userId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
        $role = is_string($_POST['role'] ?? null) ? $_POST['role'] : '';
        if ($userId === false || $userId < 1 || !User::isValidRole($role)) {
            $this->abort(400, 'Nieprawidłowy użytkownik lub rola. Dozwolone role: ' . implode(', ', array_keys(User::ROLES)) . '.');
        }
        // Bez tej reguły jedyny administrator mógłby odebrać sobie dostęp do panelu.
        if ($userId === $admin->getId()) {
            $this->abort(403, 'Nie możesz zmienić własnej roli. Może to zrobić inny administrator.');
        }
        $target = $this->users->findById($userId) ?? $this->abort(404, 'Użytkownik o tym identyfikatorze nie istnieje.');

        if ($target->getRole() === $role) {
            $this->session->flash(self::FLASH_ROLE_CHANGED, sprintf('Użytkownik %s ma już rolę: %s.', $target->getName(), User::ROLES[$role]));
            $this->redirect('/admin');
        }
        // Repozytorium w transakcji sprawdza w bazie, czy wykonujący nadal jest administratorem
        // (rolę mógł mu w tej chwili odebrać inny administrator).
        if (!$this->users->changeRoleAsAdmin($admin->getId(), $userId, $role)) {
            $this->abort(403, 'Twoja rola nie pozwala na wykonanie tej operacji.');
        }

        // Nowa rola obowiązuje od następnego żądania tego użytkownika, bo UserSession wczytuje ją z bazy.
        $this->session->flash(self::FLASH_ROLE_CHANGED, sprintf('Zmieniono rolę użytkownika %s na: %s.', $target->getName(), User::ROLES[$role]));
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
            'roles' => User::ROLES,
            'roleChangeMessage' => $activeTab === 'users' ? $this->pullFlashMessage(self::FLASH_ROLE_CHANGED) : null,
            'reportCount' => count($queue['pendingReports']) + count($queue['escalatedReports']),
            ...$queue,
        ]);
    }
}
