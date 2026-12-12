<?php

declare(strict_types=1);

namespace App\Service;

use App\Exception\UserFacingException;
use App\Model\User;
use App\Repository\UserRepositoryInterface;

/** Zmiana awatara: zapis nowego pliku, ścieżka w bazie i usunięcie poprzedniego pliku. */
final readonly class AvatarService
{
    public function __construct(private UserRepositoryInterface $users, private ImageStorageInterface $images)
    {
    }

    /**
     * Poprzedni plik znika dopiero po zapisaniu nowej ścieżki w bazie. Przy błędzie pliku albo bazy
     * użytkownik zostaje więc ze starym awatarem, a nie z odwołaniem do nieistniejącego pliku.
     *
     * @param mixed $file Wpis z $_FILES
     *
     * @throws UserFacingException Gdy plik jest nieprawidłowy lub nie udało się go zapisać
     */
    public function replace(User $user, mixed $file): void
    {
        $path = $this->images->storeAvatar($file);
        $this->users->updateAvatar($user->getId(), $path);
        // Konto bez awatara ma tu adres obrazka domyślnego, którego delete() nie usunie, bo leży poza uploadami.
        $this->images->delete($user->getAvatarUrl());
    }
}
