<?php

declare(strict_types=1);

use App\View\Json;
use App\View\Lang;

/**
 * Koniec każdej strony, para dla partials/document-start.html.php: dolna nawigacja i stopka,
 * dane dla skryptów, moduły JavaScript strony i domknięcie dokumentu.
 *
 * Zmienne opcjonalne, ustawiane przez widok przed dołączeniem:
 * - $activeNav: zaznaczona pozycja dolnej nawigacji ('explore', 'add' albo 'profile');
 * - $withSiteNavigation: false na stronach z wyróżnionym spotem (start, logowanie, rejestracja),
 *   które nie mają dolnej nawigacji ani stopki;
 * - $pageData: dane dla skryptów, identyfikator => wartość. Każda pozycja to blok
 *   <script type="application/json">, który moduł odczytuje funkcją readPageData();
 * - $pageScripts: adresy modułów JavaScript strony w kolejności uruchamiania.
 *
 * Każda strona dostaje też blok 'i18n-messages' z tekstami dla skryptów w języku strony
 * (moduł public/js/modules/i18n.js), więc komunikaty JavaScript zmieniają się razem z językiem.
 */
$withSiteNavigation ??= true;
$pageData = ['i18n-messages' => Lang::scriptMessages()] + ($pageData ?? []);
$pageScripts ??= [];
?>
<?php if ($withSiteNavigation): ?>
<?php require __DIR__ . '/mobile-nav.html.php'; ?>
<?php require __DIR__ . '/site-footer.html.php'; ?>
<?php endif; ?>
<?php foreach ($pageData as $dataId => $data): ?>
<script type="application/json" id="<?= htmlspecialchars($dataId, ENT_QUOTES, 'UTF-8') ?>"><?= Json::encode($data) ?></script>
<?php endforeach; ?>
<?php foreach ($pageScripts as $script): ?>
<script type="module" src="<?= htmlspecialchars($script, ENT_QUOTES, 'UTF-8') ?>"></script>
<?php endforeach; ?>
</body>
</html>
