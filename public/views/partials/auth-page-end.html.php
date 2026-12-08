<?php

declare(strict_types=1);

/**
 * Koniec strony logowania i rejestracji, para dla partials/auth-page-start.html.php: link powrotu,
 * panel wyróżnionego spotu i domknięcie dokumentu (bez dolnej nawigacji i stopki serwisu).
 *
 * Zmienna $pageScripts: moduł JavaScript formularza strony.
 */

use App\View\Lang;

?>
        </div>
        <footer class="split-footer"><a href="/"><?= Lang::text('auth.back_home') ?></a></footer>
    </div>
    <?php require __DIR__ . '/featured-spot-panel.html.php'; ?>
</main>
<?php
$withSiteNavigation = false;
require __DIR__ . '/document-end.html.php';
