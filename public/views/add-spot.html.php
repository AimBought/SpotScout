<?php

declare(strict_types=1);

use App\View\Lang;

$withMap = true;
require __DIR__ . '/partials/document-start.html.php';
?>
<main id="main-content" class="page form-container">
    <header class="auth-header">
        <span class="radar-status"><?= Lang::text('spot.add_eyebrow') ?></span>
        <h1 id="add-spot-heading"><?= Lang::text('nav.add_spot') ?></h1>
        <p class="text-muted"><?= Lang::text('spot.add_intro') ?></p>
    </header>
    <?php require __DIR__ . '/partials/form-error-summary.html.php'; ?>
    <form action="/spot/add" method="post" enctype="multipart/form-data" class="form-stack" id="spot-add-form">
        <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
        <section class="content-card form-stack" aria-labelledby="spot-info-heading">
            <h2 id="spot-info-heading"><?= Lang::text('spot.form.info_heading') ?></h2>
            <?php
            // Po błędzie walidacji formularz wraca z wpisanymi wartościami (poza plikami, których przeglądarka nie odtwarza).
            $spotForm = ['title' => $submitted['title'] ?? '', 'description' => $submitted['description'] ?? '', 'categories' => $submitted['categories'] ?? []];
            require __DIR__ . '/partials/spot-form-fields.html.php';
            ?>
            <div class="form-group">
                <label for="image" class="form-label-row">
                    <?= Lang::text('spot.form.images_label') ?> <span class="form-hint"><?= Lang::text('spot.form.images_hint', ['max' => 5, 'size' => 5]) ?></span>
                </label>
                <div class="upload-dropzone"><input type="file" id="image" name="image[]" accept="image/jpeg,image/png" multiple required<?= $formErrors->attributes('image') ?>></div>
                <?= $formErrors->message('image') ?>
            </div>
        </section>
        <section class="content-card form-stack" aria-labelledby="coordinates-heading">
            <div class="form-row-between">
                <h2 id="coordinates-heading"><?= Lang::text('spot.form.location_heading') ?></h2><span class="badge"><?= Lang::text('spot.form.required') ?></span>
            </div>
            <?php
            $locationPicker = [
                'mapId' => 'spot-map', 'mapLabel' => Lang::plain('spot.form.map_label'),
                'helpId' => 'spot-location-help', 'help' => Lang::plain('spot.form.map_help'),
                'idPrefix' => '', 'namePrefix' => '', 'latitude' => $submitted['latitude'] ?? null, 'longitude' => $submitted['longitude'] ?? null,
                'required' => true, 'errorField' => 'location',
            ];
            require __DIR__ . '/partials/location-picker.html.php';
            ?>
        </section>
        <div class="hero-actions hero-actions-end">
            <a class="btn btn-outline" href="/explore"><?= Lang::text('common.cancel') ?></a>
            <button class="btn btn-primary" type="submit"><?= Lang::text('spot.form.add_submit') ?></button>
        </div>
    </form>
</main>
<?php
$activeNav = 'add';
$pageScripts = ['/js/add-spot.js'];
require __DIR__ . '/partials/document-end.html.php';
