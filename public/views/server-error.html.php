<?php

declare(strict_types=1);

use App\View\Lang;

// Widok renderowany przez globalną obsługę wyjątków w public/index.php, poza kontrolerem,
// dlatego tytuł strony jest ustawiany tutaj.
$pageTitle = Lang::plain('error.500.page_title');
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars(Lang::locale(), ENT_QUOTES, 'UTF-8') ?>">
<head>
<?php require __DIR__ . '/partials/head.html.php'; ?>
</head>
<body>
    <main id="main-content" class="page auth-wrapper">
        <section class="auth-card auth-header" aria-labelledby="server-error-heading">
            <span class="radar-status"><?= Lang::text('error.500.label') ?></span>
            <h1 id="server-error-heading"><?= Lang::text('error.500.heading') ?></h1>
            <p class="text-muted"><?= Lang::text('error.500.message') ?></p>
            <div class="hero-actions hero-actions-center">
                <a href="/explore" class="btn btn-primary"><?= Lang::text('error.link.explore') ?></a>
                <a href="/" class="btn btn-outline"><?= Lang::text('error.link.home') ?></a>
            </div>
        </section>
    </main>
</body>
</html>
