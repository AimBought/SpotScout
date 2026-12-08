<?php

declare(strict_types=1);

use App\View\Lang;

require __DIR__ . '/partials/auth-page-start.html.php';
?>
    <section aria-labelledby="login-heading">
        <header class="auth-header">
            <h1 id="login-heading"><?= Lang::text('auth.login_heading') ?></h1>
            <p class="text-muted"><?= Lang::text('auth.login_intro') ?></p>
        </header>

        <?php if ($sessionExpiredNotice !== null): ?>
            <p class="form-warning" role="status"><?= htmlspecialchars($sessionExpiredNotice, ENT_QUOTES, 'UTF-8') ?></p>
        <?php elseif ($loggedOut): ?>
            <p class="form-success" role="status"><?= Lang::text('auth.logged_out') ?></p>
        <?php endif; ?>
        <?php // Ten sam komunikat po nowym koncie i po próbie rejestracji na zajęty adres (nie zdradza, czy konto istnieje). ?>
        <?php if ($registrationMailStatus === 'sent'): ?>
            <p class="form-success" role="status"><?= Lang::text('auth.registered_mail_sent') ?></p>
        <?php elseif ($registrationMailStatus === 'failed'): ?>
            <p class="form-warning" role="status"><?= Lang::text('auth.registered_mail_failed') ?></p>
        <?php endif; ?>

        <?php require __DIR__ . '/partials/form-error-summary.html.php'; ?>

        <?php // Błędne dane logowania dotyczą obu pól naraz, więc oba wskazują wspólny komunikat. ?>
        <?php $credentialsError = $formErrors->has('credentials') ? ' aria-invalid="true" aria-describedby="form-errors"' : ''; ?>
        <form action="/login" method="post" class="form-stack" id="login-form">
            <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <?php // Adres strony, na którą użytkownik wróci po zalogowaniu (sprawdzony przez LoginRedirect). ?>
            <?php if ($next !== null): ?><input type="hidden" name="next" value="<?= htmlspecialchars($next, ENT_QUOTES, 'UTF-8') ?>"><?php endif; ?>
            <div class="form-group">
                <label for="email" class="form-label-row"><?= Lang::text('auth.identifier_label') ?></label>
                <input
                    type="text"
                    id="email"
                    name="email"
                    class="form-input"
                    placeholder="<?= Lang::text('auth.email_placeholder') ?>"
                    autocomplete="username"
                    maxlength="255"
                    required
                    value="<?= htmlspecialchars($submitted['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"<?= $credentialsError ?>
                >
            </div>
            <div class="form-group">
                <label for="password" class="form-label-row"><?= Lang::text('auth.password_label') ?></label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    class="form-input"
                    placeholder="<?= Lang::text('auth.password_placeholder') ?>"
                    autocomplete="current-password"
                    maxlength="4096"
                    required<?= $credentialsError ?>
                >
            </div>
            <button type="submit" class="btn btn-primary btn-block"><?= Lang::text('auth.login_submit') ?> <span aria-hidden="true">→</span></button>
        </form>
        <footer class="auth-footer">
            <p><?= Lang::text('auth.no_account') ?> <a href="/register"><strong><?= Lang::text('header.sign_up') ?></strong></a></p>
        </footer>
    </section>
<?php
$pageScripts = ['/js/login.js'];
require __DIR__ . '/partials/auth-page-end.html.php';
