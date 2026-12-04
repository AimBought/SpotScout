<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Notification;
use App\Repository\NotificationRepositoryInterface;
use App\Service\UserSession;

/** Lista powiadomień, endpoint JSON z nieprzeczytanymi i oznaczanie jako przeczytane. */
final class NotificationController extends AppController
{
    public function __construct(
        private readonly NotificationRepositoryInterface $notifications,
        UserSession $session,
        array $sharedViewData,
    ) {
        parent::__construct($session, $sharedViewData);
    }

    public function index(): void
    {
        $user = $this->requireLogin();
        $this->render('notifications', [
            'pageTitle' => 'Powiadomienia | SpotScout',
            'notifications' => $this->notifications->findAllByUserId($user->getId()),
        ]);
    }

    /** Endpoint JSON dla Fetch API: nieprzeczytane powiadomienia zalogowanego użytkownika. */
    public function unread(): void
    {
        $user = $this->requireLogin();

        $notifications = $this->notifications->findUnreadByUserId($user->getId());
        $this->json([
            'count' => count($notifications),
            'notifications' => array_map(static fn (Notification $notification): array => [
                'id' => $notification->getId(),
                'message' => $notification->getMessage(),
                'createdAt' => $notification->getCreatedAt()->format(DATE_ATOM),
                'createdAtLabel' => $notification->getCreatedAt()->format('d.m.Y H:i'),
            ], $notifications),
        ]);
    }

    public function markRead(): void
    {
        $user = $this->requireLogin();
        $this->requireCsrfToken();

        $ids = $_POST['notification_ids'] ?? [];
        $markedCount = 0;
        if (is_array($ids)) {
            foreach ($ids as $id) {
                $notificationId = filter_var($id, FILTER_VALIDATE_INT);
                if ($notificationId !== false && $notificationId > 0 && $this->notifications->markAsRead($notificationId, $user->getId())) {
                    $markedCount++;
                }
            }
        }

        // Fetch API z menu powiadomień: liczba oznaczonych i pozostałych nieprzeczytanych zamiast przekierowania.
        // count bywa większy od zera, gdy w międzyczasie przyszło nowe powiadomienie.
        if (self::wantsJson()) {
            $this->json(['marked' => $markedCount, 'count' => $this->notifications->countUnreadByUserId($user->getId())]);
            return;
        }

        $requestedReturn = is_string($_POST['return_to'] ?? null) ? $_POST['return_to'] : '';
        $returnParts = parse_url($requestedReturn);
        $returnPath = is_array($returnParts) && is_string($returnParts['path'] ?? null) ? $returnParts['path'] : '';
        $allowedPaths = [
            '/explore', '/profile', '/notifications', '/admin', '/admin/moderator', '/admin/photos', '/admin/reports',
            '/moderator', '/moderator/photos', '/moderator/reports', '/spot/add',
        ];
        $isSpotDetailsPath = preg_match('~^/spot/details/[1-9][0-9]*$~', $returnPath) === 1;
        $isSafeReturn = str_starts_with($requestedReturn, '/')
            && !str_starts_with($requestedReturn, '//')
            && !str_contains($requestedReturn, "\r")
            && !str_contains($requestedReturn, "\n")
            && is_array($returnParts)
            && !isset($returnParts['scheme'])
            && !isset($returnParts['host'])
            && !isset($returnParts['user'])
            && !isset($returnParts['pass'])
            && (in_array($returnPath, $allowedPaths, true) || $isSpotDetailsPath);
        $returnTo = $isSafeReturn ? $requestedReturn : '/explore';
        $this->redirect($returnTo);
    }
}
