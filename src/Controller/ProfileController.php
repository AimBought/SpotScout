<?php

declare(strict_types=1);

namespace App\Controller;

use App\Exception\UserFacingException;
use App\I18n\Translator;
use App\Model\Spot;
use App\Model\User;
use App\Repository\SpotRepositoryInterface;
use App\Repository\UserRepositoryInterface;
use App\Service\ImageStorageInterface;
use App\Service\UserSession;

/** Profil zalogowanego użytkownika (opis, awatar, spoty, zakładki) i profile publiczne. */
final class ProfileController extends AppController
{
    private const FLASH_ERRORS = 'profile_errors';
    private const BIO_MAX_LENGTH = 500;

    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly SpotRepositoryInterface $spots,
        private readonly ImageStorageInterface $images,
        UserSession $session,
        Translator $translator,
        array $sharedViewData,
    ) {
        parent::__construct($session, $translator, $sharedViewData);
    }

    public function index(): void
    {
        $user = $this->requireLogin();
        $errors = $this->session->pullFlash(self::FLASH_ERRORS);

        $this->renderProfile($user, is_array($errors) ? $errors : []);
    }

    public function publicProfile(int $id): void
    {
        if ($this->currentUser()?->getId() === $id) {
            $this->redirect('/profile');
        }

        $user = $this->users->findById($id) ?? $this->abort(404, self::USER_NOT_FOUND);
        $spots = $this->spots->findApprovedByUserId($id);

        $this->render('public-profile', [
            'pageTitle' => $this->text('profile.public_page_title', ['name' => $user->getName()]),
            'user' => $user,
            'spots' => $spots,
            'totalUpvotes' => self::totalUpvotes($spots),
        ]);
    }

    public function updateBio(): void
    {
        $user = $this->requireLogin();
        if (!$this->hasValidCsrfToken()) {
            $this->session->flash(self::FLASH_ERRORS, [$this->text(self::CSRF_ERROR)]);
            $this->redirect('/profile');
        }

        $bio = $this->postString('bio');
        if (mb_strlen($bio) > self::BIO_MAX_LENGTH) {
            $this->session->flash(
                self::FLASH_ERRORS,
                [$this->text('validation.description_too_long', ['max' => self::BIO_MAX_LENGTH])],
            );
            $this->redirect('/profile');
        }

        $this->users->updateBio($user->getId(), $bio === '' ? null : $bio);
        $this->redirect('/profile?bio=updated');
    }

    public function uploadAvatar(): void
    {
        $user = $this->requireLogin();
        $errors = [];
        if (!$this->hasValidCsrfToken()) {
            http_response_code(403);
            $errors[] = $this->text(self::CSRF_ERROR);
        } else {
            try {
                $avatarPath = $this->images->storeAvatar($_FILES['avatar'] ?? null);
            } catch (UserFacingException $exception) {
                // Nieprawidłowy plik (typ, rozmiar, treść) to błąd danych od klienta.
                http_response_code(400);
                $errors[] = $this->translator->message($exception->userMessage);
            }
        }

        if ($errors === []) {
            $this->users->updateAvatar($user->getId(), $avatarPath);
            $this->redirect('/profile?avatar=updated');
        }
        $this->renderProfile($user, $errors);
    }

    /** @param array<int, string> $errors */
    private function renderProfile(User $user, array $errors): void
    {
        $spots = $this->spots->findByUserId($user->getId());
        $this->render('profile', [
            'pageTitle' => $this->text('spot.details_page_title', ['title' => $user->getName()]),
            'user' => $user,
            'spots' => $spots,
            'totalUpvotes' => self::totalUpvotes($spots),
            'bookmarkedSpots' => $this->spots->findBookmarkedByUserId($user->getId()),
            'errors' => $errors,
            'avatarUpdated' => ($_GET['avatar'] ?? null) === 'updated',
            'bioUpdated' => ($_GET['bio'] ?? null) === 'updated',
            'spotPending' => ($_GET['spot'] ?? null) === 'pending',
        ]);
    }

    /** @param array<int, Spot> $spots */
    private static function totalUpvotes(array $spots): int
    {
        return array_sum(array_map(static fn (Spot $spot): int => $spot->getUpvoteCount(), $spots));
    }
}
