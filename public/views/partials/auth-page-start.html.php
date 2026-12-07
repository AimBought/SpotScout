<?php

declare(strict_types=1);

/**
 * Początek strony logowania i rejestracji: dokument (partials/document-start.html.php) i układ
 * dzielonego ekranu z formularzem po lewej. Prawą część z wyróżnionym spotem i domknięcie strony
 * dodaje partials/auth-page-end.html.php.
 */
$bodyClass = 'split-screen-body';
require __DIR__ . '/document-start.html.php';
?>
<main id="main-content" class="split-screen">
    <div class="split-content">
        <div class="split-main split-auth-main">
