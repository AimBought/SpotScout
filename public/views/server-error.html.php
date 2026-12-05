<?php

declare(strict_types=1);

// Widok renderowany przez globalną obsługę wyjątków w public/index.php, poza kontrolerem,
// dlatego tytuł strony jest ustawiany tutaj.
$pageTitle = 'Błąd serwera | SpotScout';
?>
<!DOCTYPE html>
<html lang="pl">
<head>
<?php require __DIR__ . '/partials/head.html.php'; ?>
</head>
<body>
    <main id="main-content" class="page auth-wrapper">
        <section class="auth-card auth-header" aria-labelledby="server-error-heading">
            <span class="radar-status">BŁĄD 500</span>
            <h1 id="server-error-heading">Coś poszło nie tak</h1>
            <p class="text-muted">Wystąpił nieoczekiwany błąd. Spróbuj ponownie za chwilę.</p>
            <div class="hero-actions hero-actions-center">
                <a href="/explore" class="btn btn-primary">Wróć do Explore</a>
                <a href="/" class="btn btn-outline">Strona główna</a>
            </div>
        </section>
    </main>
</body>
</html>
