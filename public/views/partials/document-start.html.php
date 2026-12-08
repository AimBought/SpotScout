<?php

declare(strict_types=1);

use App\View\Lang;

/**
 * Początek każdej strony: <html> z językiem dokumentu (wybranym przełącznikiem języka), <head> (partials/head.html.php)
 * i nagłówek serwisu (partials/header.html.php). Stronę domyka partials/document-end.html.php.
 *
 * Zmienne opcjonalne, ustawiane przez widok przed dołączeniem:
 * - $withMap: true na stronach z mapą Leaflet (arkusz i skrypt biblioteki w <head>);
 * - $bodyClass: klasa elementu <body>, np. 'split-screen-body' na stronach z wyróżnionym spotem.
 */
$bodyClass ??= null;
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars(Lang::locale(), ENT_QUOTES, 'UTF-8') ?>">
<head>
<?php require __DIR__ . '/head.html.php'; ?>
</head>
<body<?php if ($bodyClass !== null): ?> class="<?= htmlspecialchars($bodyClass, ENT_QUOTES, 'UTF-8') ?>"<?php endif; ?>>
<?php require __DIR__ . '/header.html.php'; ?>
