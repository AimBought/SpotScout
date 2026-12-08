<?php

declare(strict_types=1);

use App\View\Lang;

$bodyClass = 'split-screen-body';
require __DIR__ . '/partials/document-start.html.php';
?>
<main id="main-content" class="split-screen">
    <section class="split-content">
        <div class="split-main">
            <span class="radar-status"><?= Lang::text('home.eyebrow') ?></span>
            <h1><?= Lang::text('home.heading') ?></h1>
            <p class="split-description"><?= Lang::text('home.description') ?></p>
            <div class="split-actions">
                <a class="btn btn-primary" href="/login"><?= Lang::text('nav.log_in') ?></a>
                <a class="btn btn-outline" href="/register"><?= Lang::text('header.sign_up') ?></a>
            </div>
        </div>
        <footer class="split-footer"><?= Lang::text('home.footer') ?></footer>
    </section>
    <?php require __DIR__ . '/partials/featured-spot-panel.html.php'; ?>
</main>
<?php
$withSiteNavigation = false;
require __DIR__ . '/partials/document-end.html.php';
