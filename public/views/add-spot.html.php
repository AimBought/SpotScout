<?php

declare(strict_types=1);
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($pageLang, ENT_QUOTES, 'UTF-8') ?>">
<head>
<?php $withMap = true; require __DIR__ . '/partials/head.html.php'; ?>
</head>
<body>
<?php require __DIR__ . '/partials/header.html.php'; ?>
<main id="main-content" class="page form-container">
    <header class="auth-header"><span class="radar-status">● NOWE MIEJSCE</span><h1 id="add-spot-heading">Dodaj spot</h1><p class="text-muted">Podziel się ciekawą lokalizacją ze społecznością SpotScout.</p></header>
    <?php if ($errors !== []): ?><div class="content-card form-error" id="form-errors" role="alert"><ul><?php foreach ($errors as $error): ?><li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form action="/spot/add" method="post" enctype="multipart/form-data" class="form-stack" id="spot-add-form">
        <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
        <section class="content-card form-stack" aria-labelledby="spot-info-heading">
            <h2 id="spot-info-heading">Informacje o miejscu</h2>
            <div class="form-group">
                <label for="title" class="form-label-row">Nazwa spotu</label>
                <input class="form-input" type="text" id="title" name="title" maxlength="150" placeholder="np. Stara hala elektrowni" required value="<?= htmlspecialchars($submitted['title'] ?? '', ENT_QUOTES, 'UTF-8') ?>"<?= $formErrors->attributes('title') ?>>
                <?= $formErrors->message('title') ?>
            </div>
            <div class="form-group">
                <label for="description" class="form-label-row">Opis <span class="form-hint">Opcjonalnie: dojazd, najlepsza pora dnia, wymagane pozwolenia</span></label>
                <textarea class="form-textarea" id="description" name="description" rows="5" maxlength="<?= (int) $descriptionMaxLength ?>" data-char-counter="description-counter" placeholder="np. Wejście od strony parkingu, najlepsze światło o zachodzie słońca."<?= $formErrors->attributes('description', 'description-counter') ?>><?= htmlspecialchars($submitted['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                <small class="form-hint char-counter" id="description-counter">Maksymalnie <?= (int) $descriptionMaxLength ?> znaków</small>
                <?= $formErrors->message('description') ?>
            </div>
            <fieldset class="form-group category-fieldset category-fieldset-reset"<?= $formErrors->describedBy('categories') ?>>
                <legend class="form-label-row">Kategorie <span class="form-hint">Możesz wybrać kilka</span></legend>
                <?= $formErrors->message('categories') ?>
                <div class="category-options"><?php foreach ($categories as $category): ?><label class="category-option"><input type="checkbox" name="categories[]" value="<?= htmlspecialchars($category, ENT_QUOTES, 'UTF-8') ?>" <?= in_array($category, $submitted['categories'] ?? [], true) ? 'checked' : '' ?>><span><?= htmlspecialchars($category, ENT_QUOTES, 'UTF-8') ?></span></label><?php endforeach; ?></div>
            </fieldset>
            <div class="form-group">
                <label for="image" class="form-label-row">Zdjęcia miejsca <span class="form-hint">JPEG lub PNG, od 1 do 5 zdjęć po maksymalnie 5 MB</span></label>
                <div class="upload-dropzone"><input type="file" id="image" name="image[]" accept="image/jpeg,image/png" multiple required<?= $formErrors->attributes('image') ?>></div>
                <?= $formErrors->message('image') ?>
            </div>
        </section>
        <section class="content-card form-stack" aria-labelledby="coordinates-heading">
            <div class="form-row-between"><h2 id="coordinates-heading">Lokalizacja na mapie</h2><span class="badge">Wymagane</span></div>
            <p class="text-muted" id="spot-location-help">Kliknij mapę, aby ustawić pinezkę, albo wpisz współrzędne. Z klawiatury: przesuń mapę strzałkami i naciśnij Enter.</p>
            <div id="spot-map" role="region" aria-label="Mapa wyboru lokalizacji" aria-describedby="spot-location-help"></div>
            <?php // Pola współrzędnych są widoczne, więc lokalizację można podać także bez mapy i bez myszy. ?>
            <div class="coordinate-fields">
                <div class="form-group">
                    <label for="latitude" class="form-label-row">Szerokość geograficzna</label>
                    <input class="form-input" type="number" id="latitude" name="latitude" step="any" min="-90" max="90" placeholder="np. 50.06143" required value="<?= htmlspecialchars((string) ($submitted['latitude'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"<?= $formErrors->attributes('location') ?>>
                </div>
                <div class="form-group">
                    <label for="longitude" class="form-label-row">Długość geograficzna</label>
                    <input class="form-input" type="number" id="longitude" name="longitude" step="any" min="-180" max="180" placeholder="np. 19.93658" required value="<?= htmlspecialchars((string) ($submitted['longitude'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"<?= $formErrors->attributes('location') ?>>
                </div>
            </div>
            <?= $formErrors->message('location') ?>
        </section>
        <div class="hero-actions hero-actions-end"><a class="btn btn-outline" href="/explore">Anuluj</a><button class="btn btn-primary" type="submit">Dodaj spot →</button></div>
    </form>
</main>
<?php $activeNav = 'add'; require __DIR__ . '/partials/mobile-nav.html.php'; ?>
<?php require __DIR__ . '/partials/site-footer.html.php'; ?>
<script type="module" src="/js/add-spot.js"></script>
</body>
</html>
