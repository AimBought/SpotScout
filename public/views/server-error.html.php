<?php

declare(strict_types=1);

?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Błąd serwera | SpotScout</title>
    <link rel="stylesheet" href="/css/style.css?v=design-system-2">
</head>
<body>
    <main class="page auth-wrapper">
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
