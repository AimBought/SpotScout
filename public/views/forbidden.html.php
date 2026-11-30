<?php

declare(strict_types=1);
?>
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
<main class="page forbidden-page">
    <section class="content-card forbidden-card" role="alert" aria-labelledby="forbidden-heading">
        <span class="forbidden-icon" aria-hidden="true"><?= (int) ($statusCode ?? 403) ?></span>
        <h1 id="forbidden-heading"><?= htmlspecialchars($errorHeading ?? 'Nie masz dostępu do tej strony', ENT_QUOTES, 'UTF-8') ?></h1>
        <p class="text-muted"><?= htmlspecialchars($errorMessage ?? 'Ta sekcja jest dostępna tylko dla moderatorów i administratorów.', ENT_QUOTES, 'UTF-8') ?></p>
        <div class="form-actions">
            <a class="btn btn-primary" href="<?= htmlspecialchars($homeUrl ?? '/explore', ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($homeLabel ?? 'Wróć do Explore', ENT_QUOTES, 'UTF-8') ?></a>
            <a class="btn btn-outline" href="<?= htmlspecialchars($secondaryUrl ?? '/profile', ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($secondaryLabel ?? 'Przejdź do profilu', ENT_QUOTES, 'UTF-8') ?></a>
        </div>
    </section>
</main>
<script src="/js/theme.js" defer></script>
</body>
</html>
