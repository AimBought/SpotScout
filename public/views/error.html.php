<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <script src="/js/theme-init.js"></script>
    <link rel="stylesheet" href="/css/style.css?v=design-system-3">
</head>
<body>
<?php require __DIR__ . '/partials/header.html.php'; ?>
<main class="page error-page">
    <section class="content-card error-card" aria-labelledby="error-heading">
        <p class="error-code"><span class="sr-only">Kod błędu: </span><?= (int) $statusCode ?></p>
        <h1 id="error-heading"><?= htmlspecialchars($errorHeading, ENT_QUOTES, 'UTF-8') ?></h1>
        <p class="text-muted"><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></p>
        <div class="form-actions">
            <a class="btn btn-primary" href="<?= htmlspecialchars($primaryLink[0], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($primaryLink[1], ENT_QUOTES, 'UTF-8') ?></a>
            <a class="btn btn-outline" href="<?= htmlspecialchars($secondaryLink[0], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($secondaryLink[1], ENT_QUOTES, 'UTF-8') ?></a>
        </div>
    </section>
</main>
<?php require __DIR__ . '/partials/site-footer.html.php'; ?>
<script src="/js/theme.js" defer></script>
</body>
</html>
