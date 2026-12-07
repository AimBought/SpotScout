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
                <section aria-labelledby="register-heading">
                    <header class="auth-header">
                        <h1 id="register-heading">Create your SpotScout account</h1>
                        <p class="text-muted">Join a community finding and sharing remarkable filming locations.</p>
                    </header>

                    <?php if ($errors !== []): ?>
                        <div id="form-errors" role="alert">
                            <ul class="form-errors"><?php foreach ($errors as $error): ?><li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li><?php endforeach; ?></ul>
                        </div>
                    <?php endif; ?>

                    <form action="/register" method="post" class="form-stack" id="register-form">
                        <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <div class="form-group">
                            <label for="username" class="form-label-row">Username</label>
                            <input type="text" id="username" name="username" class="form-input" placeholder="@lens_explorer" autocomplete="username" maxlength="100" required value="<?= htmlspecialchars($submitted['username'] ?? '', ENT_QUOTES, 'UTF-8') ?>"<?= $formErrors->attributes('username') ?>>
                            <?= $formErrors->message('username') ?>
                        </div>
                        <div class="form-group">
                            <label for="email" class="form-label-row">E-mail</label>
                            <input type="email" id="email" name="email" class="form-input" placeholder="you@example.com" autocomplete="email" maxlength="100" required value="<?= htmlspecialchars($submitted['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"<?= $formErrors->attributes('email') ?>>
                            <?= $formErrors->message('email') ?>
                        </div>
                        <div class="form-group">
                            <label for="password" class="form-label-row">Password</label>
                            <input type="password" id="password" name="password" class="form-input" placeholder="8 to 72 characters" minlength="8" maxlength="72" autocomplete="new-password" required<?= $formErrors->attributes('password') ?>>
                            <?= $formErrors->message('password') ?>
                        </div>
                        <div class="form-group">
                            <label for="password-repeat" class="form-label-row">Repeat password</label>
                            <input type="password" id="password-repeat" name="password_repeat" class="form-input" placeholder="Confirm your password" minlength="8" maxlength="72" autocomplete="new-password" required<?= $formErrors->attributes('password_repeat') ?>>
                            <?= $formErrors->message('password_repeat') ?>
                        </div>
                        <div class="form-group">
                            <label class="checkbox-label"><input type="checkbox" id="terms" name="terms" required<?= $formErrors->attributes('terms') ?>><span>I agree to the Community Scouting Guidelines &amp; Terms</span></label>
                            <?= $formErrors->message('terms') ?>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block">Create account <span aria-hidden="true">→</span></button>
                    </form>
                    <footer class="auth-footer"><p>Already have an account? <a href="/login"><strong>Log in</strong></a></p></footer>
                </section>
            </div>
            <footer class="split-footer"><a href="/">← Back to SpotScout</a></footer>
        </div>
        <?php require __DIR__ . '/partials/featured-spot-panel.html.php'; ?>
    </main>
    <script type="module" src="/js/register.js"></script>
</body>
</html>
