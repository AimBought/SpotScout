<?php

declare(strict_types=1);

use App\Controller\DefaultController;
use App\Controller\AdminController;
use App\Controller\ModeratorController;
use App\Controller\ModerationController;
use App\Controller\NotificationController;
use App\Controller\ProfileController;
use App\Controller\SecurityController;
use App\Controller\SpotController;
use App\Database;
use App\Service\NotificationViewDataProvider;
use App\Repository\SpotRepository;
use App\Repository\UserRepository;
use App\Repository\NotificationRepository;
use App\Repository\ReportRepository;
use App\Routing;
use App\Service\MailService;

require_once dirname(__DIR__) . '/vendor/autoload.php';

ob_start();
set_exception_handler(static function (Throwable $exception): void {
    error_log(sprintf(
        '[SpotScout] Uncaught %s: %s in %s:%d',
        $exception::class,
        $exception->getMessage(),
        $exception->getFile(),
        $exception->getLine(),
    ));

    if (ob_get_level() > 0) {
        ob_clean();
    }
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=UTF-8');
    }

    require dirname(__DIR__) . '/public/views/server-error.html.php';
});

$isHttps = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== '' && $_SERVER['HTTPS'] !== 'off';
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => $isHttps,
]);
session_start();

$routing = new Routing();
$database = (new Database())->connect();
$userRepository = new UserRepository($database);
if (isset($_SESSION['user_id'])) {
    $sessionUserId = (int) $_SESSION['user_id'];
    $currentRole = $userRepository->findRoleById($sessionUserId);

    if ($currentRole === null) {
        unset($_SESSION['user_id'], $_SESSION['user_name'], $_SESSION['user_avatar_path'], $_SESSION['user_role']);
        session_regenerate_id(true);
    } else {
        $_SESSION['user_role'] = $currentRole;
    }
}
$spotRepository = new SpotRepository($database);
$notificationRepository = new NotificationRepository($database);
$reportRepository = new ReportRepository($database);
$notificationViewDataProvider = new NotificationViewDataProvider($notificationRepository);
$sharedViewData = $notificationViewDataProvider->forUser(
    isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null,
);
$profileController = new ProfileController($userRepository, $spotRepository, $sharedViewData);
$adminController = new AdminController($userRepository, $spotRepository, $notificationRepository, $reportRepository, $sharedViewData);
$moderatorController = new ModeratorController($spotRepository, $notificationRepository, $reportRepository, $sharedViewData);
$moderationController = new ModerationController($spotRepository, $notificationRepository, $reportRepository, $sharedViewData);
$notificationController = new NotificationController($notificationRepository, $sharedViewData);
$spotController = new SpotController($spotRepository, $notificationRepository, $reportRepository, $sharedViewData);
$mailService = new MailService();
$securityController = new SecurityController($userRepository, $mailService, $spotRepository, $sharedViewData);
$defaultController = new DefaultController($spotRepository, $sharedViewData);

$routing->get('/', $defaultController, 'index');
$routing->get('/login', $securityController, 'login');
$routing->post('/login', $securityController, 'login');
$routing->get('/register', $securityController, 'register');
$routing->post('/register', $securityController, 'register');
$routing->post('/logout', $securityController, 'logout');
$routing->get('/explore', $spotController, 'explore');
$routing->get('/spot/add', $spotController, 'add');
$routing->post('/spot/add', $spotController, 'add');
$routing->post('/spot/delete/{id}', $spotController, 'delete');
$routing->get('/spot/edit', $spotController, 'edit');
$routing->post('/spot/edit', $spotController, 'edit');
$routing->post('/spot/photo/delete', $spotController, 'deletePhoto');
$routing->post('/spot/bookmark/{id}', $spotController, 'toggleBookmark');
$routing->post('/spot/upvote/{id}', $spotController, 'upvote');
$routing->get('/spot/details/{id}', $spotController, 'details');
$routing->post('/spot/report', $spotController, 'report');
$routing->post('/spot/contribute/{id}', $spotController, 'contribute');
$routing->post('/spot/image/delete/{id}', $spotController, 'deleteImage');
$routing->post('/spot/cover/delete/{id}', $spotController, 'deleteCoverImage');
$routing->get('/profile', $profileController, 'index');
$routing->get('/users/{id}', $profileController, 'publicProfile');
$routing->post('/profile/bio', $profileController, 'updateBio');
$routing->post('/profile/avatar', $profileController, 'uploadAvatar');
$routing->get('/admin', $adminController, 'index');
$routing->get('/admin/moderator', $adminController, 'moderatorTab');
$routing->get('/admin/photos', $adminController, 'photoTab');
$routing->get('/admin/reports', $adminController, 'reportsTab');
$routing->post('/admin/role', $adminController, 'changeRole');
$routing->get('/moderator', $moderatorController, 'index');
$routing->get('/moderator/photos', $moderatorController, 'photoTab');
$routing->get('/moderator/reports', $moderatorController, 'reportTab');
$routing->post('/moderate/approve', $moderationController, 'approve');
$routing->post('/moderate/reject', $moderationController, 'reject');
$routing->post('/moderate/image/approve', $moderationController, 'approveImage');
$routing->post('/moderate/image/reject', $moderationController, 'rejectImage');
$routing->post('/reports/resolve', $moderationController, 'resolveReport');
$routing->post('/reports/escalate', $moderationController, 'escalateReport');
$routing->post('/reports/delete-spot', $moderationController, 'deleteReportedSpot');
$routing->post('/reports/reject', $moderationController, 'rejectReport');
$routing->get('/notifications', $notificationController, 'index');
$routing->get('/notifications/unread', $notificationController, 'unread');
$routing->post('/notifications/read', $notificationController, 'markRead');

$routeFound = $routing->dispatch(
    $_SERVER['REQUEST_METHOD'],
    $_SERVER['REQUEST_URI'],
);

if (!$routeFound) {
    http_response_code(404);
    $defaultController->notFound();
}
