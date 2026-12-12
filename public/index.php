<?php

declare(strict_types=1);

use App\ContentSecurityPolicy;
use App\Controller\AdminPanelController;
use App\Controller\AppController;
use App\Controller\ErrorController;
use App\Controller\HomeController;
use App\Controller\LanguageController;
use App\Controller\ModerationController;
use App\Controller\ModeratorPanelController;
use App\Controller\NotificationController;
use App\Controller\ProfileController;
use App\Controller\SecurityController;
use App\Controller\SpotController;
use App\Database;
use App\DTO\SmtpSettings;
use App\ErrorHandler;
use App\Exception\HttpException;
use App\I18n\Locale;
use App\I18n\Translator;
use App\Repository\LoginAttemptRepository;
use App\Repository\NotificationRepository;
use App\Repository\ReportRepository;
use App\Repository\SpotRepository;
use App\Repository\UserRepository;
use App\RequestGuard;
use App\Routing;
use App\Service\Authenticator;
use App\Service\AvatarService;
use App\Service\ImageFileValidator;
use App\Service\LocalImageStorage;
use App\Service\LoginThrottle;
use App\Service\MailService;
use App\Service\ModerationQueue;
use App\Service\NotificationViewDataProvider;
use App\Service\SmtpMailTransport;
use App\Service\SpotService;
use App\Service\UserSession;
use App\View\Lang;

require_once dirname(__DIR__) . '/vendor/autoload.php';

ob_start();
// Content-Security-Policy z jednorazowym nonce dla skryptu motywu (szczegóły w ContentSecurityPolicy).
// Nagłówek idzie przed wszystkim innym, więc dotyczy też strony błędu 500.
$contentSecurityPolicy = ContentSecurityPolicy::withRandomNonce();
header('Content-Security-Policy: ' . $contentSecurityPolicy->headerValue());
$cspNonce = $contentSecurityPolicy->nonce();

// Język interfejsu wybrany przełącznikiem (ciasteczko) albo domyślny. Jeden tłumacz obsługuje kontrolery,
// widoki (przez App\View\Lang), e-maile i stronę błędu 500.
$translator = Translator::forLocale(Locale::fromCookie($_COOKIE[Locale::COOKIE_NAME] ?? null));
Lang::useTranslator($translator);

// Ostrzeżenia PHP, nieprzechwycone wyjątki i błędy krytyczne kończą się wpisem w logu
// i stroną błędu 500 zamiast niepełnej strony albo pustej odpowiedzi.
// Żądanie Fetch API dostaje zamiast strony JSON {"error": "..."}, jak przy pozostałych statusach.
ErrorHandler::register(static function () use ($cspNonce, $translator): void {
    if (ob_get_level() > 0) {
        ob_clean();
    }
    $wantsJson = AppController::wantsJson();
    if (!headers_sent()) {
        http_response_code(500);
        header($wantsJson ? 'Content-Type: application/json; charset=utf-8' : 'Content-Type: text/html; charset=UTF-8');
    }

    if ($wantsJson) {
        echo json_encode(['error' => $translator->translate('error.500.json')], JSON_THROW_ON_ERROR);
        return;
    }
    require dirname(__DIR__) . '/public/views/server-error.html.php';
});

$config = require dirname(__DIR__) . '/config.php';
$isHttps = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== '' && $_SERVER['HTTPS'] !== 'off';

// Composition root: jedyne miejsce, w którym powstają konkretne implementacje.
// Kontrolery i serwisy dostają je przez konstruktory jako interfejsy.
$database = (new Database(...$config['database']))->connect();
$userRepository = new UserRepository($database);
$spotRepository = new SpotRepository($database);
$notificationRepository = new NotificationRepository($database);
$reportRepository = new ReportRepository($database);
$imageStorage = new LocalImageStorage(__DIR__, new ImageFileValidator());
$mailTransport = new SmtpMailTransport(new SmtpSettings(...$config['mail']));
$mailer = new MailService($translator, $mailTransport, $config['appUrl']);

$userSession = new UserSession($userRepository);
$userSession->start($isHttps);
$spotService = new SpotService($spotRepository, $notificationRepository, $reportRepository, $imageStorage);
$moderationQueue = new ModerationQueue($spotRepository, $reportRepository);
$notificationViewData = new NotificationViewDataProvider($notificationRepository);
$sharedViewData = $notificationViewData->forUser($userSession->currentUser()?->getId());
$sharedViewData['cspNonce'] = $cspNonce;

$homeController = new HomeController($spotRepository, $userSession, $translator, $sharedViewData);
$errorController = new ErrorController($userSession, $translator, $sharedViewData);
$languageController = new LanguageController($isHttps, $userSession, $translator, $sharedViewData);
$loginThrottle = new LoginThrottle(new LoginAttemptRepository($database), ...$config['loginThrottle']);
$securityController = new SecurityController(
    $userRepository,
    new Authenticator($userRepository),
    $loginThrottle,
    $mailer,
    $spotRepository,
    $userSession,
    $translator,
    $sharedViewData,
);
$spotController = new SpotController(
    $spotRepository,
    $spotService,
    $imageStorage,
    $userSession,
    $translator,
    $sharedViewData,
);
$profileController = new ProfileController(
    $userRepository,
    $spotRepository,
    new AvatarService($userRepository, $imageStorage),
    $userSession,
    $translator,
    $sharedViewData,
);
$adminPanelController = new AdminPanelController(
    $userRepository,
    $moderationQueue,
    $userSession,
    $translator,
    $sharedViewData,
);
$moderatorPanelController = new ModeratorPanelController($moderationQueue, $userSession, $translator, $sharedViewData);
$moderationController = new ModerationController(
    $spotRepository,
    $notificationRepository,
    $reportRepository,
    $imageStorage,
    $spotService,
    $userSession,
    $translator,
    $sharedViewData,
);
$notificationController = new NotificationController(
    $notificationRepository,
    $userSession,
    $translator,
    $sharedViewData,
);

$routing = new Routing();

$routing->get('/', $homeController, 'index');
$routing->get('/login', $securityController, 'login');
$routing->post('/login', $securityController, 'login');
$routing->get('/register', $securityController, 'register');
$routing->post('/register', $securityController, 'register');
$routing->post('/logout', $securityController, 'logout');
$routing->get('/explore', $spotController, 'explore');
$routing->get('/explore/category/{category:[a-z-]+}', $spotController, 'exploreCategory');
$routing->get('/spot/add', $spotController, 'add');
$routing->post('/spot/add', $spotController, 'add');
$routing->post('/spot/delete/{id:\d+}', $spotController, 'delete');
$routing->get('/spot/edit', $spotController, 'edit');
$routing->post('/spot/edit', $spotController, 'edit');
$routing->post('/spot/photo/delete', $spotController, 'deletePhoto');
$routing->post('/spot/bookmark/{id:\d+}', $spotController, 'toggleBookmark');
$routing->post('/spot/upvote/{id:\d+}', $spotController, 'upvote');
$routing->get('/spot/details/{id:\d+}', $spotController, 'details');
$routing->post('/spot/report', $spotController, 'report');
$routing->post('/spot/contribute/{id:\d+}', $spotController, 'contribute');
$routing->post('/spot/image/delete/{id:\d+}', $spotController, 'deleteImage');
$routing->post('/spot/cover/delete/{id:\d+}', $spotController, 'deleteCoverImage');
$routing->get('/profile', $profileController, 'index');
$routing->get('/users/{id:\d+}', $profileController, 'publicProfile');
$routing->post('/profile/bio', $profileController, 'updateBio');
$routing->post('/profile/avatar', $profileController, 'uploadAvatar');
$routing->get('/admin', $adminPanelController, 'index');
$routing->get('/admin/moderator', $adminPanelController, 'spotsTab');
$routing->get('/admin/photos', $adminPanelController, 'photosTab');
$routing->get('/admin/reports', $adminPanelController, 'reportsTab');
$routing->post('/admin/role', $adminPanelController, 'changeRole');
$routing->get('/moderator', $moderatorPanelController, 'spotsTab');
$routing->get('/moderator/photos', $moderatorPanelController, 'photosTab');
$routing->get('/moderator/reports', $moderatorPanelController, 'reportsTab');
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
$routing->post('/language', $languageController, 'change');

try {
    // Ciasteczek aplikacja nie czyta poza identyfikatorem sesji, który sprawdza UserSession::start(),
    // i wyborem języka, który Locale::fromCookie() przyjmuje tylko z listy obsługiwanych języków.
    RequestGuard::assertValidUtf8($_GET, $_POST);
    $routing->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
} catch (HttpException $exception) {
    // Błędy 400/401/403/404/405/409 z routera i kontrolerów trafiają do jednej strony błędu (lub JSON).
    $errorController->show($exception);
}
