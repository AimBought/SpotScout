<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\User;
use App\Repository\SpotRepository;
use App\Repository\UserRepository;
use App\Service\ImageUploadService;
use RuntimeException;

final class ProfileController extends AppController
{
    public function __construct(
        private UserRepository $users,
        private SpotRepository $spots,
        private ImageUploadService $images,
        array $sharedViewData,
    ) {
        parent::__construct($sharedViewData);
    }

    public function index(): void
    {
        $this->requireLogin();
        $user = $this->users->findById((int) $_SESSION['user_id']);
        if ($user === null) {
            $_SESSION = [];
            $this->redirect('/login');
        }

        $errors = is_array($_SESSION['profile_errors'] ?? null) ? $_SESSION['profile_errors'] : [];
        unset($_SESSION['profile_errors']);

        $this->renderProfile($user, $errors);
    }

    public function publicProfile(int $id): void
    {
        if ($id < 1) {
            http_response_code(404);
            $this->render('not-found', ['pageTitle' => 'Nie znaleziono użytkownika | SpotScout']);
            return;
        }

        if (isset($_SESSION['user_id']) && (int) $_SESSION['user_id'] === $id) {
            $this->redirect('/profile');
        }

        $user = $this->users->findById($id);
        if ($user === null) {
            http_response_code(404);
            $this->render('not-found', ['pageTitle' => 'Nie znaleziono użytkownika | SpotScout']);
            return;
        }

        $this->render('public-profile', [
            'pageTitle' => $user->getName() . ' | Profil SpotScout',
            'user' => $user,
            'spots' => $this->spots->findApprovedByUserId($id),
        ]);
    }

    public function updateBio(): void
    {
        $this->requireLogin();
        $token = is_string($_POST['_csrf_token'] ?? null) ? $_POST['_csrf_token'] : '';
        if (!$this->isPost() || !$this->isCsrfTokenValid($token)) {
            $_SESSION['profile_errors'] = ['Formularz wygasł lub token bezpieczeństwa jest nieprawidłowy.'];
            $this->redirect('/profile');
        }

        $bio = trim(is_string($_POST['bio'] ?? null) ? $_POST['bio'] : '');
        if (mb_strlen($bio) > 500) {
            $_SESSION['profile_errors'] = ['Opis może mieć maksymalnie 500 znaków.'];
            $this->redirect('/profile');
        }

        $this->users->updateBio((int) $_SESSION['user_id'], $bio === '' ? null : $bio);
        $this->redirect('/profile?bio=updated');
    }

    public function uploadAvatar(): void
    {
        $this->requireLogin();
        $userId = (int) $_SESSION['user_id'];
        $errors = [];
        $token = is_string($_POST['_csrf_token'] ?? null) ? $_POST['_csrf_token'] : '';
        if (!$this->isPost() || !$this->isCsrfTokenValid($token)) {
            http_response_code(403);
            $errors[] = 'Formularz wygasł lub token bezpieczeństwa jest nieprawidłowy.';
        } else {
            try {
                $this->users->updateAvatar($userId, $this->images->storeAvatar($_FILES['avatar'] ?? null));
                $this->redirect('/profile?avatar=updated');
            } catch (RuntimeException $exception) {
                $errors[] = $exception->getMessage();
            }
        }

        $user = $this->users->findById($userId);
        if ($user === null) {
            $this->redirect('/login');
        }
        $this->renderProfile($user, $errors);
    }

    /** @param array<int, string> $errors */
    private function renderProfile(User $user, array $errors): void
    {
        $this->render('profile', [
            'pageTitle' => $user->getName() . ' | SpotScout',
            'user' => $user,
            'spots' => $this->spots->findByUserId($user->getId()),
            'bookmarkedSpots' => $this->spots->findBookmarkedByUserId($user->getId()),
            'csrfToken' => $this->csrfToken(),
            'errors' => $errors,
            'avatarUpdated' => ($_GET['avatar'] ?? null) === 'updated',
            'bioUpdated' => ($_GET['bio'] ?? null) === 'updated',
        ]);
    }
}
