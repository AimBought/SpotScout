<?php

declare(strict_types=1);

namespace App\Controller;

use App\I18n\Translator;
use App\Model\Notification;
use App\Repository\NotificationRepositoryInterface;
use App\Service\LocalPath;
use App\Service\ModerationPanel;
use App\Service\UserSession;

/** Lista powiadomień, endpoint JSON z nieprzeczytanymi i oznaczanie jako przeczytane. */
final class NotificationController extends AppController
{
    public function __construct(
        private readonly NotificationRepositoryInterface $notifications,
        UserSession $session,
        Translator $translator,
        array $sharedViewData,
    ) {
        parent::__construct($session, $translator, $sharedViewData);
    }

    public function index(): void
    {
        $user = $this->requireLogin();
        $this->render('notifications', [
            'pageTitle' => $this->text('notifications.page_title'),
            'notifications' => $this->notifications->findAllByUserId($user->getId()),
        ]);
    }

    /** Endpoint JSON dla Fetch API: nieprzeczytane powiadomienia zalogowanego użytkownika, w jego języku. */
    public function unread(): void
    {
        $user = $this->requireLogin();

        $notifications = $this->notifications->findUnreadByUserId($user->getId());
        $dateFormat = $this->text('format.datetime');
        $this->json([
            'count' => count($notifications),
            'notifications' => array_map(fn (Notification $notification): array => [
                'id' => $notification->getId(),
                'message' => $this->translator->message($notification->getMessage()),
                'createdAt' => $notification->getCreatedAt()->format(DATE_ATOM),
                'createdAtLabel' => $notification->getCreatedAt()->format($dateFormat),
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
                $notificationId = self::positiveInt($id);
                if ($notificationId !== null && $this->notifications->markAsRead($notificationId, $user->getId())) {
                    $markedCount++;
                }
            }
        }

        // Fetch API z menu powiadomień: liczba oznaczonych i pozostałych nieprzeczytanych zamiast przekierowania.
        // count bywa większy od zera, gdy w międzyczasie przyszło nowe powiadomienie.
        if (self::wantsJson()) {
            $this->json([
                'marked' => $markedCount,
                'count' => $this->notifications->countUnreadByUserId($user->getId()),
            ]);
            return;
        }

        // Powrót na stronę, z której wysłano formularz: ścieżka tej aplikacji (LocalPath) ze strony
        // z menu powiadomień. Query string (np. filtry Explore) zostaje zachowany.
        $requestedReturn = $this->postString('return_to');
        $isSafeReturn = LocalPath::isSafe($requestedReturn) && self::isReturnPage(LocalPath::pathOf($requestedReturn));
        $this->redirect($isSafeReturn ? $requestedReturn : '/explore');
    }

    /** Strony z menu powiadomień w nagłówku, na które formularz może wrócić. */
    private static function isReturnPage(string $path): bool
    {
        $pages = [
            '/explore', '/profile', '/notifications', '/spot/add',
            ...array_values(ModerationPanel::ADMIN_PATHS), ...array_values(ModerationPanel::MODERATOR_PATHS),
        ];

        return in_array($path, $pages, true) || preg_match('~^/spot/details/[1-9][0-9]*$~', $path) === 1;
    }
}
