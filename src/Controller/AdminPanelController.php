<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\User;
use App\Repository\UserRepositoryInterface;
use App\Service\ModerationPanel;
use App\Service\ModerationQueue;
use App\Service\UserSession;

/** Panel administratora: użytkownicy i role oraz pełna kolejka moderacji. */
final class AdminPanelController extends ModerationPanelController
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
        ModerationQueue $moderationQueue,
        UserSession $session,
        array $sharedViewData,
    ) {
        parent::__construct($moderationQueue, $session, $sharedViewData);
    }

    public function index(): void
    {
        $this->renderPanel('users');
    }

    public function changeRole(): void
    {
        $admin = $this->requireRole(User::ROLE_ADMIN);
        $this->requireCsrfToken();
        [$target, $role] = $this->requireRoleChange($admin);

        if ($target->getRole() === $role) {
            $this->redirectWithRoleMessage('Użytkownik %s ma już rolę: %s.', $target, $role);
        }
        // Repozytorium w transakcji sprawdza w bazie, czy wykonujący nadal jest administratorem
        // (rolę mógł mu w tej chwili odebrać inny administrator).
        if (!$this->users->changeRoleAsAdmin($admin->getId(), $target->getId(), $role)) {
            $this->abort(403, 'Twoja rola nie pozwala na wykonanie tej operacji.');
        }

        // Nowa rola obowiązuje od następnego żądania tego użytkownika, bo UserSession wczytuje ją z bazy.
        $this->redirectWithRoleMessage('Zmieniono rolę użytkownika %s na: %s.', $target, $role);
    }

    /**
     * Użytkownik i nowa rola z formularza zmiany roli.
     *
     * @return array{0: User, 1: string}
     */
    private function requireRoleChange(User $admin): array
    {
        $userId = self::positiveInt($_POST['user_id'] ?? null);
        $role = $this->postString('role');
        if ($userId === null || !User::isValidRole($role)) {
            $this->abort(
                400,
                'Nieprawidłowy użytkownik lub rola. Dozwolone role: ' . implode(', ', array_keys(User::ROLES)) . '.',
            );
        }
        // Bez tej reguły jedyny administrator mógłby odebrać sobie dostęp do panelu.
        if ($userId === $admin->getId()) {
            $this->abort(403, 'Nie możesz zmienić własnej roli. Może to zrobić inny administrator.');
        }
        $target = $this->users->findById($userId) ?? $this->abort(404, self::USER_NOT_FOUND);

        return [$target, $role];
    }

    private function redirectWithRoleMessage(string $format, User $target, string $role): never
    {
        $this->session->flash(self::FLASH_ROLE_CHANGED, sprintf($format, $target->getName(), User::ROLES[$role]));
        $this->redirect(ModerationPanel::ADMIN_PATHS['users']);
    }

    protected function renderPanel(string $activeTab): void
    {
        $admin = $this->requireRole(User::ROLE_ADMIN);
        $queue = $this->moderationQueue->forViewer($admin);

        $this->render('admin', [
            'pageTitle' => self::TAB_TITLES[$activeTab] . ' | SpotScout',
            'activeTab' => $activeTab,
            'panelTabs' => ModerationPanel::pathsFor($admin),
            'users' => $activeTab === 'users' ? $this->users->findAll() : [],
            'roles' => User::ROLES,
            'roleChangeMessage' => $activeTab === 'users' ? $this->pullFlashMessage(self::FLASH_ROLE_CHANGED) : null,
            ...$queue,
        ]);
    }
}
