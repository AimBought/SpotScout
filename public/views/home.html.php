<?php

declare(strict_types=1);

$bodyClass = 'split-screen-body';
require __DIR__ . '/partials/document-start.html.php';
?>
<main id="main-content" class="split-screen">
    <section class="split-content">
        <div class="split-main">
            <span class="radar-status">THE WORLD IS YOUR SET</span>
            <h1>Discover &amp; Scout Breathtaking Cine Locations</h1>
            <p class="split-description">Find remarkable places for your next shoot, explore real locations, and share the spots worth remembering with a creative community.</p>
            <div class="split-actions">
                <a class="btn btn-primary" href="/login">Log In</a>
                <a class="btn btn-outline" href="/register">Sign Up</a>
            </div>
        </div>
        <footer class="split-footer">Discover places. Create something unforgettable.</footer>
    </section>
    <?php require __DIR__ . '/partials/featured-spot-panel.html.php'; ?>
</main>
<?php
$withSiteNavigation = false;
require __DIR__ . '/partials/document-end.html.php';
