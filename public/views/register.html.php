<?php

declare(strict_types=1);

use App\View\Lang;

require __DIR__ . '/partials/auth-page-start.html.php';
?>
    <section aria-labelledby="register-heading">
        <header class="auth-header">
            <h1 id="register-heading"><?= Lang::text('auth.register_heading') ?></h1>
            <p class="text-muted"><?= Lang::text('auth.register_intro') ?></p>
        </header>

        <?php require __DIR__ . '/partials/form-error-summary.html.php'; ?>

        <form action="/register" method="post" class="form-stack" id="register-form">
            <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <div class="form-group">
                <label for="username" class="form-label-row"><?= Lang::text('auth.username_label') ?></label>
                <input
                    type="text"
                    id="username"
                    name="username"
                    class="form-input"
                    placeholder="<?= Lang::text('auth.username_placeholder') ?>"
                    autocomplete="username"
                    maxlength="100"
                    required
                    value="<?= htmlspecialchars($submitted['username'] ?? '', ENT_QUOTES, 'UTF-8') ?>"<?= $formErrors->attributes('username') ?>
                >
                <?= $formErrors->message('username') ?>
            </div>
            <div class="form-group">
                <label for="email" class="form-label-row"><?= Lang::text('auth.email_label') ?></label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    class="form-input"
                    placeholder="<?= Lang::text('auth.email_placeholder') ?>"
                    autocomplete="email"
                    maxlength="100"
                    required
                    value="<?= htmlspecialchars($submitted['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"<?= $formErrors->attributes('email') ?>
                >
                <?= $formErrors->message('email') ?>
            </div>
            <div class="form-group">
                <label for="password" class="form-label-row"><?= Lang::text('auth.password_label') ?></label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    class="form-input"
                    placeholder="<?= Lang::text('auth.new_password_placeholder', ['min' => 8, 'max' => 72]) ?>"
                    minlength="8"
                    maxlength="72"
                    autocomplete="new-password"
                    required<?= $formErrors->attributes('password') ?>
                >
                <?= $formErrors->message('password') ?>
            </div>
            <div class="form-group">
                <label for="password-repeat" class="form-label-row"><?= Lang::text('auth.password_repeat_label') ?></label>
                <input
                    type="password"
                    id="password-repeat"
                    name="password_repeat"
                    class="form-input"
                    placeholder="<?= Lang::text('auth.password_repeat_placeholder') ?>"
                    minlength="8"
                    maxlength="72"
                    autocomplete="new-password"
                    required<?= $formErrors->attributes('password_repeat') ?>
                >
                <?= $formErrors->message('password_repeat') ?>
            </div>
            <div class="form-group">
                <label class="checkbox-label"><input
                    type="checkbox"
                    id="terms"
                    name="terms"
                    required<?= $formErrors->attributes('terms') ?>
                ><span><?= Lang::text('auth.terms_label') ?></span></label>
                <?= $formErrors->message('terms') ?>
            </div>
            <button type="submit" class="btn btn-primary btn-block"><?= Lang::text('auth.register_submit') ?> <span aria-hidden="true">→</span></button>
        </form>
        <footer class="auth-footer">
            <p><?= Lang::text('auth.has_account') ?> <a href="/login"><strong><?= Lang::text('nav.log_in') ?></strong></a></p>
        </footer>
    </section>
<?php
$pageScripts = ['/js/register.js'];
require __DIR__ . '/partials/auth-page-end.html.php';
