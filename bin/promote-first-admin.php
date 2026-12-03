<?php

declare(strict_types=1);

use App\Database;
use App\ErrorHandler;
use App\Repository\UserRepository;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/vendor/autoload.php';

// Ostrzeżenia PHP przerywają skrypt jak wyjątki; obsługuje je blok catch (Throwable) niżej.
ErrorHandler::convertErrorsToExceptions();

if ($argc !== 2 || in_array($argv[1] ?? '', ['-h', '--help'], true)) {
    fwrite(STDOUT, "Użycie: php bin/promote-first-admin.php <email-konta>\n");
    fwrite(STDOUT, "Konto musi już istnieć, a w bazie nie może być jeszcze administratora.\n");
    exit($argc === 2 ? 0 : 1);
}

$email = trim($argv[1]);
if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
    fwrite(STDERR, "Podaj prawidłowy adres e-mail konta.\n");
    exit(1);
}

try {
    $config = require dirname(__DIR__) . '/config.php';
    $users = new UserRepository((new Database(...$config['database']))->connect());
    $users->promoteFirstAdminByEmail($email);
    fwrite(STDOUT, "Rola administratora została nadana kontu {$email}.\n");
} catch (LogicException $exception) {
    fwrite(STDERR, $exception->getMessage() . "\n");
    exit(1);
} catch (OutOfBoundsException $exception) {
    fwrite(STDERR, $exception->getMessage() . "\n");
    exit(1);
} catch (Throwable $exception) {
    error_log($exception->getMessage());
    fwrite(STDERR, "Nie udało się nadać roli administratora. Sprawdź połączenie z bazą.\n");
    exit(1);
}
