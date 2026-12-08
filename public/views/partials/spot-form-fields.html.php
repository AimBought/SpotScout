<?php

declare(strict_types=1);

/**
 * Pola nazwy, opisu i kategorii, wspólne dla dodawania i edycji spotu. Reguły walidacji tych pól
 * ma SpotController::readSpotForm() na serwerze i modules/spot-form.js w przeglądarce.
 *
 * Zmienne: $spotForm (wartości pól: title, description, categories), $categories (lista kategorii),
 * $titleMaxLength, $descriptionMaxLength i $formErrors (App\View\FormErrors).
 */

use App\View\Lang;

?>
<div class="form-group">
    <label for="title" class="form-label-row"><?= Lang::text('spot.form.title_label') ?></label>
    <input
        class="form-input"
        type="text"
        id="title"
        name="title"
        maxlength="<?= (int) $titleMaxLength ?>"
        placeholder="<?= Lang::text('spot.form.title_placeholder') ?>"
        required
        value="<?= htmlspecialchars($spotForm['title'], ENT_QUOTES, 'UTF-8') ?>"<?= $formErrors->attributes('title') ?>
    >
    <?= $formErrors->message('title') ?>
</div>
<div class="form-group">
    <label for="description" class="form-label-row">
        <?= Lang::text('spot.form.description_label') ?> <span class="form-hint"><?= Lang::text('spot.form.description_hint') ?></span>
    </label>
    <textarea
        class="form-textarea"
        id="description"
        name="description"
        rows="5"
        maxlength="<?= (int) $descriptionMaxLength ?>"
        data-char-counter="description-counter"
        placeholder="<?= Lang::text('spot.form.description_placeholder') ?>"<?= $formErrors->attributes('description', 'description-counter') ?>
    ><?= htmlspecialchars($spotForm['description'], ENT_QUOTES, 'UTF-8') ?></textarea>
    <small class="form-hint char-counter" id="description-counter"><?= Lang::text('spot.form.description_counter', ['max' => $descriptionMaxLength]) ?></small>
    <?= $formErrors->message('description') ?>
</div>
<fieldset class="form-group category-fieldset category-fieldset-reset"<?= $formErrors->describedBy('categories') ?>>
    <legend class="form-label-row"><?= Lang::text('spot.form.categories_label') ?> <span class="form-hint"><?= Lang::text('spot.form.categories_hint') ?></span></legend>
    <?= $formErrors->message('categories') ?>
    <div class="category-options">
        <?php foreach ($categories as $category): ?>
            <label class="category-option">
                <input type="checkbox" name="categories[]" value="<?= htmlspecialchars($category, ENT_QUOTES, 'UTF-8') ?>" <?= in_array($category, $spotForm['categories'], true) ? 'checked' : '' ?>>
                <span><?= Lang::category($category) ?></span>
            </label>
        <?php endforeach; ?>
    </div>
</fieldset>
