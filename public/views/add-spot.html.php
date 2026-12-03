<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <script src="/js/theme-init.js"></script>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <link rel="stylesheet" href="/css/style.css?v=design-system-3">

</head>
<body>
<?php require __DIR__ . '/partials/header.html.php'; ?>
<main class="page form-container">
    <header class="auth-header"><span class="radar-status">● NOWE MIEJSCE</span><h1 id="add-spot-heading">Dodaj spot</h1><p class="text-muted">Podziel się ciekawą lokalizacją ze społecznością SpotScout.</p></header>
    <?php if ($errors !== []): ?><div class="content-card form-error" role="alert"><ul><?php foreach ($errors as $error): ?><li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form action="/spot/add" method="post" enctype="multipart/form-data" class="form-stack" id="spot-add-form">
        <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
        <section class="content-card form-stack" aria-labelledby="spot-info-heading">
            <h2 id="spot-info-heading">Informacje o miejscu</h2>
            <div class="form-group"><label for="title" class="form-label-row">Nazwa spotu</label><input class="form-input" type="text" id="title" name="title" maxlength="150" placeholder="np. Stara hala elektrowni" required value="<?= htmlspecialchars($submitted['title'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></div>
            <div class="form-group">
                <label for="description" class="form-label-row">Opis <span class="form-hint">Opcjonalnie: dojazd, najlepsza pora dnia, wymagane pozwolenia</span></label>
                <textarea class="form-textarea" id="description" name="description" rows="5" maxlength="<?= (int) $descriptionMaxLength ?>" data-char-counter="description-counter" aria-describedby="description-counter" placeholder="np. Wejście od strony parkingu, najlepsze światło o zachodzie słońca."><?= htmlspecialchars($submitted['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                <small class="form-hint char-counter" id="description-counter">Maksymalnie <?= (int) $descriptionMaxLength ?> znaków</small>
            </div>
            <fieldset class="form-group category-fieldset category-fieldset-reset"><legend class="form-label-row">Kategorie <span class="form-hint">Możesz wybrać kilka</span></legend><div class="category-options"><?php foreach ($categories as $category): ?><label class="category-option"><input type="checkbox" name="categories[]" value="<?= htmlspecialchars($category, ENT_QUOTES, 'UTF-8') ?>" <?= in_array($category, $submitted['categories'] ?? [], true) ? 'checked' : '' ?>><span><?= htmlspecialchars($category, ENT_QUOTES, 'UTF-8') ?></span></label><?php endforeach; ?></div></fieldset>
            <div class="form-group"><label for="image" class="form-label-row">Zdjęcia miejsca <span class="form-hint">JPEG lub PNG, od 1 do 5 zdjęć po maksymalnie 5 MB</span></label><div class="upload-dropzone"><input type="file" id="image" name="image[]" accept="image/jpeg,image/png" multiple required></div></div>
        </section>
        <section class="content-card form-stack" aria-labelledby="coordinates-heading">
            <div class="form-row-between"><h2 id="coordinates-heading">Lokalizacja na mapie</h2><span class="badge">Wymagane</span></div>
            <p class="text-muted" id="spot-location-help">Kliknij mapę, aby ustawić pinezkę.</p><div id="spot-map" aria-label="Mapa wyboru lokalizacji" aria-describedby="spot-location-help spot-location-error"></div>
            <p class="form-error" id="spot-location-error" role="alert" tabindex="-1" hidden>Wskaż lokalizację na mapie przed wysłaniem formularza.</p>
            <input type="hidden" id="latitude" name="latitude" value="<?= htmlspecialchars((string) ($submitted['latitude'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" id="longitude" name="longitude" value="<?= htmlspecialchars((string) ($submitted['longitude'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
        </section>
        <div class="hero-actions hero-actions-end"><a class="btn btn-outline" href="/explore">Anuluj</a><button class="btn btn-primary" type="submit">Dodaj spot →</button></div>
    </form>
</main>
<nav class="mobile-bottom-nav" aria-label="Nawigacja mobilna">
    <a href="/explore" class="mobile-nav-item"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="M3 10.5 12 3l9 7.5M5.5 9v11h13V9M9 20v-6h6v6"/></svg><span>Explore</span></a>
    <a href="/spot/add" class="mobile-nav-item mobile-nav-add is-active" aria-current="page"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg><span class="mobile-nav-label">Dodaj</span></a>
    <a href="/profile" class="mobile-nav-item"><svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg><span>Profil</span></a>
</nav>
<?php require __DIR__ . '/partials/site-footer.html.php'; ?>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="/js/theme.js" defer></script>
<script src="/js/add-spot.js" defer></script>
<script src="/js/char-counter.js" defer></script>
</body>
</html>
