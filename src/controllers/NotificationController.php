<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\NotificationRepository;

final class NotificationController extends AppController
{
    private NotificationRepository $notifications;

    public function __construct(
        NotificationRepository $notifications,
        array $sharedViewData,
    )
    {
        parent::__construct($sharedViewData);
        $this->notifications = $notifications;
    }

    public function index(): void
    {
        $this->requireLogin();
        $this->render('notifications', [
            'pageTitle' => 'Powiadomienia | SpotScout',
            'notifications' => $this->notifications->findAllByUserId((int) $_SESSION['user_id']),
        ]);
    }

    public function unread(): void
    {
        if (!isset($_SESSION['user_id'])) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['error' => 'Zaloguj się, aby wyświetlić powiadomienia.'], JSON_THROW_ON_ERROR);
            return;
        }

        $notifications = $this->notifications->findUnreadByUserId((int) $_SESSION['user_id']);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode([
            'count' => count($notifications),
            'notifications' => array_map(static fn ($notification): array => [
                'id' => $notification->getId(),
                'message' => $notification->getMessage(),
                'createdAt' => $notification->getCreatedAt()->format(DATE_ATOM),
                'createdAtLabel' => $notification->getCreatedAt()->format('d.m.Y H:i'),
            ], $notifications),
        ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_THROW_ON_ERROR);
    }

    public function markRead(): void
    {
        $this->requireLogin();
        $token = is_string($_POST['_csrf_token'] ?? null) ? $_POST['_csrf_token'] : '';
        if (!$this->isPost() || !$this->isCsrfTokenValid($token)) {
            http_response_code(403);
            return;
        }

        $ids = $_POST['notification_ids'] ?? [];
        if (is_array($ids)) {
            foreach ($ids as $id) {
                $notificationId = filter_var($id, FILTER_VALIDATE_INT);
                if ($notificationId !== false && $notificationId > 0) {
                    $this->notifications->markAsRead((int) $notificationId, (int) $_SESSION['user_id']);
                }
            }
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
