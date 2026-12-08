<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\User;

/**
 * Adresy zakładek paneli moderacji. Administrator ma kolejkę moderacji w panelu /admin,
 * moderator w panelu /moderator. Z tej listy korzystają zakładki paneli, przekierowanie
 * po decyzji moderacji i lista dozwolonych adresów powrotu z powiadomień.
 */
final class ModerationPanel
{
    public const ADMIN_PATHS = [
        'users' => '/admin',
        'spots' => '/admin/moderator',
        'photos' => '/admin/photos',
        'reports' => '/admin/reports',
    ];

    public const MODERATOR_PATHS = [
        'spots' => '/moderator',
        'photos' => '/moderator/photos',
        'reports' => '/moderator/reports',
    ];

    /** @return array<string, string> Zakładka => adres w panelu tego użytkownika */
    public static function pathsFor(User $viewer): array
    {
        return $viewer->isAdmin() ? self::ADMIN_PATHS : self::MODERATOR_PATHS;
    }

    /** Adres zakładki ('spots', 'photos' albo 'reports') w panelu tego użytkownika. */
    public static function pathFor(User $viewer, string $tab): string
    {
        return self::pathsFor($viewer)[$tab];
    }
}
