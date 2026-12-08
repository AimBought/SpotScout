<?php

declare(strict_types=1);

use App\View\Lang;

require __DIR__ . '/partials/document-start.html.php';
?>
<main id="main-content" class="page error-page">
    <section class="content-card error-card" aria-labelledby="error-heading">
        <p class="error-code"><span class="sr-only"><?= Lang::text('error.code_label') ?> </span><?= (int) $statusCode ?></p>
        <h1 id="error-heading"><?= htmlspecialchars($errorHeading, ENT_QUOTES, 'UTF-8') ?></h1>
        <p class="text-muted"><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></p>
        <div class="form-actions">
            <a class="btn btn-primary" href="<?= htmlspecialchars($primaryLink[0], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($primaryLink[1], ENT_QUOTES, 'UTF-8') ?></a>
            <a class="btn btn-outline" href="<?= htmlspecialchars($secondaryLink[0], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($secondaryLink[1], ENT_QUOTES, 'UTF-8') ?></a>
        </div>
    </section>
</main>
<?php
require __DIR__ . '/partials/document-end.html.php';
