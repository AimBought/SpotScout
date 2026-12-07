<?php

declare(strict_types=1);
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($pageLang, ENT_QUOTES, 'UTF-8') ?>">
<head>
<?php require __DIR__ . '/partials/head.html.php'; ?>
</head>
<body class="split-screen-body">
    <?php require __DIR__ . '/partials/header.html.php'; ?>
    <main id="main-content" class="split-screen">
        <div class="split-content">
            <div class="split-main split-auth-main">
                <section aria-labelledby="login-heading">
                    <header class="auth-header">
                        <h1 id="login-heading">Welcome back</h1>
                        <p class="text-muted">Sign in to access your saved spots and scouting notes.</p>
                    </header>

                    <?php // Komunikaty o końcu sesji są po polsku na stronie w języku angielskim, stąd lang="pl". ?>
                    <?php if ($sessionExpiredNotice !== null): ?>
                        <p class="form-warning" role="status" lang="pl"><?= htmlspecialchars($sessionExpiredNotice, ENT_QUOTES, 'UTF-8') ?></p>
                    <?php elseif ($loggedOut): ?>
                        <p class="form-success" role="status" lang="pl">Wylogowano. Aby wrócić, zaloguj się ponownie.</p>
                    <?php endif; ?>
                    <?php // Ten sam komunikat po nowym koncie i po próbie rejestracji na zajęty adres (nie zdradza, czy konto istnieje). ?>
                    <?php if ($registrationMailStatus === 'sent'): ?>
                        <p class="form-success" role="status">Registration complete. Check your inbox: we have sent you an e-mail.</p>
                    <?php elseif ($registrationMailStatus === 'failed'): ?>
                        <p class="form-warning" role="status">Registration complete, but we could not send you an e-mail.</p>
                    <?php endif; ?>

                    <?php if ($errors !== []): ?>
                        <div id="form-errors" role="alert">
                            <ul class="form-errors"><?php foreach ($errors as $error): ?><li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li><?php endforeach; ?></ul>
                        </div>
                    <?php endif; ?>

                    <?php // Błędne dane logowania dotyczą obu pól naraz, więc oba wskazują wspólny komunikat. ?>
                    <?php $credentialsError = $formErrors->has('credentials') ? ' aria-invalid="true" aria-describedby="form-errors"' : ''; ?>
                    <form action="/login" method="post" class="form-stack" id="login-form">
                        <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <?php // Adres strony, na którą użytkownik wróci po zalogowaniu (sprawdzony przez LoginRedirect). ?>
                        <?php if ($next !== null): ?><input type="hidden" name="next" value="<?= htmlspecialchars($next, ENT_QUOTES, 'UTF-8') ?>"><?php endif; ?>
                        <div class="form-group">
                            <label for="email" class="form-label-row">Username or e-mail</label>
                            <input type="text" id="email" name="email" class="form-input" placeholder="you@example.com" autocomplete="username" maxlength="255" required value="<?= htmlspecialchars($submitted['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"<?= $credentialsError ?>>
                        </div>
                        <div class="form-group">
                            <label for="password" class="form-label-row">Password</label>
                            <input type="password" id="password" name="password" class="form-input" placeholder="Enter your password" autocomplete="current-password" maxlength="4096" required<?= $credentialsError ?>>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block">Log In <span aria-hidden="true">→</span></button>
                    </form>
                    <footer class="auth-footer"><p>Don't have an account? <a href="/register"><strong>Sign up</strong></a></p></footer>
                </section>
            </div>
            <footer class="split-footer"><a href="/">← Back to SpotScout</a></footer>
        </div>
        <?php require __DIR__ . '/partials/featured-spot-panel.html.php'; ?>
    </main>
    <script type="module" src="/js/login.js"></script>
</body>
</html>
