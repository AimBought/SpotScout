<?php

declare(strict_types=1);

$withMap = true;
require __DIR__ . '/partials/document-start.html.php';
?>
<main id="main-content" class="page form-container">
    <header class="auth-header">
        <span class="radar-status">● NOWE MIEJSCE</span>
        <h1 id="add-spot-heading">Dodaj spot</h1>
        <p class="text-muted">Podziel się ciekawą lokalizacją ze społecznością SpotScout.</p>
    </header>
    <?php require __DIR__ . '/partials/form-error-summary.html.php'; ?>
    <form action="/spot/add" method="post" enctype="multipart/form-data" class="form-stack" id="spot-add-form">
        <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
        <section class="content-card form-stack" aria-labelledby="spot-info-heading">
            <h2 id="spot-info-heading">Informacje o miejscu</h2>
            <?php
            // Po błędzie walidacji formularz wraca z wpisanymi wartościami (poza plikami, których przeglądarka nie odtwarza).
            $spotForm = ['title' => $submitted['title'] ?? '', 'description' => $submitted['description'] ?? '', 'categories' => $submitted['categories'] ?? []];
            require __DIR__ . '/partials/spot-form-fields.html.php';
            ?>
            <div class="form-group">
                <label for="image" class="form-label-row">Zdjęcia miejsca <span class="form-hint">JPEG lub PNG, od 1 do 5 zdjęć po maksymalnie 5 MB</span></label>
                <div class="upload-dropzone"><input type="file" id="image" name="image[]" accept="image/jpeg,image/png" multiple required<?= $formErrors->attributes('image') ?>></div>
                <?= $formErrors->message('image') ?>
            </div>
        </section>
        <section class="content-card form-stack" aria-labelledby="coordinates-heading">
            <div class="form-row-between"><h2 id="coordinates-heading">Lokalizacja na mapie</h2><span class="badge">Wymagane</span></div>
            <?php
            $locationPicker = [
                'mapId' => 'spot-map', 'mapLabel' => 'Mapa wyboru lokalizacji',
                'helpId' => 'spot-location-help', 'help' => 'Kliknij mapę, aby ustawić pinezkę, albo wpisz współrzędne. Z klawiatury: przesuń mapę strzałkami i naciśnij Enter.',
                'idPrefix' => '', 'namePrefix' => '', 'latitude' => $submitted['latitude'] ?? null, 'longitude' => $submitted['longitude'] ?? null,
                'required' => true, 'errorField' => 'location',
            ];
            require __DIR__ . '/partials/location-picker.html.php';
            ?>
        </section>
        <div class="hero-actions hero-actions-end"><a class="btn btn-outline" href="/explore">Anuluj</a><button class="btn btn-primary" type="submit">Dodaj spot →</button></div>
    </form>
</main>
<?php
$activeNav = 'add';
$pageScripts = ['/js/add-spot.js'];
require __DIR__ . '/partials/document-end.html.php';
